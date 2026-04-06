<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

function ja_detail_safe_column(mysqli $conn, string $table, string $column): bool
{
    $table = mysqli_real_escape_string($conn, $table);
    $column = mysqli_real_escape_string($conn, $column);
    $result = mysqli_query($conn, "SHOW COLUMNS FROM `{$table}` LIKE '{$column}'");
    return $result instanceof mysqli_result && mysqli_num_rows($result) > 0;
}

function ja_detail_safe_table(mysqli $conn, string $table): bool
{
    $table = mysqli_real_escape_string($conn, $table);
    $result = mysqli_query($conn, "SHOW TABLES LIKE '{$table}'");
    return $result instanceof mysqli_result && mysqli_num_rows($result) > 0;
}

function ja_detail_status_label(string $jenis): string
{
    $map = [
        'bekerja' => 'Bekerja',
        'wirausaha' => 'Wirausaha',
        'kuliah' => 'Kuliah',
        'selesai_kuliah' => 'Selesai Kuliah',
    ];
    return $map[$jenis] ?? ucfirst(str_replace('_', ' ', $jenis));
}

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id <= 0) {
    redirect('direktori-alumni.php');
}

$identityColumn = ja_detail_safe_column($conn, 'alumni', 'nis') ? 'nis' : 'nik';
$visibilityFilter = ja_detail_safe_column($conn, 'data_pribadi', 'visibility_public') ? " AND dp.visibility_public = 1" : '';

$stmt = mysqli_prepare(
    $conn,
    "SELECT a.id, a.{$identityColumn} AS identity_code, dp.*
     FROM alumni a
     LEFT JOIN data_pribadi dp ON dp.alumni_id = a.id
     WHERE a.id = ? {$visibilityFilter}
     LIMIT 1"
);
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$alumni = mysqli_stmt_get_result($stmt)->fetch_assoc();

if (!$alumni) {
    redirect('direktori-alumni.php');
}

$quote = null;
if (ja_detail_safe_table($conn, 'alumni_quotes')) {
    $q = mysqli_prepare($conn, "SELECT institusi_label, kategori, quote_text FROM alumni_quotes WHERE alumni_id = ? AND approval_status = 'approved' LIMIT 1");
    mysqli_stmt_bind_param($q, 'i', $id);
    mysqli_stmt_execute($q);
    $quote = mysqli_stmt_get_result($q)->fetch_assoc();
}

$riwayat = [];
$queries = [
    "SELECT id, 'bekerja' AS jenis, nama_perusahaan AS title, jabatan AS subtitle, negara_tempat_bekerja AS info_1, alamat_perusahaan AS info_2, mulai_bekerja AS tanggal, gaji_perbulan AS nominal, created_at
     FROM status_bekerja
     WHERE alumni_id = ? AND (nama_perusahaan <> '' OR jabatan <> '' OR negara_tempat_bekerja <> '' OR alamat_perusahaan <> '')",
    "SELECT id, 'wirausaha' AS jenis, nama_usaha AS title, bidang_usaha AS subtitle, '' AS info_1, '' AS info_2, mulai_usaha AS tanggal, rata_penghasilan_perbulan AS nominal, created_at
     FROM status_wirausaha
     WHERE alumni_id = ? AND (nama_usaha <> '' OR bidang_usaha <> '')",
    "SELECT id, 'kuliah' AS jenis, universitas AS title, jurusan AS subtitle, semester AS info_1, '' AS info_2, created_at AS tanggal, NULL AS nominal, created_at
     FROM status_kuliah
     WHERE alumni_id = ? AND (universitas <> '' OR jurusan <> '' OR semester <> '')",
    "SELECT id, 'selesai_kuliah' AS jenis, universitas AS title, jurusan AS subtitle, semester AS info_1, gelar_pendidikan AS info_2, created_at AS tanggal, NULL AS nominal, created_at
     FROM status_selesai_kuliah
     WHERE alumni_id = ? AND (universitas <> '' OR jurusan <> '' OR semester <> '' OR gelar_pendidikan <> '')"
];
foreach ($queries as $sql) {
    $historyStmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($historyStmt, 'i', $id);
    mysqli_stmt_execute($historyStmt);
    $result = mysqli_stmt_get_result($historyStmt);
    while ($row = mysqli_fetch_assoc($result)) {
        $riwayat[] = $row;
    }
}
usort($riwayat, function (array $a, array $b): int {
    return strtotime((string) ($b['tanggal'] ?? $b['created_at'] ?? '')) <=> strtotime((string) ($a['tanggal'] ?? $a['created_at'] ?? ''));
});

include __DIR__ . '/includes/header.php';
?>

