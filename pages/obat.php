<?php
$q = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$perPage = 5;
$like = '%' . $q . '%';

$todayResult = mysqli_query($conn, 'SELECT CURDATE() AS today');
$todayDate = mysqli_fetch_assoc($todayResult)['today'];
[$selectedDate, $dateValid] = query_date('date', $todayDate);
$dateFilterError = $dateValid ? '' : 'Tanggal tidak valid. Data hari ini ditampilkan.';
if (!$dateValid) {
    $selectedDate = $todayDate;
}
$metrics = get_user_metrics($conn, $currentUser, $selectedDate);
$selectedDateObject = new DateTimeImmutable($selectedDate);
$selectedDateLabel = $selectedDateObject->format('d/m/Y');

// Dosis dianggap belum diminum sampai catatan hari ini menandainya sudah diminum.
$mp = max(1, query_int('mp', 1));
$pendingCountStmt = mysqli_prepare(
    $conn,
    "SELECT COUNT(*) AS cnt FROM medications m
     WHERE m.user_id = ?
       AND (? = '' OR m.name LIKE ? OR m.dosage LIKE ?)
       AND NOT EXISTS (
         SELECT 1 FROM medication_logs ml
         WHERE ml.medication_id = m.id AND ml.user_id = m.user_id
           AND ml.dose_date = CURDATE() AND ml.taken = 1
       )"
);
mysqli_stmt_bind_param($pendingCountStmt, 'isss', $uid, $q, $like, $like);
mysqli_stmt_execute($pendingCountStmt);
$totalPending = (int)mysqli_fetch_assoc(mysqli_stmt_get_result($pendingCountStmt))['cnt'];
mysqli_stmt_close($pendingCountStmt);
$totalMedPages = max(1, (int)ceil($totalPending / $perPage));
if ($mp > $totalMedPages) $mp = $totalMedPages;
$medOffset = ($mp - 1) * $perPage;

$pendingStmt = mysqli_prepare(
    $conn,
    "SELECT m.* FROM medications m
     WHERE m.user_id = ?
       AND (? = '' OR m.name LIKE ? OR m.dosage LIKE ?)
       AND NOT EXISTS (
         SELECT 1 FROM medication_logs ml
         WHERE ml.medication_id = m.id AND ml.user_id = m.user_id
           AND ml.dose_date = CURDATE() AND ml.taken = 1
       )
     ORDER BY m.med_time ASC LIMIT ? OFFSET ?"
);
mysqli_stmt_bind_param($pendingStmt, 'isssii', $uid, $q, $like, $like, $perPage, $medOffset);
mysqli_stmt_execute($pendingStmt);
$pendingMeds = mysqli_fetch_all(mysqli_stmt_get_result($pendingStmt), MYSQLI_ASSOC);
mysqli_stmt_close($pendingStmt);

// Riwayat dibatasi pada tanggal yang dipilih dan memiliki paginasi tersendiri.
$hp = max(1, query_int('mhp', 1));
$historyCountStmt = mysqli_prepare(
    $conn,
    "SELECT COUNT(*) AS cnt FROM medication_history
     WHERE user_id = ?
       AND taken_at >= ? AND taken_at < DATE_ADD(?, INTERVAL 1 DAY)
       AND (? = '' OR name LIKE ? OR dosage LIKE ?)"
);
mysqli_stmt_bind_param($historyCountStmt, 'isssss', $uid, $selectedDate, $selectedDate, $q, $like, $like);
mysqli_stmt_execute($historyCountStmt);
$totalHistory = (int)mysqli_fetch_assoc(mysqli_stmt_get_result($historyCountStmt))['cnt'];
mysqli_stmt_close($historyCountStmt);
$totalHistPages = max(1, (int)ceil($totalHistory / $perPage));
if ($hp > $totalHistPages) $hp = $totalHistPages;
$histOffset = ($hp - 1) * $perPage;

$historyStmt = mysqli_prepare(
    $conn,
    "SELECT * FROM medication_history
     WHERE user_id = ?
       AND taken_at >= ? AND taken_at < DATE_ADD(?, INTERVAL 1 DAY)
       AND (? = '' OR name LIKE ? OR dosage LIKE ?)
     ORDER BY id DESC LIMIT ? OFFSET ?"
);
mysqli_stmt_bind_param($historyStmt, 'isssssii', $uid, $selectedDate, $selectedDate, $q, $like, $like, $perPage, $histOffset);
mysqli_stmt_execute($historyStmt);
$medHistory = mysqli_fetch_all(mysqli_stmt_get_result($historyStmt), MYSQLI_ASSOC);
mysqli_stmt_close($historyStmt);

