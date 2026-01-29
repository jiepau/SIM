<?php
// config.php - TAMBAH DI ATAS session_start()
date_default_timezone_set('Asia/Jakarta');  // WIB

// GLOBAL DATE TIME VARIABLES
$waktu_sekarang = date('d/m/Y H:i:s');
$tanggal_sekarang = date('d/m/Y');
$jam_sekarang = date('H:i:s');
$waktu_wib = date('l, d F Y H:i:s'); // Minggu, 28 Januari 2026 14:21:00

// FIX PHP 8.2 WARNINGS
error_reporting(E_ALL & ~E_WARNING & ~E_NOTICE);
session_start();
$host = 'localhost';
$dbname = 'manajemen_madrasah';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("❌ Database error: " . $e->getMessage());
}
?>
