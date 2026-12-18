<?php
require_once __DIR__ . '/../../includes/admin_check.php';

// Ringkasan hanya memakai metadata akun; catatan kesehatan tidak ditampilkan kepada admin.
$statsResult = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total_users,
            COALESCE(SUM(account_status = 'active'), 0) AS active_users,
            COALESCE(SUM(account_status = 'suspended'), 0) AS suspended_users,
            COALESCE(SUM(account_status = 'deleted'), 0) AS deleted_users,
            COALESCE(SUM(created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)), 0) AS new_users
     FROM users"
);
$stats = mysqli_fetch_assoc($statsResult);

$recentUsersResult = mysqli_query(
    $conn,
    'SELECT p.full_name, u.email, u.role, u.account_status, u.created_at, u.last_login_at
     FROM users u
     INNER JOIN user_profiles p ON p.user_id = u.id
     ORDER BY u.created_at DESC, u.id DESC
     LIMIT 8'
);
$recentUsers = mysqli_fetch_all($recentUsersResult, MYSQLI_ASSOC);
$statusLabels = [
    'active' => 'Aktif',
    'suspended' => 'Ditangguhkan',
    'deleted' => 'Dihapus sementara',
];
?>
<section class="admin-page">
  <div class="admin-stat-grid">
    <article class="admin-stat-card admin-stat-blue">
      <span>Total akun</span>
      <strong><?= (int)$stats['total_users'] ?></strong>
      <small>Semua akun terdaftar</small>
    </article>
    <article class="admin-stat-card admin-stat-green">
      <span>Akun aktif</span>
      <strong><?= (int)$stats['active_users'] ?></strong>
      <small>Dapat masuk ke aplikasi</small>
    </article>
    <article class="admin-stat-card admin-stat-amber">
      <span>Ditangguhkan</span>
      <strong><?= (int)$stats['suspended_users'] ?></strong>
      <small>Akses sementara dihentikan</small>
    </article>
    <article class="admin-stat-card admin-stat-red">
      <span>Dihapus sementara</span>
      <strong><?= (int)$stats['deleted_users'] ?></strong>
      <small>Data tetap dipertahankan</small>
    </article>
    <article class="admin-stat-card admin-stat-purple">
      <span>Pendaftaran baru</span>
      <strong><?= (int)$stats['new_users'] ?></strong>
      <small>Dalam 7 hari terakhir</small>
    </article>
  </div>

  <section class="admin-panel">
    <div class="admin-panel-heading">
      <div>
        <h2>Backup database</h2>
        <p>Buat salinan database yang sedang digunakan dan simpan di folder config/backup.</p>
      </div>
      <form method="POST" action="actions/backup_action.php" class="admin-backup-form">
        <?= csrf_field() ?>
        <button class="admin-button admin-button-primary" type="submit">Backup sekarang</button>
      </form>
    </div>
  </section>

  <section class="admin-panel">
    <div class="admin-panel-heading">
      <div>
        <h2>User terbaru</h2>
        <p>Ringkasan ini hanya menampilkan metadata akun.</p>
      </div>
      <a class="admin-button admin-button-primary" href="index.php?page=users">Kelola user</a>
    </div>
    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Nama / Email</th>
            <th>Role</th>
            <th>Status</th>
            <th>Terdaftar</th>
            <th>Login terakhir</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($recentUsers)): ?>
            <tr><td colspan="5" class="admin-empty">Belum ada akun.</td></tr>
          <?php else: ?>
            <?php foreach ($recentUsers as $recentUser): ?>
              <tr>
                <td>
                  <strong><?= e($recentUser['full_name']) ?></strong>
                  <small><?= e($recentUser['email']) ?></small>
                </td>
                <td><span class="admin-role-badge"><?= $recentUser['role'] === 'admin' ? 'Admin' : 'User' ?></span></td>
                <td><span class="admin-status-badge <?= e($recentUser['account_status']) ?>"><?= e($statusLabels[$recentUser['account_status']] ?? 'Tidak diketahui') ?></span></td>
                <td><?= e(date('d/m/Y', strtotime($recentUser['created_at']))) ?></td>
                <td><?= $recentUser['last_login_at'] ? e(date('d/m/Y H:i', strtotime($recentUser['last_login_at']))) : 'Belum pernah' ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
</section>
