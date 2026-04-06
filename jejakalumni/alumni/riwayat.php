<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

requireAlumni();

function ja_riw_safe_column(mysqli $conn, string $table, string $column): bool
{
    $table = mysqli_real_escape_string($conn, $table);
    $column = mysqli_real_escape_string($conn, $column);
    $result = mysqli_query($conn, "SHOW COLUMNS FROM `{$table}` LIKE '{$column}'");
    return $result instanceof mysqli_result && mysqli_num_rows($result) > 0;
}

function ja_riw_parse_tracer_payload(?string $p1, ?string $p2): array
{
    $parsed = [
        'general_p1' => trim((string) $p1),
        'general_p2' => trim((string) $p2),
        'detail' => [],
    ];

    $raw = trim((string) $p1);
    if ($raw === '') {
        return $parsed;
    }

    $decoded = json_decode($raw, true);
    if (!is_array($decoded) || ($decoded['format'] ?? '') !== 'ja_tracer_v2') {
        return $parsed;
    }

    $general = is_array($decoded['general'] ?? null) ? $decoded['general'] : [];
    $detail = is_array($decoded['detail'] ?? null) ? $decoded['detail'] : [];

    $parsed['general_p1'] = trim((string) ($general['sesuai_jurusan'] ?? ''));
    $parsed['general_p2'] = trim((string) ($general['kegiatan_lain'] ?? $p2 ?? ''));
    $parsed['detail'] = $detail;

    return $parsed;
}

function ja_riw_status_label(string $jenis): string
{
    $map = [
        'bekerja' => 'Bekerja',
        'wirausaha' => 'Wirausaha',
        'kuliah' => 'Kuliah',
        'selesai_kuliah' => 'Selesai Kuliah',
    ];
    return $map[$jenis] ?? ucfirst(str_replace('_', ' ', $jenis));
}

function ja_riw_build_detail_blocks(array $detail): array
{
    $blocks = [];

    $sectionMap = [
        'bekerja' => [
            'title' => 'Detail Bekerja',
            'fields' => [
                'lokasi_kerja' => 'Lokasi Kerja',
                'sistem_kerja' => 'Sistem Kerja',
                'perkembangan_karier' => 'Perkembangan Karier',
                'tantangan_kerja' => 'Tantangan Kerja',
                'skill_utama' => 'Skill Utama',
            ],
        ],
        'wirausaha' => [
            'title' => 'Detail Wirausaha',
            'fields' => [
                'target_pasar' => 'Target Pasar',
                'media_promosi' => 'Media Promosi',
                'perkembangan_usaha' => 'Perkembangan Usaha',
                'tantangan_usaha' => 'Tantangan Usaha',
                'tim_usaha' => 'Tim Usaha',
            ],
        ],
        'kuliah' => [
            'title' => 'Detail Kuliah',
            'fields' => [
                'jenis_kampus' => 'Jenis Kampus',
                'jalur_masuk' => 'Jalur Masuk',
                'kota_kampus' => 'Kota Kampus',
                'fokus_belajar' => 'Fokus Belajar',
                'organisasi' => 'Organisasi / Magang',
            ],
        ],
        'selesai_kuliah' => [
            'title' => 'Detail Selesai Kuliah',
            'fields' => [
                'jenis_kampus' => 'Jenis Kampus',
                'fokus_studi' => 'Fokus Studi',
                'kota_kampus' => 'Kota Kampus',
                'aktivitas_setelah_lulus' => 'Aktivitas Setelah Lulus',
                'rencana_depan' => 'Rencana Ke Depan',
            ],
        ],
    ];

    foreach ($sectionMap as $key => $config) {
        $section = is_array($detail[$key] ?? null) ? $detail[$key] : [];
        $items = [];
        foreach ($config['fields'] as $fieldKey => $label) {
            $value = trim((string) ($section[$fieldKey] ?? ''));
            if ($value !== '') {
                $items[] = ['label' => $label, 'value' => $value];
            }
        }
        if (!empty($items)) {
            $blocks[] = [
                'title' => $config['title'],
                'items' => $items,
            ];
        }
    }

    return $blocks;
}

