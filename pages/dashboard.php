<?php
$metrics = get_user_metrics($conn, $currentUser);
$bmiInfo = get_bmi_info((float)$currentUser['height_cm'], (float)$currentUser['weight_kg']);
$q = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';

$like = '%' . $q . '%';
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
    <!-- Left Column -->
    <div class="col-left">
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
        <a href="index.php?page=kebiasaan" class="habit-mini-card bg-yellow">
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

    <!-- Right Column -->
    <div class="col-right">
      <h2 class="section-heading">Status Kesehatan</h2>
      <div class="metric-pills-row">
        <div class="metric-pill">
          <span class="metric-bar bg-pink"></span>
          <div><small>Target Tidur</small><strong>8j Target</strong></div>
        </div>
        <div class="metric-pill">
          <span class="metric-bar bg-cyan"></span>
          <div><small>Semalam</small><strong><?= (float)$metrics['sleepHours'] ?>j Tercapai</strong></div>
        </div>
        <div class="metric-pill">
          <span class="metric-bar bg-yellow"></span>
          <div><small>Skor BMI</small><strong><?= $bmiInfo['bmi'] ?> <?= e($bmiInfo['short']) ?></strong></div>
        </div>
      </div>

      <div class="donut-container">
        <svg class="donut-svg" viewBox="0 0 260 260" aria-label="Skor Kebugaran">
          <circle cx="130" cy="130" r="102" fill="none" stroke="#F3F4F6" stroke-width="44" />
          <circle cx="130" cy="130" r="102" fill="none" stroke="#A6E7F5" stroke-width="44" stroke-dasharray="320 641" stroke-dashoffset="160" />
          <circle cx="130" cy="130" r="102" fill="none" stroke="#FFE07D" stroke-width="44" stroke-dasharray="140 641" stroke-dashoffset="-160" />
          <circle cx="130" cy="130" r="102" fill="none" stroke="#F49EE8" stroke-width="44" stroke-dasharray="140 641" stroke-dashoffset="-300" />
          <circle cx="130" cy="130" r="124" fill="none" stroke="#1E222A" stroke-width="1.2" />
          <circle cx="130" cy="130" r="80" fill="#FFFFFF" stroke="#1E222A" stroke-width="1.2" />
        </svg>
        <div class="donut-center">
          <span class="donut-pct"><?= $metrics['wellnessPct'] ?>%</span>
          <span class="donut-sub">Skor Kebugaran</span>
        </div>
      </div>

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
