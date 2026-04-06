<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireAlumni();

$userId = (int) $_SESSION['user_id'];
$success = ja_get_flash('success', '');
$error = '';
$jurusanList = ['Teknik Elektro','Tekstil','Broadcasting dan Perfilman','Otomotif','Teknik Mesin','Teknik Komputer dan Jaringan','Rekayasa Perangkat Lunak','Multimedia'];
$dpColumns = ja_get_table_columns($conn, 'data_pribadi');

$stmt = mysqli_prepare($conn, "SELECT * FROM data_pribadi WHERE alumni_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, 'i', $userId);
mysqli_stmt_execute($stmt);
$current = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = [
        'nama' => trim($_POST['nama'] ?? ''),
        'tanggal_lahir' => $_POST['tanggal_lahir'] ?: null,
        'alamat' => trim($_POST['alamat'] ?? ''),
        'domisili' => trim($_POST['domisili'] ?? ''),
        'status' => trim($_POST['status'] ?? ''),
        'lulusan_tahun' => trim($_POST['lulusan_tahun'] ?? ''),
        'angkatan' => trim($_POST['angkatan'] ?? ''),
        'kelas' => trim($_POST['kelas'] ?? ''),
        'jurusan_sma' => trim($_POST['jurusan_sma'] ?? ''),
        'nomor_hp' => trim($_POST['nomor_hp'] ?? ''),
        'email_kontak' => trim($_POST['email_kontak'] ?? ''),
        'instagram' => trim($_POST['instagram'] ?? ''),
        'linkedin' => trim($_POST['linkedin'] ?? ''),
        'whatsapp' => trim($_POST['whatsapp'] ?? ''),
        'portfolio_url' => trim($_POST['portfolio_url'] ?? ''),
        'bio' => trim($_POST['bio'] ?? ''),
        'medsos' => trim($_POST['instagram'] ?? ($_POST['medsos'] ?? '')),
        'lulusan_terakhir' => trim($_POST['lulusan_terakhir'] ?? 'SMKN 1 Katapang'),
        'visibility_public' => isset($_POST['visibility_public']) ? 1 : 0,
    ];

    if (isset($dpColumns['foto_profile'])) {
        $fotoProfile = $current['foto_profile'] ?? null;
        if (!empty($_FILES['foto_profile']['name']) && ($_FILES['foto_profile']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../uploads/profiles/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
            $ext = strtolower(pathinfo($_FILES['foto_profile']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];
            if (in_array($ext, $allowed, true)) {
                $fileName = 'profile_' . $userId . '_' . time() . '.' . $ext;
                $target = $uploadDir . $fileName;
                if (move_uploaded_file($_FILES['foto_profile']['tmp_name'], $target)) {
                    $fotoProfile = 'uploads/profiles/' . $fileName;
                }
            }
        }
        $input['foto_profile'] = $fotoProfile;
    }

    $filtered = [];
    foreach ($input as $key => $value) {
        if (isset($dpColumns[$key])) $filtered[$key] = $value;
    }

    if ($current) {
        $setParts = [];
        $types = '';
        $values = [];
        foreach ($filtered as $key => $value) {
            $setParts[] = "{$key} = ?";
            $types .= 's';
            $values[] = (string) $value;
        }
        if (!empty($setParts)) {
            $sql = "UPDATE data_pribadi SET " . implode(', ', $setParts) . " WHERE alumni_id = ?";
            $types .= 'i';
            $values[] = $userId;
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, $types, ...$values);
            if ($stmt && mysqli_stmt_execute($stmt)) {
                ja_set_flash('success', 'Profil berhasil disimpan.');
                header('Location: ' . base_url('alumni/profile.php'));
                exit();
            }
        }
        $error = 'Gagal menyimpan profil.';
    } else {
        $fields = ['alumni_id'];
        $placeholders = ['?'];
        $types = 'i';
        $values = [$userId];
        foreach ($filtered as $key => $value) {
            $fields[] = $key;
            $placeholders[] = '?';
            $types .= 's';
            $values[] = (string) $value;
        }
        $sql = "INSERT INTO data_pribadi (" . implode(', ', $fields) . ") VALUES (" . implode(', ', $placeholders) . ")";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, $types, ...$values);
        if ($stmt && mysqli_stmt_execute($stmt)) {
            ja_set_flash('success', 'Profil berhasil disimpan.');
            header('Location: ' . base_url('alumni/profile.php'));
            exit();
        }
        $error = 'Gagal menyimpan profil.';
    }
}

