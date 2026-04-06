<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

requireAlumni();
$alumniId = (int) ($_SESSION['user_id'] ?? 0);
$success = '';
$error = '';

if (!ja_table_exists($conn, 'alumni_quotes')) {
    $error = 'Tabel alumni_quotes belum tersedia. Jalankan patch SQL terlebih dahulu.';
}

$profile = null;
$profileStmt = mysqli_prepare($conn, "SELECT nama, jurusan_sma FROM data_pribadi WHERE alumni_id = ? LIMIT 1");
if ($profileStmt) {
    mysqli_stmt_bind_param($profileStmt, 'i', $alumniId);
    mysqli_stmt_execute($profileStmt);
    $profile = mysqli_stmt_get_result($profileStmt)->fetch_assoc();
}

$currentQuote = null;
if (ja_table_exists($conn, 'alumni_quotes')) {
    $currentStmt = mysqli_prepare($conn, "SELECT * FROM alumni_quotes WHERE alumni_id = ? LIMIT 1");
    mysqli_stmt_bind_param($currentStmt, 'i', $alumniId);
    mysqli_stmt_execute($currentStmt);
    $currentQuote = mysqli_stmt_get_result($currentStmt)->fetch_assoc();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ja_table_exists($conn, 'alumni_quotes')) {
    $institusi = trim($_POST['institusi_label'] ?? '');
    $kategori = trim($_POST['kategori'] ?? '');
    $quoteText = trim($_POST['quote_text'] ?? '');
    if ($quoteText === '' || mb_strlen($quoteText) < 8) {
        $error = 'Kutipan alumni harus diisi minimal 8 karakter.';
    } else {
        if ($currentQuote) {
            $stmt = mysqli_prepare($conn, "UPDATE alumni_quotes SET institusi_label = ?, kategori = ?, quote_text = ?, approval_status = 'approved' WHERE alumni_id = ?");
            mysqli_stmt_bind_param($stmt, 'sssi', $institusi, $kategori, $quoteText, $alumniId);
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO alumni_quotes (alumni_id, institusi_label, kategori, quote_text, approval_status) VALUES (?, ?, ?, ?, 'approved')");
            mysqli_stmt_bind_param($stmt, 'isss', $alumniId, $institusi, $kategori, $quoteText);
        }
        if ($stmt && mysqli_stmt_execute($stmt)) {
            $success = 'Kutipan alumni berhasil disimpan.';
            $reload = mysqli_prepare($conn, "SELECT * FROM alumni_quotes WHERE alumni_id = ? LIMIT 1");
            mysqli_stmt_bind_param($reload, 'i', $alumniId);
            mysqli_stmt_execute($reload);
            $currentQuote = mysqli_stmt_get_result($reload)->fetch_assoc();
        } else {
            $error = 'Gagal menyimpan kutipan alumni.';
        }
    }
}

include __DIR__ . '/includes/header.php';
?>
<section class="page-shell">
    <div class="container narrow">
        <div class="page-heading">
            <span class="eyebrow">TULIS KUTIPAN</span>
            <h2>Tulis kutipan alumni</h2>
            <p>Isi singkat pengalaman, motivasi, atau pesan alumni yang ingin ditampilkan di halaman publik.</p>
        </div>
        <div class="form-card glass-highlight">
            <?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
            <?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
            <div class="guide-box" style="margin-bottom:18px;">
                <strong>Read Me First:</strong> Isi profil dulu, baru tulis kutipan. Kutipan yang baik singkat, jelas, dan sopan.
            </div>
            <div class="info-card" style="margin-bottom:20px;">
                <h4>Profil Singkat</h4>
                <ul>
                    <li><strong>Nama:</strong> <?php echo htmlspecialchars($profile['nama'] ?? '-'); ?></li>
                    <li><strong>Jurusan:</strong> <?php echo htmlspecialchars($profile['jurusan_sma'] ?? '-'); ?></li>
                </ul>
            </div>
            <form method="POST" class="profile-form">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Institusi / Tempat Sekarang</label>
                        <input type="text" name="institusi_label" value="<?php echo htmlspecialchars($currentQuote['institusi_label'] ?? ''); ?>" placeholder="Contoh: PT ABC / Universitas XYZ">
                    </div>
                    <div class="form-group">
                        <label>Kategori</label>
                        <select name="kategori">
                            <option value="">Pilih Kategori</option>
                            <?php $kategoriList = ['Kuliah', 'Bekerja', 'Wirausaha', 'Karier', 'Inspirasi']; $selectedKategori = $currentQuote['kategori'] ?? ''; foreach ($kategoriList as $item): ?>
                                <option value="<?php echo htmlspecialchars($item); ?>" <?php echo $selectedKategori === $item ? 'selected' : ''; ?>><?php echo htmlspecialchars($item); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group full">
                        <label>Kutipan Alumni</label>
                        <textarea name="quote_text" rows="5" placeholder="Tulis kutipan yang ingin ditampilkan di halaman kutipan alumni."><?php echo htmlspecialchars($currentQuote['quote_text'] ?? ''); ?></textarea>
                    </div>
                </div>
                <div class="hero-actions">
                    <button type="submit" class="btn btn-primary">Simpan Kutipan</button>
                    <a href="<?php echo base_url('kutipan-alumni.php'); ?>" class="btn btn-secondary">Lihat Halaman Kutipan</a>
                </div>
            </form>
        </div>
    </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
