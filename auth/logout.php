<?php
require_once __DIR__ . '/../config/koneksi.php';

session_unset();
session_destroy();
header('Location: login.php');
exit;
