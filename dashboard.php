<?php 
require_once 'config.php'; 
session_start();
if(!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: index.php'); exit;
}

// 🔥 AUTO CREATE/UPDATE SEMUA TABEL - ZERO ERROR
try {
    // Tabel siswa
    $pdo->exec("CREATE TABLE IF NOT EXISTS siswa (
        id INT PRIMARY KEY AUTO_INCREMENT, nama VARCHAR(255), nis VARCHAR(50),
        kelas_id INT, status ENUM('aktif','lulus','pindah') DEFAULT 'aktif',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    // Tabel kelas
    $pdo->exec("CREATE TABLE IF NOT EXISTS kelas (
        id INT PRIMARY KEY AUTO_INCREMENT, nama_kelas VARCHAR(100),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    // Tabel gtk
    $pdo->exec("CREATE TABLE IF NOT EXISTS gtk (
        id INT PRIMARY KEY AUTO_INCREMENT, nama VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    // Tabel tahun_ajaran
    $pdo->exec("CREATE TABLE IF NOT EXISTS tahun_ajaran (
        id INT PRIMARY KEY AUTO_INCREMENT, nama VARCHAR(100), aktif ENUM('Ya','Tidak') DEFAULT 'Ya',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    // Fix pembayaran: jumlah → nominal
    $pdo->exec("ALTER TABLE pembayaran ADD COLUMN IF NOT EXISTS nominal DECIMAL(12,0)");
    $pdo->exec("UPDATE pembayaran SET nominal=jumlah WHERE nominal IS NULL AND jumlah IS NOT NULL");
    
    // Fix pengeluaran: jumlah → nominal  
    $pdo->exec("ALTER TABLE pengeluaran ADD COLUMN IF NOT EXISTS nominal DECIMAL(12,0)");
    $pdo->exec("UPDATE pengeluaran SET nominal=jumlah WHERE nominal IS NULL AND jumlah IS NOT NULL");
    
    // Tabel tagihan
    $pdo->exec("CREATE TABLE IF NOT EXISTS tagihan (
        id INT PRIMARY KEY AUTO_INCREMENT, siswa_id INT, nominal DECIMAL(12,0), sisa DECIMAL(12,0) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
} catch(PDOException $e) {}

// 🔥 DATA DASHBOARD - BULLETPROOF
$total_siswa = 0; $total_kelas = 0; $total_gtk = 0; $total_semester = 0;
$total_pemasukan = 0; $total_pengeluaran = 0; $total_sisa = 0;

try {
    $total_siswa = $pdo->query("SELECT COUNT(*) FROM siswa WHERE status='aktif'")->fetchColumn() ?: 0;
    $total_kelas = $pdo->query("SELECT COUNT(*) FROM kelas")->fetchColumn() ?: 0;
    $total_gtk = $pdo->query("SELECT COUNT(*) FROM gtk")->fetchColumn() ?: 0;
    $total_semester = $pdo->query("SELECT COUNT(*) FROM tahun_ajaran WHERE aktif='Ya'")->fetchColumn() ?: 0;
    $total_pemasukan = $pdo->query("SELECT COALESCE(SUM(nominal),0) FROM pembayaran")->fetchColumn() ?: 0;
    $total_pengeluaran = $pdo->query("SELECT COALESCE(SUM(nominal),0) FROM pengeluaran")->fetchColumn() ?: 0;
    $total_sisa = $pdo->query("SELECT COALESCE(SUM(sisa),0) FROM tagihan")->fetchColumn() ?: 0;
} catch(PDOException $e) {}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>📊 Dashboard - MTs AL WATHONIYAH 43</title>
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
.main-content { 
    margin-left: 250px; padding: 50px; min-height: 100vh; background: #f8f9fa; 
}
.table { box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
.btn { border-radius: 8px; }
.card-stat { border:none;border-radius:15px;box-shadow:0 5px 15px rgba(0,0,0,0.1); }
</style>

</head>
<body>
    <!-- SIDEBAR -->
    <!-- SIDEBAR - SAMA PERSIS siswa.php -->
<div class="sidebar p-3">
    <div class="text-center mb-4 pb-3 border-bottom">
        <h7 class="text-white fw-bold">MTs AL WATHONIYAH 43</h7>
		<small class="text-white-50"><?php echo strtoupper($_SESSION['role'] ?? 'USER'); ?></small>
		<!-- JAM WIB -->
        <div class="mt-2 p-2 bg-primary bg-opacity-25 rounded">
            <small class="text-white-50">
                <i class="bi bi-clock me-1"></i><?=$tanggal_sekarang?> <?=$jam_sekarang?> WIB
            </small>
        </div>
    </div>
    <ul class="nav flex-column">
        <li class="nav-item"><a class="nav-link text-white fw-bold" href="dashboard.php">📊 Dashboard</a></li>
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
        <li class="nav-item"><a class="nav-link text-white" href="pengeluaran.php">📉 Pengeluaran</a></li>
        <li class="nav-item mt-auto"><a class="nav-link text-danger" href="logout.php">❌ Keluar</a></li>
    </ul>
</div>



    <!-- MAIN CONTENT -->
    <div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="fw-bold mb-0">📊 DASHBOARD UTAMA</h1>
    <div>
        <span class="badge bg-success me-2">
            <i class="bi bi-clock me-1"></i><?=$jam_sekarang?> WIB
        </span>
        <span>👋 <?php echo $_SESSION['username'] ?? 'User'; ?></span>
    </div>
</div>

        

        <!-- STAT CARDS -->
        <div class="row g-4 mb-5">
            <div class="col-lg-3 col-md-6">
                <div class="card card-stat text-white bg-primary h-100">
                    <div class="card-body text-center py-4">
                        <i class="bi bi-people-fill fs-1 opacity-75 mb-3"></i>
                        <h2 class="fw-bold mb-1"><?php echo number_format($total_siswa); ?></h2>
                        <h5 class="mb-0">👥 Siswa Aktif</h5>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="card card-stat text-white bg-success h-100">
                    <div class="card-body text-center py-4">
                        <i class="bi bi-building-fill fs-1 opacity-75 mb-3"></i>
                        <h2 class="fw-bold mb-1"><?php echo number_format($total_kelas); ?></h2>
                        <h5 class="mb-0">🏫 Total Kelas</h5>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="card card-stat text-white bg-info h-100">
                    <div class="card-body text-center py-4">
                        <i class="bi bi-calendar-check-fill fs-1 opacity-75 mb-3"></i>
                        <h2 class="fw-bold mb-1"><?php echo number_format($total_semester); ?></h2>
                        <h5 class="mb-0">📅 Semester Aktif</h5>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="card card-stat text-white bg-warning text-dark h-100">
                    <div class="card-body text-center py-4">
                        <i class="bi bi-person-badge-fill fs-1 mb-3"></i>
                        <h2 class="fw-bold mb-1"><?php echo number_format($total_gtk); ?></h2>
                        <h5 class="mb-0">👨‍🏫 Guru/Tendik</h5>
                    </div>
                </div>
            </div>
        </div>

        <!-- KEUANGAN -->
        <div class="row g-4 mb-5">
            <div class="col-lg-4 col-md-6">
                <div class="card card-stat text-white bg-success h-100">
                    <div class="card-body text-center py-4">
                        <i class="bi bi-cash-coin fs-1 opacity-75 mb-3"></i>
                        <h2 class="fw-bold mb-1">Rp <?=number_format($total_pemasukan)?></h2>
                        <h5 class="mb-0">📈 Total Pemasukan</h5>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 col-md-6">
                <div class="card card-stat text-white bg-danger h-100">
                    <div class="card-body text-center py-4">
                        <i class="bi bi-cash-stack fs-1 opacity-75 mb-3"></i>
                        <h2 class="fw-bold mb-1">Rp <?=number_format($total_pengeluaran)?></h2>
                        <h5 class="mb-0">📉 Total Pengeluaran</h5>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 col-md-6">
                <div class="card card-stat text-white bg-warning text-dark h-100">
                    <div class="card-body text-center py-4">
                        <i class="bi bi-exclamation-triangle fs-1 mb-3"></i>
                        <h2 class="fw-bold mb-1">Rp <?=number_format($total_sisa)?></h2>
                        <h5 class="mb-0">⚠️ Total Piutang</h5>
                    </div>
                </div>
            </div>
        </div>

        <!-- QUICK ACTIONS -->
        <div class="row g-4">
            <div class="col-md-4"><div class="card border-primary h-100"><div class="card-body text-center py-4"><i class="bi bi-people fs-2 text-primary mb-3"></i><h5>Kelola Siswa</h5><a href="siswa.php" class="btn btn-primary w-100">📋 Data Siswa</a></div></div></div>
            <div class="col-md-4"><div class="card border-success h-100"><div class="card-body text-center py-4"><i class="bi bi-building fs-2 text-success mb-3"></i><h5>Kelola Kelas</h5><a href="kelas.php" class="btn btn-success w-100">🏫 Kelas</a></div></div></div>
            <div class="col-md-4"><div class="card border-info h-100"><div class="card-body text-center py-4"><i class="bi bi-cash-coin fs-2 text-info mb-3"></i><h5>Keuangan</h5><a href="pembayaran.php" class="btn btn-info w-100">💰 SPP</a></div></div></div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
