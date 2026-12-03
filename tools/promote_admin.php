<?php
// Skrip ini hanya boleh dijalankan melalui CLI agar hak admin tidak dapat diberikan lewat web.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/koneksi.php';

$email = $argv[1] ?? '';
if (!is_string($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Usage: php tools/promote_admin.php <existing-email>\n");
    exit(2);
}

$userStmt = mysqli_prepare(
    $conn,
    'SELECT id, role, account_status FROM users WHERE email = ? LIMIT 1'
);
mysqli_stmt_bind_param($userStmt, 's', $email);
mysqli_stmt_execute($userStmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($userStmt));
mysqli_stmt_close($userStmt);

if (!$user) {
    fwrite(STDERR, "No user found with that email. Register the account first.\n");
    exit(1);
}

if ($user['account_status'] !== 'active') {
    fwrite(STDERR, "The selected account must be active before it can become an admin.\n");
    exit(1);
}

if ($user['role'] === 'admin') {
    fwrite(STDOUT, "The account is already an admin.\n");
    exit(0);
}

mysqli_begin_transaction($conn);
// Periksa admin aktif di dalam transaksi sebelum memberikan role admin pertama.
$admins = mysqli_query(
    $conn,
    "SELECT id FROM users WHERE role = 'admin' AND account_status = 'active' FOR UPDATE"
);
if (mysqli_num_rows($admins) > 0) {
    mysqli_rollback($conn);
    fwrite(STDERR, "An active admin already exists. Use the admin panel to grant another role.\n");
    exit(1);
}

$promoteStmt = mysqli_prepare($conn, "UPDATE users SET role = 'admin' WHERE id = ?");
mysqli_stmt_bind_param($promoteStmt, 'i', $user['id']);
mysqli_stmt_execute($promoteStmt);
mysqli_stmt_close($promoteStmt);

$auditStmt = mysqli_prepare(
    $conn,
    "INSERT INTO admin_audit_logs (admin_user_id, target_user_id, action_type, details)
     VALUES (NULL, ?, 'bootstrap_admin', 'Initial admin promoted via CLI')"
);
mysqli_stmt_bind_param($auditStmt, 'i', $user['id']);
mysqli_stmt_execute($auditStmt);
mysqli_stmt_close($auditStmt);

mysqli_commit($conn);
fwrite(STDOUT, "Admin role granted successfully.\n");
