<?php 
require_once 'config.php'; 
date_default_timezone_set('Asia/Jakarta');
$tanggal_sekarang = date('d M Y');
$jam_sekarang = date('H:i');
if(!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: index.php'); exit;
}

// TAMBAH PEMBAYARAN
if(isset($_POST['action']) && $_POST['action']=='tambah') {
    $siswa_id = $_POST['siswa_id'];
    $jenis_id = $_POST['jenis_id'];
    $tanggal = $_POST['tanggal'];
    $nominal = $_POST['nominal'];
    $keterangan = $_POST['keterangan']??'';
    
    $stmt = $pdo->prepare("INSERT INTO pembayaran (siswa_id, jenis_tagihan_id, tanggal, nominal, keterangan) VALUES(?,?,?,?,?)");
    $stmt->execute([$siswa_id, $jenis_id, $tanggal, $nominal, $keterangan]);
}

// HAPUS PEMBAYARAN
if(isset($_POST['action']) && $_POST['action']=='hapus') {
    $stmt = $pdo->prepare("DELETE FROM pembayaran WHERE id=?");
    $stmt->execute([$_POST['id']]);
	header('Location: pembayaran.php?hapus=1'); exit;  // ← TAMBAH INI
}
// UPDATE PEMBAYARAN (BARU)
if(isset($_POST['action']) && $_POST['action']=='update') {
    $id = $_POST['id'];
    $nominal = $_POST['nominal'];
    $keterangan = $_POST['keterangan'] ?? '';
    $stmt = $pdo->prepare("UPDATE pembayaran SET nominal=?, keterangan=? WHERE id=?");
    $stmt->execute([$nominal, $keterangan, $id]);
    header('Location: pembayaran.php?update=1'); exit;
}


