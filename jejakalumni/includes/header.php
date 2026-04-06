<?php
if (!function_exists('base_url')) {
    require_once __DIR__ . '/../config/config.default.php';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jejak Alumni</title>
    <link rel="stylesheet" href="<?php echo base_url('css/style.css'); ?>">
</head>
<body>
<header class="site-header">
    <div class="container nav-shell">
        <a href="<?php echo base_url('index.php'); ?>" class="brand-mark">
            <img
                src="<?php echo base_url('assets/logo-smkn1katapang.png'); ?>"
                alt="Logo SMKN 1 Katapang"
                class="brand-logo"
                onerror="this.classList.add('is-hidden');this.style.display='none';"
            >
            <span class="brand-fallback">S1</span>
            <div class="brand-text">
                <span class="brand-script">Jejak</span>
                <span class="brand-main">Alumni</span>
            </div>
        </a>

        <button class="nav-toggle" id="navToggle" aria-label="Toggle navigation" aria-expanded="false">
            <span></span>
            <span></span>
            <span></span>
        </button>

        <nav class="nav-panel" id="navPanel">
            <a href="<?php echo base_url('index.php'); ?>" class="nav-link">Beranda</a>
            <a href="<?php echo base_url('direktori-alumni.php'); ?>" class="nav-link">Direktori Alumni</a>
            <a href="<?php echo base_url('kutipan-alumni.php'); ?>" class="nav-link">Kutipan Alumni</a>

            <?php if (isset($_SESSION['user_id']) && isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'guru'): ?>
                <a href="<?php echo base_url('guru/data_alumni.php'); ?>" class="nav-link">Panel Admin</a>
            <?php endif; ?>

            <?php if (isset($_SESSION['user_id']) && isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'alumni'): ?>
                <a href="<?php echo base_url('alumni/riwayat.php'); ?>" class="nav-link">Riwayat</a>
            <?php endif; ?>

            <a href="<?php echo base_url('tentang.php'); ?>" class="nav-link">Tentang Kami</a>

            <div class="nav-cta">
                <?php if (isset($_SESSION['user_id']) && isset($_SESSION['user_type'])): ?>
                    <span class="nav-user"><?php echo htmlspecialchars($_SESSION['identity'] ?? ''); ?></span>
                    <a href="<?php echo base_url('auth/logout.php'); ?>" class="btn btn-nav-outline">Logout</a>
                <?php else: ?>
                    <a href="<?php echo base_url('auth/login.php'); ?>" class="btn btn-nav-accent">Login</a>
                <?php endif; ?>
            </div>
        </nav>
    </div>
</header>

<main>
