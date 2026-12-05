<?php
require_once __DIR__ . '/../includes/auth_check.php';

// Endpoint ini hanya memproses perubahan melalui POST.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php?page=obat');
    exit;
}

// Periksa token formulir sebelum menerima aksi.
require_csrf_token();
$action = post_string('action');

// Siapkan tanggal untuk kembali ke halaman yang sedang dibuka.
$todayResult = mysqli_query($conn, 'SELECT CURDATE() AS today');
$todayDate = mysqli_fetch_assoc($todayResult)['today'];
$returnDate = post_string('return_date', $todayDate);
if (!is_valid_date($returnDate)) {
    $returnDate = $todayDate;
}
$returnUrl = '../index.php?page=obat&date=' . rawurlencode($returnDate);

// Validasi data sebelum menambah atau mengubah jadwal obat.
if ($action === 'create' || $action === 'update') {
    $name = trim(post_string('name'));
    $medTime = trim(post_string('med_time', '08:00'));
    $dosage = trim(post_string('dosage'));

    // Pastikan nama, dosis, dan format jam memenuhi batas yang diperbolehkan.
    if ($name === '' || strlen($name) > 150 || $dosage === '' || strlen($dosage) > 180
        || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $medTime)) {
        set_flash('Periksa kembali nama obat, jam minum, dan dosis.');
        header('Location: ' . $returnUrl);
        exit;
    }

    if ($action === 'update') {
        $id = post_int('id');
        // Batasi perubahan ke jadwal milik pengguna yang sedang masuk.
        $stmt = mysqli_prepare($conn, 'UPDATE medications SET name = ?, med_time = ?, dosage = ? WHERE id = ? AND user_id = ?');
        mysqli_stmt_bind_param($stmt, 'sssii', $name, $medTime, $dosage, $id, $uid);
        mysqli_stmt_execute($stmt);
        $updated = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);
        set_flash($updated > 0 ? 'Jadwal obat "' . $name . '" diperbarui.' : 'Jadwal tidak ditemukan atau tidak berubah.');
    } else {
        // Jadwal baru dimulai dengan status belum diminum.
        $stmt = mysqli_prepare($conn, 'INSERT INTO medications (user_id, name, med_time, dosage, taken) VALUES (?, ?, ?, ?, 0)');
        mysqli_stmt_bind_param($stmt, 'isss', $uid, $name, $medTime, $dosage);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        set_flash('Jadwal obat "' . $name . '" disimpan.');
    }
    header('Location: ' . $returnUrl);
    exit;
}

if ($action === 'delete') {
    $id = post_int('id');
    // Hapus hanya jadwal yang dimiliki pengguna aktif.
    $stmt = mysqli_prepare($conn, 'DELETE FROM medications WHERE id = ? AND user_id = ?');
    mysqli_stmt_bind_param($stmt, 'ii', $id, $uid);
    mysqli_stmt_execute($stmt);
    $deleted = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);
    set_flash($deleted > 0 ? 'Jadwal obat dihapus.' : 'Jadwal tidak ditemukan.');
    header('Location: ' . $returnUrl);
    exit;
}

if ($action === 'mark_taken') {
    $id = post_int('id');
    // Gunakan transaksi dan kunci jadwal agar aksi bersamaan tidak membuat catatan dosis ganda.
    mysqli_begin_transaction($conn);
    try {
        $stmt = mysqli_prepare($conn, 'SELECT * FROM medications WHERE id = ? AND user_id = ? LIMIT 1 FOR UPDATE');
        mysqli_stmt_bind_param($stmt, 'ii', $id, $uid);
        mysqli_stmt_execute($stmt);
        $med = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$med) {
            mysqli_rollback($conn);
            set_flash('Jadwal obat tidak ditemukan.');
            header('Location: ' . $returnUrl);
            exit;
        }

        // Catat dosis hari ini; batas unik pada log mencegah duplikasi untuk obat yang sama.
        $logStmt = mysqli_prepare(
            $conn,
            'INSERT IGNORE INTO medication_logs (user_id, medication_id, dose_date, taken, taken_at)
             VALUES (?, ?, CURDATE(), 1, NOW())'
        );
        $medId = (int)$med['id'];
        mysqli_stmt_bind_param($logStmt, 'ii', $uid, $medId);
        mysqli_stmt_execute($logStmt);
        $inserted = mysqli_stmt_affected_rows($logStmt) > 0;
        mysqli_stmt_close($logStmt);

        if ($inserted) {
            // Simpan salinan detail obat sebagai riwayat hanya jika log dosis baru berhasil dibuat.
            $historyStmt = mysqli_prepare(
                $conn,
                'INSERT INTO medication_history (user_id, medication_id, name, dosage, med_time, taken_at)
                 VALUES (?, ?, ?, ?, ?, NOW())'
            );
            mysqli_stmt_bind_param($historyStmt, 'iisss', $uid, $medId, $med['name'], $med['dosage'], $med['med_time']);
            mysqli_stmt_execute($historyStmt);
            mysqli_stmt_close($historyStmt);
        }
        mysqli_commit($conn);
        set_flash($inserted ? $med['name'] . ' ditandai diminum hari ini.' : 'Dosis obat ini sudah tercatat hari ini.');
    } catch (mysqli_sql_exception $exception) {
        // Batalkan seluruh perubahan jika salah satu query dalam transaksi gagal.
        mysqli_rollback($conn);
        throw $exception;
    }
    header('Location: ' . $returnUrl);
    exit;
}

