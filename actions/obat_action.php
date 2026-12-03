<?php
require_once __DIR__ . '/../includes/auth_check.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php?page=obat');
    exit;
}

require_csrf_token();
$action = post_string('action');
$todayResult = mysqli_query($conn, 'SELECT CURDATE() AS today');
$todayDate = mysqli_fetch_assoc($todayResult)['today'];
$returnDate = post_string('return_date', $todayDate);
if (!is_valid_date($returnDate)) {
    $returnDate = $todayDate;
}
$returnUrl = '../index.php?page=obat&date=' . rawurlencode($returnDate);

// Validasi seluruh data jadwal sebelum membuat atau memperbarui obat milik user yang login.
if ($action === 'create' || $action === 'update') {
    $name = trim(post_string('name'));
    $medTime = trim(post_string('med_time', '08:00'));
    $dosage = trim(post_string('dosage'));

    if ($name === '' || strlen($name) > 150 || $dosage === '' || strlen($dosage) > 180
        || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $medTime)) {
        set_flash('Periksa kembali nama obat, jam minum, dan dosis.');
        header('Location: ' . $returnUrl);
        exit;
    }

    if ($action === 'update') {
        $id = post_int('id');
        $stmt = mysqli_prepare($conn, 'UPDATE medications SET name = ?, med_time = ?, dosage = ? WHERE id = ? AND user_id = ?');
        mysqli_stmt_bind_param($stmt, 'sssii', $name, $medTime, $dosage, $id, $uid);
        mysqli_stmt_execute($stmt);
        $updated = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);
        set_flash($updated > 0 ? 'Jadwal obat "' . $name . '" diperbarui.' : 'Jadwal tidak ditemukan atau tidak berubah.');
    } else {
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
    // Kunci jadwal dan gunakan log harian unik agar pengiriman berulang tidak mencatat dosis dua kali.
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
        mysqli_rollback($conn);
        throw $exception;
    }
    header('Location: ' . $returnUrl);
    exit;
}

if ($action === 'restore' || $action === 'delete_history') {
    $historyId = post_int('history_id');
    // Pulihkan obat dari salinan riwayat meskipun jadwal obat asalnya sudah dihapus.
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
            $insertStmt = mysqli_prepare(
                $conn,
                'INSERT INTO medications (user_id, name, med_time, dosage, taken) VALUES (?, ?, ?, ?, 0)'
            );
            mysqli_stmt_bind_param($insertStmt, 'isss', $uid, $history['name'], $history['med_time'], $history['dosage']);
            mysqli_stmt_execute($insertStmt);
            mysqli_stmt_close($insertStmt);
        } elseif ($medExists) {
            $logStmt = mysqli_prepare(
                $conn,
                'DELETE FROM medication_logs
                 WHERE medication_id = ? AND user_id = ? AND dose_date = DATE(?)'
            );
            mysqli_stmt_bind_param($logStmt, 'iis', $medId, $uid, $history['taken_at']);
            mysqli_stmt_execute($logStmt);
            mysqli_stmt_close($logStmt);
        }

        $deleteStmt = mysqli_prepare($conn, 'DELETE FROM medication_history WHERE id = ? AND user_id = ?');
        mysqli_stmt_bind_param($deleteStmt, 'ii', $historyId, $uid);
        mysqli_stmt_execute($deleteStmt);
        mysqli_stmt_close($deleteStmt);
        mysqli_commit($conn);

        set_flash($action === 'restore' ? 'Obat dikembalikan ke jadwal.' : 'Catatan riwayat obat dihapus.');
    } catch (mysqli_sql_exception $exception) {
        mysqli_rollback($conn);
        throw $exception;
    }
    header('Location: ' . $returnUrl);
    exit;
}

header('Location: ' . $returnUrl);
exit;
