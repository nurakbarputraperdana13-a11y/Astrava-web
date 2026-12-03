<?php
require_once __DIR__ . '/../includes/admin_check.php';

$allowedAdminPages = ['dashboard', 'users', 'audit'];
$adminPage = isset($_GET['page']) && is_string($_GET['page']) ? $_GET['page'] : 'dashboard';
if (!in_array($adminPage, $allowedAdminPages, true)) {
    $adminPage = 'dashboard';
}

$adminFlash = $_SESSION['admin_flash'] ?? null;
unset($_SESSION['admin_flash']);

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/pages/' . $adminPage . '.php';
require_once __DIR__ . '/includes/footer.php';
