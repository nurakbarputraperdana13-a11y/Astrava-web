<?php
require_once __DIR__ . '/../config/koneksi.php';

if (isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_token();
    $fullName = trim(post_string('full_name'));
    $email = trim(post_string('email'));
    $password = post_string('password');
    $age = filter_var(post_string('age', '25'), FILTER_VALIDATE_INT);
    $blood = post_string('blood_type', 'O+');

    if ($fullName === '' || strlen($fullName) > 120 || $email === '' || strlen($email) > 120
        || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6
        || $age === false || $age < 10 || $age > 120
        || !in_array($blood, ['O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-'], true)) {
        $error = 'Nama lengkap, email, dan password minimal 6 karakter wajib diisi.';
    } else {
        $check = mysqli_prepare($conn, 'SELECT id FROM users WHERE email = ? LIMIT 1');
        mysqli_stmt_bind_param($check, 's', $email);
        mysqli_stmt_execute($check);
        $exists = mysqli_stmt_get_result($check);
        $hasRow = mysqli_fetch_assoc($exists);
        mysqli_stmt_close($check);

        if ($hasRow) {
            $error = 'Email sudah terdaftar. Silakan gunakan email lain.';
        } else {
            // Buat akun, profil dasar, dan profil kesehatan dalam satu transaksi.
            $hash = password_hash($password, PASSWORD_BCRYPT);
            mysqli_begin_transaction($conn);
            try {
                $stmt = mysqli_prepare(
                    $conn,
                    'INSERT INTO users (email, password_hash, role, account_status)
                     VALUES (?, ?, \'user\', \'active\')'
                );
                mysqli_stmt_bind_param($stmt, 'ss', $email, $hash);
                mysqli_stmt_execute($stmt);
                $newId = mysqli_insert_id($conn);
                mysqli_stmt_close($stmt);

                $profileStmt = mysqli_prepare(
                    $conn,
                    'INSERT INTO user_profiles (user_id, full_name, age) VALUES (?, ?, ?)'
                );
                mysqli_stmt_bind_param($profileStmt, 'isi', $newId, $fullName, $age);
                mysqli_stmt_execute($profileStmt);
                mysqli_stmt_close($profileStmt);

                $healthStmt = mysqli_prepare(
                    $conn,
                    'INSERT INTO health_profiles (user_id, blood_type) VALUES (?, ?)'
                );
                mysqli_stmt_bind_param($healthStmt, 'is', $newId, $blood);
                mysqli_stmt_execute($healthStmt);
                mysqli_stmt_close($healthStmt);
                mysqli_commit($conn);
            } catch (mysqli_sql_exception $exception) {
                mysqli_rollback($conn);
                if ((int)$exception->getCode() === 1062) {
                    $error = 'Email sudah terdaftar. Silakan gunakan email lain.';
                } else {
                    throw $exception;
                }
            }

            if ($error === '') {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int)$newId;
                set_flash('Akun berhasil dibuat! Selamat datang di ASTRAVA.');
                header('Location: ../index.php');
                exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Daftar — ASTRAVA</title>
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
      <h1>Buat Akun ASTRAVA</h1>
      <p class="auth-sub">Mulai pantau indikator kesehatan, kebiasaan harian, dan jadwal obat Anda.</p>

      <?php if ($error): ?>
        <div class="alert-box error"><?= e($error) ?></div>
      <?php endif; ?>

      <form method="POST" class="modal-form">
        <?= csrf_field() ?>
        <label>
          <span>Nama Lengkap</span>
          <input type="text" name="full_name" placeholder="Nadia Rahma" value="<?= e(post_string('full_name')) ?>" required />
        </label>
        <label>
          <span>Email</span>
          <input type="email" name="email" placeholder="nama@email.com" value="<?= e(post_string('email')) ?>" required />
        </label>
        <div class="modal-row-2">
          <label>
            <span>Usia</span>
            <input type="number" name="age" min="10" max="120" value="<?= e(post_string('age', '25')) ?>" required />
          </label>
          <label>
            <span>Golongan Darah</span>
            <select name="blood_type">
              <?php foreach (['O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-'] as $b): ?>
                <option value="<?= $b ?>" <?= (post_string('blood_type', 'O+') === $b) ? 'selected' : '' ?>><?= $b ?></option>
              <?php endforeach; ?>
            </select>
          </label>
        </div>
        <label>
          <span>Password (min. 6 karakter)</span>
          <input type="password" name="password" placeholder="Minimal 6 karakter" required />
        </label>
        <button type="submit" class="btn-dark full">Daftar &amp; Masuk</button>
      </form>

      <p class="auth-footer">Sudah punya akun? <a href="login.php">Masuk di sini</a></p>
    </div>
  </div>
</body>
</html>