<section class="page-shell">
    <div class="public-detail-shell">
        <div class="page-heading">
            <span class="eyebrow">PROFIL ALUMNI</span>
            <h2>Profil Alumni</h2>
            <p>Detail profil, kontak, kutipan, dan riwayat alumni yang bisa dilihat publik.</p>
        </div>

        <div class="public-detail-top">
            <div class="public-summary-card">
                <div class="public-summary-head">
                    <div class="public-summary-avatar">
                        <?php if (!empty($alumni['foto_profile'])): ?>
                            <img src="<?php echo base_url($alumni['foto_profile']); ?>" alt="Foto <?php echo htmlspecialchars($alumni['nama'] ?? 'Alumni'); ?>">
                        <?php else: ?>
                            <span><?php echo strtoupper(substr($alumni['nama'] ?? 'A', 0, 1)); ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="public-summary-meta">
                        <h1><?php echo htmlspecialchars($alumni['nama'] ?? 'Alumni'); ?></h1>
                        <div class="public-summary-badges">
                            <span class="public-badge"><?php echo htmlspecialchars($alumni['jurusan_sma'] ?? '-'); ?></span>
                            <span class="public-badge"><?php echo htmlspecialchars($alumni['lulusan_tahun'] ?? '-'); ?></span>
                            <span class="public-badge"><?php echo htmlspecialchars($alumni['status_pekerjaan'] ?? '-'); ?></span>
                        </div>

                        <div class="public-summary-grid">
                            <div class="public-summary-item"><strong>NIS</strong><span><?php echo htmlspecialchars($alumni['identity_code'] ?? '-'); ?></span></div>
                            <div class="public-summary-item"><strong>No. HP</strong><span><?php echo htmlspecialchars($alumni['nomor_hp'] ?? '-'); ?></span></div>
                            <div class="public-summary-item"><strong>Instagram</strong><span><?php echo htmlspecialchars($alumni['instagram'] ?? ($alumni['medsos'] ?? '-')); ?></span></div>
                            <div class="public-summary-item"><strong>WhatsApp</strong><span><?php echo htmlspecialchars($alumni['whatsapp'] ?? '-'); ?></span></div>
                            <div class="public-summary-item"><strong>LinkedIn</strong><span><?php echo htmlspecialchars($alumni['linkedin'] ?? '-'); ?></span></div>
                            <div class="public-summary-item"><strong>Email</strong><span><?php echo htmlspecialchars($alumni['email_kontak'] ?? '-'); ?></span></div>
                            <div class="public-summary-item"><strong>Alamat</strong><span><?php echo htmlspecialchars($alumni['alamat'] ?? '-'); ?></span></div>
                            <div class="public-summary-item"><strong>Status Personal</strong><span><?php echo htmlspecialchars($alumni['status'] ?? '-'); ?></span></div>
                            <div class="public-summary-item" style="grid-column: 1 / -1;"><strong>Bio</strong><p><?php echo nl2br(htmlspecialchars($alumni['bio'] ?? 'Belum ada bio.')); ?></p></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="public-meta-card">
                <h3>Ringkasan Kontak</h3>
                <div class="public-summary-grid">
                    <div class="public-summary-item"><strong>No. HP</strong><span><?php echo htmlspecialchars($alumni['nomor_hp'] ?? '-'); ?></span></div>
                    <div class="public-summary-item"><strong>Instagram</strong><span><?php echo htmlspecialchars($alumni['instagram'] ?? ($alumni['medsos'] ?? '-')); ?></span></div>
                    <div class="public-summary-item"><strong>WhatsApp</strong><span><?php echo htmlspecialchars($alumni['whatsapp'] ?? '-'); ?></span></div>
                    <div class="public-summary-item"><strong>LinkedIn</strong><span><?php echo htmlspecialchars($alumni['linkedin'] ?? '-'); ?></span></div>
                    <div class="public-summary-item"><strong>Email</strong><span><?php echo htmlspecialchars($alumni['email_kontak'] ?? '-'); ?></span></div>
                </div>
            </div>
        </div>

        <div class="public-quote-wide" style="margin-bottom:22px;">
            <h3>Kutipan Alumni</h3>
            <?php if ($quote && !empty($quote['quote_text'])): ?>
                <blockquote>“<?php echo htmlspecialchars($quote['quote_text']); ?>”</blockquote>
                <div class="public-quote-meta">
                    <?php echo htmlspecialchars(trim(($quote['kategori'] ?? '-') . ' • ' . ($quote['institusi_label'] ?? '-'))); ?>
                </div>
            <?php else: ?>
                <div class="public-empty-card" style="padding:18px;">Belum ada kutipan alumni.</div>
            <?php endif; ?>
        </div>

        <div class="public-riwayat-section">
            <h2>Riwayat Alumni</h2>
            <?php if (empty($riwayat)): ?>
                <div class="public-empty-card">Belum ada riwayat yang ditampilkan.</div>
            <?php else: ?>
                <div class="public-riwayat-grid">
                    <?php foreach ($riwayat as $row): ?>
                        <article class="public-riwayat-card">
                            <div class="public-riwayat-head">
                                <span class="public-riwayat-type"><?php echo htmlspecialchars(ja_detail_status_label($row['jenis'])); ?></span>
                            </div>
                            <div class="public-riwayat-body">
                                <h4><?php echo htmlspecialchars($row['title'] ?: 'Data riwayat'); ?></h4>
                                <?php if (!empty($row['subtitle'])): ?><p><strong>Detail:</strong> <?php echo htmlspecialchars($row['subtitle']); ?></p><?php endif; ?>
                                <?php if (!empty($row['info_1'])): ?><p><strong>Info Tambahan:</strong> <?php echo htmlspecialchars($row['info_1']); ?></p><?php endif; ?>
                                <?php if (!empty($row['info_2'])): ?><p><strong>Keterangan:</strong> <?php echo htmlspecialchars($row['info_2']); ?></p><?php endif; ?>
                                <?php if (!empty($row['tanggal'])): ?><p><strong>Tanggal:</strong> <?php echo date('d M Y', strtotime($row['tanggal'])); ?></p><?php endif; ?>
                                <?php if ($row['nominal'] !== null && $row['nominal'] !== '' && (float)$row['nominal'] > 0): ?>
                                    <p><strong>Nominal:</strong> Rp <?php echo number_format((float) $row['nominal'], 0, ',', '.'); ?></p>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