include __DIR__ . '/../includes/header.php';
?>
<section class="page-shell">
    <div class="container narrow">
        <div class="page-heading"><span class="eyebrow">EDIT PROFIL</span><h2>Lengkapi Data Alumni</h2><p>Lengkapi profil supaya tampil di direktori, panel admin, dan halaman detail alumni.</p></div>
        <div class="guide-box" style="margin-bottom:24px;"><strong>Read Me First:</strong> Isi halaman ini dulu. Setelah itu buka Riwayat dan isi data setelah lulus. Terakhir isi kutipan alumni.</div>
        <div class="form-card">
            <?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
            <?php if ($error): ?><div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
            <form method="POST" enctype="multipart/form-data" class="profile-form">
                <div class="form-grid">
                    <div class="form-group"><label>Nama Lengkap</label><input type="text" name="nama" value="<?php echo htmlspecialchars($current['nama'] ?? ''); ?>" required></div>
                    <div class="form-group"><label>Tanggal Lahir</label><input type="date" name="tanggal_lahir" value="<?php echo htmlspecialchars($current['tanggal_lahir'] ?? ''); ?>"></div>
                    <div class="form-group"><label>Angkatan</label><input type="text" name="angkatan" value="<?php echo htmlspecialchars($current['angkatan'] ?? ''); ?>" placeholder="Contoh: 2021"></div>
                    <div class="form-group"><label>Kelas</label><input type="text" name="kelas" value="<?php echo htmlspecialchars($current['kelas'] ?? ''); ?>"></div>
                    <div class="form-group"><label>Tahun Lulus</label><input type="text" name="lulusan_tahun" value="<?php echo htmlspecialchars($current['lulusan_tahun'] ?? ''); ?>"></div>
                    <div class="form-group"><label>Jurusan</label><select name="jurusan_sma"><option value="">Pilih Jurusan</option><?php foreach ($jurusanList as $jurusan): ?><option value="<?php echo htmlspecialchars($jurusan); ?>" <?php echo (($current['jurusan_sma'] ?? '') === $jurusan) ? 'selected' : ''; ?>><?php echo htmlspecialchars($jurusan); ?></option><?php endforeach; ?></select></div>
                    <div class="form-group"><label>Status Personal</label><input type="text" name="status" value="<?php echo htmlspecialchars($current['status'] ?? ''); ?>" placeholder="Belum Menikah / Menikah / Lainnya"></div>
                    <div class="form-group"><label>Domisili</label><input type="text" name="domisili" value="<?php echo htmlspecialchars($current['domisili'] ?? ''); ?>"></div>
                    <div class="form-group full"><label>Alamat</label><textarea name="alamat" rows="3"><?php echo htmlspecialchars($current['alamat'] ?? ''); ?></textarea></div>
                    <div class="form-group"><label>Nomor HP</label><input type="text" name="nomor_hp" value="<?php echo htmlspecialchars($current['nomor_hp'] ?? ''); ?>"></div>
                    <div class="form-group"><label>Email Kontak</label><input type="email" name="email_kontak" value="<?php echo htmlspecialchars($current['email_kontak'] ?? ''); ?>"></div>
                    <div class="form-group"><label>Instagram</label><input type="text" name="instagram" value="<?php echo htmlspecialchars($current['instagram'] ?? ($current['medsos'] ?? '')); ?>"></div>
                    <div class="form-group"><label>LinkedIn</label><input type="text" name="linkedin" value="<?php echo htmlspecialchars($current['linkedin'] ?? ''); ?>"></div>
                    <div class="form-group"><label>WhatsApp</label><input type="text" name="whatsapp" value="<?php echo htmlspecialchars($current['whatsapp'] ?? ''); ?>"></div>
                    <div class="form-group"><label>Portfolio URL</label><input type="text" name="portfolio_url" value="<?php echo htmlspecialchars($current['portfolio_url'] ?? ''); ?>"></div>
                    <div class="form-group full"><label>Bio Singkat</label><textarea name="bio" rows="4"><?php echo htmlspecialchars($current['bio'] ?? ''); ?></textarea></div>
                    <div class="form-group"><label>Foto Profil</label><input type="file" name="foto_profile" accept=".jpg,.jpeg,.png,.webp"></div>
                    <div class="form-group checkbox-line"><label><input type="checkbox" name="visibility_public" value="1" <?php echo !empty($current['visibility_public']) ? 'checked' : ''; ?>> Tampilkan profil ke publik</label></div>
                </div>
                <div class="hero-actions"><button type="submit" class="btn btn-primary">Simpan Profil</button><a href="<?php echo base_url('alumni/profile.php'); ?>" class="btn btn-secondary">Kembali</a></div>
            </form>
        </div>
    </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
