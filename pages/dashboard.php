<?php
// Ambil data kesehatan hari ini dan informasi BMI pengguna.
$metrics = get_user_metrics($conn, $currentUser);
$bmiInfo = get_bmi_info($conn, (float)$currentUser['height_cm'], (float)$currentUser['weight_kg']);

// Ubah nilai aktivitas, kalori, air, dan tidur menjadi skor 0-100% berdasarkan target.
$activityScore = min(100.0, max(0.0, (float)$metrics['activityMins'] / 45.0 * 100.0));
$caloriesScore = min(100.0, max(0.0, (float)$metrics['calories'] / 2000.0 * 100.0));
$waterScore = min(100.0, max(0.0, (float)$metrics['waterGlasses'] / 8.0 * 100.0));
$nutritionScore = ($caloriesScore + $waterScore) / 2.0;
$sleepScore = min(100.0, max(0.0, (float)$metrics['sleepHours'] / 8.0 * 100.0));

// Beri skor BMI sesuai kategorinya, lalu hitung rata-rata empat komponen kesehatan.
$bmiScore = $bmiInfo['cat'] === 'ideal' ? 100.0 : (in_array($bmiInfo['cat'], ['under', 'over'], true) ? 50.0 : 0.0);
$wellnessPct = (int)round(($activityScore + $nutritionScore + $sleepScore + $bmiScore) / 4.0);

// Siapkan nilai dan warna yang akan dipakai untuk menggambar segmen grafik lingkaran.
$healthChartComponents = [
    ['score' => $activityScore, 'color' => 'health-color-activity'],
    ['score' => $nutritionScore, 'color' => 'health-color-nutrition'],
    ['score' => $sleepScore, 'color' => 'health-color-sleep'],
    ['score' => $bmiScore, 'color' => 'health-color-bmi'],
];
$chartCircumference = 2.0 * pi() * 102.0;
$chartSegmentLength = $chartCircumference / count($healthChartComponents);

// Baca kata kunci untuk menyaring nama atau dosis obat pada dashboard.
$q = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';

$like = '%' . $q . '%';

