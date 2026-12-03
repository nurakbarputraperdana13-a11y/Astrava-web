<?php
// Simpan judul, subjudul, dan tombol utama tiap halaman dalam satu daftar navigasi.
$pageTitles = [
    'dashboard' => ['title' => 'Halo, ' . $currentUser['name'], 'subtitle' => 'Bagaimana kondisi kesehatanmu hari ini?', 'cta' => null],
    'kesadaran' => ['title' => 'Kesadaran Kesehatan', 'subtitle' => 'Pantau indikator tubuh, kalkulator BMI, dan edukasi kesehatan pribadi', 'cta' => null],
    'kebiasaan' => ['title' => 'Pelacakan Kebiasaan Sehat', 'subtitle' => 'Catat aktivitas fisik, durasi tidur, nutrisi, dan hidrasi harianmu', 'cta' => '+ Catat Aktivitas', 'modal' => 'modalHabit'],
    'obat'      => ['title' => 'Pengelolaan Obat', 'subtitle' => 'Kelola jadwal minum obat dan pantau kepatuhan dosis harian', 'cta' => '+ Tambah Jadwal Obat', 'modal' => 'modalMed'],
];
$meta = $pageTitles[$page] ?? $pageTitles['dashboard'];
$searchQuery = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$searchDate = null;
if (in_array($page, ['kebiasaan', 'obat'], true) && isset($_GET['date'])) {
    [$dateValue, $dateIsValid] = query_date('date', '');
    if ($dateIsValid && $dateValue !== '') {
        $searchDate = $dateValue;
    }
}

$nameParts = preg_split('/\s+/', trim($currentUser['full_name']));
$initials = '';
foreach (array_slice($nameParts, 0, 2) as $part) {
    $initials .= strtoupper(substr($part, 0, 1));
}
if ($initials === '') $initials = 'NR';