$alumniId = (int) ($_SESSION['user_id'] ?? 0);
$identity = $_SESSION['identity'] ?? '-';

$identityColumn = ja_riw_safe_column($conn, 'alumni', 'nis') ? 'nis' : 'nik';
$stmt = mysqli_prepare(
    $conn,
    "SELECT dp.*, a.{$identityColumn} AS identity_code
     FROM alumni a
     LEFT JOIN data_pribadi dp ON dp.alumni_id = a.id
     WHERE a.id = ?
     LIMIT 1"
);
mysqli_stmt_bind_param($stmt, 'i', $alumniId);
mysqli_stmt_execute($stmt);
$data = mysqli_stmt_get_result($stmt)->fetch_assoc() ?: [];

$jawaban = ['p1' => '', 'p2' => ''];
$jawabanStmt = mysqli_prepare($conn, "SELECT p1, p2 FROM jawaban_alumni WHERE alumni_id = ? LIMIT 1");
if ($jawabanStmt) {
    mysqli_stmt_bind_param($jawabanStmt, 'i', $alumniId);
    mysqli_stmt_execute($jawabanStmt);
    $jawaban = mysqli_stmt_get_result($jawabanStmt)->fetch_assoc() ?: $jawaban;
}

$tracer = ja_riw_parse_tracer_payload($jawaban['p1'] ?? '', $jawaban['p2'] ?? '');
$tracerBlocks = ja_riw_build_detail_blocks($tracer['detail']);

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
    mysqli_stmt_bind_param($historyStmt, 'i', $alumniId);
    mysqli_stmt_execute($historyStmt);
    $result = mysqli_stmt_get_result($historyStmt);
    while ($row = mysqli_fetch_assoc($result)) {
        $riwayat[] = $row;
    }
}

$riwayat = array_values(array_filter($riwayat, function ($row) {
    $joined = trim(implode(' ', array_filter([
        $row['title'] ?? '',
        $row['subtitle'] ?? '',
        $row['info_1'] ?? '',
        $row['info_2'] ?? '',
    ])));
    return $joined !== '';
}));

usort($riwayat, function (array $a, array $b): int {
    return strtotime((string) ($b['tanggal'] ?? $b['created_at'] ?? '')) <=> strtotime((string) ($a['tanggal'] ?? $a['created_at'] ?? ''));
});

include __DIR__ . '/../includes/header.php';
?>

<style>
.riw-qa-grid{
    display:grid;
    gap:18px;
    margin-top:18px;
}
.riw-qa-card{
    padding:18px 20px;
    border-radius:20px;
    background:rgba(255,255,255,.86);
    border:1px solid rgba(255,255,255,.55);
    box-shadow:0 12px 28px rgba(17,59,103,.08);
}
.riw-qa-card h4{
    margin-bottom:12px;
    color:var(--sky-deep);
}
.riw-qa-item + .riw-qa-item{
    margin-top:12px;
}
.riw-qa-item strong{
    display:block;
    margin-bottom:4px;
    color:var(--navy);
}
</style>

