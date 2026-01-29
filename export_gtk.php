<?php
require_once 'config.php';
header('Content-Type: application/csv');
header('Content-Disposition: attachment; filename="template_gtk.csv"');

$output = fopen('php://output', 'w');
fputcsv($output, ['NIP/NIK','NUPTK/PegID','Nama','TTL','Jabatan','Lulusan','Prodi','Mapel']);

$gtk = $pdo->query("SELECT * FROM gtk")->fetchAll(PDO::FETCH_ASSOC);
foreach($gtk as $g) {
    fputcsv($output, [$g['nip_nik'], $g['nuptk_pegid'], $g['nama'], $g['ttl'], $g['jabatan'], $g['lulusan'], $g['prodi'], $g['mapel']]);
}
fclose($output);
exit;
?>
