<?php
$DB_HOST = '127.0.0.1';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'astrava_db';

$conn = mysqli_connect($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);

if (!$conn) {
    die('Koneksi database gagal: ' . mysqli_connect_error());
}

mysqli_set_charset($conn, 'utf8mb4');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function e(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function set_flash(string $msg): void {
    $_SESSION['flash_toast'] = $msg;
}

function get_bmi_info(float $height_cm, float $weight_kg): array {
    $h = max(0.5, $height_cm / 100);
    $bmi = round($weight_kg / ($h * $h), 1);
    if ($bmi < 18.5) return ['bmi' => $bmi, 'cat' => 'under', 'label' => 'Berat Badan Kurang', 'short' => 'Kurus'];
    if ($bmi < 25.0) return ['bmi' => $bmi, 'cat' => 'ideal', 'label' => 'Berat Badan Ideal', 'short' => 'Ideal'];
    if ($bmi < 30.0) return ['bmi' => $bmi, 'cat' => 'over', 'label' => 'Berat Badan Berlebih', 'short' => 'Berlebih'];
    return ['bmi' => $bmi, 'cat' => 'obese', 'label' => 'Obesitas', 'short' => 'Obesitas'];
}