// Tampilkan titik notifikasi jika masih ada jadwal obat hari ini yang belum dicatat sudah diminum.
$pendingDotRes = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS cnt
     FROM medications m
     WHERE m.user_id = {$uid}
       AND NOT EXISTS (
         SELECT 1 FROM medication_logs ml
         WHERE ml.medication_id = m.id AND ml.user_id = m.user_id
           AND ml.dose_date = CURDATE() AND ml.taken = 1
       )"
);
$pendingDotRow = mysqli_fetch_assoc($pendingDotRes);
$hasPendingMeds = ((int)$pendingDotRow['cnt']) > 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>ASTRAVA — Platform Manajemen Kesehatan Pribadi</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="assets/css/styles.css" />
</head>
<body>
  <div class="app-backdrop">
    <div class="app-shell">
      <aside class="sidebar" aria-label="Navigasi Utama">
        <a href="index.php?page=dashboard" class="brand-logo" aria-label="ASTRAVA Dashboard">
          <img src="assets/images/health-care-logo.png" class="brand-mark" alt="" />
          <span class="brand-name" aria-hidden="true" style="font-size: 1.5rem; color: black;">ASTRAVA</span>
        </a>

        <nav class="nav-rail">
          <a href="index.php?page=dashboard" class="nav-btn <?= $page === 'dashboard' ? 'active' : '' ?>" aria-label="Dashboard">
            <svg viewBox="0 0 20 20" fill="currentColor"><path d="M2 8.5L10 2l8 6.5V18a1 1 0 0 1-1 1h-4.5v-5.5h-5V19H3a1 1 0 0 1-1-1V8.5z" /></svg>
            <span class="nav-label" aria-hidden="true">Dashboard</span>
          </a>
          <a href="index.php?page=kesadaran" class="nav-btn <?= $page === 'kesadaran' ? 'active' : '' ?>" aria-label="Kesadaran Kesehatan dan BMI">
            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="3" y="2" width="14" height="16" rx="2" /><line x1="6.5" y1="7" x2="13.5" y2="7" /><line x1="6.5" y1="10.5" x2="13.5" y2="10.5" /><line x1="6.5" y1="14" x2="10.5" y2="14" /></svg>
            <span class="nav-label" aria-hidden="true">Kesadaran Kesehatan</span>
          </a>
          <a href="index.php?page=kebiasaan" class="nav-btn <?= $page === 'kebiasaan' ? 'active' : '' ?>" aria-label="Kebiasaan Sehat">
            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="2.5" y="10" width="3.5" height="7.5" rx="0.8" /><rect x="8.25" y="3.5" width="3.5" height="14" rx="0.8" /><rect x="14" y="7" width="3.5" height="10.5" rx="0.8" /></svg>
            <span class="nav-label" aria-hidden="true">Kebiasaan</span>
          </a>
          <a href="index.php?page=obat" class="nav-btn <?= $page === 'obat' ? 'active' : '' ?>" aria-label="Pengelolaan Obat">
            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M7.5 2.5h5v5h5v5h-5v5h-5v-5h-5v-5h5v-5z" stroke-linejoin="round" /></svg>
            <span class="nav-label" aria-hidden="true">Obat</span>
          </a>
          <?php if (($currentUser['role'] ?? 'user') === 'admin'): ?>
            <a href="admin/index.php" class="nav-btn" aria-label="Panel Admin">
              <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="2.5" y="3" width="15" height="14" rx="2" /><path d="M6 7h8M6 10h8M6 13h4" /><circle cx="15" cy="14" r="2" fill="currentColor" stroke="none" /></svg>
              <span class="nav-label" aria-hidden="true">Panel Admin</span>
            </a>
          <?php endif; ?>
          <a href="auth/logout.php" class="nav-btn" aria-label="Keluar">
            <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M7 17H4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h3" /><polyline points="12 14 17 10 12 6" /><line x1="17" y1="10" x2="7" y2="10" /></svg>
            <span class="nav-label" aria-hidden="true">Keluar</span>
          </a>
        </nav>
      </aside>

      <main class="main-area">
        <header class="top-header">
          <div class="header-titles">
            <h1><?= e($meta['title']) ?></h1>
            <p><?= e($meta['subtitle']) ?></p>
          </div>
          <div class="header-actions <?= in_array($page, ['kebiasaan', 'obat'], true) ? 'header-actions-with-search' : '' ?>">
            <?php if (!empty($meta['cta'])): ?>
              <?php if (in_array($page, ['kebiasaan', 'obat'], true)): ?>
                <form method="GET" action="index.php" class="search-box search-box-with-cta">
                  <input type="hidden" name="page" value="<?= e($page) ?>" />
                  <?php if ($searchDate !== null): ?><input type="hidden" name="date" value="<?= e($searchDate) ?>" /><?php endif; ?>
                  <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="9" cy="9" r="6" /><line x1="13.5" y1="13.5" x2="17.5" y2="17.5" stroke-linecap="round" /></svg>
                  <input type="text" name="q" value="<?= e($searchQuery) ?>" placeholder="<?= $page === 'obat' ? 'Cari obat...' : 'Cari catatan...' ?>" />
                </form>
              <?php endif; ?>
              <button type="button" class="btn-primary-pill" data-open-modal="<?= e($meta['modal']) ?>"><?= e($meta['cta']) ?></button>
            <?php else: ?>
              <form method="GET" action="index.php" class="search-box">
                <input type="hidden" name="page" value="<?= e($page) ?>" />
                <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="9" cy="9" r="6" /><line x1="13.5" y1="13.5" x2="17.5" y2="17.5" stroke-linecap="round" /></svg>
                <input type="text" name="q" value="<?= e($searchQuery) ?>" placeholder="Cari catatan, obat, aktivitas..." />
              </form>
            <?php endif; ?>
            <button type="button" class="avatar-btn" data-open-modal="modalProfile" title="Edit Profil Kesehatan"><?= e($initials) ?></button>
            <a href="index.php?page=obat" class="bell-btn" title="Pengingat Obat Hari Ini">
              <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M10 2.5a4.5 4.5 0 0 0-4.5 4.5v4l-1.5 2h12l-1.5-2V7A4.5 4.5 0 0 0 10 2.5z" /><path d="M8.2 15.5a2 2 0 0 0 3.6 0" /></svg>
              <?php if ($hasPendingMeds): ?><span class="bell-dot"></span><?php endif; ?>
            </a>
          </div>
        </header>
