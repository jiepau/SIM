<?php 
require_once 'config.php'; 
if(!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: index.php'); exit;
}

// TAMBAH
if(isset($_POST['action']) && $_POST['action']=='tambah') {
    $nama = $_POST['nama']; 
    $nominal = $_POST['nominal']; 
    $keterangan = $_POST['keterangan']??'';
    $stmt = $pdo->prepare("INSERT INTO jenis_tagihan (nama, nominal, kelas_id) VALUES (?, ?, ?)");
$stmt->execute([$nama, $nominal, $_POST['kelas_id']]);

}

// EDIT
if(isset($_POST['action']) && $_POST['action']=='edit') {
    $id = $_POST['id'];
    $nama = $_POST['nama']; 
    $nominal = $_POST['nominal']; 
    $keterangan = $_POST['keterangan']??'';
    $stmt = $pdo->prepare("UPDATE jenis_tagihan SET nama=?,nominal=?,keterangan=? WHERE id=?");
    $stmt->execute([$nama,$nominal,$keterangan,$id]);
}

// HAPUS
if(isset($_GET['delete'])) {
    $id = $_GET['delete'];
    
    // CEK ADA PEMBAYARAN APAKAH?
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM pembayaran WHERE jenis_tagihan_id=?");
    $stmt->execute([$id]);
    $pembayaran_count = $stmt->fetchColumn();
    
    if($pembayaran_count > 0) {
        $_SESSION['error'] = "❌ TIDAK BISA HAPUS! Ada $pembayaran_count pembayaran.";
    } else {
        $pdo->prepare("DELETE FROM jenis_tagihan WHERE id=?")->execute([$id]);
        $_SESSION['success'] = "✅ Tagihan terhapus!";
    }
    header('Location: jenis_tagihan.php');
    exit;
}


$tagihan = $pdo->query("SELECT jt.*, k.nama_kelas FROM jenis_tagihan jt LEFT JOIN kelas k ON jt.kelas_id = k.id ORDER BY jt.nominal DESC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>💰 Jenis Tagihan - MTs AL WATHONIYAH 43</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        .sidebar { width: 250px; height: 100vh; background: linear-gradient(180deg, #1e3c72 0%, #2a5298 100%);
            position: fixed; top: 0; left: 0; z-index: 1000; overflow-y: auto; box-shadow: 2px 0 10px rgba(0,0,0,0.1); }
        .main-content { margin-left: 250px; padding: 20px; min-height: 100vh; background: #f8f9fa; }
        .table { box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        .btn { border-radius: 8px; }
        .nominal { font-size: 1.2rem; font-weight: bold; }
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
            <li class="nav-item"><a class="nav-link text-white" href="siswa.php">👥 Siswa</a></li>
            <li class="nav-item"><a class="nav-link text-white" href="kelas.php">🏫 Kelas</a></li>
            <li class="nav-item"><a class="nav-link text-white" href="tahun_ajaran.php">📅 Tahun Ajaran</a></li>
            <li class="nav-item"><a class="nav-link text-white" href="gtk.php">👨‍🏫 GTK/PTK</a></li>
            <li class="nav-item">
                <span class="nav-link text-white-50">💰 Bendahara</span>
                <ul class="nav flex-column ms-3">
                    <li><a class="nav-link text-white small fw-bold" href="jenis_tagihan.php">📋 Jenis Tagihan</a></li>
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
	<!-- ===== COPY INI ===== -->
    <?php if(isset($_SESSION['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        ✅ <?=$_SESSION['success']?>
        <button class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php unset($_SESSION['success']); endif; ?>

    <?php if(isset($_SESSION['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        ❌ <?=$_SESSION['error']?>
        <button class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php unset($_SESSION['error']); endif; ?>
    <!-- ===== SAMPE SINI ===== -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>💰 JENIS TAGIHAN (<?=count($tagihan)?> jenis)</h2>
            <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#tagihanModal">
                ➕ Tambah Tagihan
            </button>
        </div>

        <div class="table-responsive">
            <table class="table table-hover table-striped">
                <thead class="table-dark">
                    <tr>
                        <th>#</th>
                        <th>Nama Tagihan</th>
						<th>Kelas</th>
                        <th class="text-end">Nominal</th>
                        <th>Keterangan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($tagihan as $i=>$t): ?>
                    <tr>
                        <td><?=$i+1?></td>
<td><strong><?=$t['nama']?></strong></td>
<td>
    <?php if($t['kelas_id']): ?>
        <span class="badge bg-primary"><?=$t['nama_kelas']?></span>
    <?php else: ?>
        <span class="badge bg-secondary">Semua Kelas</span>
    <?php endif; ?>
</td>
                        <td class="text-end nominal text-success">Rp <?=number_format($t['nominal'])?></td>
                        <td><?=$t['keterangan'] ?: '-'?></td>
                        <td>
    <!-- EDIT -->
    <button class="btn btn-sm btn-primary me-1" data-bs-toggle="modal" data-bs-target="#editModal" 
        onclick="editTagihan(<?=$t['id']?>, '<?=$t['nama']?>', '<?=$t['nominal']?>', '<?=addslashes($t['keterangan'])?>')">
        <i class="bi bi-pencil"></i>
    </button>
    
    <!-- DELETE (HANYA 1 TOMBOL KECIL) -->
    <a href="?delete=<?=$t['id']?>" class="btn btn-sm btn-danger" 
       onclick="return confirm('Hapus <?=$t['nama']?>?')">
        <i class="bi bi-trash"></i>
    </a>
</td>

                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- MODAL TAMBAH -->
    <div class="modal fade" id="tagihanModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title">➕ Tambah Jenis Tagihan</h5>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="tambah">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Nama Tagihan <span class="text-danger">*</span></label>
                            <input name="nama" class="form-control" required placeholder="SPP Bulanan">
                        </div>
						<!-- FORM TAMBAH JENIS TAGIHAN -->
<div class="mb-3">
    <label>Kelas:</label>
    <select name="kelas_id" class="form-select" required>
        <option value="">Pilih Kelas</option>
        <?php 
        $kelas = $pdo->query("SELECT id, nama_kelas FROM kelas ORDER BY nama_kelas")->fetchAll();
        foreach($kelas as $k): ?>
        <option value="<?=$k['id']?>"><?=$k['nama_kelas']?></option>
        <?php endforeach; ?>
    </select>
</div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Nominal (Rp) <span class="text-danger">*</span></label>
                            <input name="nominal" type="number" class="form-control" required placeholder="50000" min="0">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Keterangan</label>
                            <textarea name="keterangan" class="form-control" rows="2" placeholder="Bayar setiap bulan"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success">💾 Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL EDIT -->
    <div class="modal fade" id="editModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title">✏️ Edit Tagihan</h5>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="id" id="edit_id">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Nama Tagihan <span class="text-danger">*</span></label>
                            <input name="nama" id="edit_nama" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Nominal (Rp) <span class="text-danger">*</span></label>
                            <input name="nominal" id="edit_nominal" type="number" class="form-control" required min="0">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Keterangan</label>
                            <textarea name="keterangan" id="edit_ket" class="form-control" rows="2"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-warning">💾 Update</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function editTagihan(id, nama, nominal, keterangan) {
        document.getElementById('edit_id').value = id;
        document.getElementById('edit_nama').value = nama;
        document.getElementById('edit_nominal').value = nominal;
        document.getElementById('edit_ket').value = keterangan;
    }
    </script>
</body>
</html>
