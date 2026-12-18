<?php
require_once __DIR__ . '/../config/koneksi.php';

if (isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}

$error = isset($_GET['account']) && $_GET['account'] === 'inactive'
    ? 'Akun ini tidak aktif. Hubungi administrator.'
    : '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_token();
    $email = trim(post_string('email'));
    $password = post_string('password');

    if ($email === '' || strlen($email) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Email valid dan password wajib diisi.';
    } else {
        $stmt = mysqli_prepare(
            $conn,
            'SELECT u.id, p.full_name, u.password_hash, u.role, u.account_status
             FROM users u
             INNER JOIN user_profiles p ON p.user_id = u.id
             WHERE u.email = ?
             LIMIT 1'
        );
        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($res);
        mysqli_stmt_close($stmt);

        $passwordIsValid = $user && password_verify($password, $user['password_hash']);
        if ($passwordIsValid && $user['account_status'] === 'active') {
            // Catat waktu login berhasil sebelum membuat sesi autentikasi baru.
            $loginStmt = mysqli_prepare(
                $conn,
                'UPDATE users SET last_login_at = NOW(), last_activity_at = NOW() WHERE id = ?'
            );
            mysqli_stmt_bind_param($loginStmt, 'i', $user['id']);
            mysqli_stmt_execute($loginStmt);
            mysqli_stmt_close($loginStmt);

            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$user['id'];
            $nameParts = preg_split('/\s+/', trim($user['full_name']));
            set_flash('Selamat datang kembali, ' . ($nameParts[0] ?? '') . '!');
            // Admin diarahkan ke panel admin, sedangkan user biasa ke dashboard kesehatan.
            header($user['role'] === 'admin'
                ? 'Location: ../admin/index.php'
                : 'Location: ../index.php');
            exit;
        } elseif ($passwordIsValid) {
            $error = 'Akun ini tidak aktif. Hubungi administrator.';
        } else {
            $error = 'Email atau password salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Masuk — ASTRAVA</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="../assets/css/styles.css" />
</head>
<body>
  <div class="auth-backdrop">
    <div class="auth-card">
      <div class="auth-brand">
        <img src="../assets/images/health-care-logo.png" class="brand-mark" alt="" />
        <strong>ASTRAVA</strong>
      </div>
      <h1>Masuk ke Akun Anda</h1>
      <p class="auth-sub">Kelola profil kesehatan, kebiasaan sehat, BMI, dan jadwal obat dalam satu tempat.</p>

      <?php if ($error): ?>
        <div class="alert-box error"><?= e($error) ?></div>
      <?php endif; ?>

      <form method="POST" class="modal-form">
        <?= csrf_field() ?>
        <label>
          <span>Email</span>
          <input type="email" name="email" placeholder="nadia@astrava.id" value="<?= e(post_string('email', 'nadia@astrava.id')) ?>" required />
        </label>
        <label>
          <span>Password</span>
          <input type="password" name="password" placeholder="Masukkan password" required />
        </label>
        <button type="submit" class="btn-dark full">Masuk</button>
      </form>

      <div class="auth-demo-hint">
        Akun demo: <strong>nadia@astrava.id</strong> • Password: <strong>password</strong>
      </div>
      <p class="auth-footer">Belum punya akun? <a href="register.php">Daftar sekarang</a></p>
    </div>
  </div>
</body>
</html>
