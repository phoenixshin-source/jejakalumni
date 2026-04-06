<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

requireAlumni();

function ja_profile_safe_column(mysqli $conn, string $table, string $column): bool
{
    $table = mysqli_real_escape_string($conn, $table);
    $column = mysqli_real_escape_string($conn, $column);
    $result = mysqli_query($conn, "SHOW COLUMNS FROM `{$table}` LIKE '{$column}'");
    return $result instanceof mysqli_result && mysqli_num_rows($result) > 0;
}

function ja_profile_status_label(string $jenis): string
{
    $map = [
        'bekerja' => 'Bekerja',
        'wirausaha' => 'Wirausaha',
        'kuliah' => 'Kuliah',
        'selesai_kuliah' => 'Selesai Kuliah',
    ];
    return $map[$jenis] ?? ucfirst(str_replace('_', ' ', $jenis));
}

$userId = (int)($_SESSION['user_id'] ?? 0);
$identityColumn = ja_profile_safe_column($conn, 'alumni', 'nis') ? 'nis' : 'nik';

$stmt = mysqli_prepare(
    $conn,
    "SELECT a.id, a.{$identityColumn} AS identity_code, dp.*
     FROM alumni a
     LEFT JOIN data_pribadi dp ON dp.alumni_id = a.id
     WHERE a.id = ?
     LIMIT 1"
);
mysqli_stmt_bind_param($stmt, 'i', $userId);
mysqli_stmt_execute($stmt);
$data = mysqli_stmt_get_result($stmt)->fetch_assoc();

if (!$data) {
    redirect('alumni/edit_profile.php');
}

$quote = null;
if (ja_profile_safe_column($conn, 'data_pribadi', 'alumni_id')) {
    $q = mysqli_prepare($conn, "SELECT quote_text, institusi_label, kategori FROM alumni_quotes WHERE alumni_id = ? AND approval_status = 'approved' LIMIT 1");
    if ($q) {
        mysqli_stmt_bind_param($q, 'i', $userId);
        mysqli_stmt_execute($q);
        $quote = mysqli_stmt_get_result($q)->fetch_assoc();
    }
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
    mysqli_stmt_bind_param($historyStmt, 'i', $userId);
    mysqli_stmt_execute($historyStmt);
    $result = mysqli_stmt_get_result($historyStmt);
    while ($row = mysqli_fetch_assoc($result)) {
        $riwayat[] = $row;
    }
}
usort($riwayat, function (array $a, array $b): int {
    return strtotime((string) ($b['tanggal'] ?? $b['created_at'] ?? '')) <=> strtotime((string) ($a['tanggal'] ?? $a['created_at'] ?? ''));
});

include __DIR__ . '/../includes/header.php';
?>

<section class="page-shell">
    <div class="public-detail-shell">
        <div class="page-heading">
            <span class="eyebrow">PROFIL SAYA</span>
            <h2>Profil Alumni</h2>
            <p>Semua data penting, kontak, kutipan, dan riwayat tampil dalam satu halaman yang lebih rapi.</p>
        </div>

        <div class="public-detail-top">
            <div class="public-summary-card">
                <div class="public-summary-head">
                    <div class="public-summary-avatar">
                        <?php if (!empty($data['foto_profile'])): ?>
                            <img src="<?php echo base_url($data['foto_profile']); ?>" alt="Foto Profil">
                        <?php else: ?>
                            <span><?php echo strtoupper(substr($data['nama'] ?? 'A', 0, 1)); ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="public-summary-meta">
                        <h1><?php echo htmlspecialchars($data['nama'] ?? 'Alumni'); ?></h1>
                        <div class="public-summary-badges">
                            <span class="public-badge"><?php echo htmlspecialchars($data['jurusan_sma'] ?? '-'); ?></span>
                            <span class="public-badge"><?php echo htmlspecialchars($data['lulusan_tahun'] ?? '-'); ?></span>
                            <span class="public-badge"><?php echo htmlspecialchars($data['status_pekerjaan'] ?? '-'); ?></span>
                        </div>

                        <div class="public-summary-grid">
                            <div class="public-summary-item"><strong>NIS</strong><span><?php echo htmlspecialchars($data['identity_code'] ?? ($_SESSION['identity'] ?? '-')); ?></span></div>
                            <div class="public-summary-item"><strong>No. HP</strong><span><?php echo htmlspecialchars($data['nomor_hp'] ?? '-'); ?></span></div>
                            <div class="public-summary-item"><strong>Instagram</strong><span><?php echo htmlspecialchars($data['instagram'] ?? ($data['medsos'] ?? '-')); ?></span></div>
                            <div class="public-summary-item"><strong>WhatsApp</strong><span><?php echo htmlspecialchars($data['whatsapp'] ?? '-'); ?></span></div>
                            <div class="public-summary-item"><strong>LinkedIn</strong><span><?php echo htmlspecialchars($data['linkedin'] ?? '-'); ?></span></div>
                            <div class="public-summary-item"><strong>Email</strong><span><?php echo htmlspecialchars($data['email_kontak'] ?? '-'); ?></span></div>
                            <div class="public-summary-item"><strong>Alamat</strong><span><?php echo htmlspecialchars($data['alamat'] ?? '-'); ?></span></div>
                            <div class="public-summary-item"><strong>Status Personal</strong><span><?php echo htmlspecialchars($data['status'] ?? '-'); ?></span></div>
                            <div class="public-summary-item" style="grid-column: 1 / -1;"><strong>Bio</strong><p><?php echo nl2br(htmlspecialchars($data['bio'] ?? 'Belum ada bio.')); ?></p></div>
                        </div>

                        <div class="public-profile-actions">
                            <a href="<?php echo base_url('alumni/edit_profile.php'); ?>" class="btn btn-primary">Edit Profil</a>
                            <a href="<?php echo base_url('alumni/riwayat.php'); ?>" class="btn btn-secondary">Kelola Riwayat</a>
                            <a href="<?php echo base_url('quote_alumni.php'); ?>" class="btn btn-secondary">Tulis Kutipan</a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="public-meta-card">
                <h3>Kutipan Alumni</h3>
                <?php if ($quote && !empty($quote['quote_text'])): ?>
                    <blockquote style="margin:0;color:var(--text-soft);font-size:1.12rem;line-height:1.8;font-style:italic;">“<?php echo htmlspecialchars($quote['quote_text']); ?>”</blockquote>
                    <div class="public-quote-meta">
                        <?php echo htmlspecialchars(trim(($quote['kategori'] ?? '-') . ' • ' . ($quote['institusi_label'] ?? '-'))); ?>
                    </div>
                <?php else: ?>
                    <div class="public-empty-card" style="padding:18px;">Belum ada kutipan alumni.</div>
                <?php endif; ?>
            </div>
        </div>

        <div class="public-riwayat-section">
            <h2>Riwayat Saya</h2>
            <?php if (empty($riwayat)): ?>
                <div class="public-empty-card">Belum ada riwayat yang ditampilkan.</div>
            <?php else: ?>
                <div class="public-riwayat-grid">
                    <?php foreach ($riwayat as $row): ?>
                        <article class="public-riwayat-card">
                            <div class="public-riwayat-head">
                                <span class="public-riwayat-type"><?php echo htmlspecialchars(ja_profile_status_label($row['jenis'])); ?></span>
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

<?php include __DIR__ . '/../includes/footer.php'; ?>
