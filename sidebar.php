<?php 
session_start(); 
if(!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: index.php'); exit;
}
?>
<!-- 🔥 SIDEBAR ULTRA CLEAN - NO CONFLICT EVER -->
<style>
html, body {
    margin: 0 !important;
    padding: 0 !important;
    height: 100% !important;
    overflow-x: hidden !important;
}

#sidebar-root {
    position: fixed !important;
    top: 0 !important;
    left: 0 !important;
    width: 270px !important;
    height: 100vh !important;
    max-height: 100vh !important;
    background: linear-gradient(180deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%) !important;
    z-index: 100000 !important;
    box-shadow: 5px 0 25px rgba(0,0,0,0.5) !important;
    overflow-y: auto !important;
    overflow-x: hidden !important;
    padding: 0 !important;
    font-family: 'Segoe UI', system-ui, sans-serif !important;
}

#main-root {
    margin-left: 270px !important;
    padding: 25px !important;
    min-height: 100vh !important;
    background: linear-gradient(to bottom, #f8f9fa 0%, #e9ecef 100%) !important;
}

#sidebar-root .logo {
    padding: 30px 25px !important;
    text-align: center !important;
    border-bottom: 3px solid rgba(255,255,255,0.1) !important;
    margin-bottom: 25px !important;
}

#sidebar-root .logo h4 {
    color: #fff !important;
    font-size: 1.3rem !important;
    font-weight: 700 !important;
    margin: 0 0 8px 0 !important;
    text-shadow: 0 2px 10px rgba(0,0,0,0.5) !important;
}

#sidebar-root .logo small {
    color: rgba(255,255,255,0.8) !important;
    font-size: 0.85rem !important;
}

#sidebar-root .menu-item {
    margin: 5px 15px !important;
    border-radius: 12px !important;
    overflow: hidden !important;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1) !important;
    display: block !important;
}

#sidebar-root .menu-link {
    color: #fff !important;
    padding: 15px 20px !important;
    text-decoration: none !important;
    display: block !important;
    font-weight: 500 !important;
    font-size: 1rem !important;
    transition: all 0.3s ease !important;
}

#sidebar-root .menu-link:hover {
    background: linear-gradient(90deg, rgba(255,215,0,0.2), rgba(255,255,255,0.1)) !important;
    transform: translateX(10px) !important;
    box-shadow: 0 5px 20px rgba(255,215,0,0.3) !important;
    color: #fff !important;
}

#sidebar-root .menu-link.active {
    background: linear-gradient(135deg, #ffd700 0%, #ffed4a 100%) !important;
    color: #1a1a2e !important;
    font-weight: 700 !important;
    box-shadow: 0 5px 25px rgba(255,215,0,0.4) !important;
}

#sidebar-root .submenu {
    margin: 10px 0 0 25px !important;
}

#sidebar-root .submenu .menu-link {
    padding: 12px 18px !important;
    font-size: 0.95rem !important;
    font-weight: 400 !important;
}

#sidebar-root .divider {
    height: 1px !important;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent) !important;
    margin: 25px 20px !important;
}

#sidebar-root::-webkit-scrollbar {
    width: 6px !important;
}

#sidebar-root::-webkit-scrollbar-track {
    background: rgba(255,255,255,0.1) !important;
}

#sidebar-root::-webkit-scrollbar-thumb {
    background: rgba(255,255,255,0.3) !important;
    border-radius: 3px !important;
}
</style>

<!-- 🔥 SIDEBAR NUKLEAR - 100% FULL HEIGHT -->
<div id="sidebar-root">
    <div class="logo">
        <h4>🕌 SIM</h4>
        <small><?php echo strtoupper($_SESSION['role'] ?? 'USER'); ?></small>
		<!-- JAM WIB -->
        <div class="mt-2 p-2 bg-primary bg-opacity-25 rounded">
            <small class="text-white-50">
                <i class="bi bi-clock me-1"></i><?=$tanggal_sekarang?> <?=$jam_sekarang?> WIB
            </small>
        </div>
    </div>
    </div>
    
    <div class="menu-item">
        <a class="menu-link" href="dashboard.php">📊 Dashboard</a>
    </div>
    
    <div class="menu-item">
        <a class="menu-link" href="siswa.php">👥 Siswa</a>
    </div>
    
    <div class="menu-item">
        <a class="menu-link" href="kelas.php">🏫 Kelas</a>
    </div>
    
    <div class="menu-item">
        <a class="menu-link" href="tahun_ajaran.php">📅 Tahun Ajaran</a>
    </div>
    
    <div class="menu-item">
        <a class="menu-link" href="gtk.php">👨‍🏫 GTK/PTK</a>
    </div>
    
    <!-- BENDAHARA -->
    <div class="menu-item mt-4">
        <span class="menu-link active" style="background: rgba(255,193,7,0.3) !important; cursor: default !important; transform: none !important;">
            💰 BENDAHARA
        </span>
        <div class="submenu">
            <div class="menu-item">
                <a class="menu-link" href="jenis_tagihan.php">📋 Jenis Tagihan</a>
            </div>
            <div class="menu-item">
                <a class="menu-link" href="pembayaran.php">💵 Proses Bayar</a>
            </div>
        </div>
    </div>
    
    <div class="menu-item mt-3">
        <a class="menu-link active" href="tunggakan.php">⚠️ Tunggakan</a>
    </div>
    
    <div class="menu-item">
        <a class="menu-link active" href="pemasukan.php">📈 Pemasukan</a>
    </div>
    
    <div class="menu-item">
        <a class="menu-link active" href="pengeluaran.php">📉 Pengeluaran</a>
    </div>
    
    <div class="divider"></div>
    
    <div class="menu-item">
        <a class="menu-link" style="color: #ff4757 !important; background: rgba(255,71,87,0.1) !important;" href="logout.php">
            ❌ KELUAR
        </a>
    </div>
</div>

<!-- MAIN CONTENT -->
<div id="main-root">
