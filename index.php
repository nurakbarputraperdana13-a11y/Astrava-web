<?php
require_once __DIR__ . '/includes/auth_check.php';

// Batasi halaman ke daftar yang diizinkan agar parameter URL tidak dapat memuat file PHP lain.
$allowedPages = ['dashboard', 'kesadaran', 'kebiasaan', 'obat'];
$page = $_GET['page'] ?? 'dashboard';
if (!in_array($page, $allowedPages, true)) {
    $page = 'dashboard';
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/pages/' . $page . '.php';
require_once __DIR__ . '/includes/footer.php';
