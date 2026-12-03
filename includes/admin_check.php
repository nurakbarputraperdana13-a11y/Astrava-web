<?php
require_once __DIR__ . '/auth_check.php';

if (($currentUser['role'] ?? 'user') !== 'admin') {
    http_response_code(403);
    exit('Akses admin diperlukan.');
}
