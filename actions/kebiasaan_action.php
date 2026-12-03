<?php
require_once __DIR__ . '/../includes/auth_check.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php?page=kebiasaan');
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
$returnUrl = '../index.php?page=kebiasaan&date=' . rawurlencode($returnDate);

if ($action === 'water_plus' || $action === 'water_minus') {
    // Simpan satu total air per user dan tanggal; batas jumlah dijaga langsung oleh SQL.
    $logDate = post_string('log_date', $returnDate);
    if ($logDate === '') {
        $logDate = $todayDate;
    }
    if (!is_valid_date($logDate)) {
        set_flash('Tanggal asupan air tidak valid.');
        header('Location: ' . $returnUrl);
        exit;
    }

    if ($action === 'water_plus') {
        $stmt = mysqli_prepare(
            $conn,
            'INSERT INTO water_logs (user_id, log_date, glasses) VALUES (?, ?, 1)
             ON DUPLICATE KEY UPDATE glasses = LEAST(15, glasses + 1)'
        );
        mysqli_stmt_bind_param($stmt, 'is', $uid, $logDate);
    } else {
        $stmt = mysqli_prepare(
            $conn,
            'UPDATE water_logs SET glasses = GREATEST(0, glasses - 1) WHERE user_id = ? AND log_date = ?'
        );
        mysqli_stmt_bind_param($stmt, 'is', $uid, $logDate);
    }
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    $waterStmt = mysqli_prepare($conn, 'SELECT glasses FROM water_logs WHERE user_id = ? AND log_date = ? LIMIT 1');
    mysqli_stmt_bind_param($waterStmt, 'is', $uid, $logDate);
    mysqli_stmt_execute($waterStmt);
    $waterRow = mysqli_fetch_assoc(mysqli_stmt_get_result($waterStmt));
    mysqli_stmt_close($waterStmt);
    $newVal = $waterRow ? (int)$waterRow['glasses'] : 0;

    set_flash('Asupan air pada ' . $logDate . ' diperbarui: ' . $newVal . ' / 8 gelas.');
    header('Location: ../index.php?page=kebiasaan&date=' . rawurlencode($logDate));
    exit;
}

if ($action === 'create' || $action === 'update') {
    $category = post_string('category', 'Aktivitas Fisik');
    if (!in_array($category, ['Aktivitas Fisik', 'Tidur', 'Nutrisi'], true)) {
        set_flash('Kategori kebiasaan tidak valid.');
        header('Location: ' . $returnUrl);
        exit;
    }
    $title = trim(post_string('title'));
    $logTime = trim(post_string('log_time', '17:00'));
    $valueNum = filter_var(post_string('value_num'), FILTER_VALIDATE_FLOAT);
    // Simpan setiap kategori dengan satuan baku agar perhitungan dashboard tetap konsisten.
    $unit = $category === 'Aktivitas Fisik' ? 'mnt' : ($category === 'Tidur' ? 'jam' : 'kkal');
    $logDate = post_string('log_date', $returnDate);
    if ($logDate === '') {
        $logDate = $todayDate;
    }

    if ($title === '' || strlen($title) > 180
        || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $logTime)
        || $valueNum === false || !is_finite((float)$valueNum)
        || $valueNum < 0.5 || $valueNum > 9999999.9 || !is_valid_date($logDate)) {
        set_flash('Periksa kembali nama, waktu, nilai, dan tanggal catatan kebiasaan.');
        header('Location: ' . $returnUrl);
        exit;
    }

    if ($action === 'update') {
        $id = post_int('id');
        $stmt = mysqli_prepare($conn, 'UPDATE habits SET category = ?, title = ?, log_time = ?, value_num = ?, unit = ? WHERE id = ? AND user_id = ?');
        mysqli_stmt_bind_param($stmt, 'sssdsii', $category, $title, $logTime, $valueNum, $unit, $id, $uid);
        mysqli_stmt_execute($stmt);
        $updated = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);
        set_flash($updated > 0 ? 'Kebiasaan "' . $title . '" diperbarui.' : 'Catatan tidak ditemukan atau tidak berubah.');
    } else {
        $stmt = mysqli_prepare(
            $conn,
            'INSERT INTO habits (user_id, category, title, log_time, value_num, unit, log_date) VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        mysqli_stmt_bind_param($stmt, 'isssdss', $uid, $category, $title, $logTime, $valueNum, $unit, $logDate);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        set_flash('Kebiasaan "' . $title . '" ditambahkan.');
    }
    header('Location: ' . $returnUrl);
    exit;
}

if ($action === 'delete') {
    $id = post_int('id');
    $stmt = mysqli_prepare($conn, 'DELETE FROM habits WHERE id = ? AND user_id = ?');
    mysqli_stmt_bind_param($stmt, 'ii', $id, $uid);
    mysqli_stmt_execute($stmt);
    $deleted = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);
    set_flash($deleted > 0 ? 'Catatan kebiasaan dihapus.' : 'Catatan tidak ditemukan.');
    header('Location: ' . $returnUrl);
    exit;
}

header('Location: ../index.php?page=kebiasaan');
exit;
