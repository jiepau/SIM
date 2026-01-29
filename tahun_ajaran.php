<?php require_once 'config.php'; 
if(!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: index.php'); exit;
}

// TAMBAH TAHUN AJARAN
if(isset($_POST['action']) && $_POST['action'] == 'tambah') {
    $nama_ta = $_POST['nama_ta'];
    $aktif = $_POST['aktif'];
    $stmt = $pdo->prepare("INSERT INTO tahun_ajaran (nama_ta, aktif) VALUES (?, ?)");
    $stmt->execute([$nama_ta, $aktif]);
}

// SET AKTIF
if(isset($_POST['action']) && $_POST['action'] == 'set_aktif') {
    // NON-AKTIFKAN SEMUA DULU
    $pdo->exec("UPDATE tahun_ajaran SET aktif = 'Tidak'");
    // AKTIFKAN YANG DIPILIH
    $stmt = $pdo->prepare("UPDATE tahun_ajaran SET aktif = 'Ya' WHERE id = ?");
    $stmt->execute([$_POST['id']]);
}

// HAPUS TA
if(isset($_POST['action']) && $_POST['action'] == 'hapus') {
    $stmt = $pdo->prepare("DELETE FROM tahun_ajaran WHERE id = ?");
    $stmt->execute([$_POST['id']]);
}

// DATA TAHUN AJARAN + STATISTIK
$ta_list = $pdo->query("
    SELECT ta.*, 
           COUNT(s.id) as jml_siswa,
           COUNT(t.id) as jml_tagihan 
    FROM tahun_ajaran ta 
    LEFT JOIN siswa s ON ta.id = s.ta_id
    LEFT JOIN tagihan t ON s.id = t.siswa_id
    GROUP BY ta.id 
    ORDER BY ta.nama_ta DESC
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>📅 Tahun Ajaran - Manajemen MTs</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        .sidebar { 
            width: 250px; height: 100vh; 
            background: linear-gradient(180deg, #1e3c72 0%, #2a5298 100%);
            position: fixed; top: 0; left: 0; z-index: 1000; 
            overflow-y: auto; box-shadow: 2px 0 10px rgba(0,0,0,0.1); 
        }
        .main-content { margin-left: 250px; padding: 20px; min-height: 100vh; background: #f8f9fa; }
        .table { box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        .btn { border-radius: 8px; }
        .status-aktif { background: #d4edda !important; color: #155724; }
        .status-tidak { background: #f8d7da !important; color: #721c24; }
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
        <li class="nav-item"><a class="nav-link text-white fw-bold" href="tahun_ajaran.php">📅 Tahun Ajaran</a></li>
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
            <h2>📅 TAHUN AJARAN (<?php echo count($ta_list); ?> semester)</h2>
            <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#taModal">
                ➕ Tambah TA
            </button>
        </div>

        <div class="table-responsive">
            <table class="table table-hover table-striped">
                <thead class="table-dark">
                    <tr>
                        <th>#</th>
                        <th>Tahun Ajaran</th>
                        <th>Status</th>
                        <th>Siswa</th>
                        <th>Tagihan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($ta_list as $i => $ta): ?>
                    <tr>
                        <td><?= $i+1 ?></td>
                        <td><strong><?= $ta['nama_ta'] ?></strong></td>
                        <td>
                            <span class="badge <?= $ta['aktif']=='Ya' ? 'status-aktif' : 'status-tidak' ?>">
                                <?= $ta['aktif'] ?>
                            </span>
                        </td>
                        <td><span class="badge bg-info"><?= $ta['jml_siswa'] ?> siswa</span></td>
                        <td><span class="badge bg-warning"><?= $ta['jml_tagihan'] ?> tagihan</span></td>
                        <td>
                            <?php if($ta['aktif']=='Tidak'): ?>
                            <form method="POST" style="display:inline">
                                <input type="hidden" name="action" value="set_aktif">
                                <input type="hidden" name="id" value="<?= $ta['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-success me-1">
                                    <i class="bi bi-star"></i> Aktifkan
                                </button>
                            </form>
                            <?php endif; ?>
                            
                            <form method="POST" style="display:inline" 
                                onsubmit="return confirm('Hapus <?= $ta['nama_ta'] ?>? Data siswa akan ikut terhapus!')">
                                <input type="hidden" name="action" value="hapus">
                                <input type="hidden" name="id" value="<?= $ta['id'] ?>">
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
    </div>

    <!-- MODAL TAMBAH TA -->
    <div class="modal fade" id="taModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title">➕ Tambah Tahun Ajaran</h5>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="tambah">
                        <div class="mb-3">
                            <label class="form-label">Tahun Ajaran</label>
                            <input type="text" name="nama_ta" class="form-control" 
                                placeholder="Contoh: 2026/2027 GANJIL" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select name="aktif" class="form-select">
                                <option value="Ya">✅ AKTIF</option>
                                <option value="Tidak">⏸️ Tidak Aktif</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success">💾 Simpan TA</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
