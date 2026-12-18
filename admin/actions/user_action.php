<?php
require_once __DIR__ . '/../../includes/admin_check.php';

// Endpoint ini hanya menerima permintaan POST.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Metode tidak diizinkan.');
}

// Pastikan token CSRF valid sebelum memproses perubahan akun.
require_csrf_token();

// Simpan pesan hasil aksi dan kembalikan admin ke daftar user.
$redirectToUsers = static function (string $message, string $type = 'success'): void {
    $_SESSION['admin_flash'] = ['message' => $message, 'type' => $type];
    // Gunakan pengalihan relatif dari folder actions agar tetap bekerja di subfolder aplikasi.
    header('Location: ../index.php?page=users', true, 303);
    exit;
};

$action = post_string('action');
$actorId = (int)$currentUser['id'];

if (!in_array($action, ['create_user', 'update_role', 'update_status', 'delete_user'], true)) {
    $redirectToUsers('Permintaan perubahan akun tidak valid.', 'error');
}

// Buat akun user beserta profilnya dalam satu transaksi agar tidak ada data yang tersimpan sebagian.
if ($action === 'create_user') {
    $fullName = trim(post_string('full_name'));
    $email = strtolower(trim(post_string('email')));
    $password = post_string('password');
    $age = filter_var(post_string('age'), FILTER_VALIDATE_INT);
    $bloodType = post_string('blood_type');

    if ($fullName === '' || strlen($fullName) > 120
        || $email === '' || strlen($email) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL)
        || strlen($password) < 6
        || $age === false || $age < 10 || $age > 120
        || !in_array($bloodType, ['O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-'], true)) {
        $redirectToUsers('Periksa kembali nama, email, password, usia, dan golongan darah.', 'error');
    }

    $passwordHash = password_hash($password, PASSWORD_BCRYPT);
    mysqli_begin_transaction($conn);
    try {
        $userStmt = mysqli_prepare(
            $conn,
            "INSERT INTO users (email, password_hash, role, account_status)
             VALUES (?, ?, 'user', 'active')"
        );
        mysqli_stmt_bind_param($userStmt, 'ss', $email, $passwordHash);
        mysqli_stmt_execute($userStmt);
        $newUserId = mysqli_insert_id($conn);
        mysqli_stmt_close($userStmt);

        $profileStmt = mysqli_prepare(
            $conn,
            'INSERT INTO user_profiles (user_id, full_name, age) VALUES (?, ?, ?)'
        );
        mysqli_stmt_bind_param($profileStmt, 'isi', $newUserId, $fullName, $age);
        mysqli_stmt_execute($profileStmt);
        mysqli_stmt_close($profileStmt);

        $healthStmt = mysqli_prepare(
            $conn,
            'INSERT INTO health_profiles (user_id, blood_type) VALUES (?, ?)'
        );
        mysqli_stmt_bind_param($healthStmt, 'is', $newUserId, $bloodType);
        mysqli_stmt_execute($healthStmt);
        mysqli_stmt_close($healthStmt);

        $auditStmt = mysqli_prepare(
            $conn,
            'INSERT INTO admin_audit_logs (admin_user_id, target_user_id, action_type, details)
             VALUES (?, ?, ?, ?)'
        );
        $actionType = 'user_created';
        $details = 'Akun dibuat: ' . $email;
        mysqli_stmt_bind_param($auditStmt, 'iiss', $actorId, $newUserId, $actionType, $details);
        mysqli_stmt_execute($auditStmt);
        mysqli_stmt_close($auditStmt);
        mysqli_commit($conn);
    } catch (mysqli_sql_exception $exception) {
        mysqli_rollback($conn);
        if ((int)$exception->getCode() === 1062) {
            $redirectToUsers('Email tersebut sudah terdaftar.', 'error');
        }
        throw $exception;
    }

    $redirectToUsers('Akun user berhasil ditambahkan.');
}

$targetId = post_int('user_id');
// Tolak target tidak valid dan perubahan terhadap akun admin yang sedang dipakai.
if ($targetId <= 0 || !in_array($action, ['update_role', 'update_status', 'delete_user'], true)) {
    $redirectToUsers('Permintaan perubahan akun tidak valid.', 'error');
}
if ($targetId === $actorId) {
    $redirectToUsers('Akun admin yang sedang digunakan tidak dapat diubah atau dihapus.', 'error');
}

