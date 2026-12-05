<?php
// Ambil pencarian dan halaman catatan dari URL.
$q = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$perPage = 5;
$hPage = max(1, query_int('hp', 1));

// Validasi tanggal pilihan; gunakan hari ini jika tanggal tidak valid.
$todayResult = mysqli_query($conn, 'SELECT CURDATE() AS today');
$todayDate = mysqli_fetch_assoc($todayResult)['today'];
[$selectedDate, $dateValid] = query_date('date', $todayDate);
$dateFilterError = $dateValid ? '' : 'Tanggal tidak valid. Data hari ini ditampilkan.';
if (!$dateValid) {
    $selectedDate = $todayDate;
}

// Ambil ringkasan kebiasaan dan siapkan format tanggal untuk ditampilkan.
$metrics = get_user_metrics($conn, $currentUser, $selectedDate);
$selectedDateObject = new DateTimeImmutable($selectedDate);
$selectedDateLabel = $selectedDateObject->format('d/m/Y');

// Hitung jumlah catatan sesuai pengguna, tanggal, dan kata kunci untuk pagination.
$like = '%' . $q . '%';
$countStmt = mysqli_prepare(
    $conn,
    'SELECT COUNT(*) AS cnt FROM habits
     WHERE user_id = ? AND log_date = ?
       AND (? = \'\' OR title LIKE ? OR category LIKE ?)'
);
mysqli_stmt_bind_param($countStmt, 'issss', $uid, $selectedDate, $q, $like, $like);
mysqli_stmt_execute($countStmt);
$totalHabits = (int)mysqli_fetch_assoc(mysqli_stmt_get_result($countStmt))['cnt'];
mysqli_stmt_close($countStmt);
$totalPages = max(1, (int)ceil($totalHabits / $perPage));
if ($hPage > $totalPages) $hPage = $totalPages;
$offset = ($hPage - 1) * $perPage;

// Ambil catatan untuk halaman aktif, dengan catatan terbaru ditampilkan lebih dahulu.
$habitsStmt = mysqli_prepare(
    $conn,
    'SELECT * FROM habits
     WHERE user_id = ? AND log_date = ?
       AND (? = \'\' OR title LIKE ? OR category LIKE ?)
     ORDER BY id DESC LIMIT ? OFFSET ?'
);
mysqli_stmt_bind_param($habitsStmt, 'issssii', $uid, $selectedDate, $q, $like, $like, $perPage, $offset);
mysqli_stmt_execute($habitsStmt);
$habits = mysqli_fetch_all(mysqli_stmt_get_result($habitsStmt), MYSQLI_ASSOC);
mysqli_stmt_close($habitsStmt);

// Warna label waktu mengikuti kategori kebiasaan.
$catColors = [
    'Aktivitas Fisik' => '#F49EE8',
    'Tidur' => '#C4CDF9',
    'Nutrisi' => '#A6E7F5',
];

// Grafik memakai hari ini dan enam hari sebelumnya, terlepas dari filter tanggal halaman.
$today = new DateTimeImmutable($todayDate);
$weekStart = $today->modify('-6 days');
$startDate = $weekStart->format('Y-m-d');

// Jumlahkan aktivitas, tidur, dan nutrisi per hari untuk rentang grafik.
$weeklyStmt = mysqli_prepare(
    $conn,
    "SELECT log_date,
            COALESCE(SUM(CASE WHEN category = 'Aktivitas Fisik' THEN value_num ELSE 0 END), 0) AS activity_mins,
            COALESCE(SUM(CASE WHEN category = 'Tidur' THEN value_num ELSE 0 END), 0) AS sleep_hours,
            COALESCE(SUM(CASE WHEN category = 'Nutrisi' THEN value_num ELSE 0 END), 0) AS calories
     FROM habits
     WHERE user_id = ? AND log_date BETWEEN ? AND ?
     GROUP BY log_date"
);
mysqli_stmt_bind_param($weeklyStmt, 'iss', $uid, $startDate, $todayDate);
mysqli_stmt_execute($weeklyStmt);
$weeklyResult = mysqli_stmt_get_result($weeklyStmt);

// Simpan hasil berdasarkan tanggal agar mudah dipakai saat membuat batang grafik.
$weeklyData = [];
while ($row = mysqli_fetch_assoc($weeklyResult)) {
    $weeklyData[$row['log_date']] = $row;
}
mysqli_stmt_close($weeklyStmt);

// Label hari dan warna untuk setiap batang grafik.
$weekdays = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
$barColors = ['#A6E7F5', '#F49EE8', '#FFE07D', '#A6E7F5', '#C4CDF9', '#F49EE8', '#B7F0B1'];
$weeklyBars = [];

// Buat data untuk tujuh hari; hari tanpa catatan diberi nilai nol.
for ($dayOffset = 0; $dayOffset < 7; $dayOffset++) {
    $date = $weekStart->modify('+' . $dayOffset . ' days');
    $dateKey = $date->format('Y-m-d');
    $dayData = $weeklyData[$dateKey] ?? [
        'activity_mins' => 0,
        'sleep_hours' => 0,
        'calories' => 0,
    ];

    // Bandingkan tiap kategori dengan target harian, maksimal 100%.
    $activityScore = min(1.0, (float)$dayData['activity_mins'] / 45.0);
    $sleepScore = min(1.0, (float)$dayData['sleep_hours'] / 8.0);
    $nutritionScore = min(1.0, (float)$dayData['calories'] / 2000.0);

    // Rata-rata tiga skor menjadi persentase harian; asupan air tidak termasuk.
    $percentage = (int)round((($activityScore + $sleepScore + $nutritionScore) / 3.0) * 100);
    $weekdayIndex = (int)$date->format('N') - 1;
    $weeklyBars[] = [
        'day' => $weekdays[$weekdayIndex],
        'date' => $date->format('d/m'),
        'percentage' => $percentage,
        'color' => $barColors[$dayOffset],
    ];
}

// Rata-rata mingguan mencakup semua tujuh hari, termasuk hari bernilai nol.
$weeklyAvg = (int)round(array_sum(array_column($weeklyBars, 'percentage')) / count($weeklyBars));

// Pertahankan kata pencarian dan tanggal saat berpindah halaman.
$searchUrlQuery = $q !== '' ? '&q=' . rawurlencode($q) : '';
$habitPaginationUrl = 'index.php?page=kebiasaan' . $searchUrlQuery . '&date=' . rawurlencode($selectedDate);
?>
<section class="view-section active">
  <!-- Filter tanggal untuk ringkasan dan daftar catatan. -->
  <form method="GET" action="index.php" class="date-filter">
    <input type="hidden" name="page" value="kebiasaan" />
    <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>" /><?php endif; ?>
    <label>
      <span>Tampilkan data tanggal</span>
      <input type="date" name="date" value="<?= e($selectedDate) ?>" required />
    </label>
    <button type="submit" class="btn-outline-sm">Tampilkan</button>
    <a href="index.php?page=kebiasaan<?= $searchUrlQuery ?>" class="btn-outline-sm">Hari ini</a>
  </form>
  <?php if ($dateFilterError !== ''): ?><p class="date-filter-error"><?= e($dateFilterError) ?></p><?php endif; ?>

  <!-- Ringkasan nilai kebiasaan dan air pada tanggal pilihan. -->
  <div class="habit-summary-grid">
    <div class="habit-big-card bg-pink">
      <span class="hb-title">Aktivitas Fisik</span>
      <strong><?= (float)$metrics['activityMins'] ?> mnt</strong>
      <span class="hb-sub"><?= (int)$metrics['activityCount'] ?> sesi pada <?= e($selectedDateLabel) ?></span>
    </div>
    <div class="habit-big-card bg-lavender">
      <span class="hb-title">Kualitas Tidur</span>
      <strong><?= (float)$metrics['sleepHours'] ?> jam</strong>
      <span class="hb-sub"><?= e($selectedDateLabel) ?> · Target: 8 jam</span>
    </div>
    <div class="habit-big-card bg-cyan">
      <span class="hb-title">Nutrisi Harian</span>
      <strong><?= number_format($metrics['calories'], 0, ',', '.') ?> kkal</strong>
      <span class="hb-sub"><?= e($selectedDateLabel) ?> · Target: 2.000 kkal</span>
    </div>
    <div class="habit-big-card bg-yellow">
      <span class="hb-title">Asupan Air</span>
      <strong><?= (int)$metrics['waterGlasses'] ?> / 8 gelas</strong>
      <span class="hb-sub"><?= e($selectedDateLabel) ?></span>
      <form method="POST" action="actions/kebiasaan_action.php" class="water-controls">
        <!-- Kirim token keamanan dan tanggal untuk aksi asupan air. -->
        <?= csrf_field() ?>
        <input type="hidden" name="log_date" value="<?= e($selectedDate) ?>" />
        <button type="submit" name="action" value="water_minus" class="btn-mini">−1</button>
        <button type="submit" name="action" value="water_plus" class="btn-mini">+1 Gelas</button>
      </form>
    </div>
  </div>

  <div class="two-col-grid mt-20">
    <div class="col-left">
      <!-- Daftar catatan yang cocok dengan filter tanggal dan pencarian. -->
      <div class="section-row-between">
        <h2 class="section-heading">Catatan Aktivitas, Tidur &amp; Nutrisi</h2>
        <button type="button" class="btn-outline-sm" data-open-modal="modalHabit">+ Tambah Catatan</button>
      </div>

      <div class="habit-log-list">
        <?php if (empty($habits)): ?>
          <div class="empty-state-box">Belum ada catatan kebiasaan. Klik "+ Tambah Catatan" untuk memulai.</div>
        <?php else: ?>
          <?php foreach ($habits as $h): ?>
            <!-- Tampilkan detail catatan beserta tombol ubah dan hapus. -->
            <div class="habit-log-item">
              <div class="log-left">
                <span class="log-time-pill" style="background:<?= $catColors[$h['category']] ?? '#F3F4F6' ?>"><?= e($h['log_time']) ?> WIB</span>
                <div>
                  <strong><?= e($h['title']) ?></strong>
                  <div style="font-size:12px;color:#6B7280"><?= e($h['category']) ?></div>
                </div>
              </div>
              <div class="log-right">
                <strong><?= (float)$h['value_num'] ?> <?= e($h['unit']) ?></strong>
                <button type="button" class="btn-icon-action edit"
                  data-edit-habit="<?= (int)$h['id'] ?>"
                  data-category="<?= e($h['category']) ?>"
                  data-title="<?= e($h['title']) ?>"
                  data-time="<?= e($h['log_time']) ?>"
                  data-value="<?= (float)$h['value_num'] ?>">Update</button>
                <form method="POST" action="actions/kebiasaan_action.php" style="display:inline;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete" />
                  <input type="hidden" name="id" value="<?= (int)$h['id'] ?>" />
                  <input type="hidden" name="return_date" value="<?= e($selectedDate) ?>" />
                  <button type="submit" class="btn-icon-action delete" title="Hapus catatan">&times;</button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <!-- Navigasi halaman catatan dengan filter yang tetap dipertahankan. -->
      <?= render_pagination($totalHabits, $hPage, $perPage, $habitPaginationUrl, 'hp', 'catatan') ?>
    </div>

    <div class="col-right">
      <!-- Grafik menampilkan persentase tiap hari dan rata-rata tujuh hari. -->
      <h2 class="section-heading">Konsistensi 7 Hari Terakhir</h2>
      <div class="white-card trend-card">
        <div class="trend-header">
          <small>Capaian Target Harian (%)</small>
          <strong><?= $weeklyAvg ?>% Rata-rata Mingguan</strong>
        </div>
        <div class="bar-chart">
          <?php foreach ($weeklyBars as $bar): ?>
            <div class="bar-col">
              <div class="bar-track" title="<?= e($bar['day'] . ', ' . $bar['date'] . ': ' . $bar['percentage'] . '%') ?>">
                <div class="bar-fill" style="height:<?= $bar['percentage'] ?>%;background:<?= e($bar['color']) ?>"></div>
              </div>
              <span><?= e($bar['day']) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
        <p class="trend-footnote">Dihitung dari catatan aktivitas (45 menit), tidur (8 jam), dan nutrisi (2.000 kkal) tujuh hari terakhir. Hari tanpa catatan bernilai 0%.</p>
      </div>
    </div>
  </div>
</section>
