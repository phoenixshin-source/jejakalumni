<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
requireGuru();
$search = trim($_GET['search'] ?? '');
$jurusan = trim($_GET['jurusan'] ?? '');
$status = trim($_GET['status'] ?? '');
$tahun = trim($_GET['tahun'] ?? '');
$jurusanList = [];
$resJurusan = mysqli_query($conn, "SELECT DISTINCT jurusan_sma FROM data_pribadi WHERE jurusan_sma IS NOT NULL AND jurusan_sma <> '' ORDER BY jurusan_sma ASC");
if ($resJurusan) while ($row = mysqli_fetch_assoc($resJurusan)) $jurusanList[] = $row['jurusan_sma'];
$identityColumn = ja_identity_column($conn, 'alumni');
$sql = "SELECT a.id, a.{$identityColumn} AS identity_code, dp.nama, dp.jurusan_sma, dp.lulusan_tahun, dp.status_pekerjaan" . (ja_column_exists($conn,'data_pribadi','foto_profile') ? ", dp.foto_profile" : ", '' AS foto_profile") . " FROM alumni a LEFT JOIN data_pribadi dp ON dp.alumni_id = a.id WHERE 1=1";
$types=''; $params=[];
if ($search !== '') { $sql .= " AND (a.{$identityColumn} LIKE ? OR dp.nama LIKE ? OR dp.jurusan_sma LIKE ?)"; $like='%'.$search.'%'; $types.='sss'; array_push($params,$like,$like,$like); }
if ($jurusan !== '') { $sql .= " AND dp.jurusan_sma = ?"; $types.='s'; $params[]=$jurusan; }
if ($status !== '') { $sql .= " AND dp.status_pekerjaan = ?"; $types.='s'; $params[]=$status; }
if ($tahun !== '') { $sql .= " AND dp.lulusan_tahun = ?"; $types.='s'; $params[]=$tahun; }
$sql .= " ORDER BY dp.nama ASC, a.id DESC";
$stmt = mysqli_prepare($conn, $sql); if ($stmt && $types !== '') mysqli_stmt_bind_param($stmt, $types, ...$params);
$data=[]; if($stmt){ mysqli_stmt_execute($stmt); $result=mysqli_stmt_get_result($stmt); while($row=mysqli_fetch_assoc($result)) $data[]=$row; }
include __DIR__ . '/../includes/header.php';
?>
<section class="page-shell">
  <div class="container">
    <div class="page-heading"><span class="eyebrow">PANEL ADMIN</span><h2>Data Alumni</h2><p>Panel guru untuk mencari, memfilter, dan membuka detail alumni.</p></div>
    <div class="guide-box" style="margin-bottom:24px;"><strong>Info:</strong> Foto profil siswa ikut tampil kalau alumni sudah upload foto di halaman profil.</div>
    <div class="form-card" style="margin-bottom:24px;">
      <form method="GET" class="profile-form"><div class="form-grid">
        <div class="form-group"><label>Cari Alumni</label><input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Cari NIS, nama, atau jurusan"></div>
        <div class="form-group"><label>Filter Jurusan</label><select name="jurusan"><option value="">Semua Jurusan</option><?php foreach($jurusanList as $item): ?><option value="<?php echo htmlspecialchars($item); ?>" <?php echo $jurusan===$item?'selected':''; ?>><?php echo htmlspecialchars($item); ?></option><?php endforeach; ?></select></div>
        <div class="form-group"><label>Filter Status</label><select name="status"><option value="">Semua Status</option><option value="kuliah" <?php echo $status==='kuliah'?'selected':''; ?>>Kuliah</option><option value="selesai_kuliah" <?php echo $status==='selesai_kuliah'?'selected':''; ?>>Selesai Kuliah</option><option value="bekerja" <?php echo $status==='bekerja'?'selected':''; ?>>Bekerja</option><option value="wirausaha" <?php echo $status==='wirausaha'?'selected':''; ?>>Wirausaha</option></select></div>
        <div class="form-group"><label>Tahun Lulus</label><input type="text" name="tahun" value="<?php echo htmlspecialchars($tahun); ?>" placeholder="Contoh: 2024"></div>
      </div><div class="hero-actions"><button type="submit" class="btn btn-primary">Terapkan Filter</button><a href="<?php echo base_url('guru/data_alumni.php'); ?>" class="btn btn-secondary">Reset</a></div></form>
    </div>
    <div class="table-shell">
      <table class="modern-table admin-table">
        <thead><tr><th>Foto</th><th>NIS</th><th>Nama</th><th>Jurusan</th><th>Tahun Lulus</th><th>Status</th><th class="text-center">Aksi</th></tr></thead>
        <tbody>
          <?php if(empty($data)): ?><tr><td colspan="7" class="text-center">Belum ada data yang sesuai dengan filter.</td></tr><?php else: foreach($data as $row): ?>
          <tr>
            <td><div class="admin-avatar"><?php if(!empty($row['foto_profile'])): ?><img src="<?php echo base_url($row['foto_profile']); ?>" alt="Foto <?php echo htmlspecialchars($row['nama'] ?? 'Alumni'); ?>"><?php else: ?><?php echo strtoupper(substr($row['nama'] ?? 'A',0,1)); ?><?php endif; ?></div></td>
            <td><?php echo htmlspecialchars($row['identity_code'] ?? '-'); ?></td>
            <td><?php echo htmlspecialchars($row['nama'] ?? '-'); ?></td>
            <td><?php echo htmlspecialchars($row['jurusan_sma'] ?? '-'); ?></td>
            <td><?php echo htmlspecialchars($row['lulusan_tahun'] ?? '-'); ?></td>
            <td><?php echo htmlspecialchars($row['status_pekerjaan'] ?? '-'); ?></td>
            <td class="text-center"><a href="<?php echo base_url('guru/lihat_riwayat.php?id=' . (int)$row['id']); ?>" class="btn btn-primary btn-small">Lihat Detail</a></td>
          </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