// Ambil maksimal dua jadwal milik pengguna; EXISTS menandai obat yang sudah diminum hari ini.
$medStmt = mysqli_prepare(
    $conn,
    'SELECT m.*,
            EXISTS (
                SELECT 1 FROM medication_logs ml
                WHERE ml.medication_id = m.id
                  AND ml.user_id = m.user_id
                  AND ml.dose_date = CURDATE()
                  AND ml.taken = 1
            ) AS is_taken
     FROM medications m
     WHERE m.user_id = ? AND (? = \'\' OR m.name LIKE ? OR m.dosage LIKE ?)
     ORDER BY is_taken ASC, m.med_time ASC LIMIT 2'
);
mysqli_stmt_bind_param($medStmt, 'isss', $uid, $q, $like, $like);
mysqli_stmt_execute($medStmt);
$medRes = mysqli_stmt_get_result($medStmt);
$dashMeds = mysqli_fetch_all($medRes, MYSQLI_ASSOC);
mysqli_stmt_close($medStmt);
?>
<section class="view-section active">
  <div class="two-col-grid">
    <!-- Kolom Kiri -->
    <div class="col-left">
      <!-- Kartu ini menampilkan ringkasan aktivitas, tidur, nutrisi, dan air hari ini. -->
      <h2 class="section-heading">Aktivitas Sehat</h2>
      <div class="habit-cards-row">
        <a href="index.php?page=kebiasaan" class="habit-mini-card bg-pink">
          <div class="icon-badge">
            <svg viewBox="0 0 20 16" fill="none" stroke="#1E222A" stroke-width="1.8">
              <polyline points="1,8 5,8 7,1.5 11.5,14.5 14.5,8 19,8" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
          </div>
          <div class="habit-mini-label">Aktivitas Fisik</div>
          <div class="habit-mini-val"><?= (float)$metrics['activityMins'] ?> mnt • Aktif</div>
        </a>
        <a href="index.php?page=kebiasaan" class="habit-mini-card bg-lavender">
          <div class="icon-badge"><span>🌙</span></div>
          <div class="habit-mini-label">Kualitas Tidur</div>
          <div class="habit-mini-val"><?= (float)$metrics['sleepHours'] ?> jam • <?= $metrics['sleepHours'] >= 7 ? 'Baik' : 'Kurang' ?></div>
        </a>
        <a href="index.php?page=kebiasaan" class="habit-mini-card bg-cyan">
          <div class="icon-badge"><span>🥗</span></div>
          <div class="habit-mini-label">Nutrisi Harian</div>
          <div class="habit-mini-val"><?= number_format($metrics['calories'], 0, ',', '.') ?> kkal</div>
        </a>
        <a href="index.php?page=kebiasaan" class="habit-mini-card bg-bluedark">
          <div class="icon-badge"><span>💧</span></div>
          <div class="habit-mini-label">Asupan Air</div>
          <div class="habit-mini-val"><?= (int)$metrics['waterGlasses'] ?> / 8 gelas</div>
        </a>
      </div>

      <h2 class="section-heading mt-24">Kesadaran Kesehatan &amp; Obat</h2>
      <a href="index.php?page=kesadaran" class="bmi-banner bg-pink" style="display:block;text-decoration:none;color:inherit;">
        <span class="pill-tag">INDEKS MASSA TUBUH (BMI)</span>
        <div class="bmi-banner-title">BMI <?= $bmiInfo['bmi'] ?> — <?= e($bmiInfo['label']) ?></div>
        <div class="bmi-banner-sub">Tinggi <?= (float)$currentUser['height_cm'] ?> cm • Berat <?= (float)$currentUser['weight_kg'] ?> kg • Rentang sehat: 18.5 – 24.9 (Edukasi WHO)</div>
      </a>

      <!-- Tombol pintas membuka modal profil kesehatan dan formulir pencatatan kebiasaan. -->
      <div class="quick-actions-row">
        <button type="button" class="action-card" data-open-modal="modalProfile">
          <span class="action-icon bg-lavender">🩺</span>
          <div class="action-text">
            <strong>Profil Kesehatan</strong>
            <span>Gol. Darah <?= e($currentUser['blood_type']) ?> • <?= (int)$currentUser['age'] ?> Thn</span>
          </div>
        </button>
        <button type="button" class="action-card" data-open-modal="modalHabit">
          <span class="action-icon bg-mint">✨</span>
          <div class="action-text">
            <strong>Catat Kebiasaan</strong>
            <span>Tambah aktivitas &amp; nutrisi</span>
          </div>
        </button>
      </div>

      <!-- Pratinjau jadwal obat menampilkan status minum dan maksimal dua hasil pencarian. -->
      <div class="med-preview-list">
        <?php if (empty($dashMeds)): ?>
          <div class="empty-state-box"><?= $q !== '' ? 'Tidak ada obat yang cocok dengan pencarian.' : 'Belum ada jadwal obat.' ?></div>
        <?php else: ?>
          <?php foreach ($dashMeds as $m): ?>
            <div class="med-card">
              <div class="med-card-left">
                <div class="med-info">
                  <strong><?= e($m['name']) ?></strong>
                  <span><?= e($m['med_time']) ?> WIB • <?= e($m['dosage']) ?></span>
                </div>
              </div>
              <div class="med-card-actions">
                <?php if ((int)$m['is_taken'] === 1): ?>
                  <span class="med-status-btn taken" style="display:inline-flex;align-items:center;justify-content:center;">✓ Sudah Diminum</span>
                <?php else: ?>
                  <button type="button" class="med-status-btn pending" data-confirm-med="<?= (int)$m['id'] ?>" data-med-name="<?= e($m['name']) ?>" data-med-dosage="<?= e($m['dosage']) ?>">○ Belum Diminum</button>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

    <!-- Kolom Kanan -->
    <div class="col-right">
      <!-- Tampilkan skor tiap komponen beserta nilai aktual untuk membantu membaca grafik. -->
      <h2 class="section-heading">Status Kesehatan</h2>
      <div class="metric-pills-row">
        <div class="metric-pill">
          <span class="metric-bar health-chart-segment health-color-activity"></span>
          <div>
            <small>Aktivitas • target 45 mnt</small>
            <strong><?= (int)round($activityScore) ?>% • <?= (float)$metrics['activityMins'] ?> mnt</strong>
          </div>
        </div>
        <div class="metric-pill">
          <span class="metric-bar health-chart-segment health-color-nutrition"></span>
          <div>
            <small>Nutrisi • <?= (int)$metrics['waterGlasses'] ?>/8 gelas air</small>
            <strong><?= (int)round($nutritionScore) ?>% • <?= number_format($metrics['calories'], 0, ',', '.') ?> kkal</strong>
          </div>
        </div>
        <div class="metric-pill">
          <span class="metric-bar health-chart-segment health-color-sleep"></span>
          <div>
            <small>Tidur • target 8 jam</small>
            <strong><?= (int)round($sleepScore) ?>% • <?= (float)$metrics['sleepHours'] ?> jam</strong>
          </div>
        </div>
        <div class="metric-pill">
          <span class="metric-bar health-chart-segment health-color-bmi"></span>
          <div>
            <small>BMI saat ini</small>
            <strong><?= $bmiInfo['bmi'] ?> • <?= e($bmiInfo['short']) ?> (<?= (int)$bmiScore ?>%)</strong>
          </div>
        </div>
      </div>

      <!-- Grafik lingkaran dibagi rata menjadi empat segmen sesuai skor komponen kesehatan. -->
      <div class="donut-container">
        <svg class="donut-svg" viewBox="0 0 260 260" aria-label="Skor Kebugaran">
          <circle cx="130" cy="130" r="102" fill="none" stroke="#F3F4F6" stroke-width="44" />
          <?php foreach ($healthChartComponents as $index => $component):
              $segmentScoreLength = $chartSegmentLength * ((float)$component['score'] / 100.0);
              $dashOffset = -$chartSegmentLength * $index;
          ?>
            <circle
              class="health-chart-segment <?= e($component['color']) ?>"
              cx="130"
              cy="130"
              r="102"
              fill="none"
              stroke="currentColor"
              stroke-width="44"
              stroke-dasharray="<?= number_format($segmentScoreLength, 3, '.', '') ?> <?= number_format($chartCircumference - $segmentScoreLength, 3, '.', '') ?>"
              stroke-dashoffset="<?= number_format($dashOffset, 3, '.', '') ?>"
              transform="rotate(-90 130 130)"
            />
          <?php endforeach; ?>
          <circle cx="130" cy="130" r="124" fill="none" stroke="#1E222A" stroke-width="1.2" />
          <circle cx="130" cy="130" r="80" fill="#FFFFFF" stroke="#1E222A" stroke-width="1.2" />
        </svg>
        <div class="donut-center">
          <span class="donut-pct"><?= $wellnessPct ?>%</span>
          <span class="donut-sub">Skor Kebugaran</span>
        </div>
      </div>

      <!-- Ringkasan teks menampilkan aktivitas, tidur, dan persentase kepatuhan obat. -->
      <div class="summary-note-card">
        <div class="summary-note-header">Ringkasan Kemajuan Pribadi</div>
        <p class="summary-note-body">
          Hari ini Anda mencatat <?= (float)$metrics['activityMins'] ?> menit aktivitas fisik dan <?= (float)$metrics['sleepHours'] ?> jam tidur. Kepatuhan minum obat mencapai
          <span class="pink-highlight"><?= $metrics['medPct'] ?>% — <?= $metrics['medPct'] >= 80 ? 'konsisten & stabil.' : 'perlu pengingat.' ?></span>
        </p>
        <div class="summary-note-footer">
          <span>Tersimpan di MySQL</span>
          <span>Pelacakan &amp; Edukasi</span>
        </div>
      </div>
    </div>
  </div>
</section>