if ($action === 'delete_user') {
    // Kunci data admin aktif dan target agar pemeriksaan penghapusan konsisten.
    mysqli_begin_transaction($conn);
    try {
        $activeAdminRows = mysqli_query(
            $conn,
            "SELECT id FROM users WHERE role = 'admin' AND account_status = 'active' FOR UPDATE"
        );
        $activeAdminCount = mysqli_num_rows($activeAdminRows);

        $targetStmt = mysqli_prepare(
            $conn,
            'SELECT u.id, u.email, u.role, u.account_status, p.full_name
             FROM users u
             INNER JOIN user_profiles p ON p.user_id = u.id
             WHERE u.id = ?
             LIMIT 1
             FOR UPDATE'
        );
        mysqli_stmt_bind_param($targetStmt, 'i', $targetId);
        mysqli_stmt_execute($targetStmt);
        $targetUser = mysqli_fetch_assoc(mysqli_stmt_get_result($targetStmt));
        mysqli_stmt_close($targetStmt);

        if (!$targetUser) {
            mysqli_rollback($conn);
            $redirectToUsers('User tidak ditemukan.', 'error');
        }
        if ($targetUser['role'] === 'admin' && $targetUser['account_status'] === 'active'
            && $activeAdminCount <= 1) {
            mysqli_rollback($conn);
            $redirectToUsers('Admin aktif terakhir tidak dapat dihapus.', 'error');
        }

        // Simpan audit sebelum menghapus akun; foreign key akan mengosongkan target_user_id.
        $auditStmt = mysqli_prepare(
            $conn,
            'INSERT INTO admin_audit_logs (admin_user_id, target_user_id, action_type, details)
             VALUES (?, ?, ?, ?)'
        );
        $actionType = 'user_deleted';
        $details = 'Akun dihapus permanen: ' . $targetUser['email'];
        mysqli_stmt_bind_param($auditStmt, 'iiss', $actorId, $targetId, $actionType, $details);
        mysqli_stmt_execute($auditStmt);
        mysqli_stmt_close($auditStmt);

        // Hapus akun; profil dan data terkait ikut terhapus melalui ON DELETE CASCADE.
        $deleteStmt = mysqli_prepare($conn, 'DELETE FROM users WHERE id = ?');
        mysqli_stmt_bind_param($deleteStmt, 'i', $targetId);
        mysqli_stmt_execute($deleteStmt);
        $deleted = mysqli_stmt_affected_rows($deleteStmt);
        mysqli_stmt_close($deleteStmt);
        if ($deleted !== 1) {
            throw new RuntimeException('Akun target tidak terhapus.');
        }
        mysqli_commit($conn);
    } catch (mysqli_sql_exception $exception) {
        mysqli_rollback($conn);
        throw $exception;
    } catch (RuntimeException $exception) {
        mysqli_rollback($conn);
        throw $exception;
    }

    $redirectToUsers('Akun ' . $targetUser['email'] . ' dan data terkait berhasil dihapus permanen.');
}

$newRole = post_string('role');
$newStatus = post_string('status');
$reason = trim(post_string('reason'));
$invalidRole = $action === 'update_role' && !in_array($newRole, ['user', 'admin'], true);
$invalidStatus = $action === 'update_status'
    && !in_array($newStatus, ['active', 'suspended', 'deleted'], true);

// Batasi pilihan role/status dan panjang alasan sebelum membuka transaksi.
if ($invalidRole || $invalidStatus || strlen($reason) > 160) {
    $redirectToUsers('Nilai perubahan akun tidak valid.', 'error');
}

// Kunci daftar admin aktif dan user target agar pemeriksaan konsisten selama transaksi.
mysqli_begin_transaction($conn);
$activeAdminRows = mysqli_query(
    $conn,
    "SELECT id FROM users WHERE role = 'admin' AND account_status = 'active' FOR UPDATE"
);
$activeAdminCount = mysqli_num_rows($activeAdminRows);

