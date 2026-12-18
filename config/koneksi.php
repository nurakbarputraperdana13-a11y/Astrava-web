<?php
// Hubungkan aplikasi ke MySQL dan siapkan sesi yang aman untuk setiap permintaan.
// Nilai bawaan dipakai untuk pengembangan lokal. Hosting (InfinityFree) menimpa lewat
// environment variable atau file config/db.local.php yang tidak ikut di-commit.
$dbConfig = [
    'host' => getenv('DB_HOST') ?: '127.0.0.1',
    'user' => getenv('DB_USER') ?: 'root',
    'pass' => getenv('DB_PASS') ?: '',
    'name' => getenv('DB_NAME') ?: 'astrava_db',
];

if (is_file(__DIR__ . '/db.local.php')) {
    $localConfig = require __DIR__ . '/db.local.php';
    if (is_array($localConfig)) {
        $dbConfig = array_merge($dbConfig, array_filter($localConfig, static fn($v) => $v !== null));
    }
}

$DB_HOST = (string)$dbConfig['host'];
$DB_USER = (string)$dbConfig['user'];
$DB_PASS = (string)$dbConfig['pass'];
$DB_NAME = (string)$dbConfig['name'];

mysqli_report(MYSQLI_REPORT_OFF);
$conn = mysqli_connect($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);

if (!$conn) {
    error_log('Database connection failed: ' . mysqli_connect_error());
    http_response_code(500);
    exit('Aplikasi sedang mengalami kendala. Silakan coba lagi nanti.');
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
mysqli_set_charset($conn, 'utf8mb4');

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
    ]);
    session_start();
}

function e(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function post_string(string $key, string $default = ''): string {
    if (!array_key_exists($key, $_POST)) {
        return $default;
    }

    return is_string($_POST[$key]) ? $_POST[$key] : '';
}

function post_int(string $key, int $default = 0): int {
    $value = filter_var(post_string($key), FILTER_VALIDATE_INT);
    return $value === false ? $default : $value;
}

function query_int(string $key, int $default = 0): int {
    $rawValue = $_GET[$key] ?? null;
    if (!is_string($rawValue) && !is_int($rawValue)) {
        return $default;
    }

    $value = filter_var($rawValue, FILTER_VALIDATE_INT);
    return $value === false ? $default : $value;
}

function is_valid_date(string $value): bool {
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    $errors = DateTimeImmutable::getLastErrors();
    if ($date === false) {
        return false;
    }
    if ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) {
        return false;
    }

    return $date->format('Y-m-d') === $value;
}

function query_date(string $key, string $default): array {
    $value = $_GET[$key] ?? null;
    if ($value === null) {
        return [$default, true];
    }
    if (!is_string($value) || !is_valid_date($value)) {
        return [$default, false];
    }

    return [$value, true];
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function require_csrf_token(): void {
    $submittedToken = $_POST['csrf_token'] ?? '';
    $sessionToken = $_SESSION['csrf_token'] ?? '';

    if (!is_string($submittedToken) || !is_string($sessionToken)
        || $sessionToken === '' || !hash_equals($sessionToken, $submittedToken)) {
        http_response_code(403);
        exit('Permintaan tidak valid. Muat ulang halaman dan coba kembali.');
    }
}

function app_base_path(): string {
    // Hilangkan subfolder aplikasi dari lokasi skrip sebelum menyusun URL pengalihan.
    $scriptDirectory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    while (in_array(basename($scriptDirectory), ['actions', 'admin', 'includes', 'pages'], true)) {
        $scriptDirectory = dirname($scriptDirectory);
    }

    return rtrim($scriptDirectory, '/.');
}

function set_flash(string $msg): void {
    $_SESSION['flash_toast'] = $msg;
}

function get_bmi_info(mysqli $conn, float $height_cm, float $weight_kg): array {
    // Gunakan stored function database untuk menghitung BMI dari tinggi dan berat.
    // Hosting gratis seperti InfinityFree dapat menolak CREATE FUNCTION, jadi hitung
    // ulang di PHP bila fungsi tidak tersedia.
    $bmi = null;
    try {
        $stmt = mysqli_prepare($conn, 'SELECT fn_bmi(?, ?) AS bmi');
        mysqli_stmt_bind_param($stmt, 'dd', $height_cm, $weight_kg);
        mysqli_stmt_execute($stmt);
        $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);
        $bmi = isset($row['bmi']) ? (float)$row['bmi'] : null;
    } catch (mysqli_sql_exception $e) {
        $bmi = null;
    }

    if ($bmi === null) {
        $bmi = round($weight_kg / pow(max(0.5, $height_cm / 100), 2), 1);
    }

    // Tentukan kategori BMI untuk label dan indikator di halaman.
    if ($bmi < 18.5) return ['bmi' => $bmi, 'cat' => 'under', 'label' => 'Berat Badan Kurang', 'short' => 'Kurus'];
    if ($bmi < 25.0) return ['bmi' => $bmi, 'cat' => 'ideal', 'label' => 'Berat Badan Ideal', 'short' => 'Ideal'];
    if ($bmi < 30.0) return ['bmi' => $bmi, 'cat' => 'over', 'label' => 'Berat Badan Berlebih', 'short' => 'Berlebih'];
    return ['bmi' => $bmi, 'cat' => 'obese', 'label' => 'Obesitas', 'short' => 'Obesitas'];
}
