<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireAlumni();
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$jenis = $_GET['jenis'] ?? '';
$tables = [
    'bekerja' => 'status_bekerja',
    'wirausaha' => 'status_wirausaha',
    'kuliah' => 'status_kuliah',
    'selesai_kuliah' => 'status_selesai_kuliah'
];
if ($id > 0 && isset($tables[$jenis])) {
    $table = $tables[$jenis];
    $stmt = mysqli_prepare($conn, "DELETE FROM {$table} WHERE id = ? AND alumni_id = ?");
    mysqli_stmt_bind_param($stmt, 'ii', $id, $_SESSION['user_id']);
    mysqli_stmt_execute($stmt);
    ja_set_flash('success', 'Riwayat berhasil dihapus.');
}
redirect('alumni/riwayat.php');
exit();
