<?php
require_once __DIR__ . '/../includes/auth_check.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php?page=kesadaran');
    exit;
}

require_csrf_token();
$action = post_string('action');

// Perbarui data BMI secara terpisah agar aturan validasinya tidak tercampur dengan data profil.
if ($action === 'update_bmi') {
    $height = filter_var(post_string('height_cm'), FILTER_VALIDATE_FLOAT);
    $weight = filter_var(post_string('weight_kg'), FILTER_VALIDATE_FLOAT);
    $waist = filter_var(post_string('waist_cm'), FILTER_VALIDATE_FLOAT);
    if ($height === false || $weight === false || $waist === false
        || !is_finite((float)$height) || !is_finite((float)$weight) || !is_finite((float)$waist)
        || $height < 100 || $height > 240 || $weight < 25 || $weight > 250
        || $waist < 40 || $waist > 180) {
        set_flash('Periksa kembali tinggi, berat, dan lingkar pinggang.');
        header('Location: ../index.php?page=kesadaran');
        exit;
    }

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
    // Validasi data profil sebelum memperbarui baris milik user yang sedang login.
    $fullName = trim(post_string('full_name', $currentUser['full_name']));
    $firstName = explode(' ', $fullName)[0] ?: $currentUser['name'];
    $age = filter_var(post_string('age'), FILTER_VALIDATE_INT);
    $blood = post_string('blood_type', 'O+');
    $bp = trim(post_string('blood_pressure', '120/80 mmHg'));
    $allergy = trim(post_string('allergy', 'Tidak ada alergi tercatat'));
    if ($fullName === '' || strlen($fullName) > 120 || $age === false || $age < 10 || $age > 120
        || !in_array($blood, ['O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-'], true)
        || strlen($bp) > 30 || strlen($allergy) > 255) {
        set_flash('Periksa kembali nama, usia, golongan darah, tekanan darah, dan alergi.');
        header('Location: ../index.php?page=kesadaran');
        exit;
    }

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
