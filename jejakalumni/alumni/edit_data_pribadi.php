<?php
// alumni/data_pribadi.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

requireAlumni();

$alumni_id = $_SESSION['user_id'];
$error = '';

// Ambil data yang sudah ada
$query = "SELECT * FROM data_pribadi WHERE alumni_id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $alumni_id);
mysqli_stmt_execute($stmt);
$data = mysqli_stmt_get_result($stmt)->fetch_assoc();

if (!$data) {
    redirect('alumni/tambah_riwayat.php');
    exit();
}

// Proses submit form
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama = mysqli_real_escape_string($conn, $_POST['nama']);
    $tanggal_lahir = $_POST['tanggal_lahir'] ?: null;
    $alamat = mysqli_real_escape_string($conn, $_POST['alamat']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    $lulusan_tahun = mysqli_real_escape_string($conn, $_POST['lulusan_tahun']);
    $jurusan_sma = mysqli_real_escape_string($conn, $_POST['jurusan_sma']);
    $nomor_hp = mysqli_real_escape_string($conn, $_POST['nomor_hp']);
    $medsos = mysqli_real_escape_string($conn, $_POST['medsos']);
    $lulusan_terakhir = mysqli_real_escape_string($conn, $_POST['lulusan_terakhir']);
    
    $query = "UPDATE data_pribadi SET 
        nama = ?,
        tanggal_lahir = ?,
        alamat = ?,
        status = ?,
        lulusan_tahun = ?,
        jurusan_sma = ?,
        nomor_hp = ?,
        medsos = ?,
        lulusan_terakhir = ?
        WHERE alumni_id = ?";
    
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "sssssssssi", 
        $nama, $tanggal_lahir, $alamat, $status,
        $lulusan_tahun, $jurusan_sma, $nomor_hp, $medsos,
        $lulusan_terakhir, $alumni_id);
    
    if (mysqli_stmt_execute($stmt)) {
        redirect('alumni/riwayat.php');
        exit();
    } else {
        $error = "Gagal menyimpan data: " . mysqli_error($conn);
    }
}

include __DIR__ . '/../includes/header.php';
?>

<style>
.form-container {
    max-width: 800px;
    margin: 0 auto;
}
.form-group {
    margin-bottom: 15px;
}
.form-group label {
    display: block;
    margin-bottom: 5px;
    font-weight: bold;
}
.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 8px;
    border: 1px solid #ddd;
    border-radius: 4px;
}
.form-row {
    display: flex;
    gap: 15px;
    margin-bottom: 15px;
}
.form-row .form-group {
    flex: 1;
    margin-bottom: 0;
}
.btn-save {
    background: #4CAF50;
    color: white;
    padding: 10px 20px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
}
.btn-save:hover {
    background: #45a049;
}
.btn-cancel {
    background: #f44336;
    color: white;
    padding: 10px 20px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    text-decoration: none;
    display: inline-block;
    margin-left: 10px;
}
.btn-cancel:hover {
    background: #da190b;
}
.alert-error {
    background: #f8d7da;
    color: #721c24;
    padding: 10px;
    border-radius: 4px;
    margin-bottom: 15px;
    border: 1px solid #f5c6cb;
}
@media (max-width: 768px) {
    .form-row {
        flex-direction: column;
        gap: 0;
    }
}
</style>

<div class="form-container">
    <h2>Edit Data Diri</h2>
    
    <?php if ($error): ?>
        <div class="alert-error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <form method="POST" action="">
        <div class="form-row">
            <div class="form-group">
                <label>Nama Lengkap *</label>
                <input type="text" name="nama" required value="<?php echo htmlspecialchars($data['nama']); ?>">
            </div>
            <div class="form-group">
                <label>Tanggal Lahir</label>
                <input type="date" name="tanggal_lahir" value="<?php echo $data['tanggal_lahir']; ?>">
            </div>
        </div>
        
        <div class="form-group">
            <label>Alamat</label>
            <textarea name="alamat" rows="3"><?php echo htmlspecialchars($data['alamat'] ?? ''); ?></textarea>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label>Status</label>
                <select name="status">
                    <option value="">-- Pilih Status --</option>
                    <option value="Belum Menikah" <?php echo ($data['status'] ?? '') == 'Belum Menikah' ? 'selected' : ''; ?>>Belum Menikah</option>
                    <option value="Menikah" <?php echo ($data['status'] ?? '') == 'Menikah' ? 'selected' : ''; ?>>Menikah</option>
                </select>
            </div>
            <div class="form-group">
                <label>Tahun Lulus</label>
                <input type="text" name="lulusan_tahun" value="<?php echo htmlspecialchars($data['lulusan_tahun'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label>Jurusan</label>
                <input type="text" name="jurusan_sma" value="<?php echo htmlspecialchars($data['jurusan_sma'] ?? ''); ?>">
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label>No. HP</label>
                <input type="text" name="nomor_hp" value="<?php echo htmlspecialchars($data['nomor_hp'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label>Medsos (IG/Tiktok/dll)</label>
                <input type="text" name="medsos" value="<?php echo htmlspecialchars($data['medsos'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label>Lulusan Terakhir</label>
                <input type="text" name="lulusan_terakhir" value="<?php echo htmlspecialchars($data['lulusan_terakhir'] ?? ''); ?>">
            </div>
        </div>
        
        <div style="margin-top: 20px;">
            <button type="submit" class="btn-save">Simpan Perubahan</button>
            <a href="<?php echo base_url('alumni/riwayat.php'); ?>" class="btn-cancel">Batal</a>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>