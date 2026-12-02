<?php
require_once __DIR__ . '/../includes/auth_check.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php?page=kebiasaan');
    exit;
}

$action = $_POST['action'] ?? '';

if ($action === 'water_plus' || $action === 'water_minus') {
    $delta = $action === 'water_plus' ? 1 : -1;
    $newVal = max(0, min(15, (int)$currentUser['water_glasses'] + $delta));
    $stmt = mysqli_prepare($conn, 'UPDATE users SET water_glasses = ? WHERE id = ?');
    mysqli_stmt_bind_param($stmt, 'ii', $newVal, $uid);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    set_flash('Asupan air diperbarui: ' . $newVal . ' / 8 gelas.');
    header('Location: ../index.php?page=kebiasaan');
    exit;
}

if ($action === 'create' || $action === 'update') {
    $category = $_POST['category'] ?? 'Aktivitas Fisik';
    if (!in_array($category, ['Aktivitas Fisik', 'Tidur', 'Nutrisi'], true)) {
        $category = 'Aktivitas Fisik';
    }
    $title = trim($_POST['title'] ?? '');
    $logTime = trim($_POST['log_time'] ?? '17:00');
    $valueNum = max(0.5, (float)($_POST['value_num'] ?? 1));
    $unit = $category === 'Aktivitas Fisik' ? 'mnt' : ($category === 'Tidur' ? 'jam' : 'kkal');

    if ($title !== '') {
        if ($action === 'update') {
            $id = (int)($_POST['id'] ?? 0);
            $stmt = mysqli_prepare($conn, 'UPDATE habits SET category = ?, title = ?, log_time = ?, value_num = ?, unit = ? WHERE id = ? AND user_id = ?');
            mysqli_stmt_bind_param($stmt, 'sssdsii', $category, $title, $logTime, $valueNum, $unit, $id, $uid);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            set_flash('Kebiasaan "' . $title . '" diperbarui!');
        } else {
            $stmt = mysqli_prepare($conn, 'INSERT INTO habits (user_id, category, title, log_time, value_num, unit, log_date) VALUES (?, ?, ?, ?, ?, ?, CURDATE())');
            mysqli_stmt_bind_param($stmt, 'isssds', $uid, $category, $title, $logTime, $valueNum, $unit);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            set_flash('Kebiasaan "' . $title . '" ditambahkan!');
        }
    }
    header('Location: ../index.php?page=kebiasaan');
    exit;
}

if ($action === 'delete') {
    $id = (int)($_POST['id'] ?? 0);
    $stmt = mysqli_prepare($conn, 'DELETE FROM habits WHERE id = ? AND user_id = ?');
    mysqli_stmt_bind_param($stmt, 'ii', $id, $uid);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    set_flash('Catatan kebiasaan dihapus.');
    header('Location: ../index.php?page=kebiasaan');
    exit;
}

header('Location: ../index.php?page=kebiasaan');
exit;
