<?php require_once 'config.php'; 
if(!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: index.php'); exit;
}

// TAMBAH KELAS
if(isset($_POST['action']) && $_POST['action'] == 'tambah') {
    $nama_kelas = $_POST['nama_kelas'];
    $stmt = $pdo->prepare("INSERT INTO kelas (nama_kelas) VALUES (?)");
    $stmt->execute([$nama_kelas]);
}

// EDIT KELAS
if(isset($_POST['action']) && $_POST['action'] == 'edit') {
    $id = $_POST['id'];
    $nama_kelas = $_POST['nama_kelas'];
    $stmt = $pdo->prepare("UPDATE kelas SET nama_kelas = ? WHERE id = ?");
    $stmt->execute([$nama_kelas, $id]);
}

// HAPUS KELAS
if(isset($_POST['action']) && $_POST['action'] == 'hapus') {
    $stmt = $pdo->prepare("DELETE FROM kelas WHERE id = ?");
    $stmt->execute([$_POST['id']]);
}

// AMBIL DATA KELAS
$kelas = $pdo->query("SELECT * FROM kelas ORDER BY nama_kelas")->fetchAll();
$total_siswa_per_kelas = $pdo->query("
    SELECT k.nama_kelas, COUNT(s.id) as jml_siswa 
    FROM kelas k 
    LEFT JOIN siswa s ON k.id = s.kelas_id 
    GROUP BY k.id 
    ORDER BY k.nama_kelas
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🏫 Data Kelas - Manajemen MTs</title>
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
        .badge { font-size: 0.9em; }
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
        <li class="nav-item"><a class="nav-link text-white fw-bold" href="kelas.php">🏫 Kelas</a></li>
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
            <h2>🏫 DATA KELAS (<?php echo count($kelas); ?> kelas)</h2>
            <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#kelasModal">
                ➕ Tambah Kelas
            </button>
        </div>

        <div class="table-responsive">
            <table class="table table-hover table-striped">
                <thead class="table-dark">
                    <tr>
                        <th>#</th>
                        <th>Nama Kelas</th>
                        <th>Jumlah Siswa</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($kelas as $i => $k): ?>
                    <tr>
                        <td><?= $i+1 ?></td>
                        <td>
                            <strong><?= $k['nama_kelas'] ?></strong>
                            <br><small class="text-muted">Dibuat: <?= date('d/m/Y', strtotime($k['created_at'])) ?></small>
                        </td>
                        <td>
                            <?php 
                            $jml = 0;
                            foreach($total_siswa_per_kelas as $stat) {
                                if($stat['nama_kelas'] == $k['nama_kelas']) {
                                    $jml = $stat['jml_siswa'];
                                    break;
                                }
                            }
                            ?>
                            <span class="badge <?= $jml > 0 ? 'bg-success' : 'bg-secondary' ?>">
                                <?= $jml ?> siswa
                            </span>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-primary me-1" data-bs-toggle="modal" 
                                data-bs-target="#editKelasModal" onclick="editKelas(<?= $k['id'] ?>, '<?= $k['nama_kelas'] ?>')">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Hapus kelas <?= $k['nama_kelas'] ?>? Siswa akan ikut terhapus!')">
                                <input type="hidden" name="action" value="hapus">
                                <input type="hidden" name="id" value="<?= $k['id'] ?>">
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

    <!-- MODAL TAMBAH KELAS -->
    <div class="modal fade" id="kelasModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title">➕ Tambah Kelas Baru</h5>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="tambah">
                        <div class="mb-3">
                            <label class="form-label">Nama Kelas</label>
                            <input type="text" name="nama_kelas" class="form-control" 
                                placeholder="Contoh: X-1, X-2" required>
                            <small class="text-muted">Kelas akan muncul otomatis di dropdown Siswa</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success">💾 Simpan Kelas</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL EDIT KELAS -->
    <div class="modal fade" id="editKelasModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title">✏️ Edit Kelas</h5>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="edit" id="edit_id">
                        <div class="mb-3">
                            <label class="form-label">Nama Kelas</label>
                            <input type="text" name="nama_kelas" id="edit_nama" class="form-control" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-warning">💾 Update Kelas</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editKelas(id, nama) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_nama').value = nama;
        }
    </script>
</body>
</html>
