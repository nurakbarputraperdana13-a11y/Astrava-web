<?php
require_once __DIR__ . '/../config/koneksi.php';

if (isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $age = max(10, (int)($_POST['age'] ?? 25));
    $blood = trim($_POST['blood_type'] ?? 'O+');

    if ($fullName === '' || $email === '' || strlen($password) < 6) {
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
            $firstName = explode(' ', $fullName)[0];
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = mysqli_prepare(
                $conn,
                'INSERT INTO users (name, full_name, email, password_hash, age, blood_type) VALUES (?, ?, ?, ?, ?, ?)'
            );
            mysqli_stmt_bind_param($stmt, 'ssssis', $firstName, $fullName, $email, $hash, $age, $blood);
            mysqli_stmt_execute($stmt);
            $newId = mysqli_insert_id($conn);
            mysqli_stmt_close($stmt);

            $_SESSION['user_id'] = (int)$newId;
            set_flash('Akun berhasil dibuat! Selamat datang di ASTRAVA.');
            header('Location: ../index.php');
            exit;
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
        <span class="logo-circle"></span>
        <span class="logo-circle overlap"></span>
        <strong>ASTRAVA</strong>
      </div>
      <h1>Buat Akun ASTRAVA</h1>
      <p class="auth-sub">Mulai pantau indikator kesehatan, kebiasaan harian, dan jadwal obat Anda.</p>

      <?php if ($error): ?>
        <div class="alert-box error"><?= e($error) ?></div>
      <?php endif; ?>

      <form method="POST" class="modal-form">
        <label>
          <span>Nama Lengkap</span>
          <input type="text" name="full_name" placeholder="Nadia Rahma" value="<?= e($_POST['full_name'] ?? '') ?>" required />
        </label>
        <label>
          <span>Email</span>
          <input type="email" name="email" placeholder="nama@email.com" value="<?= e($_POST['email'] ?? '') ?>" required />
        </label>
        <div class="modal-row-2">
          <label>
            <span>Usia</span>
            <input type="number" name="age" min="10" max="120" value="<?= e($_POST['age'] ?? '25') ?>" required />
          </label>
          <label>
            <span>Golongan Darah</span>
            <select name="blood_type">
              <?php foreach (['O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-'] as $b): ?>
                <option value="<?= $b ?>" <?= (($_POST['blood_type'] ?? 'O+') === $b) ? 'selected' : '' ?>><?= $b ?></option>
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
