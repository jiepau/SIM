<?php 
require_once 'config.php'; 
session_start();
if(!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: index.php'); exit;
}

// 🔥 CREATE TABLE pengeluaran
try {
   // Ganti CREATE TABLE pengeluaran:
$pdo->exec("CREATE TABLE IF NOT EXISTS pengeluaran (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kategori_id INT,
    keterangan VARCHAR(255) NOT NULL,
    nominal DECIMAL(12,0) NOT NULL,
    tanggal DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (kategori_id) REFERENCES kategori_pengeluaran(id)
)");

} catch(PDOException $e) {}

// 🔥 CREATE TABLE kategori_pengeluaran - DINAMIS!
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS kategori_pengeluaran (
        id INT PRIMARY KEY AUTO_INCREMENT,
        nama VARCHAR(100) NOT NULL,
        warna VARCHAR(20) DEFAULT 'bg-secondary',
        icon VARCHAR(50) DEFAULT 'bi-circle',
        aktif ENUM('Ya','Tidak') DEFAULT 'Ya',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // SEED 20+ KATEGORI MADRSAH
    $kategoris = [
        ['Gaji Guru', 'bg-warning', 'bi-person-badge-fill'],
        ['Gaji Tendik', 'bg-info', 'bi-person-workbag'],
        ['Listrik PLN', 'bg-primary', 'bi-lightning-charge-fill'],
        ['Air PDAM', 'bg-info', 'bi-water'],
        ['Internet/Wifi', 'bg-success', 'bi-wifi'],
        ['ATK & Alat Tulis', 'bg-secondary', 'bi-pencil-square'],
        ['Fotokopi/Print', 'bg-light text-dark', 'bi-printer-fill'],
        ['Cleaning Service', 'bg-dark', 'bi-person-clean'],
        ['Keamanan/Satpam', 'bg-danger', 'bi-shield-check'],
        ['Perawatan Gedung', 'bg-warning', 'bi-house-gear-fill'],
        ['Kegiatan Siswa', 'bg-info', 'bi-people-fill'],
        ['Lomba/Kompetisi', 'bg-success', 'bi-trophy-fill'],
        ['ZIS/Zakat', 'bg-primary', 'bi-heart-fill'],
        ['Infaq/Sedekah', 'bg-success', 'bi-hand-thumbs-up-fill'],
        ['Konsumsi/Makan', 'bg-orange', 'bi-cup-hot-fill'],
        ['Transportasi', 'bg-secondary', 'bi-bus-front-fill'],
        ['Sewa Alat', 'bg-dark', 'bi-truck-front-fill'],
        ['Perbaikan PC', 'bg-info', 'bi-laptop'],
        ['Software/Lisensi', 'bg-success', 'bi-code-slash'],
        ['Pelatihan Guru', 'bg-warning', 'bi-mortarboard-fill'],
        ['Lain-lain', 'bg-gray', 'bi-three-dots']
    ];

    foreach($kategoris as $k) {
        $pdo->prepare("INSERT IGNORE INTO kategori_pengeluaran (nama, warna, icon) VALUES (?,?,?)")
            ->execute($k);
    }
} catch(PDOException $e) {}


// 🔥 DATA QUERY - LANJUT SAMA
$bulan_ini = date('Y-m');
$total_pengeluaran_ini = 0;
$total_pemasukan_ini = 0;
$laba_rugi = 0;

try {
    $total_pengeluaran_ini = $pdo->query("SELECT COALESCE(SUM(nominal), 0) FROM pengeluaran WHERE DATE_FORMAT(tanggal, '%Y-%m') = '$bulan_ini'")->fetchColumn();
    $total_pemasukan_ini = $pdo->query("SELECT COALESCE(SUM(nominal), 0) FROM pembayaran WHERE DATE_FORMAT(tanggal, '%Y-%m') = '$bulan_ini'")->fetchColumn();
    $laba_rugi = $total_pemasukan_ini - $total_pengeluaran_ini;
} catch(PDOException $e) {
    $total_pengeluaran_ini = 0;
}