if ($action === 'restore' || $action === 'delete_history') {
    $historyId = post_int('history_id');
    // Kunci data riwayat selama pemulihan atau penghapusan agar perubahan tetap konsisten.
    mysqli_begin_transaction($conn);
    try {
        $stmt = mysqli_prepare($conn, 'SELECT * FROM medication_history WHERE id = ? AND user_id = ? LIMIT 1 FOR UPDATE');
        mysqli_stmt_bind_param($stmt, 'ii', $historyId, $uid);
        mysqli_stmt_execute($stmt);
        $history = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$history) {
            mysqli_rollback($conn);
            set_flash('Catatan riwayat obat tidak ditemukan.');
            header('Location: ' . $returnUrl);
            exit;
        }

        // Periksa apakah jadwal asal masih ada sebelum memulihkan obat atau menghapus log dosisnya.
        $medId = (int)($history['medication_id'] ?? 0);
        $medExists = false;
        if ($medId > 0) {
            $medStmt = mysqli_prepare($conn, 'SELECT id FROM medications WHERE id = ? AND user_id = ? LIMIT 1 FOR UPDATE');
            mysqli_stmt_bind_param($medStmt, 'ii', $medId, $uid);
            mysqli_stmt_execute($medStmt);
            $medExists = mysqli_fetch_assoc(mysqli_stmt_get_result($medStmt)) !== null;
            mysqli_stmt_close($medStmt);
        }

        if ($action === 'restore' && !$medExists) {
            // Buat ulang jadwal dari salinan riwayat jika jadwal asal sudah tidak ada.
            $insertStmt = mysqli_prepare(
                $conn,
                'INSERT INTO medications (user_id, name, med_time, dosage, taken) VALUES (?, ?, ?, ?, 0)'
            );
            mysqli_stmt_bind_param($insertStmt, 'isss', $uid, $history['name'], $history['med_time'], $history['dosage']);
            mysqli_stmt_execute($insertStmt);
            mysqli_stmt_close($insertStmt);
        } elseif ($medExists) {
            // Jika jadwal masih ada, hapus log dosis terkait dengan tanggal riwayat tersebut.
            $logStmt = mysqli_prepare(
                $conn,
                'DELETE FROM medication_logs
                 WHERE medication_id = ? AND user_id = ? AND dose_date = DATE(?)'
            );
            mysqli_stmt_bind_param($logStmt, 'iis', $medId, $uid, $history['taken_at']);
            mysqli_stmt_execute($logStmt);
            mysqli_stmt_close($logStmt);
        }

        // Hapus entri riwayat setelah aksi terkait selesai, lalu simpan transaksi.
        $deleteStmt = mysqli_prepare($conn, 'DELETE FROM medication_history WHERE id = ? AND user_id = ?');
        mysqli_stmt_bind_param($deleteStmt, 'ii', $historyId, $uid);
        mysqli_stmt_execute($deleteStmt);
        mysqli_stmt_close($deleteStmt);
        mysqli_commit($conn);

        set_flash($action === 'restore' ? 'Obat dikembalikan ke jadwal.' : 'Catatan riwayat obat dihapus.');
    } catch (mysqli_sql_exception $exception) {
        // Jaga agar aksi pemulihan/penghapusan tidak tersimpan sebagian.
        mysqli_rollback($conn);
        throw $exception;
    }
    header('Location: ' . $returnUrl);
    exit;
}

// Untuk aksi yang tidak dikenali, kembali ke halaman obat tanpa mengubah data.
header('Location: ' . $returnUrl);
exit;
