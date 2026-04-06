<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireAlumni();
$alumniId = (int) $_SESSION['user_id'];
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('alumni/riwayat.php');
    exit();
}
$jenis = $_POST['jenis'] ?? '';
$allowedJenis = ['bekerja', 'wirausaha', 'kuliah', 'selesai_kuliah'];
if (!in_array($jenis, $allowedJenis, true)) {
    redirect('alumni/riwayat.php');
    exit();
}
$check = mysqli_prepare($conn, "SELECT id FROM data_pribadi WHERE alumni_id = ? LIMIT 1");
mysqli_stmt_bind_param($check, 'i', $alumniId);
mysqli_stmt_execute($check);
$exists = mysqli_fetch_assoc(mysqli_stmt_get_result($check));
if (!$exists) {
    ja_set_flash('error', 'Lengkapi profil dulu sebelum menambah riwayat.');
    redirect('alumni/edit_profile.php');
    exit();
}

if (ja_table_exists($conn, 'jawaban_alumni')) {
    $p1 = trim($_POST['p1'] ?? '');
    $p2 = trim($_POST['p2'] ?? '');
    $stmtJawaban = mysqli_prepare($conn, "SELECT id FROM jawaban_alumni WHERE alumni_id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmtJawaban, 'i', $alumniId);
    mysqli_stmt_execute($stmtJawaban);
    $jawabanExists = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtJawaban));
    if ($jawabanExists) {
        $up = mysqli_prepare($conn, "UPDATE jawaban_alumni SET p1 = ?, p2 = ? WHERE alumni_id = ?");
        mysqli_stmt_bind_param($up, 'ssi', $p1, $p2, $alumniId);
        mysqli_stmt_execute($up);
    } else {
        $ins = mysqli_prepare($conn, "INSERT INTO jawaban_alumni (alumni_id, p1, p2) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($ins, 'iss', $alumniId, $p1, $p2);
        mysqli_stmt_execute($ins);
    }
}

if ($jenis === 'bekerja') {
    $negara = trim($_POST['negara_tempat_bekerja'] ?? '');
    $perusahaan = trim($_POST['nama_perusahaan'] ?? '');
    $alamat = trim($_POST['alamat_perusahaan'] ?? '');
    $jabatan = trim($_POST['jabatan'] ?? '');
    $mulai = $_POST['mulai_bekerja'] ?? null;
    $gaji = ($_POST['gaji_perbulan'] ?? '') !== '' ? (float) $_POST['gaji_perbulan'] : null;
    $stmt = mysqli_prepare($conn, "INSERT INTO status_bekerja (alumni_id, negara_tempat_bekerja, nama_perusahaan, alamat_perusahaan, jabatan, mulai_bekerja, gaji_perbulan) VALUES (?, ?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, 'isssssd', $alumniId, $negara, $perusahaan, $alamat, $jabatan, $mulai, $gaji);
} elseif ($jenis === 'wirausaha') {
    $namaUsaha = trim($_POST['nama_usaha'] ?? '');
    $bidang = trim($_POST['bidang_usaha'] ?? '');
    $mulai = $_POST['mulai_usaha'] ?? null;
    $penghasilan = ($_POST['rata_penghasilan_perbulan'] ?? '') !== '' ? (float) $_POST['rata_penghasilan_perbulan'] : null;
    $stmt = mysqli_prepare($conn, "INSERT INTO status_wirausaha (alumni_id, nama_usaha, bidang_usaha, mulai_usaha, rata_penghasilan_perbulan) VALUES (?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, 'isssd', $alumniId, $namaUsaha, $bidang, $mulai, $penghasilan);
} elseif ($jenis === 'kuliah') {
    $universitas = trim($_POST['universitas'] ?? '');
    $jurusan = trim($_POST['jurusan'] ?? '');
    $semester = trim($_POST['semester'] ?? '');
    $stmt = mysqli_prepare($conn, "INSERT INTO status_kuliah (alumni_id, universitas, jurusan, semester) VALUES (?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, 'isss', $alumniId, $universitas, $jurusan, $semester);
} else {
    $universitas = trim($_POST['universitas'] ?? '');
    $jurusan = trim($_POST['jurusan'] ?? '');
    $semester = trim($_POST['semester'] ?? '');
    $gelar = trim($_POST['gelar_pendidikan'] ?? '');
    $stmt = mysqli_prepare($conn, "INSERT INTO status_selesai_kuliah (alumni_id, universitas, jurusan, semester, gelar_pendidikan) VALUES (?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, 'issss', $alumniId, $universitas, $jurusan, $semester, $gelar);
}
if ($stmt && mysqli_stmt_execute($stmt)) {
    if (ja_column_exists($conn, 'data_pribadi', 'status_pekerjaan')) {
        $up = mysqli_prepare($conn, "UPDATE data_pribadi SET status_pekerjaan = ? WHERE alumni_id = ?");
        mysqli_stmt_bind_param($up, 'si', $jenis, $alumniId);
        mysqli_stmt_execute($up);
    }
    ja_set_flash('success', 'Riwayat berhasil disimpan.');
} else {
    ja_set_flash('error', 'Riwayat gagal disimpan.');
}
redirect('alumni/riwayat.php');
exit();