$transaksi_keluaran = [];
try {
   $transaksi_keluaran = $pdo->query("
    SELECT p.*, k.nama as nama_kategori, k.warna, k.icon 
    FROM pengeluaran p 
    LEFT JOIN kategori_pengeluaran k ON p.kategori_id = k.id
    WHERE DATE_FORMAT(p.tanggal, '%Y-%m') = '$bulan_ini'
    ORDER BY p.tanggal DESC, p.id DESC LIMIT 50
")->fetchAll();

} catch(PDOException $e) {
    $transaksi_keluaran = [];	
}
// 🔥 GET KATEGORI LIST
$kategori_list = $pdo->query("SELECT * FROM kategori_pengeluaran WHERE aktif='Ya' ORDER BY nama")->fetchAll();

// HAPUS pagination di catch - GANTI INI (SETelah query $transaksi_keluaran):

// PAGINATION LOGIC - BENAR
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
$offset = ($page - 1) * $limit;

$total_pengeluaran = count($transaksi_keluaran);
$total_pages = ceil($total_pengeluaran / $limit);
$transaksi_paginated = array_slice($transaksi_keluaran, $offset, $limit);
$start_page = max(1, $page - 2);
$end_page = min($total_pages, $page + 2);

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>📉 Pengeluaran - MTs AL WATHONIYAH 43</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
	<script>
// JAM WIB REAL-TIME - COPY KE SEMUA HALAMAN
function updateJam() {
    const sekarang = new Date();
    const options = {
        timeZone: 'Asia/Jakarta',
        hour12: false,
        hour: '2-digit',
        minute: '2-digit', 
        second: '2-digit'
    };
    const waktu = sekarang.toLocaleTimeString('id-ID', options);
    const tanggal = sekarang.toLocaleDateString('id-ID', {
        day: '2-digit',
        month: '2-digit', 
        year: 'numeric'
    });
    document.getElementById('jam_wib').textContent = tanggal + ' ' + waktu + ' WIB';
}
setInterval(updateJam, 1000); // Update tiap detik
window.onload = updateJam;
</script>

<style>
* { margin: 0; padding: 0; box-sizing: border-box; }
.sidebar { 
    width: 250px; height: 100vh; 
    background: linear-gradient(180deg, #1e3c72 0%, #2a5298 100%);
    position: fixed; top: 0; left: 0; z-index: 1000; 
    overflow-y: auto; box-shadow: 2px 0 10px rgba(0,0,0,0.1); 
    padding: 0 0 20px 0;
}
.main-content { 
    margin-left: 250px; padding: 20px; min-height: 100vh; background: #f8f9fa; 
}
.table { box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
.btn { border-radius: 8px; }
.card-stat { border:none;border-radius:15px;box-shadow:0 5px 15px rgba(0,0,0,0.1); }
.nav-link { color: white!important; padding: 8px 15px; border-radius: 5px; display: block; }
.nav-link:hover { background: rgba(255,255,255,0.1); }
</style>

</head>
<body>
<!-- SIDEBAR -->
<div class="sidebar p-3">
    <div class="text-center mb-4 pb-3 border-bottom">
        <h4 class="text-white fw-bold">🕌 MTs AL WATHONIYAH 43</h4>
        <small class="text-white-50"><?php echo strtoupper($_SESSION['role'] ?? 'USER'); ?></small>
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
                <li><a class="nav-link text-white small" href="jenis_tagihan.php">📋 Jenis Tagihan</a></li>
                <li><a class="nav-link text-white small" href="pembayaran.php">💵 Proses Bayar</a></li>
            </ul>
        </li>
        <li class="nav-item"><a class="nav-link text-white" href="tunggakan.php">⚠️ Tunggakan</a></li>
        <li class="nav-item"><a class="nav-link text-white" href="pemasukan.php">📈 Pemasukan</a></li>
        <li class="nav-item"><a class="nav-link text-white fw-bold" href="pengeluaran.php">📉 Pengeluaran</a></li>
        <li class="nav-item mt-auto"><a class="nav-link text-danger" href="logout.php">❌ Keluar</a></li>
    </ul>
</div>

    <div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="fw-bold mb-2">📉 LAPORAN PENGELUARAN</h1>
    <div>
        <span class="badge bg-success me-2">
            <i class="bi bi-clock me-1"></i><?=$jam_sekarang?> WIB
        </span>
        <span>👋 <?php echo $_SESSION['username'] ?? 'User'; ?></span>
    </div>
</div>

    <!-- sisa konten pengeluaran tetap sama -->


        <!-- STAT CARDS -->
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="card text-white bg-danger shadow-lg">
                    <div class="card-body text-center py-4">
                        <i class="bi bi-cash-stack fs-1 opacity-75 mb-3 d-block"></i>
                        <h3 class="fw-bold mb-1">Rp <?=number_format($total_pengeluaran_ini)?></h3>
                        <small class="opacity-75">Pengeluaran Januari</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-white bg-success shadow-lg">
                    <div class="card-body text-center py-4">
                        <i class="bi bi-cash-coin fs-1 opacity-75 mb-3 d-block"></i>
                        <h3 class="fw-bold mb-1">Rp <?=number_format($total_pemasukan_ini)?></h3>
                        <small class="opacity-75">Pemasukan Januari</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-white <?= $laba_rugi>=0 ? 'bg-success' : 'bg-danger' ?> shadow-lg">
                    <div class="card-body text-center py-4">
                        <i class="bi <?= $laba_rugi>=0 ? 'bi-graph-up-arrow' : 'bi-graph-down-arrow' ?> fs-1 opacity-75 mb-3 d-block"></i>
                        <h3 class="fw-bold mb-1">Rp <?=number_format($laba_rugi)?></h3>
                        <small class="opacity-75"><?= $laba_rugi>=0 ? 'Laba' : 'Rugi' ?></small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-white bg-warning shadow-lg">
                    <div class="card-body text-center py-4">
                        <i class="bi bi-receipt fs-1 opacity-75 mb-3 d-block"></i>
                        <h3 class="fw-bold mb-1"><?=count($transaksi_keluaran)?></h3>
                        <small class="opacity-75">Transaksi</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- FORM TAMBAH PENGELUARAN -->
        <div class="row mb-4">
            <div class="col-lg-8">
                <div class="card shadow-lg border-0">
                    <div class="card-header bg-primary text-white py-3">
                        <h5 class="mb-0 fw-bold"><i class="bi bi-plus-circle-fill me-2"></i>Tambah Pengeluaran Baru</h5>
                    </div>
                    <div class="card-body p-4">
                        <form method="POST" class="row g-3">
                            <div class="col-md-3">
    <label class="form-label fw-semibold">Kategori <i class="bi bi-star-fill text-warning"></i></label>
    <select name="kategori_id" class="form-select" required>
        <option value="">Pilih Kategori (<?=count($kategori_list)?> jenis)</option>
        <?php foreach($kategori_list as $k): ?>
        <option value="<?=$k['id']?>"><?=$k['nama']?></option>
        <?php endforeach; ?>
    </select>
</div>

                            <div class="col-md-2">
                                <label class="form-label fw-semibold">Tanggal</label>
                                <input type="date" name="tanggal" class="form-control" value="<?=date('Y-m-d')?>" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Nominal</label>
                                <input type="number" name="nominal" class="form-control" placeholder="2500000" min="0" step="1000" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Keterangan</label>
                                <input type="text" name="keterangan" class="form-control" placeholder="Gaji Bu Siti, Listrik PLN, dll" required>
                            </div>
                            <div class="col-12">
                                <button type="submit" name="tambah" class="btn btn-primary btn-lg px-4">
                                    <i class="bi bi-plus-circle me-2"></i>Tambah Pengeluaran
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
<!-- SEBELUM TABLE - PAGINATION CONTROL -->
<div class="row mb-3">
    <div class="col-md-6">
        <label class="form-label">Tampilkan:</label>
        <select class="form-select d-inline w-auto" style="width: 100px;" 
                onchange="window.location.href='?limit='+this.value+'&page=1'">
            <option value="10" <?= $limit==10?'selected':'' ?>>10</option>
            <option value="25" <?= $limit==25?'selected':'' ?>>25</option>
            <option value="50" <?= $limit==50?'selected':'' ?>>50</option>
            <option value="100" <?= $limit==100?'selected':'' ?>>100</option>
        </select>
        <span class="ms-2 text-muted">
            Menampilkan <?= ($offset+1) ?> - <?= min($offset+$limit, $total_pengeluaran) ?> dari <?= $total_pengeluaran ?> transaksi
        </span>
    </div>
    <div class="col-md-6 text-end">
        <!-- PAGINATION LINKS -->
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

        <!-- TABEL TRANSAKSI -->
        <div class="card shadow-lg border-0">
            <div class="card-header bg-dark text-white py-3">
                <div class="row align-items-center">
                    <div class="col">
                        <h5 class="mb-0 fw-bold">📋 Riwayat Transaksi (<?=$total_pengeluaran?>)</h5>
                    </div>
                    <div class="col-auto">
                        <button class="btn btn-sm btn-outline-light">📄 Export Excel</button>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-dark">
    <tr>
        <th width="60">#</th>
        <th width="120">Tanggal</th>
        <th width="100">Kategori</th>
        <th>Keterangan</th>
        <th width="150" class="text-end">Nominal</th>
    </tr>
</thead>

                        <tbody>
    <?php foreach($transaksi_paginated as $i => $t): ?>
    <tr>
        <td><strong><?= ($offset + $i + 1) ?></strong></td>
        <td><?= date('d/m/Y', strtotime($t['tanggal'])) ?></td>
        <td>
    <span class="badge fs-6 px-3 py-2 fw-semibold <?=$t['warna'] ?? 'bg-secondary'?>">
        <i class="bi <?=$t['icon'] ?? 'bi-circle-fill'?> me-1"></i>
        <?=$t['nama_kategori'] ?? $t['kategori']?>
    </span>
</td>

        <td><?= substr($t['keterangan'],0,35) ?><?= strlen($t['keterangan'])>35 ? '...' : '' ?></td>
        <td class="text-end fw-bold text-danger fs-6">Rp <?= number_format($t['nominal']) ?></td>
    </tr>
    <?php endforeach; ?>
    
    <?php if(empty($transaksi_keluaran)): ?>
    <tr><td colspan="5" class="text-center py-5">Belum ada data...</td></tr>
    <?php endif; ?>
</tbody>

                    </table>
					</div>
					</div>
					<!-- PAGINATION BOTTOM -->
<div class="row mt-3">
    <div class="col-md-6">
        <span class="text-muted">
            Menampilkan <?= ($offset+1) ?> - <?= min($offset+$limit, $total_pengeluaran) ?> dari <?= $total_pengeluaran ?> transaksi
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


<?php 
// FORM PROCESSOR
if(isset($_POST['tambah'])) {
    try {
        $stmt = $pdo->prepare("INSERT INTO pengeluaran (kategori_id, keterangan, nominal, tanggal) VALUES (?, ?, ?, ?)");
        $stmt->execute([$_POST['kategori_id'], $_POST['keterangan'], $_POST['nominal'], $_POST['tanggal']]);
        echo '<script>alert("✅ Pengeluaran berhasil ditambahkan!"); window.location.reload();</script>';
    } catch(PDOException $e) {
        echo '<script>alert("❌ Error: '.$e->getMessage().'")</script>';
    }
}

?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
