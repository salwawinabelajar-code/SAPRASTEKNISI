<?php
require_once '../config/database.php';
$db = new Database();

if (!isLoggedIn() || (!isAdmin() && !isTeknisi())) {
    redirect('../auth/login.php');
}

$user_id = $_SESSION['user_id'];
$type = $_GET['type'] ?? 'dashboard';

header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="laporan_teknisi_' . date('Y-m-d') . '.xls"');

echo '<html><head><meta charset="UTF-8"><style>';
echo 'table{border-collapse:collapse;width:100%;}';
echo 'th{background:#09637E;color:white;padding:8px;border:1px solid #ddd;}';
echo 'td{padding:8px;border:1px solid #ddd;}';
echo '</style></head><body>';

echo '<h2>Laporan Teknisi - AssetCare</h2>';
echo '<p>Nama Teknisi: ' . $_SESSION['nama'] . '</p>';
echo '<p>Tanggal Export: ' . date('d F Y H:i:s') . '</p>';

if ($type == 'dashboard') {
    // Statistik
    $stats = $db->query("SELECT 
        SUM(status = 'Menunggu') as menunggu,
        SUM(status = 'Diproses') as diproses,
        SUM(status = 'Selesai') as selesai
        FROM pengaduan")->fetch_assoc();
    
    $ditangani = $db->query("SELECT COUNT(*) as total FROM pengaduan WHERE teknisi_id = '$user_id'")->fetch_assoc();
    
    echo '<h3>Ringkasan Statistik</h3>';
    echo '<table>';
    echo '<tr><th>Menunggu</th><th>Diproses</th><th>Selesai</th><th>Total Ditangani</th></tr>';
    echo '<tr><td>' . ($stats['menunggu'] ?? 0) . '</td><td>' . ($stats['diproses'] ?? 0) . '</td><td>' . ($stats['selesai'] ?? 0) . '</td><td>' . ($ditangani['total'] ?? 0) . '</td></tr>';
    echo '</table>';
    
    // Tugas sedang diproses
    $diproses = $db->query("SELECT p.*, u.nama as nama_user 
                            FROM pengaduan p 
                            LEFT JOIN users u ON p.user_id = u.id 
                            WHERE p.teknisi_id = '$user_id' AND p.status = 'Diproses' 
                            ORDER BY p.created_at DESC")->fetch_all(MYSQLI_ASSOC);
    
    echo '<h3>Tugas Sedang Diproses</h3>';
    echo '<table>';
    echo '<tr><th>ID</th><th>Judul</th><th>Pelapor</th><th>Prioritas</th><th>Tanggal</th></tr>';
    foreach ($diproses as $p) {
        echo '<tr>';
        echo '<td>#' . str_pad($p['id'], 6, '0', STR_PAD_LEFT) . '</td>';
        echo '<td>' . htmlspecialchars($p['judul']) . '</td>';
        echo '<td>' . $p['nama_user'] . '</td>';
        echo '<td>' . $p['prioritas'] . '</td>';
        echo '<td>' . date('d/m/Y', strtotime($p['created_at'])) . '</td>';
        echo '</tr>';
    }
    echo '</table>';
}

echo '</body></html>';
exit();