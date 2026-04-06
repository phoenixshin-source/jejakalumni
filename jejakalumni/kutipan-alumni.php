<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

$keyword = trim($_GET['q'] ?? '');
$jurusan = trim($_GET['jurusan'] ?? '');
$kategori = trim($_GET['kategori'] ?? '');
$quotes = [];
$jurusanList = [];
if (ja_table_exists($conn, 'alumni_quotes')) {
    $jr = mysqli_query($conn, "SELECT DISTINCT jurusan_sma FROM data_pribadi WHERE jurusan_sma <> '' ORDER BY jurusan_sma ASC");
    if ($jr) while ($row = mysqli_fetch_assoc($jr)) $jurusanList[] = $row['jurusan_sma'];

    $sql = "SELECT aq.*, dp.nama, dp.jurusan_sma" . (ja_column_exists($conn, 'data_pribadi', 'foto_profile') ? ", dp.foto_profile" : ", '' AS foto_profile") . " FROM alumni_quotes aq LEFT JOIN data_pribadi dp ON dp.alumni_id = aq.alumni_id WHERE aq.approval_status = 'approved'" . ja_visibility_public_clause($conn, 'dp');
    $types = '';
    $params = [];
    if ($keyword !== '') {
        $sql .= " AND (aq.quote_text LIKE ? OR dp.nama LIKE ? OR aq.institusi_label LIKE ?)";
        $like = '%' . $keyword . '%';
        $types .= 'sss';
        array_push($params, $like, $like, $like);
    }
    if ($jurusan !== '') {
        $sql .= " AND dp.jurusan_sma = ?";
        $types .= 's';
        $params[] = $jurusan;
    }
    if ($kategori !== '') {
        $sql .= " AND aq.kategori = ?";
        $types .= 's';
        $params[] = $kategori;
    }
    $sql .= " ORDER BY aq.created_at DESC";
    $stmt = mysqli_prepare($conn, $sql);
    if ($stmt) {
        if ($types !== '') mysqli_stmt_bind_param($stmt, $types, ...$params);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($result)) $quotes[] = $row;
    }
}
include __DIR__ . '/includes/header.php';
?>
<section class="page-shell">
    <div class="container">
        <div class="page-heading">
            <span class="eyebrow">KUTIPAN ALUMNI</span>
            <h2>Halaman kutipan alumni</h2>
            <p>Cari kutipan berdasarkan nama, jurusan, atau kategori.</p>
        </div>
        <div class="form-card" style="margin-bottom:24px;">
            <form method="GET" class="profile-form">
                <div class="form-grid">
                    <div class="form-group"><label>Kata Kunci</label><input type="text" name="q" value="<?php echo htmlspecialchars($keyword); ?>" placeholder="Cari nama, kutipan, atau institusi"></div>
                    <div class="form-group"><label>Jurusan</label><select name="jurusan"><option value="">Semua Jurusan</option><?php foreach ($jurusanList as $item): ?><option value="<?php echo htmlspecialchars($item); ?>" <?php echo $jurusan === $item ? 'selected' : ''; ?>><?php echo htmlspecialchars($item); ?></option><?php endforeach; ?></select></div>
                    <div class="form-group"><label>Kategori</label><select name="kategori"><option value="">Semua Kategori</option><option value="Kuliah" <?php echo $kategori === 'Kuliah' ? 'selected' : ''; ?>>Kuliah</option><option value="Bekerja" <?php echo $kategori === 'Bekerja' ? 'selected' : ''; ?>>Bekerja</option><option value="Wirausaha" <?php echo $kategori === 'Wirausaha' ? 'selected' : ''; ?>>Wirausaha</option><option value="Karier" <?php echo $kategori === 'Karier' ? 'selected' : ''; ?>>Karier</option><option value="Inspirasi" <?php echo $kategori === 'Inspirasi' ? 'selected' : ''; ?>>Inspirasi</option></select></div>
                </div>
                <div class="hero-actions"><button type="submit" class="btn btn-primary">Terapkan Filter</button><a href="<?php echo base_url('kutipan-alumni.php'); ?>" class="btn btn-secondary">Reset</a></div>
            </form>
        </div>
        <div class="quotes-grid">
            <?php if (empty($quotes)): ?>
                <div class="quote-empty form-card">Belum ada kutipan yang cocok.</div>
            <?php else: foreach ($quotes as $quote): ?>
                <article class="quote-item">
                    <div class="quote-head">
                        <div class="quote-avatar"><?php if (!empty($quote['foto_profile'])): ?><img src="<?php echo base_url($quote['foto_profile']); ?>" alt="Foto <?php echo htmlspecialchars($quote['nama']); ?>"><?php else: ?><?php echo strtoupper(substr($quote['nama'] ?? 'A', 0, 1)); ?><?php endif; ?></div>
                        <div>
                            <h4><?php echo htmlspecialchars($quote['nama'] ?? 'Alumni'); ?></h4>
                            <span><?php echo htmlspecialchars(trim(($quote['jurusan_sma'] ?? '-') . ' • ' . ($quote['kategori'] ?? '-'))); ?></span>
                        </div>
                    </div>
                    <p class="quote-text">“<?php echo htmlspecialchars($quote['quote_text'] ?? '-'); ?>”</p>
                </article>
            <?php endforeach; endif; ?>
        </div>
    </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
