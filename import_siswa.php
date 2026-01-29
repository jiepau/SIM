<?php require_once 'config.php'; 
if(!isset($_SESSION['loggedin'])) header('Location: index.php');

// DOWNLOAD TEMPLATE
if(isset($_GET['download'])) {
    $filename = 'template_siswa.csv';
    $data = "NIS,Nama,Kelas,Tahun Ajaran,WA Ortu\n";
    $data .= "001,Ahmad Fauzi,VIII-1,2025/2026 GANJIL,081234567890\n";
    $data .= "002,Fatimah Zahra,IX-1,2025/2026 GANJIL,081234567891\n";
    $data .= "003,Muhammad Riziqi,VII,2025/2026 GANJIL,081234567892\n";
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    echo $data;
    exit;
}

// IMPORT CSV
if(isset($_FILES['excel_file'])) {
    $file = $_FILES['excel_file']['tmp_name'];
    $handle = fopen($file, "r");
    fgetcsv($handle); // Skip header
    
    $success_count = 0;
    while(($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
        $nis = trim($data[0]);
        $nama = trim($data[1]);
        $kelas_nama = trim($data[2]);
        $ta_nama = trim($data[3]);
        $wa_ortu = trim($data[4]);
        
        $kelas = $pdo->prepare("SELECT id FROM kelas WHERE nama_kelas = ?");
        $kelas->execute([$kelas_nama]);
        $kelas_id = $kelas->fetchColumn();
        
        $ta = $pdo->prepare("SELECT id FROM tahun_ajaran WHERE nama_ta = ?");
        $ta->execute([$ta_nama]);
        $ta_id = $ta->fetchColumn();
        
        if($kelas_id && $ta_id) {
            $stmt = $pdo->prepare("INSERT IGNORE INTO siswa (nis, nama, kelas_id, ta_id, wa_ortu) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$nis, $nama, $kelas_id, $ta_id, $wa_ortu]);
            $success_count++;
        }
    }
    fclose($handle);
    $total_siswa = $pdo->query("SELECT COUNT(*) FROM siswa")->fetchColumn();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>📊 Import Siswa Excel </title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        .sidebar { width: 250px; height: 100vh; background: linear-gradient(180deg, #1e3c72 0%, #2a5298 100%);
            position: fixed; top: 0; left: 0; z-index: 1000; overflow-y: auto; box-shadow: 2px 0 10px rgba(0,0,0,0.1); }
        .main-content { margin-left: 250px; padding: 20px; min-height: 100vh; background: #f8f9fa; }
    </style>
</head>
<body>
    <!-- SIDEBAR SAMA -->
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

    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>📊 IMPORT EXCEL SISWA</h2>
            <a href="siswa.php" class="btn btn-secondary">← Kembali</a>
        </div>

        <?php if(isset($success_count)): ?>
        <div class="alert alert-success">
            ✅ <strong><?php echo $success_count; ?> siswa</strong> berhasil diimport! 
            Total: <strong><?php echo $total_siswa; ?></strong> siswa
        </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-md-6">
                <div class="card border-primary">
                    <div class="card-header bg-primary text-white">
                        <h5>📥 STEP 1: Download Template</h5>
                    </div>
                    <div class="card-body text-center">
                        <a href="?download=1" class="btn btn-primary btn-lg mb-3">
                            ⬇️ DOWNLOAD TEMPLATE EXCEL
                        </a>
                        <p class="text-muted small">
                            Format: <strong>CSV</strong> | Kolom: NIS,Nama,Kelas,TA,WA Ortu
                        </p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card border-success">
                    <div class="card-header bg-success text-white">
                        <h5>📤 STEP 2: Upload File</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label class="form-label">Pilih File CSV</label>
                                <input type="file" name="excel_file" class="form-control" accept=".csv" required>
                            </div>
                            <button type="submit" class="btn btn-success w-100">
                                🚀 IMPORT SISWA
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mt-4">
            <div class="card-header bg-light">
                <h6>📋 CONTOH ISI TEMPLATE:</h6>
            </div>
            <div class="card-body">
                <pre class="bg-light p-3 rounded">NIS,Nama,Kelas,Tahun Ajaran,WA Ortu
001,Ahmad Fauzi,VIII-1,2025/2026 GANJIL,081234567890
002,Fatimah Zahra,IX-1,2025/2026 GANJIL,081234567891
003,M Rizqi,VII,2025/2026 GANJIL,081234567892</pre>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
