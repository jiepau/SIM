<?php require_once 'config.php'; 
if(!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: index.php'); exit;
}

// TAMBAH GTK
if(isset($_POST['action']) && $_POST['action'] == 'tambah') {
    $nip_nik = $_POST['nip_nik'];
    $nuptk_pegid = $_POST['nuptk_pegid'];
    $nama = $_POST['nama'];
    $ttl = $_POST['ttl'];
    $jabatan = $_POST['jabatan'];
    $lulusan = $_POST['lulusan'] ?? '';
	$prodi = $_POST['prodi'] ?? '';
    $mapel = $_POST['mapel'] ?? '';
    
    $stmt = $pdo->prepare("INSERT INTO gtk (nip_nik, nuptk_pegid, nama, ttl, jabatan, lulusan, prodi, mapel) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$nip_nik, $nuptk_pegid, $nama, $ttl, $jabatan, $lulusan, $prodi, $mapel]);
}

// EDIT GTK
if(isset($_POST['action']) && $_POST['action'] == 'edit') {
    $id = $_POST['id'];
    $nip_nik = $_POST['nip_nik'];
    $nuptk_pegid = $_POST['nuptk_pegid'];
    $nama = $_POST['nama'];
    $ttl = $_POST['ttl'];
    $jabatan = $_POST['jabatan'];
    $lulusan = $_POST['lulusan'] ?? '';
	$prodi = $_POST['prodi'] ?? '';
    $mapel = $_POST['mapel'] ?? '';
    
    $stmt = $pdo->prepare("UPDATE gtk SET nip_nik=?, nuptk_pegid=?, nama=?, ttl=?, jabatan=?, lulusan=?, prodi=?, mapel=? WHERE id=?");
    $stmt->execute([$nip_nik, $nuptk_pegid, $nama, $ttl, $jabatan, $lulusan, $prodi, $mapel, $id]);
}

// HAPUS
if(isset($_POST['action']) && $_POST['action'] == 'hapus') {
    $stmt = $pdo->prepare("DELETE FROM gtk WHERE id = ?");
    $stmt->execute([$_POST['id']]);
}
// IMPORT CSV
if(isset($_POST['action']) && $_POST['action'] == 'import') {
    if(isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] == 0) {
        $file = $_FILES['csv_file']['tmp_name'];
        $handle = fopen($file, "r");
        
        // Skip header row
        fgetcsv($handle);
        
        while(($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
            $nip_nik = trim($data[0]);
            $nuptk_pegid = trim($data[1] ?? '');
            $nama = trim($data[2]);
            $ttl = trim($data[3]);
            $jabatan = trim($data[4]);
            $lulusan = trim($data[5] ?? '');
            $prodi = trim($data[6] ?? '');
            $mapel = trim($data[7] ?? '');
            
            if($nip_nik && $nama) {
                $stmt = $pdo->prepare("INSERT INTO gtk (nip_nik, nuptk_pegid, nama, ttl, jabatan, lulusan, prodi, mapel) VALUES (?, ?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE nama=VALUES(nama), ttl=VALUES(ttl), jabatan=VALUES(jabatan)");
                $stmt->execute([$nip_nik, $nuptk_pegid, $nama, $ttl, $jabatan, $lulusan, $prodi, $mapel]);
            }
        }
        fclose($handle);
    }
    header('Location: gtk.php?success=import');
    exit;
}

$gtk = $pdo->query("SELECT * FROM gtk ORDER BY jabatan, nama")->fetchAll();

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>👨‍🏫 Data GTK/PTK - MTs AL WATHONIYAH 43</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        .sidebar { width: 250px; height: 100vh; background: linear-gradient(180deg, #1e3c72 0%, #2a5298 100%);
            position: fixed; top: 0; left: 0; z-index: 1000; overflow-y: auto; box-shadow: 2px 0 10px rgba(0,0,0,0.1); }
        .main-content { margin-left: 250px; padding: 20px; min-height: 100vh; background: #f8f9fa; }
        .table { box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        .btn { border-radius: 8px; }
        .badge-kepsek { background: #dc3545 !important; color: white !important; }
        .badge-guru { background: #007bff !important; }
        .badge-tendik { background: #6c757d !important; }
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
        <li class="nav-item"><a class="nav-link text-white fw-bold" href="gtk.php">👨‍🏫 GTK/PTK</a></li>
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
    <h2>👨‍🏫 DATA GTK/PTK (<?php echo count($gtk); ?> orang)</h2>
    <div class="btn-group">
        <a href="export_gtk.php" class="btn btn-outline-success me-2">
            📥 Download Template
        </a>
        <button class="btn btn-info me-2" data-bs-toggle="modal" data-bs-target="#importModal">
            📤 Import CSV
        </button>
        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#gtkModal">
            ➕ Tambah Guru
        </button>
    </div>
</div>



        <div class="table-responsive">
            <table class="table table-hover table-striped">
                <thead class="table-dark">
                    <tr>
                        <th>#</th>
                        <th>NIP/NIK</th>
                        <th>NUPTK/PegID</th>
                        <th>Nama</th>
                        <th>TTL</th>
                        <th>Jabatan</th>
                        <th>Lulusan</th>
						<th>Prodi</th>
                        <th>Mapel</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($gtk as $i => $g): ?>
                    <tr>
                        <td><?= $i+1 ?></td>
                        <td><strong><?= $g['nip_nik'] ?></strong></td>
                        <td><?= $g['nuptk_pegid'] ?: '-' ?></td>
                        <td><?= $g['nama'] ?></td>
                        <td><?= $g['ttl'] ?></td>
                        <td>
                            <span class="badge <?= 
                                $g['jabatan']=='Kepala Madrasah' ? 'badge-kepsek' : 
                                ($g['jabatan']=='Tendik' ? 'badge-tendik' : 'badge-guru') 
                            ?>">
                                <?= $g['jabatan'] ?>
                            </span>
                        </td>
                        <td><?= $g['lulusan'] ?: '-' ?></td>
						<td><?= $g['prodi'] ?: '-' ?></td>
                        <td><?= $g['mapel'] ?: '-' ?></td>
                        <td>
                            <button class="btn btn-sm btn-primary me-1" data-bs-toggle="modal" data-bs-target="#editGtkModal" onclick="editGtk(<?= $g['id'] ?>, '<?= addslashes($g['nip_nik']) ?>', '<?= addslashes($g['nuptk_pegid']) ?>', '<?= addslashes($g['nama']) ?>', '<?= addslashes($g['ttl']) ?>', '<?= addslashes($g['jabatan']) ?>', '<?= addslashes($g['lulusan']) ?>', '<?= addslashes($g['prodi']) ?>', '<?= addslashes($g['mapel']) ?>')">
    <i class="bi bi-pencil"></i>
</button>

                            <form method="POST" style="display:inline;" onsubmit="return confirm('Hapus <?= $g['nama'] ?>?')">
                                <input type="hidden" name="action" value="hapus">
                                <input type="hidden" name="id" value="<?= $g['id'] ?>">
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

    <!-- MODAL TAMBAH -->
<div class="modal fade" id="gtkModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title">➕ Tambah Data GTK/PTK</h5>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="tambah">
                  

                    <!-- NIP/NIK + NUPTK -->
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">NIP/NIK <span class="text-danger">*</span></label>
                            <input type="text" name="nip_nik" class="form-control" maxlength="18" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">NUPTK/PegID</label>
                            <input type="text" name="nuptk_pegid" class="form-control" maxlength="20">
                        </div>
                    </div>

                    <!-- Nama + TTL -->
                    <div class="row">
                        <div class="col-md-7 mb-3">
                            <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" name="nama" class="form-control" required>
                        </div>
                        <div class="col-md-5 mb-3">
                            <label class="form-label">Tempat, Tanggal Lahir <span class="text-danger">*</span></label>
                            <input type="text" name="ttl" class="form-control" placeholder="Jakarta, 15-03-1985" required>
                        </div>
                    </div>

                    <!-- Jabatan + Lulusan -->
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Jabatan <span class="text-danger">*</span></label>
                            <select name="jabatan" class="form-select" required>
                                <option value="">Pilih Jabatan</option>
                                <option value="Kepala Madrasah">Kepala Madrasah</option>
                                <option value="Wakil Kepala">Wakil Kepala</option>
                                <option value="Guru Agama">Guru Agama</option>
                                <option value="Guru Umum">Guru Umum</option>
                                <option value="Tendik">Tendik</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Lulusan</label>
                            <select name="lulusan" class="form-select">
                                <option value="">-</option>
                                <option value="S1">S1</option>
                                <option value="S2">S2</option>
                                <option value="S3">S3</option>
                                <option value="D4">D4</option>
                                <option value="Diploma">Diploma</option>
                            </select>
                        </div>
                    </div>
<!-- PRODI FULL WIDTH -->
<div class="mb-4">
    <label class="form-label">Program Studi</label>
    <input type="text" name="prodi" class="form-control" 
           placeholder="PGMI, Teknik Informatika, Pendidikan Matematika">
    <div class="form-text">Contoh: Pendidikan Guru Madrasah Ibtidaiyah (PGMI)</div>
</div>
                    <!-- MAPEL - FULL WIDTH + SPACING -->
                    <div class="mb-4">
                        <label class="form-label">Mata Pelajaran <small class="text-muted">(pisahkan dengan koma)</small></label>
                        <input type="text" name="mapel" class="form-control" 
                               placeholder="MATEMATIKA, IPA atau FIKIH, BAHASA ARAB">
                        <div class="form-text">Contoh: MATEMATIKA, IPA (boleh multiple mapel)</div>
                    </div>
                </div> <!-- ✅ TUTUP modal-body -->

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success">💾 Simpan Data</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL EDIT GTK -->
<div class="modal fade" id="editGtkModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title">✏️ Edit Data GTK/PTK</h5>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" id="edit_id">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">NIP/NIK <span class="text-danger">*</span></label>
                            <input type="text" name="nip_nik" id="edit_nip_nik" class="form-control" maxlength="18" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">NUPTK/PegID</label>
                            <input type="text" name="nuptk_pegid" id="edit_nuptk_pegid" class="form-control" maxlength="20">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-7 mb-3">
                            <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" name="nama" id="edit_nama" class="form-control" required>
                        </div>
                        <div class="col-md-5 mb-3">
                            <label class="form-label">Tempat, Tanggal Lahir <span class="text-danger">*</span></label>
                            <input type="text" name="ttl" id="edit_ttl" class="form-control" placeholder="Jakarta, 15-03-1985" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Jabatan <span class="text-danger">*</span></label>
                            <select name="jabatan" id="edit_jabatan" class="form-select" required>
                                <option value="">Pilih Jabatan</option>
                                <option value="Kepala Madrasah">Kepala Madrasah</option>
                                <option value="Wakil Kepala">Wakil Kepala</option>
                                <option value="Guru Agama">Guru Agama</option>
                                <option value="Guru Umum">Guru Umum</option>
                                <option value="Tendik">Tendik</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Lulusan</label>
                            <select name="lulusan" id="edit_lulusan" class="form-select">
                                <option value="">-</option>
                                <option value="S1">S1</option>
                                <option value="S2">S2</option>
                                <option value="S3">S3</option>
                                <option value="D4">D4</option>
                                <option value="Diploma">Diploma</option>
                            </select>
                        </div>
                    </div>
					<!-- PRODI FULL WIDTH - MODAL EDIT -->
<div class="mb-4">
    <label class="form-label">Program Studi</label>
    <input type="text" name="prodi" id="edit_prodi" class="form-control" 
           placeholder="PGMI, Teknik Informatika, Pendidikan Matematika">
    <div class="form-text">Contoh: Pendidikan Guru Madrasah Ibtidaiyah (PGMI)</div>
</div>

					 <!-- MAPEL FIELD - TAMBAH INI! -->
                    <div class="mb-3">
                        <label class="form-label">Mata Pelajaran <small class="text-muted">(pisahkan dengan koma)</small></label>
                        <input type="text" name="mapel" id="edit_mapel" class="form-control" 
                               placeholder="MATEMATIKA, IPA atau FIKIH, BAHASA ARAB">
                        <div class="form-text">Contoh: MATEMATIKA, IPA (boleh multiple mapel)</div>
                    </div>
                </div> <!-- TUTUP modal-body -->
                             <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning">💾 Update Data</button>
                </div>
            </form>
        </div>
    </div>
</div> <!-- TUTUP MODAL EDIT -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function editGtk(id, nip_nik, nuptk_pegid, nama, ttl, jabatan, lulusan, prodi, mapel) {
    document.getElementById('edit_id').value = id;
    document.getElementById('edit_nip_nik').value = nip_nik;
    document.getElementById('edit_nuptk_pegid').value = nuptk_pegid;
    document.getElementById('edit_nama').value = nama;
    document.getElementById('edit_ttl').value = ttl;
    document.getElementById('edit_jabatan').value = jabatan;
    document.getElementById('edit_lulusan').value = lulusan || '';
    document.getElementById('edit_prodi').value = prodi || '';
    document.getElementById('edit_mapel').value = mapel || '';
}
</script>
<!-- SEBELUM </body>, tambah modal ini -->
<!-- MODAL IMPORT CSV -->
<div class="modal fade" id="importModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title">📤 Import Data GTK CSV</h5>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="action" value="import">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Pilih File CSV <span class="text-danger">*</span></label>
                        <input type="file" name="csv_file" class="form-control" accept=".csv" required>
                        <div class="form-text">
                            1. 📥 Download template → 2. Isi data → 3. 📤 Upload
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-info">
                        🚀 <i class="bi bi-upload"></i> Import Sekarang
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

</body>
</html>
