<?php
$metrics = get_user_metrics($conn, $currentUser);
$perPage = 5;
$hPage = max(1, (int)($_GET['hp'] ?? 1));

$cntRes = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM habits WHERE user_id = {$uid}");
$totalHabits = (int)mysqli_fetch_assoc($cntRes)['cnt'];
$totalPages = max(1, (int)ceil($totalHabits / $perPage));
if ($hPage > $totalPages) $hPage = $totalPages;
$offset = ($hPage - 1) * $perPage;

$habitsRes = mysqli_query($conn, "SELECT * FROM habits WHERE user_id = {$uid} ORDER BY id DESC LIMIT {$perPage} OFFSET {$offset}");
$habits = mysqli_fetch_all($habitsRes, MYSQLI_ASSOC);

$catColors = [
    'Aktivitas Fisik' => '#F49EE8',
    'Tidur' => '#C4CDF9',
    'Nutrisi' => '#A6E7F5',
];

$weeklyBars = [
    ['Sen', 75, '#A6E7F5'],
    ['Sel', 90, '#F49EE8'],
    ['Rab', 68, '#FFE07D'],
    ['Kam', 94, '#A6E7F5'],
    ['Jum', 82, '#C4CDF9'],
    ['Sab', 88, '#F49EE8'],
    ['Min', $metrics['wellnessPct'], '#B7F0B1'],
];
$weeklyAvg = (int)round(array_sum(array_column($weeklyBars, 1)) / count($weeklyBars));
?>
<section class="view-section active">
  <div class="habit-summary-grid">
    <div class="habit-big-card bg-pink">
      <span class="hb-title">Aktivitas Fisik</span>
      <strong><?= (float)$metrics['activityMins'] ?> mnt</strong>
      <span class="hb-sub"><?= (int)$metrics['activityCount'] ?> sesi tercatat hari ini</span>
    </div>
    <div class="habit-big-card bg-lavender">
      <span class="hb-title">Kualitas Tidur</span>
      <strong><?= (float)$metrics['sleepHours'] ?> jam</strong>
      <span class="hb-sub">Target harian: 8 jam</span>
    </div>
    <div class="habit-big-card bg-cyan">
      <span class="hb-title">Nutrisi Harian</span>
      <strong><?= number_format($metrics['calories'], 0, ',', '.') ?> kkal</strong>
      <span class="hb-sub">Target 2.000 kkal/hari</span>
    </div>
    <div class="habit-big-card bg-yellow">
      <span class="hb-title">Asupan Air</span>
      <strong><?= (int)$currentUser['water_glasses'] ?> / 8 gelas</strong>
      <form method="POST" action="actions/kebiasaan_action.php" class="water-controls">
        <button type="submit" name="action" value="water_minus" class="btn-mini">−1</button>
        <button type="submit" name="action" value="water_plus" class="btn-mini">+1 Gelas</button>
      </form>
    </div>
  </div>

  <div class="two-col-grid mt-20">
    <div class="col-left">
      <div class="section-row-between">
        <h2 class="section-heading">Catatan Aktivitas, Tidur &amp; Nutrisi</h2>
        <button type="button" class="btn-outline-sm" data-open-modal="modalHabit">+ Tambah Catatan</button>
      </div>

      <div class="habit-log-list">
        <?php if (empty($habits)): ?>
          <div class="empty-state-box">Belum ada catatan kebiasaan. Klik "+ Tambah Catatan" untuk memulai.</div>
        <?php else: ?>
          <?php foreach ($habits as $h): ?>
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
                  <input type="hidden" name="action" value="delete" />
                  <input type="hidden" name="id" value="<?= (int)$h['id'] ?>" />
                  <button type="submit" class="btn-icon-action delete" title="Hapus catatan">&times;</button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <?= render_pagination($totalHabits, $hPage, $perPage, 'index.php?page=kebiasaan', 'hp', 'catatan') ?>
    </div>

    <div class="col-right">
      <h2 class="section-heading">Konsistensi 7 Hari Terakhir</h2>
      <div class="white-card trend-card">
        <div class="trend-header">
          <small>Capaian Target Harian (%)</small>
          <strong><?= $weeklyAvg ?>% Rata-rata Mingguan</strong>
        </div>
        <div class="bar-chart">
          <?php foreach ($weeklyBars as [$day, $pct, $col]): ?>
            <div class="bar-col">
              <div class="bar-track" title="<?= $day ?>: <?= $pct ?>%">
                <div class="bar-fill" style="height:<?= $pct ?>%;background:<?= $col ?>"></div>
              </div>
              <span><?= $day ?></span>
            </div>
          <?php endforeach; ?>
        </div>
        <p class="trend-footnote">Grafik otomatis diperbarui saat Anda menambah catatan kebiasaan hari ini.</p>
      </div>
    </div>
  </div>
</section>
