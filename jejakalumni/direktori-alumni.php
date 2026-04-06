<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
$keyword = trim($_GET['q'] ?? '');
$jurusan = trim($_GET['jurusan'] ?? '');
$status = trim($_GET['status'] ?? '');
$tahun = trim($_GET['tahun'] ?? '');
$rows = [];
$jurusanList = [];
$jr = mysqli_query($conn, "SELECT DISTINCT jurusan_sma FROM data_pribadi WHERE jurusan_sma <> '' ORDER BY jurusan_sma ASC");
if ($jr) while ($row = mysqli_fetch_assoc($jr)) $jurusanList[] = $row['jurusan_sma'];
$sql = "SELECT dp.alumni_id AS id, dp.nama, dp.jurusan_sma, dp.lulusan_tahun, dp.status_pekerjaan" . (ja_column_exists($conn,'data_pribadi','foto_profile') ? ", dp.foto_profile" : ", '' AS foto_profile") . " FROM data_pribadi dp WHERE dp.nama <> ''" . ja_visibility_public_clause($conn,'dp');
$types=''; $params=[];
if ($keyword !== '') { $sql .= " AND (dp.nama LIKE ? OR dp.jurusan_sma LIKE ? OR dp.status_pekerjaan LIKE ? )"; $like='%'.$keyword.'%'; $types.='sss'; array_push($params,$like,$like,$like); }
if ($jurusan !== '') { $sql .= " AND dp.jurusan_sma = ?"; $types.='s'; $params[]=$jurusan; }
if ($status !== '') { $sql .= " AND dp.status_pekerjaan = ?"; $types.='s'; $params[]=$status; }
if ($tahun !== '') { $sql .= " AND dp.lulusan_tahun = ?"; $types.='s'; $params[]=$tahun; }
$sql .= " ORDER BY dp.nama ASC";
$stmt = mysqli_prepare($conn,$sql);
if ($stmt) { if($types!=='') mysqli_stmt_bind_param($stmt,$types,...$params); mysqli_stmt_execute($stmt); $res=mysqli_stmt_get_result($stmt); while($r=mysqli_fetch_assoc($res)) $rows[]=$r; }
include __DIR__ . '/includes/header.php';
?>
<section class="page-shell">
  <div class="container">
    <div class="page-heading">
      <span class="eyebrow">DIREKTORI ALUMNI</span>
      <h2>Cari alumni berdasarkan kebutuhanmu</h2>
      <p>User bisa filter alumni berdasarkan jurusan, status, tahun lulus, atau nama.</p>
    </div>
    <div class="form-card" style="margin-bottom:24px;">
      <form method="GET" class="profile-form">
        <div class="form-grid">
          <div class="form-group"><label>Kata Kunci</label><input type="text" name="q" value="<?php echo htmlspecialchars($keyword); ?>" placeholder="Cari nama atau jurusan"></div>
          <div class="form-group"><label>Jurusan</label><select name="jurusan"><option value="">Semua Jurusan</option><?php foreach($jurusanList as $item): ?><option value="<?php echo htmlspecialchars($item); ?>" <?php echo $jurusan===$item?'selected':''; ?>><?php echo htmlspecialchars($item); ?></option><?php endforeach; ?></select></div>
          <div class="form-group"><label>Status</label><select name="status"><option value="">Semua Status</option><option value="kuliah" <?php echo $status==='kuliah'?'selected':''; ?>>Kuliah</option><option value="selesai_kuliah" <?php echo $status==='selesai_kuliah'?'selected':''; ?>>Selesai Kuliah</option><option value="bekerja" <?php echo $status==='bekerja'?'selected':''; ?>>Bekerja</option><option value="wirausaha" <?php echo $status==='wirausaha'?'selected':''; ?>>Wirausaha</option></select></div>
          <div class="form-group"><label>Tahun Lulus</label><input type="text" name="tahun" value="<?php echo htmlspecialchars($tahun); ?>" placeholder="Contoh 2018"></div>
        </div>
        <div class="hero-actions"><button type="submit" class="btn btn-primary">Cari Alumni</button><a href="<?php echo base_url('direktori-alumni.php'); ?>" class="btn btn-secondary">Reset</a></div>
      </form>
    </div>
    <div class="archive-grid">
      <?php if (empty($rows)): ?><div class="archive-item" style="grid-column:1/-1;">Belum ada data alumni yang cocok.</div><?php else: foreach($rows as $index=>$item): ?>
        <article class="archive-item">
          <a href="<?php echo base_url('detail-alumni.php?id='.(int)$item['id']); ?>" class="archive-link-wrap">
            <div class="archive-thumb <?php echo empty($item['foto_profile']) ? ($index % 3 === 0 ? 'gradient-one' : ($index % 3 === 1 ? 'gradient-two' : 'gradient-three')) : ''; ?>">
              <?php if (!empty($item['foto_profile'])): ?><img src="<?php echo base_url($item['foto_profile']); ?>" alt="Foto <?php echo htmlspecialchars($item['nama']); ?>" class="cover-img"><?php endif; ?>
            </div>
            <h3><?php echo htmlspecialchars($item['nama']); ?></h3>
            <p><?php echo htmlspecialchars(($item['jurusan_sma'] ?? '-') . ' • ' . ($item['lulusan_tahun'] ?? '-')); ?></p>
            <span class="footer-badge"><?php echo htmlspecialchars($item['status_pekerjaan'] ?? '-'); ?></span>
          </a>
        </article>
      <?php endforeach; endif; ?>
    </div>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
