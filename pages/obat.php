<?php
$metrics = get_user_metrics($conn, $currentUser);
$perPage = 5;

// Pending medications pagination
$mp = max(1, (int)($_GET['mp'] ?? 1));
$cntMedRes = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM medications WHERE user_id = {$uid} AND taken = 0");
$totalPending = (int)mysqli_fetch_assoc($cntMedRes)['cnt'];
$totalMedPages = max(1, (int)ceil($totalPending / $perPage));
if ($mp > $totalMedPages) $mp = $totalMedPages;
$medOffset = ($mp - 1) * $perPage;

$pendingRes = mysqli_query($conn, "SELECT * FROM medications WHERE user_id = {$uid} AND taken = 0 ORDER BY med_time ASC LIMIT {$perPage} OFFSET {$medOffset}");
$pendingMeds = mysqli_fetch_all($pendingRes, MYSQLI_ASSOC);

// Medication history pagination
$hp = max(1, (int)($_GET['mhp'] ?? 1));
$cntHistRes = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM medication_history WHERE user_id = {$uid}");
$totalHistory = (int)mysqli_fetch_assoc($cntHistRes)['cnt'];
$totalHistPages = max(1, (int)ceil($totalHistory / $perPage));
if ($hp > $totalHistPages) $hp = $totalHistPages;
$histOffset = ($hp - 1) * $perPage;

$histRes = mysqli_query($conn, "SELECT * FROM medication_history WHERE user_id = {$uid} ORDER BY id DESC LIMIT {$perPage} OFFSET {$histOffset}");
$medHistory = mysqli_fetch_all($histRes, MYSQLI_ASSOC);

