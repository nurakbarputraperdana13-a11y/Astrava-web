<?php
require_once __DIR__ . '/../config/koneksi.php';

// Hapus data sesi di server sekaligus cookie sesi di browser.
session_unset();
session_destroy();
if (ini_get('session.use_cookies')) {
    $cookieParams = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $cookieParams['path'],
        $cookieParams['domain'],
        $cookieParams['secure'],
        $cookieParams['httponly']
    );
}
header('Location: login.php');
exit;