$circ = 2 * M_PI * 76;
$arcLen = round(($metrics['medPct'] / 100) * $circ, 1);
$searchUrlQuery = $q !== '' ? '&q=' . rawurlencode($q) : '';
$medicationPaginationUrl = 'index.php?page=obat' . $searchUrlQuery . '&date=' . rawurlencode($selectedDate);
?>
<section class="view-section active">
  <form method="GET" action="index.php" class="date-filter">
    <input type="hidden" name="page" value="obat" />
    <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>" /><?php endif; ?>
    <label>
      <span>Tampilkan ringkasan tanggal</span>
      <input type="date" name="date" value="<?= e($selectedDate) ?>" required />
    </label>
    <button type="submit" class="btn-outline-sm">Tampilkan</button>
    <a href="index.php?page=obat<?= $searchUrlQuery ?>" class="btn-outline-sm">Hari ini</a>
  </form>
  <?php if ($dateFilterError !== ''): ?><p class="date-filter-error"><?= e($dateFilterError) ?></p><?php endif; ?>

  <div class="med-summary-row">
    <div class="metric-pill lg">
      <span class="metric-bar bg-pink"></span>
      <div><small>Jadwal Aktif Saat Ini</small><strong><?= $metrics['totalMeds'] ?> Obat &amp; Suplemen</strong></div>
    </div>
    <div class="metric-pill lg">
      <span class="metric-bar bg-cyan"></span>
      <div><small>Dosis <?= e($selectedDateLabel) ?></small><strong><?= $metrics['takenMeds'] ?> / <?= $metrics['totalMeds'] ?> Sudah Diminum</strong></div>
    </div>
    <div class="metric-pill lg">
      <span class="metric-bar bg-yellow"></span>
      <div><small>Kepatuhan <?= e($selectedDateLabel) ?></small><strong><?= $metrics['medPct'] ?>% Konsisten</strong></div>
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
          <div class="empty-state-box"><?= $q !== '' ? 'Tidak ada jadwal obat yang cocok dengan pencarian.' : 'Semua jadwal obat hari ini sudah diminum!' ?></div>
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
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete" />
                  <input type="hidden" name="id" value="<?= (int)$m['id'] ?>" />
                  <input type="hidden" name="return_date" value="<?= e($selectedDate) ?>" />
                  <button type="submit" class="btn-icon-action delete">Hapus</button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <?= render_pagination($totalPending, $mp, $perPage, $medicationPaginationUrl . '&mhp=' . $hp, 'mp', 'jadwal') ?>

      <div class="section-row-between mt-24">
        <h2 class="section-heading">Riwayat Obat Sudah Diminum</h2>
        <span class="pill-count"><?= $totalHistory ?> Tercatat</span>
      </div>

      <div class="med-history-list">
        <?php if (empty($medHistory)): ?>
          <div class="empty-state-box"><?= $q !== '' ? 'Tidak ada riwayat obat yang cocok pada tanggal ini.' : 'Tidak ada riwayat obat pada tanggal ini.' ?></div>
        <?php else: ?>
          <?php foreach ($medHistory as $item): ?>
            <div class="med-history-item">
              <div class="med-history-left">
                <span class="history-check">✓</span>
                <div>
                  <strong><?= e($item['name']) ?></strong>
                  <div class="med-history-meta"><?= e($item['dosage']) ?> • Diminum <?= date('d/m/Y H:i', strtotime($item['taken_at'])) ?> WIB</div>
                </div>
              </div>
              <div class="med-card-actions">
                <form method="POST" action="actions/obat_action.php" style="display:inline;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="restore" />
                  <input type="hidden" name="history_id" value="<?= (int)$item['id'] ?>" />
                  <input type="hidden" name="return_date" value="<?= e($selectedDate) ?>" />
                  <button type="submit" class="btn-icon-action edit" title="Kembalikan ke jadwal minum">↩ Kembalikan</button>
                </form>
                <form method="POST" action="actions/obat_action.php" style="display:inline;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete_history" />
                  <input type="hidden" name="history_id" value="<?= (int)$item['id'] ?>" />
                  <input type="hidden" name="return_date" value="<?= e($selectedDate) ?>" />
                  <button type="submit" class="btn-icon-action delete" title="Hapus dari riwayat">&times;</button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <?= render_pagination($totalHistory, $hp, $perPage, $medicationPaginationUrl . '&mp=' . $mp, 'mhp', 'riwayat') ?>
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
            <span class="donut-sub"><?= e($selectedDateLabel) ?></span>
          </div>
        </div>
        <strong class="adh-caption"><?= $metrics['takenMeds'] ?> dari <?= $metrics['totalMeds'] ?> dosis pada <?= e($selectedDateLabel) ?> telah diminum</strong>
        <p class="trend-footnote">Persentase menggunakan jumlah jadwal obat yang aktif saat ini.</p>
      </div>

      <div class="edu-card bg-pink mt-16">
        <strong>Catatan Pengelolaan Obat</strong>
        <p>Klik tombol status di sebelah jadwal obat untuk menandai dosis sebagai <em>Sudah Diminum</em>. Obat akan otomatis masuk ke riwayat dan dapat dikembalikan ke jadwal bila diperlukan.</p>
      </div>
    </div>
  </div>
</section>