<div class="riw-wrap" data-search-group>
    <div class="riw-title">
        <h2>Riwayat Saya</h2>
        <p>Data pribadi, tracer study, dan riwayat kegiatan setelah lulus.</p>
    </div>

    <?php if (!$data): ?>
        <div class="riw-alert">
            Data pribadi belum diisi. Lengkapi profil dulu supaya riwayat bisa ditambahkan.
        </div>
        <a href="<?php echo base_url('alumni/edit_profile.php'); ?>" class="btn btn-primary">Lengkapi Profil</a>
    <?php else: ?>
        <div class="riw-summary">
            <div class="riw-summary-head" onclick="toggleDetail()">
                <div class="riw-summary-main">
                    <span class="riw-chip"><?php echo htmlspecialchars($data['nama'] ?? '-'); ?></span>
                    <span class="riw-chip">NIS: <?php echo htmlspecialchars($data['identity_code'] ?? $identity); ?></span>
                    <span class="riw-chip"><?php echo htmlspecialchars($data['jurusan_sma'] ?? '-'); ?></span>
                    <span class="riw-chip"><?php echo htmlspecialchars($data['status_pekerjaan'] ?? '-'); ?></span>
                </div>
                <strong id="detailToggleIcon">▼</strong>
            </div>

            <div id="detailDataDiri" class="riw-summary-body">
                <div class="riw-detail-grid">
                    <div class="riw-detail-item"><strong>Nama Lengkap</strong><?php echo htmlspecialchars($data['nama'] ?? '-'); ?></div>
                    <div class="riw-detail-item"><strong>NIS</strong><?php echo htmlspecialchars($data['identity_code'] ?? $identity); ?></div>
                    <div class="riw-detail-item"><strong>Tanggal Lahir</strong><?php echo !empty($data['tanggal_lahir']) ? date('d/m/Y', strtotime($data['tanggal_lahir'])) : '-'; ?></div>
                    <div class="riw-detail-item"><strong>Alamat</strong><?php echo nl2br(htmlspecialchars($data['alamat'] ?? '-')); ?></div>
                    <div class="riw-detail-item"><strong>Status Personal</strong><?php echo htmlspecialchars($data['status'] ?? '-'); ?></div>
                    <div class="riw-detail-item"><strong>Tahun Lulus</strong><?php echo htmlspecialchars($data['lulusan_tahun'] ?? '-'); ?></div>
                    <div class="riw-detail-item"><strong>Jurusan</strong><?php echo htmlspecialchars($data['jurusan_sma'] ?? '-'); ?></div>
                    <div class="riw-detail-item"><strong>No. HP</strong><?php echo htmlspecialchars($data['nomor_hp'] ?? '-'); ?></div>
                    <div class="riw-detail-item"><strong>Medsos</strong><?php echo htmlspecialchars($data['medsos'] ?? '-'); ?></div>
                    <div class="riw-detail-item"><strong>Lulusan Terakhir</strong><?php echo htmlspecialchars($data['lulusan_terakhir'] ?? '-'); ?></div>
                </div>

                <div class="hero-actions" style="margin-top:18px;">
                    <a href="<?php echo base_url('alumni/edit_profile.php'); ?>" class="btn btn-secondary">Edit Data Pribadi</a>
                    <a href="<?php echo base_url('alumni/profile.php'); ?>" class="btn btn-primary">Lihat Profil</a>
                </div>
            </div>
        </div>

        <?php if ($tracer['general_p1'] !== '' || $tracer['general_p2'] !== '' || !empty($tracerBlocks)): ?>
            <div class="riw-question">
                <h3>Jawaban Tracer Study</h3>

                <?php if ($tracer['general_p1'] !== ''): ?>
                    <div class="riw-question-box">
                        <strong>Apakah kegiatan Anda saat ini sesuai dengan jurusan saat di SMK?</strong>
                        <p><?php echo nl2br(htmlspecialchars($tracer['general_p1'])); ?></p>
                    </div>
                <?php endif; ?>

                <?php if ($tracer['general_p2'] !== ''): ?>
                    <div class="riw-question-box">
                        <strong>Apa kegiatan lain yang sedang Anda jalani saat ini?</strong>
                        <p><?php echo nl2br(htmlspecialchars($tracer['general_p2'])); ?></p>
                    </div>
                <?php endif; ?>

                <?php if (!empty($tracerBlocks)): ?>
                    <div class="riw-qa-grid">
                        <?php foreach ($tracerBlocks as $block): ?>
                            <div class="riw-qa-card">
                                <h4><?php echo htmlspecialchars($block['title']); ?></h4>
                                <?php foreach ($block['items'] as $item): ?>
                                    <div class="riw-qa-item">
                                        <strong><?php echo htmlspecialchars($item['label']); ?></strong>
                                        <p><?php echo nl2br(htmlspecialchars($item['value'])); ?></p>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="riw-toolbar" style="margin-top:24px;">
            <input type="text" data-search-input placeholder="Cari nama perusahaan, universitas, jurusan, atau bidang usaha">
            <select data-filter-select data-filter-key="jenis">
                <option value="">Semua Jenis</option>
                <option value="bekerja">Bekerja</option>
                <option value="wirausaha">Wirausaha</option>
                <option value="kuliah">Kuliah</option>
                <option value="selesai_kuliah">Selesai Kuliah</option>
            </select>
        </div>

        <?php if (empty($riwayat)): ?>
            <div class="riw-empty" data-empty-state>
                Belum ada riwayat yang tersimpan.
            </div>
        <?php else: ?>
            <div class="riw-list">
                <?php foreach ($riwayat as $row): ?>
                    <div
                        class="riw-card"
                        data-search-item
                        data-jenis="<?php echo htmlspecialchars($row['jenis']); ?>"
                        data-search-text="<?php echo htmlspecialchars(strtolower(implode(' ', array_filter([$row['title'] ?? '', $row['subtitle'] ?? '', $row['info_1'] ?? '', $row['info_2'] ?? ''])))); ?>"
                    >
                        <div class="riw-card-head">
                            <span class="riw-card-type"><?php echo htmlspecialchars(strtoupper(ja_riw_status_label($row['jenis']))); ?></span>
                            <button
                                type="button"
                                class="riw-delete"
                                data-confirm-href="<?php echo base_url('alumni/hapus_riwayat.php?id=' . (int) $row['id'] . '&jenis=' . urlencode($row['jenis'])); ?>"
                                data-confirm-message="Yakin ingin menghapus riwayat ini?"
                            >Hapus</button>
                        </div>
                        <div class="riw-card-body">
                            <h4><?php echo htmlspecialchars($row['title'] ?: 'Data riwayat'); ?></h4>
                            <?php if (!empty($row['subtitle'])): ?><p><strong>Detail:</strong> <?php echo htmlspecialchars($row['subtitle']); ?></p><?php endif; ?>
                            <?php if (!empty($row['info_1'])): ?><p><strong>Info Tambahan:</strong> <?php echo htmlspecialchars($row['info_1']); ?></p><?php endif; ?>
                            <?php if (!empty($row['info_2'])): ?><p><strong>Keterangan:</strong> <?php echo htmlspecialchars($row['info_2']); ?></p><?php endif; ?>
                            <?php if (!empty($row['tanggal'])): ?><p><strong>Tanggal:</strong> <?php echo date('d M Y', strtotime($row['tanggal'])); ?></p><?php endif; ?>
                            <?php if ($row['nominal'] !== null && $row['nominal'] !== '' && (float) $row['nominal'] > 0): ?>
                                <p><strong>Nominal:</strong> Rp <?php echo number_format((float) $row['nominal'], 0, ',', '.'); ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="riw-empty" data-empty-state style="display:none; margin-top:18px;">
                Tidak ada riwayat yang cocok dengan pencarian.
            </div>
        <?php endif; ?>

        <button type="button" class="riw-fab" data-modal-open="#riwayatModal">+</button>

        <div id="riwayatModal" class="riw-modal">
            <div class="riw-modal-card">
                <div class="riw-modal-head">
                    <h3>Tambah Riwayat Baru</h3>
                    <button type="button" class="riw-close" data-modal-close="#riwayatModal">&times;</button>
                </div>

                <form method="POST" action="<?php echo base_url('alumni/proses_riwayat.php'); ?>">
                    <div class="riw-form-group">
                        <label>Jenis Riwayat</label>
                        <select name="jenis" id="jenis_riwayat" required>
                            <option value="">Pilih Jenis</option>
                            <option value="bekerja">Bekerja</option>
                            <option value="wirausaha">Wirausaha</option>
                            <option value="kuliah">Kuliah</option>
                            <option value="selesai_kuliah">Selesai Kuliah</option>
                        </select>
                    </div>

                    <div id="form-bekerja" class="riw-subform">
                        <div class="riw-form-grid">
                            <div class="riw-form-group"><label>Negara</label><input type="text" name="negara_tempat_bekerja"></div>
                            <div class="riw-form-group"><label>Nama Perusahaan</label><input type="text" name="nama_perusahaan"></div>
                            <div class="riw-form-group full"><label>Alamat Perusahaan</label><textarea name="alamat_perusahaan" rows="2"></textarea></div>
                            <div class="riw-form-group"><label>Jabatan</label><input type="text" name="jabatan"></div>
                            <div class="riw-form-group"><label>Mulai Bekerja</label><input type="date" name="mulai_bekerja"></div>
                            <div class="riw-form-group"><label>Gaji per Bulan</label><input type="number" name="gaji_perbulan" min="0" step="1000"></div>
                        </div>
                    </div>

                    <div id="form-wirausaha" class="riw-subform">
                        <div class="riw-form-grid">
                            <div class="riw-form-group"><label>Nama Usaha</label><input type="text" name="nama_usaha"></div>
                            <div class="riw-form-group"><label>Bidang Usaha</label><input type="text" name="bidang_usaha"></div>
                            <div class="riw-form-group"><label>Mulai Usaha</label><input type="date" name="mulai_usaha"></div>
                            <div class="riw-form-group"><label>Penghasilan per Bulan</label><input type="number" name="rata_penghasilan_perbulan" min="0" step="1000"></div>
                        </div>
                    </div>

                    <div id="form-kuliah" class="riw-subform">
                        <div class="riw-form-grid">
                            <div class="riw-form-group"><label>Universitas / Institut</label><input type="text" name="universitas"></div>
                            <div class="riw-form-group"><label>Jurusan</label><input type="text" name="jurusan"></div>
                            <div class="riw-form-group"><label>Semester</label><input type="text" name="semester"></div>
                        </div>
                    </div>

                    <div id="form-selesai" class="riw-subform">
                        <div class="riw-form-grid">
                            <div class="riw-form-group"><label>Universitas / Institut</label><input type="text" name="universitas"></div>
                            <div class="riw-form-group"><label>Jurusan</label><input type="text" name="jurusan"></div>
                            <div class="riw-form-group"><label>Semester Lulus</label><input type="text" name="semester"></div>
                            <div class="riw-form-group">
                                <label>Gelar Pendidikan</label>
                                <select name="gelar_pendidikan">
                                    <option value="">Pilih Gelar</option>
                                    <option value="D1">D1</option>
                                    <option value="D2">D2</option>
                                    <option value="D3">D3</option>
                                    <option value="D4">D4</option>
                                    <option value="S1">S1</option>
                                    <option value="S2">S2</option>
                                    <option value="S3">S3</option>
                                    <option value="Profesi">Profesi</option>
                                    <option value="Spesialis">Spesialis</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="riw-subform" style="display:block; margin-top:14px;">
                        <div class="riw-form-group">
                            <label>Apakah kegiatan Anda saat ini sesuai dengan jurusan saat di SMK?</label>
                            <textarea name="p1" rows="3"><?php echo htmlspecialchars($tracer['general_p1']); ?></textarea>
                        </div>
                        <div class="riw-form-group">
                            <label>Apa kegiatan lain yang sedang Anda jalani saat ini?</label>
                            <textarea name="p2" rows="3"><?php echo htmlspecialchars($tracer['general_p2']); ?></textarea>
                        </div>
                    </div>

                    <button type="submit" class="riw-submit">Simpan Riwayat</button>
                </form>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
