<?php
require_once __DIR__ . '/../../includes/admin_check.php';

// Gabungkan nama untuk tampilan tanpa menghilangkan log jika akun terkait sudah dihapus.
$auditResult = mysqli_query(
    $conn,
    'SELECT l.action_type, l.details, l.created_at,
            admin_profile.full_name AS admin_name,
            target_profile.full_name AS target_name,
            l.admin_user_id
     FROM admin_audit_logs l
     LEFT JOIN user_profiles admin_profile ON admin_profile.user_id = l.admin_user_id
     LEFT JOIN user_profiles target_profile ON target_profile.user_id = l.target_user_id
     ORDER BY l.id DESC
     LIMIT 100'
);
$auditRows = mysqli_fetch_all($auditResult, MYSQLI_ASSOC);
// Ubah kode aksi menjadi label yang mudah dibaca; kode yang belum dikenal tetap ditampilkan.
$actionLabels = [
    'user_created' => 'Akun user ditambahkan',
    'user_deleted' => 'Akun user dihapus permanen',
    'user_role_changed' => 'Perubahan role',
    'user_status_changed' => 'Perubahan status akun',
    'bootstrap_admin' => 'Setup admin awal',
];
?>
<section class="admin-page">
  <section class="admin-panel">
    <div class="admin-panel-heading">
      <div>
        <h2>Aktivitas administrator</h2>
        <p>Menampilkan maksimal 100 perubahan terakhir. Data kesehatan tidak dicatat.</p>
      </div>
    </div>
    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Waktu</th>
            <th>Administrator</th>
            <th>Aksi</th>
            <th>User terkait</th>
            <th>Detail</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($auditRows)): ?>
            <tr><td colspan="5" class="admin-empty">Belum ada aktivitas admin.</td></tr>
          <?php else: ?>
            <?php foreach ($auditRows as $auditRow): ?>
              <tr>
                <td><?= e(date('d/m/Y H:i', strtotime($auditRow['created_at']))) ?></td>
                <td><?= $auditRow['admin_user_id'] === null ? 'Bootstrap sistem' : e($auditRow['admin_name'] ?? 'Akun tidak tersedia') ?></td>
                <td><span class="admin-role-badge"><?= e($actionLabels[$auditRow['action_type']] ?? $auditRow['action_type']) ?></span></td>
                <td><?= e($auditRow['target_name'] ?? 'Akun tidak tersedia') ?></td>
                <td><?= e($auditRow['details']) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
</section>