$circ = 2 * M_PI * 76;
$arcLen = round(($metrics['medPct'] / 100) * $circ, 1);
?>
<section class="view-section active">
  <div class="med-summary-row">
    <div class="metric-pill lg">
      <span class="metric-bar bg-pink"></span>
      <div><small>Jadwal Aktif</small><strong><?= $metrics['totalMeds'] ?> Obat &amp; Suplemen</strong></div>
    </div>
    <div class="metric-pill lg">
      <span class="metric-bar bg-cyan"></span>
      <div><small>Dosis Hari Ini</small><strong><?= $metrics['takenMeds'] ?> / <?= $metrics['totalMeds'] ?> Sudah Diminum</strong></div>
    </div>
    <div class="metric-pill lg">
      <span class="metric-bar bg-yellow"></span>
      <div><small>Kepatuhan Hari Ini</small><strong><?= $metrics['medPct'] ?>% Konsisten</strong></div>
    </div>
  </div>

  <div class="two-col-grid mt-20">
    <div class="col-left">
      <div class="section-row-between">
        <h2 class="section-heading">Jadwal Minum Obat Hari Ini</h2>
        <button type="button" class="btn-outline-sm" data-open-modal="modalMed">+ Tambah Obat</button>
      </div>

      <div class="med-full-list">
        <?php if (empty($pendingMeds)): ?>
          <div class="empty-state-box">Semua jadwal obat hari ini sudah diminum! 🎉</div>
        <?php else: ?>
          <?php foreach ($pendingMeds as $m): ?>
            <div class="med-card">
              <div class="med-card-left">
                <span class="med-time-box"><?= e($m['med_time']) ?></span>
                <div class="med-info">
                  <strong><?= e($m['name']) ?></strong>
                  <span><?= e($m['dosage']) ?></span>
                </div>
              </div>
              <div class="med-card-actions">
                <button type="button" class="med-status-btn pending"
                  data-confirm-med="<?= (int)$m['id'] ?>"
                  data-med-name="<?= e($m['name']) ?>"
                  data-med-dosage="<?= e($m['dosage']) ?>">○ Belum Diminum</button>
                <button type="button" class="btn-icon-action edit"
                  data-edit-med="<?= (int)$m['id'] ?>"
                  data-name="<?= e($m['name']) ?>"
                  data-time="<?= e($m['med_time']) ?>"
                  data-dosage="<?= e($m['dosage']) ?>">Edit</button>
                <form method="POST" action="actions/obat_action.php" style="display:inline;">
                  <input type="hidden" name="action" value="delete" />
                  <input type="hidden" name="id" value="<?= (int)$m['id'] ?>" />
                  <button type="submit" class="btn-icon-action delete">Hapus</button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <?= render_pagination($totalPending, $mp, $perPage, 'index.php?page=obat&mhp=' . $hp, 'mp', 'jadwal') ?>

      <div class="section-row-between mt-24">
        <h2 class="section-heading">Riwayat Obat Sudah Diminum</h2>
        <span class="pill-count"><?= $totalHistory ?> Tercatat</span>
      </div>

      <div class="med-history-list">
        <?php if (empty($medHistory)): ?>
          <div class="empty-state-box">Belum ada riwayat obat yang diminum hari ini.</div>
        <?php else: ?>
          <?php foreach ($medHistory as $item): ?>
            <div class="med-history-item">
              <div class="med-history-left">
                <span class="history-check">✓</span>
                <div>
                  <strong><?= e($item['name']) ?></strong>
                  <div class="med-history-meta"><?= e($item['dosage']) ?> • Diminum <?= date('H:i', strtotime($item['taken_at'])) ?> WIB</div>
                </div>
              </div>
              <div class="med-card-actions">
                <form method="POST" action="actions/obat_action.php" style="display:inline;">
                  <input type="hidden" name="action" value="restore" />
                  <input type="hidden" name="history_id" value="<?= (int)$item['id'] ?>" />
                  <button type="submit" class="btn-icon-action edit" title="Kembalikan ke jadwal minum">↩ Kembalikan</button>
                </form>
                <form method="POST" action="actions/obat_action.php" style="display:inline;">
                  <input type="hidden" name="action" value="delete_history" />
                  <input type="hidden" name="history_id" value="<?= (int)$item['id'] ?>" />
                  <button type="submit" class="btn-icon-action delete" title="Hapus dari riwayat">&times;</button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <?= render_pagination($totalHistory, $hp, $perPage, 'index.php?page=obat&mp=' . $mp, 'mhp', 'riwayat') ?>
    </div>

    <div class="col-right">
      <h2 class="section-heading">Ringkasan Kepatuhan</h2>
      <div class="white-card adherence-card">
        <div class="donut-container sm">
          <svg class="donut-svg sm" viewBox="0 0 200 200">
            <circle cx="100" cy="100" r="76" fill="none" stroke="#FFE07D" stroke-width="32" />
            <circle cx="100" cy="100" r="76" fill="none" stroke="#A6E7F5" stroke-width="32" stroke-dasharray="<?= $arcLen ?> <?= round($circ, 1) ?>" stroke-dashoffset="119" />
            <circle cx="100" cy="100" r="92" fill="none" stroke="#1E222A" stroke-width="1.2" />
            <circle cx="100" cy="100" r="60" fill="#FFFFFF" stroke="#1E222A" stroke-width="1.2" />
          </svg>
          <div class="donut-center">
            <span class="donut-pct sm"><?= $metrics['medPct'] ?>%</span>
            <span class="donut-sub">Hari Ini</span>
          </div>
        </div>
        <strong class="adh-caption"><?= $metrics['takenMeds'] ?> dari <?= $metrics['totalMeds'] ?> dosis hari ini telah diminum</strong>
      </div>

      <div class="edu-card bg-pink mt-16">
        <strong>Catatan Pengelolaan Obat</strong>
        <p>Klik tombol status di sebelah jadwal obat untuk menandai dosis sebagai <em>Sudah Diminum</em>. Obat akan otomatis masuk ke riwayat dan dapat dikembalikan ke jadwal bila diperlukan.</p>
      </div>
    </div>
  </div>
</section>
