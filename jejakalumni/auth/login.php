<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

$error = '';
$success = ja_get_flash('success', '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim($_POST['identifier'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = ($_POST['role'] ?? 'alumni') === 'guru' ? 'guru' : 'alumni';

    if ($identifier === '' || $password === '') {
        $error = 'Identitas dan password wajib diisi.';
    } else {
        if ($role === 'guru') {
            $identityColumn = ja_identity_column($conn, 'guru');
            $query = "SELECT id, {$identityColumn} AS identity_code, password FROM guru WHERE {$identityColumn} = ? LIMIT 1";
        } else {
            $identityColumn = ja_identity_column($conn, 'alumni');
            $query = "SELECT id, {$identityColumn} AS identity_code, password FROM alumni WHERE {$identityColumn} = ? LIMIT 1";
        }

        $stmt = mysqli_prepare($conn, $query);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 's', $identifier);
            mysqli_stmt_execute($stmt);
            $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            if ($user) {
                if ((string) $password === (string) $user['password']) {
                    $_SESSION['user_id'] = (int) $user['id'];
                    $_SESSION['user_type'] = $role;
                    $_SESSION['identity'] = $user['identity_code'];
                    header('Location: ' . base_url('index.php'));
                    exit();
                }
                $error = 'Password salah.';
            } else {
                $error = 'Identitas tidak ditemukan.';
            }
            mysqli_stmt_close($stmt);
        } else {
            $error = 'Proses login gagal dijalankan.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Jejak Alumni</title>
    <link rel="stylesheet" href="<?php echo base_url('css/style.css'); ?>">
</head>
<body>
<section class="auth-screen">
    <div class="auth-shell">
        <div class="auth-panel auth-copy glass-highlight">
            <span class="eyebrow">JEJAK ALUMNI</span>
            <h1>Masuk ke Sistem</h1>
            <p>Login sebagai alumni atau guru untuk mengelola profil, riwayat, dan data tracer study.</p>
            <div class="auth-note-list">
                <div class="auth-note-item">1. Alumni baru registrasi dulu.</div>
                <div class="auth-note-item">2. Lengkapi profil setelah masuk.</div>
                <div class="auth-note-item">3. Isi riwayat lewat tombol + di kanan bawah.</div>
                <div class="auth-note-item">4. Tulis kutipan alumni setelah profil selesai.</div>
            </div>
        </div>

        <div class="auth-panel glass-highlight">
            <div class="login-screen-head">
                <span class="eyebrow">AKSES AKUN</span>
                <h2>Login</h2>
                <p>Portal alumni dan guru SMKN 1 Katapang.</p>
            </div>

            <div class="role-toggle" id="roleToggle">
                <button type="button" class="role-btn active" data-role="alumni">Alumni</button>
                <button type="button" class="role-btn" data-role="guru">Guru</button>
            </div>

            <?php if ($success !== ''): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            <?php if ($error !== ''): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST" class="login-form" autocomplete="off">
                <input type="hidden" name="role" id="roleInput" value="alumni">

                <div class="form-group">
                    <label for="identifier" id="identifierLabel">NIS Alumni</label>
                    <input type="text" id="identifier" name="identifier" placeholder="Masukkan NIS alumni" required>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="Masukkan password" required>
                </div>

                <div class="auth-action-row">
                    <button type="submit" class="btn btn-primary">Masuk</button>
                    <a href="<?php echo base_url('auth/register.php'); ?>" class="btn btn-secondary">Registrasi</a>
                    <a href="<?php echo base_url('index.php'); ?>" class="btn btn-secondary">Kembali</a>
                </div>
            </form>
        </div>
    </div>
</section>
<script>
document.addEventListener('DOMContentLoaded', function () {
  const roleButtons = document.querySelectorAll('.role-btn');
  const roleInput = document.getElementById('roleInput');
  const identifierLabel = document.getElementById('identifierLabel');
  const identifierInput = document.getElementById('identifier');
  roleButtons.forEach(function (button) {
    button.addEventListener('click', function () {
      roleButtons.forEach(function (item) { item.classList.remove('active'); });
      this.classList.add('active');
      const role = this.getAttribute('data-role') || 'alumni';
      roleInput.value = role;
      if (role === 'guru') {
        identifierLabel.textContent = 'ID Guru';
        identifierInput.placeholder = 'Masukkan ID guru';
      } else {
        identifierLabel.textContent = 'NIS Alumni';
        identifierInput.placeholder = 'Masukkan NIS alumni';
      }
    });
  });
});
</script>
</body>
</html>
