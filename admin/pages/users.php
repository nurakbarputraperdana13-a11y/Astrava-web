<?php
require_once __DIR__ . '/../../includes/admin_check.php';

// Batasi filter ke nilai yang dikenal sebelum digunakan dalam query akun.
$search = isset($_GET['q']) && is_string($_GET['q']) ? substr(trim($_GET['q']), 0, 120) : '';
$statusFilter = isset($_GET['status']) && is_string($_GET['status']) ? $_GET['status'] : 'all';
$allowedStatuses = ['active', 'suspended', 'deleted'];
if ($statusFilter !== 'all' && !in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = 'all';
}

// Pilih ORDER BY dari daftar yang diizinkan agar kolom dan arah urut tidak berasal langsung dari URL.
$sortBy = isset($_GET['sort']) && is_string($_GET['sort']) ? $_GET['sort'] : 'created_desc';
$sortOptions = [
    'created_desc' => 'created_at DESC, id DESC',
    'created_asc' => 'created_at ASC, id ASC',
    'name_asc' => 'full_name ASC, id DESC',
    'last_login_desc' => 'last_login_at DESC, id DESC',
    'last_activity_desc' => 'last_activity_at DESC, id DESC',
];
if (!isset($sortOptions[$sortBy])) {
    $sortBy = 'created_desc';
}

$perPage = 25;
$currentPage = max(1, query_int('p', 1));
$like = '%' . $search . '%';
$countStmt = mysqli_prepare(
    $conn,
    "SELECT COUNT(*) AS total
     FROM users
     WHERE (? = '' OR full_name LIKE ? OR email LIKE ?)
       AND (? = 'all' OR account_status = ?)"
);
mysqli_stmt_bind_param($countStmt, 'sssss', $search, $like, $like, $statusFilter, $statusFilter);
mysqli_stmt_execute($countStmt);
$totalUsers = (int)mysqli_fetch_assoc(mysqli_stmt_get_result($countStmt))['total'];
mysqli_stmt_close($countStmt);

$totalPages = max(1, (int)ceil($totalUsers / $perPage));
$currentPage = min($currentPage, $totalPages);
$offset = ($currentPage - 1) * $perPage;
$usersStmt = mysqli_prepare(
    $conn,
    "SELECT id, full_name, email, role, account_status, created_at, last_login_at, last_activity_at
     FROM users
     WHERE (? = '' OR full_name LIKE ? OR email LIKE ?)
       AND (? = 'all' OR account_status = ?)
     ORDER BY {$sortOptions[$sortBy]}
     LIMIT ? OFFSET ?"
);
mysqli_stmt_bind_param(
    $usersStmt,
    'sssssii',
    $search,
    $like,
    $like,
    $statusFilter,
    $statusFilter,
    $perPage,
    $offset
);
mysqli_stmt_execute($usersStmt);
$users = mysqli_fetch_all(mysqli_stmt_get_result($usersStmt), MYSQLI_ASSOC);
mysqli_stmt_close($usersStmt);

$statusLabels = [
    'active' => 'Aktif',
    'suspended' => 'Ditangguhkan',
    'deleted' => 'Dihapus sementara',
];
$paginationUrl = 'index.php?page=users&q=' . rawurlencode($search)
    . '&status=' . rawurlencode($statusFilter)
    . '&sort=' . rawurlencode($sortBy);