// DATA
// ✅ BENAR - JOIN KELAS!
$siswa = $pdo->query("
    SELECT s.id, s.nama, s.nis, k.nama_kelas 
    FROM siswa s JOIN kelas k ON s.kelas_id = k.id 
    ORDER BY k.nama_kelas, s.nama
")->fetchAll();

$jenis = $pdo->query("
    SELECT jt.id, jt.nama, jt.nominal, k.nama_kelas 
    FROM jenis_tagihan jt JOIN kelas k ON jt.kelas_id = k.id 
    ORDER BY k.nama_kelas, jt.nama
")->fetchAll();


// 1. QUERY FULL DATA (FIX NAMA KOLOM)
$transaksi_pembayaran = $pdo->query("
    SELECT p.*, s.nama siswa_nama, j.nama jenis_tagihan, k.nama_kelas kelas
    FROM pembayaran p 
    LEFT JOIN siswa s ON p.siswa_id = s.id 
    LEFT JOIN jenis_tagihan j ON p.jenis_tagihan_id = j.id
    LEFT JOIN kelas k ON s.kelas_id = k.id
    ORDER BY p.tanggal DESC, p.id DESC
")->fetchAll();

// 2. PAGINATION LOGIC (SETELAH query)
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10;
$offset = ($page - 1) * $limit;
$total_data = count($transaksi_pembayaran);
$total_pages = ceil($total_data / $limit);
$data_paginated = array_slice($transaksi_pembayaran, $offset, $limit);
$start_page = max(1, $page - 2);
$end_page = min($total_pages, $page + 2);

// DATA EDIT (BARU)
$edit_id = $_GET['edit'] ?? 0;
$data_edit = [];
if($edit_id) {
    $data_edit = $pdo->query("
        SELECT p.*, s.nama siswa_nama, j.nama jenis_nama, k.nama_kelas
        FROM pembayaran p 
        LEFT JOIN siswa s ON p.siswa_id = s.id 
        LEFT JOIN jenis_tagihan j ON p.jenis_tagihan_id = j.id
        LEFT JOIN kelas k ON s.kelas_id = k.id
        WHERE p.id = $edit_id
    ")->fetch();
}

// HITUNG SISA TAGIHAN
$sisa_query = $pdo->query("
    SELECT s.nama, jt.nama as tagihan, jt.nominal, 
           COALESCE(SUM(p.nominal),0) as sudah_bayar,
           (jt.nominal - COALESCE(SUM(p.nominal),0)) as sisa
    FROM siswa s JOIN jenis_tagihan jt ON jt.kelas_id = s.kelas_id
    LEFT JOIN pembayaran p ON p.siswa_id = s.id AND p.jenis_tagihan_id = jt.id
    GROUP BY s.id, jt.id HAVING sisa > 0
")->fetchAll();

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>💵 Proses Pembayaran - MTs AL WATHONIYAH 43</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        .sidebar { width: 250px; height: 100vh; background: linear-gradient(180deg, #1e3c72 0%, #2a5298 100%);
            position: fixed; top: 0; left: 0; z-index: 1000; overflow-y: auto; box-shadow: 2px 0 10px rgba(0,0,0,0.1); }
        .main-content { margin-left: 250px; padding: 20px; min-height: 100vh; background: #f8f9fa; }
        .table { box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        .btn { border-radius: 8px; }
        .nominal-success { color: #198754 !important; font-weight: bold; font-size: 1.1rem; }
    </style>
</head>
<body>
    <!-- SIDEBAR (SAMA PERSIS SEPERTI SEBELUMNYA) -->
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
                    <li><a class="nav-link text-white small fw-bold" href="pembayaran.php">💵 Proses Bayar</a></li>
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
        <div class="row">
            <div class="col-md-4">
                <div class="card shadow">
                    <div class="card-body">
                        <h5>➕ Proses Bayar Baru</h5>
                        <button class="btn btn-success w-100 mb-3" data-bs-toggle="modal" data-bs-target="#bayarModal">
                            <i class="bi bi-plus-circle"></i> Bayar Tagihan
                        </button>
                        <small class="text-muted">Pilih siswa → Jenis Tagihan → Tanggal bayaran → Nominal dibayar → Simpan</small>
                    </div>
                </div>
            </div>
            <div class="col-md-8">
               <h2>💰 Riwayat Pembayaran (<?=$total_data?> transaksi)</h2>
            </div>
        </div>

<!-- 3. PAGINATION TOP (SEBELUM card table) -->
<div class="row mb-3">
    <div class="col-md-6">
        <label class="form-label">Tampilkan:</label>
        <select class="form-select d-inline w-auto" onchange="window.location.href='?limit='+this.value+'&page=1'" style="width:100px;">
            <option value="10" <?= $limit==10?'selected':''?>>10</option>
            <option value="25" <?= $limit==25?'selected':''?>>25</option>
            <option value="50" <?= $limit==50?'selected':''?>>50</option>
        </select>
        <span class="ms-2 text-muted">
            <?=($offset+1)?>-<?=min($offset+$limit,$total_data)?> dari <?=$total_data?> data
        </span>
    </div>
    <div class="col-md-6 text-end">
        <?php if($page > 1): ?>
            <a href="?page=1&limit=<?=$limit?>" class="btn btn-sm btn-outline-primary me-1">
                <i class="bi bi-chevron-double-left"></i> First
            </a>
            <a href="?page=<?=($page-1)?>&limit=<?=$limit?>" class="btn btn-sm btn-outline-primary me-1">
                <i class="bi bi-chevron-left"></i> Prev
            </a>
        <?php endif; ?>
        
        <?php for($i = $start_page; $i <= $end_page; $i++): ?>
            <a href="?page=<?=$i?>&limit=<?=$limit?>" 
               class="btn btn-sm <?=($i==$page)?'btn-primary':'btn-outline-primary'?> me-1">
                <?=$i?>
            </a>
        <?php endfor; ?>
        
        <?php if($page < $total_pages): ?>
            <a href="?page=<?=($page+1)?>&limit=<?=$limit?>" class="btn btn-sm btn-outline-primary me-1">
                Next <i class="bi bi-chevron-right"></i>
            </a>
            <a href="?page=<?=$total_pages?>&limit=<?=$limit?>" class="btn btn-sm btn-outline-primary">
                Last <i class="bi bi-chevron-double-right"></i>
            </a>
        <?php endif; ?>
    </div>
</div>


       <!-- 4. TABEL pakai $data_paginated -->
<div class="card shadow">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-dark">
                    <tr>
                        <th width="5%">#</th>
                        <th>Tanggal</th>
                        <th>Siswa</th>
                        <th>Jenis Tagihan</th>
                        <th>Jumlah</th>
                        <th width="10%">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($data_paginated as $i => $pembayaran): ?>
                    <tr>
                        <td><strong><?=($offset+$i+1)?></strong></td>
                        <td><?=date('d/m/Y', strtotime($pembayaran['tanggal']))?></td>
                        <td><?=$pembayaran['siswa_nama']?> (<?=$pembayaran['kelas']?>)</td>
                        <td><?=$pembayaran['jenis_tagihan']?></td>
                        <td class="text-end">
    <strong>Rp <?=number_format($pembayaran['nominal'] ?? 0,0,',','.')?></strong>
</td>

                       <td>
    <!-- EDIT BUTTON (MODAL) -->
    <button class="btn btn-sm btn-warning me-1" data-bs-toggle="modal" data-bs-target="#editModal<?=$pembayaran['id']?>">
        <i class="bi bi-pencil"></i>
    </button>
    
    <!-- HAPUS FORM (SUDAH ADA) -->
    <form method="POST" style="display:inline;" class="d-inline"
          onsubmit="return confirm('Hapus pembayaran <?=$pembayaran['siswa_nama']?>?')">
        <input type="hidden" name="action" value="hapus">
        <input type="hidden" name="id" value="<?=$pembayaran['id']?>">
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
</div>
<!-- SETELAH card table, SEBELUM modal -->
<div class="row mt-3">
    <div class="col-md-6">
        <label class="form-label">Tampilkan:</label>
        <select class="form-select d-inline w-auto" onchange="window.location.href='?limit='+this.value+'&page=1'" style="width:100px;">
            <option value="10" <?= $limit==10?'selected':''?>>10</option>
            <option value="25" <?= $limit==25?'selected':''?>>25</option>
            <option value="50" <?= $limit==50?'selected':''?>>50</option>
        </select>
        <span class="ms-2 text-muted"><?=($offset+1)?>-<?=min($offset+$limit,$total_data)?> dari <?=$total_data?> data</span>
    </div>
    <div class="col-md-6 text-end">
        <?php if($page > 1): ?>
            <a href="?page=1&limit=<?=$limit?>" class="btn btn-sm btn-outline-primary me-1"><i class="bi bi-chevron-double-left"></i> First</a>
            <a href="?page=<?=($page-1)?>&limit=<?=$limit?>" class="btn btn-sm btn-outline-primary me-1"><i class="bi bi-chevron-left"></i> Prev</a>
        <?php endif; ?>
        <?php for($i = $start_page; $i <= $end_page; $i++): ?>
            <a href="?page=<?=$i?>&limit=<?=$limit?>" class="btn btn-sm <?=($i==$page)?'btn-primary':'btn-outline-primary'?> me-1"><?=$i?></a>
        <?php endfor; ?>
        <?php if($page < $total_pages): ?>
            <a href="?page=<?=($page+1)?>&limit=<?=$limit?>" class="btn btn-sm btn-outline-primary me-1">Next <i class="bi bi-chevron-right"></i></a>
            <a href="?page=<?=$total_pages?>&limit=<?=$limit?>" class="btn btn-sm btn-outline-primary">Last <i class="bi bi-chevron-double-right"></i></a>
        <?php endif; ?>
    </div>
</div>

    <!-- MODAL BAYAR -->
    <div class="modal fade" id="bayarModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title">💵 Proses Pembayaran </h5>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="tambah">
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Siswa <span class="text-danger">*</span></label>
                                <select name="siswa_id" class="form-select" required onchange="updateNominal()">
    <option value="">Pilih Siswa</option>
    <?php foreach($siswa as $s): ?>
    <option value="<?=$s['id']?>">
        <?=$s['nama']?> (<?=$s['nis']??"N/A"?>) - <?=$s['nama_kelas']?>
    </option>
    <?php endforeach; ?>
</select>

                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Jenis Tagihan <span class="text-danger">*</span></label>
                                <select name="jenis_id" id="jenis_id" class="form-select" required onchange="updateNominal()">
    <option value="">Pilih Tagihan</option>
    <?php foreach($jenis as $j): ?>
    <option value="<?=$j['id']?>" data-nominal="<?=$j['nominal']?>">
        <?=$j['nama']?> (<?=$j['nama_kelas']?>) - Rp <?=number_format($j['nominal'])?>
    </option>
    <?php endforeach; ?>
</select>

                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-bold">Tanggal Bayar <span class="text-danger">*</span></label>
                                <input type="date" name="tanggal" class="form-control" value="<?=date('Y-m-d')?>" required>
                            </div>
                            <!-- INI YANG BARU (CICILAN OK) -->
<div class="col-md-6 mb-3">
    <label class="form-label fw-bold">Nominal Dibayar <span class="text-danger">*</span></label>
    <input type="number" name="nominal" id="nominal" class="form-control" 
           required min="0" placeholder="Masukkan nominal yang dibayar">
    <small class="text-muted">Cicilan boleh kurang dari total tagihan</small>
</div>

 </div>

                        <div class="mb-3">
                            <label class="form-label">Keterangan</label>
                            <textarea name="keterangan" class="form-control" rows="2" placeholder="Lunas Januari 2026"></textarea>
                        </div>
						
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success">
                            💾 <i class="bi bi-check-circle"></i> Simpan Pembayaran
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function updateNominal() {
        const jenisSelect = document.getElementById('jenis_id');
        const nominalInput = document.getElementById('nominal');
        if(jenisSelect.value) {
            const nominal = jenisSelect.selectedOptions[0].dataset.nominal;
            nominalInput.value = nominal;
        } else {
            nominalInput.value = '';
        }
    }
    </script>
	<?php foreach($data_paginated as $pembayaran): ?>
<!-- MODAL EDIT #<?=$pembayaran['id']?> -->
<div class="modal fade" id="editModal<?=$pembayaran['id']?>" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5>✏️ Edit Pembayaran #<?=$pembayaran['id']?></h5>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="id" value="<?=$pembayaran['id']?>">
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold">Siswa</label>
                        <input class="form-control" value="<?=$pembayaran['siswa_nama']?> (<?=$pembayaran['kelas']?>)" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Jenis Tagihan</label>
                        <input class="form-control" value="<?=$pembayaran['jenis_tagihan']?>" readonly>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Nominal Lama</label>
                            <input class="form-control bg-light" value="Rp <?=number_format($pembayaran['nominal'])?>" readonly>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">Nominal Baru <span class="text-danger">*</span></label>
                            <input type="number" name="nominal" class="form-control" 
                                   value="<?=$pembayaran['nominal']?>" required min="0">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Keterangan</label>
                        <textarea name="keterangan" class="form-control" rows="2"><?=$pembayaran['keterangan']?></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success">💾 Update</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endforeach; ?>

</body>
</html>
