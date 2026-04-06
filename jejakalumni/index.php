<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

function idx_table_exists(mysqli $conn, string $table): bool
{
    $table = mysqli_real_escape_string($conn, $table);
    $result = mysqli_query($conn, "SHOW TABLES LIKE '{$table}'");
    return $result instanceof mysqli_result && mysqli_num_rows($result) > 0;
}

function idx_column_exists(mysqli $conn, string $table, string $column): bool
{
    $table = mysqli_real_escape_string($conn, $table);
    $column = mysqli_real_escape_string($conn, $column);
    $result = mysqli_query($conn, "SHOW COLUMNS FROM `{$table}` LIKE '{$column}'");
    return $result instanceof mysqli_result && mysqli_num_rows($result) > 0;
}

$stats = [
    'total_alumni' => 0,
    'kuliah' => 0,
    'bekerja' => 0,
    'wirausaha' => 0,
];

$queries = [
    'total_alumni' => "SELECT COUNT(*) AS total FROM alumni",
    'kuliah' => "SELECT COUNT(*) AS total FROM data_pribadi WHERE status_pekerjaan IN ('kuliah', 'selesai_kuliah')",
    'bekerja' => "SELECT COUNT(*) AS total FROM data_pribadi WHERE status_pekerjaan = 'bekerja'",
    'wirausaha' => "SELECT COUNT(*) AS total FROM data_pribadi WHERE status_pekerjaan = 'wirausaha'",
];

foreach ($queries as $key => $sql) {
    $result = mysqli_query($conn, $sql);
    if ($result) {
        $row = mysqli_fetch_assoc($result);
        $stats[$key] = (int) ($row['total'] ?? 0);
    }
}

$hasFotoProfile = idx_column_exists($conn, 'data_pribadi', 'foto_profile');

$quotes = [];
if (idx_table_exists($conn, 'alumni_quotes')) {
    $sqlQuotes = "
        SELECT
            aq.quote_text,
            aq.institusi_label,
            aq.kategori,
            dp.nama,
            dp.jurusan_sma" . ($hasFotoProfile ? ", dp.foto_profile" : ", '' AS foto_profile") . "
        FROM alumni_quotes aq
        LEFT JOIN data_pribadi dp ON dp.alumni_id = aq.alumni_id
        WHERE aq.approval_status = 'approved'
        ORDER BY aq.created_at DESC
        LIMIT 3
    ";
    $resQuotes = mysqli_query($conn, $sqlQuotes);
    if ($resQuotes) {
        while ($row = mysqli_fetch_assoc($resQuotes)) {
            $quotes[] = $row;
        }
    }
}

$archive = [];
$archiveSql = "
    SELECT
        id,
        nama,
        jurusan_sma,
        status_pekerjaan,
        lulusan_tahun" . ($hasFotoProfile ? ", foto_profile" : ", '' AS foto_profile") . "
    FROM data_pribadi
    WHERE nama IS NOT NULL AND nama <> ''
    ORDER BY id DESC
    LIMIT 6
";
$resArchive = mysqli_query($conn, $archiveSql);
if ($resArchive) {
    while ($row = mysqli_fetch_assoc($resArchive)) {
        $archive[] = $row;
    }
}

include __DIR__ . '/includes/header.php';
?>

<section class="hero-section">
    <div class="hero-blob blob-a"></div>
    <div class="hero-blob blob-b"></div>
    <div class="hero-blob blob-c"></div>

    <div class="container hero-layout">
        <div class="hero-copy reveal">
            <span class="eyebrow">SMKN 1 KATAPANG</span>
            <h1>Portal alumni yang rapi, jelas, dan mudah dipakai.</h1>
            <p>
                Jejak Alumni membantu sekolah mendata lulusan, memantau riwayat setelah lulus,
                menampilkan kutipan alumni, dan memudahkan guru mencari data berdasarkan jurusan,
                tahun lulus, maupun status saat ini.
            </p>

            <div class="hero-actions">
                <?php if (isLoggedIn() && isGuru()): ?>
                    <a href="<?php echo base_url('guru/data_alumni.php'); ?>" class="btn btn-primary">Buka Panel Admin</a>
                <?php elseif (isLoggedIn() && isAlumni()): ?>
                    <a href="<?php echo base_url('alumni/profile.php'); ?>" class="btn btn-primary">Lengkapi Profil</a>
                    <a href="<?php echo base_url('alumni/riwayat.php'); ?>" class="btn btn-secondary">Isi Riwayat</a>
                <?php else: ?>
                    <a href="<?php echo base_url('auth/register.php'); ?>" class="btn btn-primary">Registrasi Alumni</a>
                    <a href="<?php echo base_url('auth/login.php'); ?>" class="btn btn-secondary">Login</a>
                <?php endif; ?>
            </div>

            <div class="hero-mini-stats">
                <div class="mini-stat"><strong class="counter" data-target="<?php echo $stats['total_alumni']; ?>" data-suffix="+">0</strong><span>alumni terdata</span></div>
                <div class="mini-stat"><strong class="counter" data-target="<?php echo $stats['kuliah']; ?>" data-suffix="+">0</strong><span>kuliah / selesai</span></div>
                <div class="mini-stat"><strong class="counter" data-target="<?php echo $stats['bekerja']; ?>" data-suffix="+">0</strong><span>bekerja</span></div>
                <div class="mini-stat"><strong class="counter" data-target="<?php echo $stats['wirausaha']; ?>" data-suffix="+">0</strong><span>wirausaha</span></div>
            </div>
        </div>

        <div class="hero-visual reveal">
            <div class="showcase-card">
                <div class="showcase-layer one"></div>
                <div class="showcase-layer two"></div>
                <div class="showcase-content">
                    <div class="showcase-pill">Read Me First</div>
                    <h3>Langkah pakai web untuk alumni</h3>
                    <div class="showcase-points">
                        <span>1. Registrasi</span>
                        <span>2. Login</span>
                        <span>3. Lengkapi Profil</span>
                        <span>4. Isi Riwayat</span>
                        <span>5. Tulis Kutipan</span>
                    </div>
                    <p>Tombol tambah riwayat ada di pojok kanan bawah halaman Riwayat. Isi profil dulu supaya data tampil rapi.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="stats-section reveal">
    <div class="container stats-grid four-up">
        <div class="stat-card"><h3 class="counter" data-target="<?php echo max(0, $stats['total_alumni']); ?>" data-suffix="+">0</h3><p>Alumni Terdata</p></div>
        <div class="stat-card"><h3 class="counter" data-target="<?php echo max(0, $stats['kuliah']); ?>" data-suffix="+">0</h3><p>Kuliah / Selesai Kuliah</p></div>
        <div class="stat-card"><h3 class="counter" data-target="<?php echo max(0, $stats['bekerja']); ?>" data-suffix="+">0</h3><p>Bekerja</p></div>
        <div class="stat-card"><h3 class="counter" data-target="<?php echo max(0, $stats['wirausaha']); ?>" data-suffix="+">0</h3><p>Wirausaha</p></div>
    </div>
