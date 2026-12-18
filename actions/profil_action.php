<?php
require_once __DIR__ . '/../includes/auth_check.php';

// Tolak metode selain POST agar data profil tidak diubah lewat URL.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php?page=kesadaran');
    exit;
}

// Pastikan permintaan berasal dari formulir yang valid.
require_csrf_token();
$action = post_string('action');

// Perbarui ukuran tubuh secara terpisah dari data profil lainnya.
if ($action === 'update_bmi') {
    $height = filter_var(post_string('height_cm'), FILTER_VALIDATE_FLOAT);
    $weight = filter_var(post_string('weight_kg'), FILTER_VALIDATE_FLOAT);
    $waist = filter_var(post_string('waist_cm'), FILTER_VALIDATE_FLOAT);

    // Pastikan ukuran berupa angka hingga batas wajar sebelum disimpan.
    if ($height === false || $weight === false || $waist === false
        || !is_finite((float)$height) || !is_finite((float)$weight) || !is_finite((float)$waist)
        || $height < 100 || $height > 240 || $weight < 25 || $weight > 250
        || $waist < 40 || $waist > 180) {
        set_flash('Periksa kembali tinggi, berat, dan lingkar pinggang.');
        header('Location: ../index.php?page=kesadaran');
        exit;
    }

    // Pastikan fungsi BMI tersedia dan hitung hasil sebelum menyimpan perubahan profil.
    $bmiInfo = get_bmi_info($conn, (float)$height, (float)$weight);

    // Perbarui hanya data pengguna yang sedang masuk.
    $stmt = mysqli_prepare($conn, 'UPDATE health_profiles SET height_cm = ?, weight_kg = ?, waist_cm = ? WHERE user_id = ?');
    mysqli_stmt_bind_param($stmt, 'dddi', $height, $weight, $waist, $uid);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    set_flash('BMI diperbarui: ' . $bmiInfo['bmi'] . ' (' . $bmiInfo['label'] . ')');
    header('Location: ../index.php?page=kesadaran');
    exit;
}

if ($action === 'update_profile') {
    // Ambil data profil dasar dan kesehatan dari formulir.
    $fullName = trim(post_string('full_name', $currentUser['full_name']));
    $age = filter_var(post_string('age'), FILTER_VALIDATE_INT);
    $blood = post_string('blood_type', 'O+');
    $bp = trim(post_string('blood_pressure', '120/80 mmHg'));
    $allergy = trim(post_string('allergy', 'Tidak ada alergi tercatat'));

    // Validasi panjang, rentang usia, dan pilihan golongan darah sebelum pembaruan.
    if ($fullName === '' || strlen($fullName) > 120 || $age === false || $age < 10 || $age > 120
        || !in_array($blood, ['O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-'], true)
        || strlen($bp) > 30 || strlen($allergy) > 255) {
        set_flash('Periksa kembali nama, usia, golongan darah, tekanan darah, dan alergi.');
        header('Location: ../index.php?page=kesadaran');
        exit;
    }

    // Simpan perubahan pada kedua profil sebagai satu kesatuan.
    mysqli_begin_transaction($conn);
    try {
        $profileStmt = mysqli_prepare($conn, 'UPDATE user_profiles SET full_name = ?, age = ? WHERE user_id = ?');
        mysqli_stmt_bind_param($profileStmt, 'sii', $fullName, $age, $uid);
        mysqli_stmt_execute($profileStmt);
        mysqli_stmt_close($profileStmt);

        $healthStmt = mysqli_prepare(
            $conn,
            'UPDATE health_profiles
             SET blood_type = ?, blood_pressure = ?, allergy = ?
             WHERE user_id = ?'
        );
        mysqli_stmt_bind_param($healthStmt, 'sssi', $blood, $bp, $allergy, $uid);
        mysqli_stmt_execute($healthStmt);
        mysqli_stmt_close($healthStmt);
        mysqli_commit($conn);
    } catch (mysqli_sql_exception $exception) {
        mysqli_rollback($conn);
        throw $exception;
    }

    set_flash('Profil kesehatan berhasil disimpan.');
    header('Location: ../index.php?page=kesadaran');
    exit;
}

// Kembali ke halaman kesadaran jika jenis aksi tidak dikenal.
header('Location: ../index.php?page=kesadaran');
exit;
