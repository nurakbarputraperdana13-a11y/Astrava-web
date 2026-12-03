<?php
require_once __DIR__ . '/../../includes/admin_check.php';

// Gunakan metadata judul dan subjudul bersama agar semua bagian admin konsisten.
$adminPageMeta = [
    'dashboard' => ['title' => 'Ringkasan Admin', 'subtitle' => 'Ringkasan akun dan aktivitas platform'],
    'users' => ['title' => 'Manajemen User', 'subtitle' => 'Kelola akses dan pantau aktivitas akun'],
    'audit' => ['title' => 'Audit Log', 'subtitle' => 'Riwayat perubahan yang dilakukan administrator'],
];
$adminMeta = $adminPageMeta[$adminPage];
$adminFlashType = is_array($adminFlash) && ($adminFlash['type'] ?? '') === 'error'
    ? 'error'
    : 'success';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= e($adminMeta['title']) ?> — ASTRAVA</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="../assets/css/styles.css" />
  <link rel="stylesheet" href="../assets/css/admin.css" />
</head>
<body>
  <div class="app-backdrop admin-backdrop">
    <div class="app-shell admin-shell">
      <aside class="sidebar admin-sidebar" aria-label="Navigasi Admin">
        <a href="index.php?page=dashboard" class="brand-logo" aria-label="ASTRAVA Ringkasan Admin">
          <img src="../assets/images/health-care-logo.png" class="brand-mark" alt="" />
          <span class="brand-name" aria-hidden="true">ASTRAVA</span>
        </a>
        <nav class="nav-rail">
          <a href="index.php?page=dashboard" class="nav-btn <?= $adminPage === 'dashboard' ? 'active' : '' ?>" aria-label="Ringkasan Admin">
            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="2.5" y="2.5" width="6" height="6" rx="1" /><rect x="11.5" y="2.5" width="6" height="6" rx="1" /><rect x="2.5" y="11.5" width="6" height="6" rx="1" /><rect x="11.5" y="11.5" width="6" height="6" rx="1" /></svg>
            <span class="nav-label" aria-hidden="true">Ringkasan Admin</span>
          </a>
          <a href="index.php?page=users" class="nav-btn <?= $adminPage === 'users' ? 'active' : '' ?>" aria-label="Manajemen User">
            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="7" cy="6" r="3" /><path d="M1.8 17v-1.5A4.5 4.5 0 0 1 6.3 11h1.4a4.5 4.5 0 0 1 4.5 4.5V17z" /><path d="M13 3.3a3 3 0 0 1 0 5.4M15 11.5a4.2 4.2 0 0 1 3.2 4.1V17h-3" /></svg>
            <span class="nav-label" aria-hidden="true">Manajemen User</span>
          </a>
          <a href="index.php?page=audit" class="nav-btn <?= $adminPage === 'audit' ? 'active' : '' ?>" aria-label="Audit Log">
            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M10 2.5 3 5v4.7c0 3.6 2.6 6.4 7 7.8 4.4-1.4 7-4.2 7-7.8V5z" /><path d="m7 10 2 2 4-4" /></svg>
            <span class="nav-label" aria-hidden="true">Audit Log</span>
          </a>
          <a href="../index.php?page=dashboard" class="nav-btn" aria-label="Dashboard User">
            <svg viewBox="0 0 20 20" fill="currentColor"><path d="M2 8.5 10 2l8 6.5V18a1 1 0 0 1-1 1h-4.5v-5.5h-5V19H3a1 1 0 0 1-1-1z" /></svg>
            <span class="nav-label" aria-hidden="true">Dashboard User</span>
          </a>
          <a href="../auth/logout.php" class="nav-btn" aria-label="Keluar">
            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M7 17H4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h3" /><polyline points="12 14 17 10 12 6" /><line x1="17" y1="10" x2="7" y2="10" /></svg>
            <span class="nav-label" aria-hidden="true">Keluar</span>
          </a>
        </nav>
      </aside>

      <main class="main-area admin-main">
        <header class="top-header">
          <div class="header-titles">
            <h1><?= e($adminMeta['title']) ?></h1>
            <p><?= e($adminMeta['subtitle']) ?></p>
          </div>
          <div class="header-actions admin-header-actions">
            <span class="admin-identity"><?= e($currentUser['full_name']) ?></span>
            <a class="admin-link-button" href="../index.php?page=dashboard">Dashboard User</a>
            <a class="admin-link-button admin-link-danger" href="../auth/logout.php">Keluar</a>
          </div>
        </header>
        <?php if (is_array($adminFlash) && isset($adminFlash['message']) && is_string($adminFlash['message'])): ?>
          <div class="admin-flash <?= $adminFlashType ?>"><?= e($adminFlash['message']) ?></div>
        <?php endif; ?>
