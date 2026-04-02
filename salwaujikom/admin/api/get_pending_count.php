<?php
require_once '../../config/database.php';
$db = new Database();

// Cek login dan role admin
if (!isLoggedIn() || !isAdmin()) {
    header('HTTP/1.1 401 Unauthorized');
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

header('Content-Type: application/json');

// Get pending count
$result = $db->query("SELECT COUNT(*) as pending FROM pengaduan WHERE status = 'Menunggu'");
if ($result && $result->num_rows > 0) {
    $data = $result->fetch_assoc();
    echo json_encode(['pending' => (int)$data['pending']]);
} else {
    echo json_encode(['pending' => 0]);
}
?>