<?php
require_once __DIR__ . '/auth_check.php';

// Periksa hak admin di server pada setiap halaman, bukan hanya dengan menyembunyikan navigasi.
if (($currentUser['role'] ?? 'user') !== 'admin') {
    http_response_code(403);
    exit('Akses admin diperlukan.');
}