?>
<section class="admin-page">
  <section class="admin-panel">
    <div class="admin-panel-heading">
      <div>
        <h2>Daftar akun</h2>
        <p>Data kesehatan individual tidak ditampilkan di panel ini.</p>
      </div>
      <span class="admin-count"><?= $totalUsers ?> akun</span>
    </div>
    <form method="GET" action="index.php" class="admin-filter-form">
      <input type="hidden" name="page" value="users" />
      <label class="admin-search">
        <span class="visually-hidden">Cari nama atau email</span>
        <input type="search" name="q" value="<?= e($search) ?>" placeholder="Cari nama atau email..." />
      </label>
      <label>
        <span class="visually-hidden">Filter status akun</span>
        <select name="status">
          <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>Semua status</option>
          <?php foreach ($statusLabels as $statusValue => $statusLabel): ?>
            <option value="<?= e($statusValue) ?>" <?= $statusFilter === $statusValue ? 'selected' : '' ?>><?= e($statusLabel) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>
        <span>Urutkan berdasarkan</span>
        <select name="sort">
          <option value="created_desc" <?= $sortBy === 'created_desc' ? 'selected' : '' ?>>Akun terbaru</option>
          <option value="created_asc" <?= $sortBy === 'created_asc' ? 'selected' : '' ?>>Akun terlama</option>
          <option value="name_asc" <?= $sortBy === 'name_asc' ? 'selected' : '' ?>>Nama A-Z</option>
          <option value="last_login_desc" <?= $sortBy === 'last_login_desc' ? 'selected' : '' ?>>Login terbaru</option>
          <option value="last_activity_desc" <?= $sortBy === 'last_activity_desc' ? 'selected' : '' ?>>Aktivitas terbaru</option>
        </select>
      </label>
      <button class="admin-button admin-button-primary" type="submit">Terapkan</button>
    </form>

    <div class="admin-table-wrap">
      <table class="admin-table admin-users-table">
        <thead>
          <tr>
            <th>User</th>
            <th>Role</th>
            <th>Status</th>
            <th>Terdaftar</th>
            <th>Login terakhir</th>
            <th>Aktivitas terakhir</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($users)): ?>
            <tr><td colspan="7" class="admin-empty">Tidak ada user yang cocok.</td></tr>
          <?php else: ?>
            <?php foreach ($users as $user): ?>
              <tr>
                <td>
                  <strong><?= e($user['full_name']) ?></strong>
                  <small><?= e($user['email']) ?></small>
                </td>
                <td><span class="admin-role-badge"><?= $user['role'] === 'admin' ? 'Admin' : 'User' ?></span></td>
                <td><span class="admin-status-badge <?= e($user['account_status']) ?>"><?= e($statusLabels[$user['account_status']] ?? 'Tidak diketahui') ?></span></td>
                <td><?= e(date('d/m/Y', strtotime($user['created_at']))) ?></td>
                <td><?= $user['last_login_at'] ? e(date('d/m/Y H:i', strtotime($user['last_login_at']))) : 'Belum pernah' ?></td>
                <td><?= $user['last_activity_at'] ? e(date('d/m/Y H:i', strtotime($user['last_activity_at']))) : 'Belum tercatat' ?></td>
                <td>
                  <?php if ((int)$user['id'] === (int)$currentUser['id']): ?>
                    <span class="admin-self-note">Akun yang sedang digunakan</span>
                  <?php else: ?>
                    <div class="admin-user-actions">
                      <form method="POST" action="actions/user_action.php" class="admin-inline-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="update_role" />
                        <input type="hidden" name="user_id" value="<?= (int)$user['id'] ?>" />
                        <label>
                          <span class="visually-hidden">Role untuk <?= e($user['full_name']) ?></span>
                          <select name="role">
                            <option value="user" <?= $user['role'] === 'user' ? 'selected' : '' ?>>User</option>
                            <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                          </select>
                        </label>
                        <button class="admin-button admin-button-small" type="submit">Ubah role</button>
                      </form>
                      <form method="POST" action="actions/user_action.php" class="admin-inline-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="update_status" />
                        <input type="hidden" name="user_id" value="<?= (int)$user['id'] ?>" />
                        <label>
                          <span class="visually-hidden">Status untuk <?= e($user['full_name']) ?></span>
                          <select name="status">
                            <?php foreach ($statusLabels as $statusValue => $statusLabel): ?>
                              <option value="<?= e($statusValue) ?>" <?= $user['account_status'] === $statusValue ? 'selected' : '' ?>><?= e($statusLabel) ?></option>
                            <?php endforeach; ?>
                          </select>
                        </label>
                        <input type="text" name="reason" maxlength="160" placeholder="Alasan (tanpa data kesehatan)" aria-label="Alasan perubahan status" />
                        <button class="admin-button admin-button-small admin-button-status" type="submit">Ubah status</button>
                      </form>
                    </div>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
    <?= render_pagination($totalUsers, $currentPage, $perPage, $paginationUrl, 'p', 'akun') ?>
  </section>
</section>
