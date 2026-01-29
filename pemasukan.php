<?php 
require_once 'config.php'; 
if(!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: index.php'); exit;
}

// BULAN INI (Jan 2026)
$bulan_ini = date('Y-m'); // 2026-01
$bulan_lalu = date('Y-m', strtotime('-1 month')); // 2025-12

// 1️⃣ PEMASUKAN BULAN INI
$pemasukan_bulan_ini = $pdo->query("
    SELECT jt.nama, 
           COALESCE(SUM(p.nominal), 0) as total,
           COUNT(p.id) as transaksi
    FROM pembayaran p 
    JOIN jenis_tagihan jt ON p.jenis_tagihan_id = jt.id
    WHERE DATE_FORMAT(p.tanggal, '%Y-%m') = '$bulan_ini'
    GROUP BY jt.id, jt.nama
    ORDER BY total DESC
")->fetchAll();

$total_pemasukan_ini = $pdo->query("
    SELECT COALESCE(SUM(nominal), 0) 
    FROM pembayaran 
    WHERE DATE_FORMAT(tanggal, '%Y-%m') = '$bulan_ini'
")->fetchColumn();

// 2️⃣ PEMASUKAN BULAN LALU
$total_pemasukan_lalu = $pdo->query("
    SELECT COALESCE(SUM(nominal), 0) 
    FROM pembayaran 
    WHERE DATE_FORMAT(tanggal, '%Y-%m') = '$bulan_lalu'
")->fetchColumn();

$persen_growth = $total_pemasukan_lalu > 0 ? 
    round((($total_pemasukan_ini - $total_pemasukan_lalu) / $total_pemasukan_lalu) * 100, 1) : 100;

// 3️⃣ TREND 6 BULAN TERAKHIR
$trend_6bulan = $pdo->query("
    SELECT DATE_FORMAT(tanggal, '%Y-%m') as bulan,
           COALESCE(SUM(nominal), 0) as total
    FROM pembayaran 
    WHERE tanggal >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(tanggal, '%Y-%m')
    ORDER BY bulan
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>📈 Pemasukan - MTs AL WATHONIYAH 43</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        .sidebar { width: 250px; height: 100vh; background: linear-gradient(180deg, #1e3c72 0%, #2a5298 100%);
            position: fixed; top: 0; left: 0; z-index: 1000; overflow-y: auto; box-shadow: 2px 0 10px rgba(0,0,0,0.1); }
        .main-content { margin-left: 250px; padding: 20px; min-height: 100vh; background: #f8f9fa; }
        .stat-card { transition: transform 0.2s; }
        .stat-card:hover { transform: translateY(-5px); }
        .growth-up { color: #198754 !important; }
        .growth-down { color: #dc3545 !important; }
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
                    <li><a class="nav-link text-white small" href="jenis_tagihan.php">📋 Jenis Tagihan</a></li>
                    <li><a class="nav-link text-white small" href="pembayaran.php">💵 Proses Bayar</a></li>
                </ul>
            </li>
            <li class="nav-item"><a class="nav-link text-white" href="tunggakan.php">⚠️ Tunggakan</a></li>
            <li class="nav-item"><a class="nav-link text-white fw-bold" href="pemasukan.php">📈 Pemasukan</a></li>
            <li class="nav-item"><a class="nav-link text-white" href="pengeluaran.php">📉 Pengeluaran</a></li>
            <li class="nav-item mt-auto"><a class="nav-link text-danger" href="logout.php">❌ Keluar</a></li>
        </ul>
    </div>

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <div class="row mb-4">
            <div class="col-12">
                <h1>📈 LAPORAN PEMASUKAN</h1>
                <p class="mb-0 text-muted">Per <?=date('F Y')?> | Update: <?=date('d/m/Y H:i')?></p>
            </div>
        </div>

        <!-- STAT CARDS -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card stat-card bg-success text-white shadow">
                    <div class="card-body text-center">
                        <i class="bi bi-cash-stack fs-1 opacity-75"></i>
                        <h3>Rp <?=number_format($total_pemasukan_ini)?></h3>
                        <h6>Januari 2026</h6>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card bg-info text-white shadow">
                    <div class="card-body text-center">
                        <i class="bi bi-graph-up-arrow fs-1 opacity-75"></i>
                        <h3><?=$persen_growth?>%</h3>
                        <h6>vs Desember</h6>
                        <small class="<?= $persen_growth >= 0 ? 'growth-up' : 'growth-down' ?>">
                            <?= $persen_growth >= 0 ? '📈 Naik' : '📉 Turun' ?>
                        </small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card bg-warning text-white shadow">
                    <div class="card-body text-center">
                        <i class="bi bi-receipt fs-1 opacity-75"></i>
                        <h3><?=array_sum(array_column($pemasukan_bulan_ini, 'transaksi'))?></h3>
                        <h6>Transaksi</h6>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card bg-primary text-white shadow">
                    <div class="card-body text-center">
                        <i class="bi bi-calendar-month fs-1 opacity-75"></i>
                        <h3><?=count($pemasukan_bulan_ini)?></h3>
                        <h6>Jenis Pemasukan</h6>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- GRAFIK TREND -->
            <div class="col-md-8 mb-4">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h5>📊 TREND 6 BULAN TERAKHIR</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="trendChart" height="100"></canvas>
                    </div>
                </div>
            </div>

            <!-- RINCIAN PEMASUKAN -->
            <div class="col-md-4 mb-4">
                <div class="card shadow">
                    <div class="card-header bg-success text-white">
                        <h6>💰 RINCIAN JANUARI 2026</h6>
                    </div>
                    <div class="card-body">
                        <?php foreach($pemasukan_bulan_ini as $item): ?>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span><?=$item['nama']?></span>
                            <div class="text-end">
                                <div>Rp <?=number_format($item['total'])?></div>
                                <small class="opacity-75"><?=$item['transaksi']?>x</small>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <hr>
                        <div class="d-flex justify-content-between fw-bold fs-5">
                            <span>TOTAL</span>
                            <span>Rp <?=number_format($total_pemasukan_ini)?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- TABEL TRANSAKSI DETAIL -->
        <div class="row">
            <div class="col-12">
                <div class="card shadow">
                    <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
                        <h6>📋 TRANSAKSI DETAIL JANUARI 2026</h6>
                        <button class="btn btn-outline-light btn-sm">📄 Export Excel</button>
                    </div>
                    <div class="card-body p-0">
                        <?php 
                        $transaksi = $pdo->query("
                            SELECT p.id, p.nominal, p.tanggal, 
                                   s.nama, jt.nama as jenis
                            FROM pembayaran p
                            JOIN siswa s ON p.siswa_id = s.id
                            JOIN jenis_tagihan jt ON p.jenis_tagihan_id = jt.id
                            WHERE DATE_FORMAT(p.tanggal, '%Y-%m') = '$bulan_ini'
                            ORDER BY p.tanggal DESC
                            LIMIT 50
                        ")->fetchAll();
                        ?>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Siswa</th>
                                        <th>Jenis</th>
                                        <th class="text-end">Nominal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php foreach($transaksi as $t): ?>
                                <tr>
                                    <td><?=date('d/m/Y', strtotime($t['tanggal']))?></td>
                                    <td><?=substr($t['nama'], 0, 20)?><?=strlen($t['nama'])>20 ? '...' : ''?></td>
                                    <td><span class="badge bg-info"><?=$t['jenis']?></span></td>
                                    <td class="text-end fw-bold">Rp <?=number_format($t['nominal'])?></td>
                                </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // GRAFIK TREND
        const ctx = document.getElementById('trendChart').getContext('2d');
        const trendChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: [<?php 
                    foreach($trend_6bulan as $i => $t) {
                        echo "'".date('M y', strtotime($t['bulan'].'-01'))."'";
                        if($i < count($trend_6bulan)-1) echo ',';
                    }
                ?>],
                datasets: [{
                    label: 'Pemasukan',
                    data: [<?php 
                        foreach($trend_6bulan as $i => $t) {
                            echo $t['total'];
                            if($i < count($trend_6bulan)-1) echo ',';
                        }
                    ?>],
                    borderColor: '#28a745',
                    backgroundColor: 'rgba(40, 167, 69, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                scales: { y: { beginAtZero: true } }
            }
        });
    </script>
</body>
</html>
