<?php 
require_once 'config.php'; 
date_default_timezone_set('Asia/Jakarta');
if(!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: index.php'); exit;
}

$id = $_GET['id'] ?? 0;

// GET DATA PEMBAYARAN
$pembayaran = $pdo->query("SELECT p.*, s.nama siswa_nama, j.nama jenis_nama 
    FROM pembayaran p 
    LEFT JOIN siswa s ON p.siswa_id = s.id 
    LEFT JOIN jenis_tagihan j ON p.jenis_tagihan_id = j.id 
    WHERE p.id = $id")->fetch();

// UPDATE
if(isset($_POST['update'])) {
    $nominal = $_POST['nominal'];
    $keterangan = $_POST['keterangan'] ?? '';
    $stmt = $pdo->prepare("UPDATE pembayaran SET nominal=?, keterangan=? WHERE id=?");
    $stmt->execute([$nominal, $keterangan, $id]);
    header('Location: pembayaran.php?edit=1'); exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>✏️ Edit Pembayaran #<?=$id?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background: #f8f9fa; }
        .sidebar { width: 250px; position: fixed; height: 100vh; background: linear-gradient(180deg, #1e3c72 0%, #2a5298 100%); }
        .main-content { margin-left: 250px; padding: 20px; }
    </style>
</head>
<body>
    <!-- SIDEBAR SAMA -->
    <div class="sidebar p-3">
        <div class="text-center mb-4 pb-3 border-bottom">
            <h4 class="text-white fw-bold">🕌 MTs AL WATHONIYAH 43</h4>
            <small class="text-white-50"><?=strtoupper($_SESSION['role'])?></small>
        </div>
        <ul class="nav flex-column text-white">
            <li class="nav-item"><a class="nav-link text-white" href="dashboard.php">📊 Dashboard</a></li>
            <li class="nav-item"><a class="nav-link text-white" href="pembayaran.php">💵 Pembayaran</a></li>
            <li class="nav-item mt-auto"><a class="nav-link text-danger" href="logout.php">❌ Keluar</a></li>
        </ul>
    </div>

    <div class="main-content">
        <div class="container mt-4">
            <?php if(isset($_GET['edit'])): ?>
                <div class="alert alert-success">✅ Pembayaran berhasil diupdate!</div>
            <?php endif; ?>
            
            <div class="row justify-content-center">
                <div class="col-md-8">
                    <div class="card shadow">
                        <div class="card-header bg-warning text-dark">
                            <h4>✏️ Edit Pembayaran #<?=$id?></h4>
                            <small class="text-muted">
                                <?=$pembayaran['siswa_nama']?> - <?=$pembayaran['jenis_nama']?> 
                                <?=date('d/m/Y', strtotime($pembayaran['tanggal']))?>
                            </small>
                        </div>
                        <form method="POST">
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-bold">Nominal Lama</label>
                                        <input type="text" class="form-control" value="Rp <?=number_format($pembayaran['nominal'])?>" readonly>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-bold">Nominal Baru <span class="text-danger">*</span></label>
                                        <input type="number" name="nominal" class="form-control" 
                                               value="<?=$pembayaran['nominal']?>" required min="0">
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Keterangan</label>
                                    <textarea name="keterangan" class="form-control" rows="3"><?=$pembayaran['keterangan']?></textarea>
                                </div>
                            </div>
                            <div class="card-footer">
                                <a href="pembayaran.php" class="btn btn-secondary">
                                    <i class="bi bi-arrow-left"></i> Kembali
                                </a>
                                <button type="submit" name="update" class="btn btn-success">
                                    💾 Update Pembayaran
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