$targetStmt = mysqli_prepare(
    $conn,
    'SELECT id, role, account_status, deleted_at FROM users WHERE id = ? LIMIT 1 FOR UPDATE'
);
mysqli_stmt_bind_param($targetStmt, 'i', $targetId);
mysqli_stmt_execute($targetStmt);
$targetUser = mysqli_fetch_assoc(mysqli_stmt_get_result($targetStmt));
mysqli_stmt_close($targetStmt);

// Hentikan transaksi jika akun target tidak ditemukan.
if (!$targetUser) {
    mysqli_rollback($conn);
    $redirectToUsers('User tidak ditemukan.', 'error');
}

// Role admin hanya dapat diberikan kepada akun yang aktif.
if ($action === 'update_role' && $newRole === 'admin'
    && $targetUser['account_status'] !== 'active') {
    mysqli_rollback($conn);
    $redirectToUsers('Aktifkan akun sebelum memberikan role admin.', 'error');
}

$roleUnchanged = $action === 'update_role' && $newRole === $targetUser['role'];
$statusUnchanged = $action === 'update_status'
    && $newStatus === $targetUser['account_status'];

// Tidak perlu menyimpan audit jika nilai akun tidak berubah.
if ($roleUnchanged || $statusUnchanged) {
    mysqli_rollback($conn);
    $redirectToUsers('Tidak ada perubahan yang perlu disimpan.');
}

$roleWouldRemoveAdmin = $action === 'update_role' && $newRole !== 'admin';
$statusWouldRemoveAdmin = $action === 'update_status' && $newStatus !== 'active';
// Selalu pertahankan minimal satu admin aktif agar akses pengelolaan tidak terkunci.
$removesLastActiveAdmin = $targetUser['role'] === 'admin'
    && $targetUser['account_status'] === 'active'
    && ($roleWouldRemoveAdmin || $statusWouldRemoveAdmin);
if ($removesLastActiveAdmin && $activeAdminCount <= 1) {
    mysqli_rollback($conn);
    $redirectToUsers('Perubahan ditolak agar setidaknya satu admin aktif tetap tersedia.', 'error');
}

// Terapkan perubahan role atau status dan siapkan detail untuk audit.
if ($action === 'update_role') {
    $updateStmt = mysqli_prepare($conn, 'UPDATE users SET role = ? WHERE id = ?');
    mysqli_stmt_bind_param($updateStmt, 'si', $newRole, $targetId);
    mysqli_stmt_execute($updateStmt);
    mysqli_stmt_close($updateStmt);
    $actionType = 'user_role_changed';
    $details = 'Role: ' . $targetUser['role'] . ' -> ' . $newRole;
    $successMessage = 'Role user berhasil diperbarui.';
} else {
    // Penghapusan sementara hanya mengubah status dan waktu; data terkait user tetap tersimpan.
    $updateStmt = mysqli_prepare(
        $conn,
        "UPDATE users
         SET account_status = ?,
             deleted_at = IF(? = 'deleted', COALESCE(deleted_at, NOW()), NULL)
         WHERE id = ?"
    );
    mysqli_stmt_bind_param($updateStmt, 'ssi', $newStatus, $newStatus, $targetId);
    mysqli_stmt_execute($updateStmt);
    mysqli_stmt_close($updateStmt);
    $actionType = 'user_status_changed';
    $details = 'Status: ' . $targetUser['account_status'] . ' -> ' . $newStatus;
    $successMessage = 'Status akun berhasil diperbarui.';
    if ($reason !== '') {
        $details .= '; alasan: ' . $reason;
    }
}

// Simpan audit bersama perubahan akun agar keduanya berhasil atau dibatalkan bersama.
$auditStmt = mysqli_prepare(
    $conn,
    'INSERT INTO admin_audit_logs (admin_user_id, target_user_id, action_type, details)
     VALUES (?, ?, ?, ?)'
);
mysqli_stmt_bind_param($auditStmt, 'iiss', $actorId, $targetId, $actionType, $details);
mysqli_stmt_execute($auditStmt);
mysqli_stmt_close($auditStmt);

mysqli_commit($conn);
$redirectToUsers($successMessage);
