<?php
require_once __DIR__ . '/../includes/auth_check.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php?page=kesadaran');
    exit;
}

$action = $_POST['action'] ?? '';

if ($action === 'update_bmi') {
    $height = max(100.0, min(240.0, (float)($_POST['height_cm'] ?? 165)));
    $weight = max(25.0, min(250.0, (float)($_POST['weight_kg'] ?? 60)));
    $waist  = max(40.0, min(180.0, (float)($_POST['waist_cm'] ?? 72)));

    $stmt = mysqli_prepare($conn, 'UPDATE users SET height_cm = ?, weight_kg = ?, waist_cm = ? WHERE id = ?');
    mysqli_stmt_bind_param($stmt, 'dddi', $height, $weight, $waist, $uid);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    $bmiInfo = get_bmi_info($height, $weight);
    set_flash('BMI diperbarui: ' . $bmiInfo['bmi'] . ' (' . $bmiInfo['label'] . ')');
    header('Location: ../index.php?page=kesadaran');
    exit;
}

if ($action === 'update_profile') {
    $fullName = trim($_POST['full_name'] ?? $currentUser['full_name']);
    $firstName = explode(' ', $fullName)[0] ?: $currentUser['name'];
    $age = max(10, min(120, (int)($_POST['age'] ?? 25)));
    $blood = trim($_POST['blood_type'] ?? 'O+');
    $bp = trim($_POST['blood_pressure'] ?? '120/80 mmHg');
    $allergy = trim($_POST['allergy'] ?? 'Tidak ada alergi tercatat');

    $stmt = mysqli_prepare($conn, 'UPDATE users SET name = ?, full_name = ?, age = ?, blood_type = ?, blood_pressure = ?, allergy = ? WHERE id = ?');
    mysqli_stmt_bind_param($stmt, 'ssisssi', $firstName, $fullName, $age, $blood, $bp, $allergy, $uid);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    set_flash('Profil kesehatan berhasil disimpan.');
    header('Location: ../index.php?page=kesadaran');
    exit;
}

header('Location: ../index.php?page=kesadaran');
exit;
