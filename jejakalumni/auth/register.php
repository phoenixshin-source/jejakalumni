<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identity = trim($_POST['identity'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirm = trim($_POST['confirm_password'] ?? '');

    if ($identity === '' || $password === '') {
        $error = 'NIS dan password wajib diisi.';
    } elseif ($password !== $confirm) {
        $error = 'Konfirmasi password tidak cocok.';
    } else {
        $identityColumn = ja_identity_column($conn, 'alumni');
        $check = mysqli_prepare($conn, "SELECT id FROM alumni WHERE {$identityColumn} = ? LIMIT 1");
        mysqli_stmt_bind_param($check, 's', $identity);
        mysqli_stmt_execute($check);
        $exists = mysqli_fetch_assoc(mysqli_stmt_get_result($check));

        if ($exists) {
            $error = 'NIS sudah terdaftar. Silakan login.';
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO alumni ({$identityColumn}, password) VALUES (?, ?)");
            mysqli_stmt_bind_param($stmt, 'ss', $identity, $password);
            if ($stmt && mysqli_stmt_execute($stmt)) {
                ja_set_flash('success', 'Registrasi berhasil. Silakan login lalu lengkapi profil.');
                header('Location: ' . base_url('auth/login.php'));
                exit();
            }
            $error = 'Registrasi gagal. Coba lagi.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi | Jejak Alumni</title>
    <link rel="stylesheet" href="<?php echo base_url('css/style.css'); ?>">
</head>
<body>
<section class="auth-screen">
    <div class="auth-shell auth-shell-register">
        <div class="auth-panel auth-copy glass-highlight">
            <span class="eyebrow">READ ME FIRST</span>
            <h1>Registrasi Alumni</h1>
            <p>Urutan pakai web ini sederhana: registrasi, login, lengkapi profil, isi riwayat, lalu tulis kutipan alumni.</p>
            <div class="auth-note-list">
                <div class="auth-note-item">Gunakan NIS yang benar.</div>
                <div class="auth-note-item">Setelah login, buka menu Profil untuk lengkapi data.</div>
                <div class="auth-note-item">Buka menu Riwayat dan klik tombol + di pojok kanan bawah.</div>
                <div class="auth-note-item">Setelah itu baru isi halaman Tulis Kutipan.</div>
            </div>
        </div>

        <div class="auth-panel glass-highlight">
            <div class="login-screen-head">
                <span class="eyebrow">AKUN BARU</span>
                <h2>Buat Akun Alumni</h2>
            </div>
            <?php if ($error !== ''): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <form method="POST" class="login-form" autocomplete="off">
                <div class="form-group">
                    <label for="identity">NIS Alumni</label>
                    <input type="text" id="identity" name="identity" placeholder="Masukkan NIS" required>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="Buat password" required>
                </div>
                <div class="form-group">
                    <label for="confirm_password">Konfirmasi Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" placeholder="Ulangi password" required>
                </div>
                <div class="auth-action-row">
                    <button type="submit" class="btn btn-primary">Registrasi</button>
                    <a href="<?php echo base_url('auth/login.php'); ?>" class="btn btn-secondary">Login</a>
                    <a href="<?php echo base_url('index.php'); ?>" class="btn btn-secondary">Kembali</a>
                </div>
            </form>
        </div>
    </div>
</section>
</body>
</html>
