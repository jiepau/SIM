<?php 
session_start();  // ← 1. TAMBAH INI!
require_once 'config.php'; 
date_default_timezone_set('Asia/Jakarta');
$tanggal_sekarang = date('d M Y');
$jam_sekarang = date('H:i');

if(!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: index.php'); exit;
}

// TAMBAH SISWA
if(isset($_POST['action']) && $_POST['action'] == 'tambah') {
    $nis = $_POST['nis'];
    $nama = $_POST['nama'];
    $kelas_id = $_POST['kelas_id'];
    $ta_id = $_POST['ta_id'];
    $wa_ortu = $_POST['wa_ortu'];
    
    $stmt = $pdo->prepare("INSERT INTO siswa (nis, nama, kelas_id, ta_id, wa_ortu) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$nis, $nama, $kelas_id, $ta_id, $wa_ortu]);
    header('Location: siswa.php?tambah=1'); exit;
}

// EDIT SISWA
if(isset($_POST['action']) && $_POST['action'] == 'edit') {
    $id = $_POST['id'];
    $nis = $_POST['nis'];
    $nama = $_POST['nama'];
    $kelas_id = $_POST['kelas_id'];
    $ta_id = $_POST['ta_id'];
    $wa_ortu = $_POST['wa_ortu'];
    
    $stmt = $pdo->prepare("UPDATE siswa SET nis=?, nama=?, kelas_id=?, ta_id=?, wa_ortu=? WHERE id=?");
    $stmt->execute([$nis, $nama, $kelas_id, $ta_id, $wa_ortu, $id]);
    header('Location: siswa.php?edit=1'); exit;  // ← 2. TAMBAH INI + `}`
}

// HAPUS SISWA
if(isset($_POST['action']) && $_POST['action'] == 'hapus') {
    $stmt = $pdo->prepare("DELETE FROM siswa WHERE id = ?");
    $stmt->execute([$_POST['id']]);
    header('Location: siswa.php?hapus=1'); exit;
}

// HAPUS SEMUA
if(isset($_POST['action']) && $_POST['action']=='hapus_semua_siswa') {
    $pdo->query("SET SESSION foreign_key_checks=0");
    $pdo->query("DELETE FROM pembayaran WHERE 1");
    $pdo->query("DELETE FROM siswa WHERE 1");
    $pdo->query("SET SESSION foreign_key_checks=1");
    header('Location: siswa.php?hapus_semua=1'); exit;
}

// DATA
$siswa = $pdo->query("SELECT s.*, k.nama_kelas, ta.nama_ta FROM siswa s 
                      LEFT JOIN kelas k ON s.kelas_id = k.id 
                      LEFT JOIN tahun_ajaran ta ON s.ta_id = ta.id 
                      ORDER BY k.nama_kelas, s.nis")->fetchAll();
$kelas = $pdo->query("SELECT * FROM kelas ORDER BY nama_kelas")->fetchAll();
$ta = $pdo->query("SELECT * FROM tahun_ajaran ORDER BY nama_ta")->fetchAll();

// PAGINATION  ← 3. Pindah KE BAWAH POST HANDLER
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
$offset = ($page - 1) * $limit;
$total_siswa = count($siswa);
$total_pages = ceil($total_siswa / $limit);
$siswa_paginated = array_slice($siswa, $offset, $limit);	
$start_page = max(1, $page - 2);
$end_page = min($total_pages, $page + 2);

// DOWNLOAD
if(isset($_GET['download'])) {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="DAFTAR_SISWA_MTs_AL-WATHONIYAH43_' . date('Y-m-d') . '.csv"');
    echo "No,NIS,Nama Siswa,Kelas,Tahun Ajaran,WA Ortu\n";
    foreach($siswa as $i => $s) {
        echo ($i+1) . ',"' . $s['nis'] . '","' . $s['nama'] . '","' . $s['nama_kelas'] . '","' . $s['nama_ta'] . '","' . $s['wa_ortu'] . '"' . "\n";
    }
    exit;
}
?>

<!-- HTML sama persis - GAK USAH UBAH! -->


<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>👥 Data Siswa - Manajemen MTs</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        .sidebar { width: 250px; height: 100vh; background: linear-gradient(180deg, #1e3c72 0%, #2a5298 100%);
            position: fixed; top: 0; left: 0; z-index: 1000; overflow-y: auto; box-shadow: 2px 0 10px rgba(0,0,0,0.1); }
        .main-content { margin-left: 250px; padding: 20px; min-height: 100vh; background: #f8f9fa; }
        .table { box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        .btn { border-radius: 8px; }
    </style>
</head>
<body>
    <!-- SIDEBAR -->
    <div class="sidebar p-3">
        <div class="text-center mb-4 pb-3 border-bottom">
            <h4 class="text-white fw-bold">🕌 MTs AL WATHONIYAH 43</h4>
            <small class="text-white-50"><?php echo strtoupper($_SESSION['role']); ?></small>
       <!-- JAM WIB -->
        <div class="mt-2 p-2 bg-primary bg-opacity-25 rounded">
            <small class="text-white-50">
                <i class="bi bi-clock me-1"></i><?=$tanggal_sekarang?> <?=$jam_sekarang?> WIB
            </small>
        </div>
    </div>
        <ul class="nav flex-column">
        <li class="nav-item"><a class="nav-link text-white" href="dashboard.php">📊 Dashboard</a></li>
        <li class="nav-item"><a class="nav-link text-white fw-bold" href="siswa.php">👥 Siswa</a></li>
        <li class="nav-item"><a class="nav-link text-white" href="kelas.php">🏫 Kelas</a></li>
        <li class="nav-item"><a class="nav-link text-white" href="tahun_ajaran.php">📅 Tahun Ajaran</a></li>
        <li class="nav-item"><a class="nav-link text-white" href="gtk.php">👨‍🏫 GTK/PTK</a></li>
        <li class="nav-item">
            <span class="nav-link text-white-50">💰 Bendahara</span>
            <ul class="nav flex-column ms-3">
                <li><a class="nav-link text-white small" href="jenis_tagihan.php">📋 Jenis Tagihan</a></li>
                <li><a class="nav-link text-white small" href="pembayaran.php">💵 Proses Bayar</a></li>
            </ul>
        </li>
        <li class="nav-item"><a class="nav-link text-white" href="tunggakan.php">⚠️ Tunggakan</a></li>
        <li class="nav-item"><a class="nav-link text-white" href="pemasukan.php">📈 Pemasukan</a></li>
        <li class="nav-item"><a class="nav-link text-white" href="pengeluaran.php">📉 Pengeluaran</a></li>
        <li class="nav-item mt-auto"><a class="nav-link text-danger" href="logout.php">❌ Keluar</a></li>
    </ul>
    </div>

    <!-- MAIN CONTENT -->
    <div class="main-content">
	        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>👥 DATA SISWA (<?php echo count($siswa); ?> siswa)</h2>
			<?php if(isset($_GET['edit'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle-fill"></i> ✅ <strong>Data siswa berhasil diupdate!</strong>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>
	<!-- TAMBAH INI - 2 ALERT BARU -->
<?php if(isset($_GET['tambah'])): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <i class="bi bi-check-circle-fill"></i> ✅ <strong>Siswa baru berhasil ditambah!</strong>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if(isset($_GET['hapus'])): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <i class="bi bi-check-circle-fill"></i> ✅ <strong>Siswa berhasil dihapus!</strong>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>
<!-- alert hapus semua sudah ada -->

			<?php if(isset($_GET['hapus_semua'])): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <i class="bi bi-check-circle-fill"></i> ✅ <strong>Semua siswa berhasil dihapus!</strong>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

            <div>
                <a href="import_siswa.php" class="btn btn-warning me-2">📊 Import Excel</a>
                <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#siswaModal">
                    ➕ Tambah Siswa
                </button>
				<a href="?download=1" class="btn btn-info me-2">
    📥 DOWNLOAD DATA SISWA
	</a>
	            </div>
        </div>
		
<!-- SEBELUM TABLE RESPONSIVE - TAMBAH PAGINATION CONTROL -->
<div class="row mb-3">
    <div class="col-md-6">
        <label class="form-label">Tampilkan:</label>
        <select class="form-select d-inline w-auto" style="width: 100px;" 
                onchange="window.location.href='?limit='+this.value+'&page=1'">
            <option value="10" <?= $limit==10?'selected':'' ?>>10</option>
            <option value="25" <?= $limit==25?'selected':'' ?>>25</option>
            <option value="50" <?= $limit==50?'selected':'' ?>>50</option>
            <option value="100" <?= $limit==100?'selected':'' ?>>100</option>
            <option value="150" <?= $limit==150?'selected':'' ?>>All</option>
        </select>
        <span class="ms-2 text-muted">
            Menampilkan <?= ($offset+1) ?> - <?= min($offset+$limit, $total_siswa) ?> dari <?= $total_siswa ?> siswa
        </span>
    </div>
    <div class="col-md-6 text-end">
        <nav>
            <ul class="pagination pagination-sm justify-content-end">
                <?php if($page > 1): ?>
                <li class="page-item">
                    <a class="page-link" href="?page=<?= $page-1 ?>&limit=<?= $limit ?>">« Prev</a>
                </li>
                <?php endif; ?>
                
                <?php for($i=1; $i<=$total_pages; $i++): ?>
                <li class="page-item <?= $i==$page ? 'active' : '' ?>">
                    <a class="page-link" href="?page=<?= $i ?>&limit=<?= $limit ?>"><?= $i ?></a>
                </li>
                <?php endfor; ?>
                
                <?php if($page < $total_pages): ?>
                <li class="page-item">
                    <a class="page-link" href="?page=<?= $page+1 ?>&limit=<?= $limit ?>">Next »</a>
                </li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
</div>

<!-- HAPUS SEMUA SISWA -->
<?php 
$siswa_count = $pdo->query("SELECT COUNT(*) FROM siswa")->fetchColumn();
if($siswa_count > 0): 
?>
<div class="alert alert-danger mb-4">
    <h5><i class="bi bi-exclamation-triangle"></i> ⚠️ Total Siswa: <?=$siswa_count?> orang</h5>
    <form method="POST" style="display:inline;" 
          onsubmit="return confirm('🗑️ HAPUS SEMUA <?=$siswa_count?> SISWA?⚠️ DATA PEMBAYARAN JUGA TERHAPUS!')">
        <input type="hidden" name="action" value="hapus_semua_siswa">
        <button type="submit" class="btn btn-danger btn-lg">
            <i class="bi bi-trash3-fill"></i> Hapus Semua Siswa (<?=$siswa_count?>)
        </button>
    </form>
    <small class="text-muted d-block mt-2">
        ⚠️ <strong>HAPUS SISWA = HAPUS PEMBAYARAN + TUNGGKAN JUGA!</strong>
    </small>
</div>
<?php endif; ?>


        <!-- TABLE PAGINATED -->
<div class="table-responsive">
    <table class="table table-hover table-striped">
        <thead class="table-dark">
            <tr>
                <th>#</th>
                <th>NIS</th>
                <th>Nama Siswa</th>
                <th>Kelas</th>
                <th>TA</th>
                <th>WA Ortu</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($siswa_paginated as $i => $s): ?>
            <tr>
                <td><?= ($offset + $i + 1) ?></td>
                <td><strong><?= $s['nis'] ?></strong></td>
                <td><?= $s['nama'] ?></td>
                <td><span class="badge bg-primary"><?= $s['nama_kelas'] ?></span></td>
                <td><span class="badge bg-info"><?= $s['nama_ta'] ?></span></td>
                <td>
                    <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $s['wa_ortu']) ?>" 
                       class="btn btn-sm btn-success" target="_blank">
                        <i class="bi bi-whatsapp"></i> <?= $s['wa_ortu'] ?>
                    </a>
                </td>
                <td>
                    <button class="btn btn-sm btn-primary me-1" data-bs-toggle="modal" 
                        data-bs-target="#editSiswaModal" onclick="editSiswa(<?= $s['id'] ?>, '<?= $s['nis'] ?>', '<?= $s['nama'] ?>', <?= $s['kelas_id'] ?>, <?= $s['ta_id'] ?>, '<?= $s['wa_ortu'] ?>')">
                        <i class="bi bi-pencil"></i>
                    </button>
                    <form method="POST" style="display:inline;" onsubmit="return confirm('Hapus siswa <?= $s['nama'] ?>?')">
                        <input type="hidden" name="action" value="hapus">
                        <input type="hidden" name="id" value="<?= $s['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-danger">
                            <i class="bi bi-trash"></i>
                        </button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- PAGINATION BOTTOM -->
<div class="row mt-3">
    <div class="col-md-6">
        <span class="text-muted">
            Menampilkan <?= ($offset+1) ?> - <?= min($offset+$limit, $total_siswa) ?> dari <?= $total_siswa ?> siswa
        </span>
    </div>
    <div class="col-md-6 text-end">
        <nav>
            <ul class="pagination pagination-sm justify-content-end">
                <?php if($page > 1): ?>
                <li class="page-item"><a class="page-link" href="?page=<?= $page-1 ?>&limit=<?= $limit ?>">« Prev</a></li>
                <?php endif; ?>
                <?php for($i=$start_page; $i<=$end_page; $i++): ?>
                <li class="page-item <?= $i==$page ? 'active' : '' ?>">
                    <a class="page-link" href="?page=<?= $i ?>&limit=<?= $limit ?>"><?= $i ?></a>
                </li>
                <?php endfor; ?>
                <?php if($page < $total_pages): ?>
                <li class="page-item"><a class="page-link" href="?page=<?= $page+1 ?>&limit=<?= $limit ?>">Next »</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
</div>

    <!-- MODAL TAMBAH SISWA -->
    <div class="modal fade" id="siswaModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title">➕ Tambah Siswa Baru</h5>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="tambah">
                        <div class="mb-3">
                            <label class="form-label">NIS</label>
                            <input type="text" name="nis" class="form-control" maxlength="10" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Nama Siswa</label>
                            <input type="text" name="nama" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Kelas</label>
                            <select name="kelas_id" class="form-select" required>
                                <option value="">Pilih Kelas</option>
                                <?php foreach($kelas as $k): ?>
                                <option value="<?= $k['id'] ?>"><?= $k['nama_kelas'] ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Tahun Ajaran</label>
                            <select name="ta_id" class="form-select" required>
                                <option value="">Pilih TA</option>
                                <?php foreach($ta as $t): ?>
                                <option value="<?= $t['id'] ?>"><?= $t['nama_ta'] ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">WA Ortu</label>
                            <input type="text" name="wa_ortu" class="form-control" placeholder="081234567890">
                        </div>
                    </div>
                    <div class="modal-footer">
    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
    <button type="submit" class="btn btn-warning">💾 Tambah Siswa</button>
</div>

                </form>
            </div>
        </div>
    </div>

    <!-- MODAL EDIT SISWA -->
    <div class="modal fade" id="editSiswaModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title">✏️ Edit Siswa</h5>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="edit">
<input type="hidden" name="id" id="edit_id">

                        <div class="mb-3">
                            <label class="form-label">NIS</label>
                            <input type="text" name="nis" id="edit_nis" class="form-control" maxlength="10" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Nama Siswa</label>
                            <input type="text" name="nama" id="edit_nama" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Kelas</label>
                            <select name="kelas_id" id="edit_kelas" class="form-select" required>
                                <option value="">Pilih Kelas</option>
                                <?php foreach($kelas as $k): ?>
                                <option value="<?= $k['id'] ?>"><?= $k['nama_kelas'] ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Tahun Ajaran</label>
                            <select name="ta_id" id="edit_ta" class="form-select" required>
                                <option value="">Pilih TA</option>
                                <?php foreach($ta as $t): ?>
                                <option value="<?= $t['id'] ?>"><?= $t['nama_ta'] ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">WA Ortu (UPDATE)</label>
                            <input type="text" name="wa_ortu" id="edit_wa" class="form-control" placeholder="081234567890">
                            <small class="text-muted">Klik WA untuk chat langsung</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-warning">💾 Update Data</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
function editSiswa(id, nis, nama, kelas_id, ta_id, wa_ortu) {
    document.getElementById('edit_id').value = id;
    document.getElementById('edit_nis').value = nis;
    document.getElementById('edit_nama').value = nama;
    document.getElementById('edit_kelas').value = kelas_id;
    document.getElementById('edit_ta').value = ta_id;
    document.getElementById('edit_wa').value = wa_ortu;
}

// Tutup modal + reload setelah update
document.getElementById('editSiswaModal').addEventListener('submit', function() {
    setTimeout(function() {
        var myModal = bootstrap.Modal.getInstance(document.getElementById('editSiswaModal'));
        myModal.hide();
        location.reload();
    }, 500);
});
</script>

</body>
</html>
