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
$targetId = post_int('user_id');
$actorId = (int)$currentUser['id'];

// Tolak target tidak valid, aksi yang tidak didukung, dan perubahan pada akun admin sendiri.
if ($targetId <= 0 || !in_array($action, ['update_role', 'update_status'], true)) {
    $redirectToUsers('Permintaan perubahan akun tidak valid.', 'error');
}
if ($targetId === $actorId) {
    $redirectToUsers('Perubahan pada akun admin yang sedang digunakan tidak diizinkan.', 'error');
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
