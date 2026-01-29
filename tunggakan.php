<?php 
require_once 'config.php'; 
date_default_timezone_set('Asia/Jakarta');
$tanggal_sekarang = date('d M Y');
$jam_sekarang = date('H:i');
if(!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: index.php'); exit;
}

// 1️⃣ LIST TUNGG AKAN + NOMOR WA ORTU (FIX!)
$tunggakan_raw = $pdo->query("
    SELECT 
        s.nama, s.nis, k.nama_kelas, 
        s.wa_ortu as nomor_wa_ortu,
        jt.nama as tagihan, jt.nominal,
        COALESCE(SUM(p.nominal), 0) as sudah_bayar
    FROM siswa s 
    JOIN kelas k ON s.kelas_id = k.id
    JOIN jenis_tagihan jt ON jt.kelas_id = s.kelas_id
    LEFT JOIN pembayaran p ON p.siswa_id = s.id AND p.jenis_tagihan_id = jt.id
    GROUP BY s.id, jt.id
")->fetchAll();


// FILTER SISA > 0
$tunggakan = [];
$total_nominal_tunggak = 0;
foreach($tunggakan_raw as $t) {
    $sisa = $t['nominal'] - $t['sudah_bayar'];
    if($sisa > 0) {
        $t['sisa'] = $sisa;
        $t['total_tagihan'] = $t['nominal'];
        $tunggakan[] = $t;
        $total_nominal_tunggak += $sisa;
    }
}
$total_tunggak = count($tunggakan);

// 2️⃣ TOTAL SISWA TUNGG AKAN (SIMPLE!)
$total_tunggak = count($tunggakan);

// 3️⃣ SUMMARY PER KELAS (FIX!)
$kelas_list = $pdo->query("SELECT * FROM kelas ORDER BY nama_kelas")->fetchAll();
$tunggak_perkelas = [];
foreach($kelas_list as $k) {
    $tunggak_kelas_raw = $pdo->query("
        SELECT s.id, jt.nominal, COALESCE(SUM(p.nominal), 0) as sudah_bayar
        FROM siswa s 
        JOIN jenis_tagihan jt ON jt.kelas_id = ".$k['id']."
        LEFT JOIN pembayaran p ON p.siswa_id = s.id AND p.jenis_tagihan_id = jt.id
        WHERE s.kelas_id = ".$k['id']."
        GROUP BY s.id, jt.id
    ")->fetchAll();
    
    $siswa_tunggak = 0;
    foreach($tunggak_kelas_raw as $raw) {
        if(($raw['nominal'] - $raw['sudah_bayar']) > 0) {
            $siswa_tunggak++;
        }
    }
    
    $total_siswa = $pdo->query("SELECT COUNT(*) FROM siswa WHERE kelas_id = ".$k['id'])->fetchColumn();
    
    if($siswa_tunggak > 0) {
        $tunggak_perkelas[] = [
            'nama_kelas' => $k['nama_kelas'],
            'siswa_tunggak' => $siswa_tunggak,
            'total_siswa' => $total_siswa
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>⚠️ Tunggakan SPP - MTs AL WATHONIYAH 43</title>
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
    <!-- SIDEBAR (SAMA) -->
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
            <li class="nav-item"><a class="nav-link text-white fw-bold" href="tunggakan.php">⚠️ Tunggakan</a></li>
            <li class="nav-item"><a class="nav-link text-white" href="pemasukan.php">📈 Pemasukan</a></li>
            <li class="nav-item"><a class="nav-link text-white" href="pengeluaran.php">📉 Pengeluaran</a></li>
            <li class="nav-item mt-auto"><a class="nav-link text-danger" href="logout.php">❌ Keluar</a></li>
        </ul>
    </div>

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <div class="row mb-4">
            <div class="col-md-8">
                <h1>⚠️ TUNGGAKAN <span class="badge bg-danger fs-4"><?=$total_tunggak?> siswa</span></h1>
                <p class="text-danger fw-bold fs-5 mb-0">Total Nominal: <strong>Rp <?=number_format($total_nominal_tunggak)?></strong></p>
            </div>
        </div>

        <?php if(count($tunggakan) == 0): ?>
        <div class="alert alert-success">
            <h4>🎉 SELAMAT! SEMUA LUNAS!</h4>
            <p class="mb-0">Semua siswa sudah melunasi semua tagihan.</p>
        </div>
        <?php else: ?>
        <!-- TABEL -->
        <div class="table-responsive">
            <table class="table table-danger table-hover">
                <thead class="table-dark">
    <tr>
        <th>Siswa</th>
        <th>Tagihan</th>
        <th class="text-end">Total</th>
        <th class="text-end">Sudah Bayar</th>
        <th class="text-end">SISA ⚠️</th>
        <th width="100" class="text-center">📱 WA</th>
    </tr>
</thead>

                <tbody>
                <?php foreach($tunggakan as $t): ?>
                <tr>
    <td><strong><?=$t['nama']?> <small>(<?=$t['nis']?>)</small></strong></td>
    <td><?=$t['tagihan']?> - <span class="badge bg-info"><?=$t['nama_kelas']?></span></td>
    <td class="text-end">Rp <?=number_format($t['total_tagihan'])?></td>
    <td class="text-end text-success">Rp <?=number_format($t['sudah_bayar'])?></td>
    <td class="text-end fw-bold text-danger fs-6">Rp <?=number_format($t['sisa'])?></td>
<td class="text-center">
    <?php if($t['nomor_wa_ortu']): ?>
        <a href="https://wa.me/<?=preg_replace('/[^0-9]/','', $t['nomor_wa_ortu'])?>?text=%20MTs%20AL%20WATHONIYAH%2043%0A%0A*<?=$t['nama']?>%20(<?=$t['nama_kelas']?>)*%0A*<?=$t['tagihan']?>%20sisa%20Rp%20<?=number_format($t['sisa'])?>*%0A%0ASilakan%20bayar%20segera%20ya%20" 
           class="btn btn-sm btn-success" target="_blank">
            <i class="bi bi-whatsapp"></i>
        </a>
    <?php else: ?>
        <span class="badge bg-secondary">No WA</span>
    <?php endif; ?>
</td>

</tr>

                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- SUMMARY PER KELAS -->
        <?php if(count($tunggak_perkelas) > 0): ?>
        <div class="row mt-5">
            <div class="col-12">
                <div class="card shadow">
                    <div class="card-header bg-danger text-white">
                        <h5>📊 SUMMARY PER KELAS (<?=$total_tunggak?> siswa)</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <?php foreach($tunggak_perkelas as $kelas): ?>
                            <div class="col-md-3 mb-3">
                                <div class="card h-100 border-danger border-3 bg-danger-subtle">
                                    <div class="card-body text-center">
                                        <h6><?=$kelas['nama_kelas']?></h6>
                                        <h3 class="text-danger"><?=$kelas['siswa_tunggak']?>/<?=$kelas['total_siswa']?></h3>
                                        <small>⚠️ <?=$kelas['siswa_tunggak']?> siswa tunggak</small>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