</section>

<section class="features-section container reveal">
    <div class="section-heading">
        <span class="eyebrow">PANDUAN PAKAI WEB</span>
        <h2>Baca dulu sebelum isi data</h2>
        <p>Biar alumni tidak bingung, alurnya dibuat sederhana dan bisa diikuti dari awal.</p>
    </div>
    <div class="features-grid">
        <article class="feature-box"><div class="feature-no">01</div><h3>Registrasi & Login</h3><p>Buat akun alumni dulu, lalu masuk ke sistem memakai NIS dan password.</p></article>
        <article class="feature-box"><div class="feature-no">02</div><h3>Lengkapi Profil</h3><p>Isi nama, jurusan, tahun lulus, kontak, bio, dan foto profil supaya halaman publik lebih rapi.</p></article>
        <article class="feature-box"><div class="feature-no">03</div><h3>Isi Riwayat & Kutipan</h3><p>Buka menu Riwayat lalu klik tombol + di kanan bawah. Setelah itu isi halaman Tulis Kutipan.</p></article>
    </div>
</section>

<?php if (!empty($quotes)): ?>
<section class="spotlight-section reveal">
    <div class="container">
        <div class="section-heading center">
            <span class="eyebrow">KUTIPAN ALUMNI</span>
            <h2>Kutipan terbaru alumni</h2>
            <p>Bisa dibaca semua di halaman Kutipan Alumni.</p>
        </div>
        <div class="quotes-grid">
            <?php foreach ($quotes as $quote): ?>
                <article class="quote-item">
                    <div class="quote-head">
                        <div class="quote-avatar">
                            <?php if (!empty($quote['foto_profile'])): ?>
                                <img src="<?php echo base_url($quote['foto_profile']); ?>" alt="Foto <?php echo htmlspecialchars($quote['nama'] ?? 'Alumni'); ?>">
                            <?php else: ?>
                                <?php echo strtoupper(substr($quote['nama'] ?? 'A', 0, 1)); ?>
                            <?php endif; ?>
                        </div>
                        <div>
                            <h4><?php echo htmlspecialchars($quote['nama'] ?? 'Alumni'); ?></h4>
                            <span><?php echo htmlspecialchars(trim(($quote['jurusan_sma'] ?? '-') . ' • ' . ($quote['institusi_label'] ?? '-'))); ?></span>
                        </div>
                    </div>
                    <p class="quote-text">“<?php echo htmlspecialchars($quote['quote_text'] ?? '-'); ?>”</p>
                </article>
            <?php endforeach; ?>
        </div>
        <div class="hero-actions" style="margin-top:20px; justify-content:center;">
            <a href="<?php echo base_url('kutipan-alumni.php'); ?>" class="btn btn-primary">Lihat Semua Kutipan</a>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="archive-section container reveal">
    <div class="section-heading">
        <span class="eyebrow">ALUMNI TERBARU</span>
        <h2>Profil alumni terbaru</h2>
        <p>Klik salah satu alumni untuk membuka halaman detailnya.</p>
    </div>
    <div class="archive-grid">
        <?php if (empty($archive)): ?>
            <article class="archive-item" style="grid-column: 1 / -1;"><h3>Belum ada data alumni</h3><p>Data alumni akan tampil di sini setelah profil dilengkapi.</p></article>
        <?php else: ?>
            <?php foreach ($archive as $index => $item): ?>
                <article class="archive-item">
                    <a href="<?php echo base_url('detail-alumni.php?id=' . (int) $item['id']); ?>" class="archive-link-wrap">
                        <div class="archive-thumb <?php echo empty($item['foto_profile']) ? ($index % 3 === 0 ? 'gradient-one' : ($index % 3 === 1 ? 'gradient-two' : 'gradient-three')) : ''; ?>">
                            <?php if (!empty($item['foto_profile'])): ?>
                                <img src="<?php echo base_url($item['foto_profile']); ?>" alt="Foto <?php echo htmlspecialchars($item['nama']); ?>" class="cover-img">
                            <?php endif; ?>
                        </div>
                        <h3><?php echo htmlspecialchars($item['nama']); ?></h3>
                        <p><?php echo htmlspecialchars(($item['jurusan_sma'] ?? '-') . ' • ' . ($item['lulusan_tahun'] ?? '-')); ?></p>
                        <span class="footer-badge"><?php echo htmlspecialchars($item['status_pekerjaan'] ?? '-'); ?></span>
                    </a>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
