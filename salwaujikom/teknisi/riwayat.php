<?php
require_once '../config/database.php';
$db = new Database();

if (!isLoggedIn() || !isTeknisi()) {
    redirect('../auth/login.php');
}

$teknisi_id = $_SESSION['user_id'];
$filter_status = isset($_GET['status']) ? $db->escape_string($_GET['status']) : '';
$search = isset($_GET['search']) ? $db->escape_string($_GET['search']) : '';

$query = "SELECT t.*, p.judul, p.prioritas, p.kategori, p.deskripsi, p.tanggal_kejadian, p.lampiran
          FROM tugas_teknisi t
          JOIN pengaduan p ON t.pengaduan_id = p.id
          WHERE t.teknisi_id = '$teknisi_id'";

if ($filter_status) {
    $query .= " AND t.status = '$filter_status'";
}
if ($search) {
    $query .= " AND (p.judul LIKE '%$search%' OR p.deskripsi LIKE '%$search%')";
}

$query .= " ORDER BY t.created_at DESC";
$result = $db->query($query);
$riwayat_list = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

// Export Excel
if (isset($_GET['export']) && $_GET['export'] == 'excel') {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="riwayat_tugas_teknisi_' . date('Y-m-d_H-i-s') . '.xls"');
    
    echo '<html><head><meta charset="UTF-8"><style>table{border-collapse:collapse;width:100%;}th{background-color:#1B3C53;color:white;padding:8px;border:1px solid #ddd;}td{padding:8px;border:1px solid #ddd;}</style></head><body>';
    echo '<h2>Riwayat Tugas Teknisi</h2>';
    echo '<p>Nama Teknisi: ' . $_SESSION['nama'] . '</p>';
    echo '<p>Tanggal Export: ' . date('d F Y H:i:s') . '</p>';
    echo '<table border="1"><tr><th>No</th><th>ID Pengaduan</th><th>Judul</th><th>Kategori</th><th>Prioritas</th><th>Status</th><th>Tindakan</th><th>Sparepart</th><th>Estimasi Biaya</th><th>Durasi</th><th>Tanggal Selesai</th></tr>';
    
    $no = 1;
    foreach ($riwayat_list as $item) {
        echo '<tr>';
        echo '<td>' . $no++ . '</td>';
        echo '<td>#' . str_pad($item['pengaduan_id'], 6, '0', STR_PAD_LEFT) . '</td>';
        echo '<td>' . htmlspecialchars($item['judul']) . '</td>';
        echo '<td>' . $item['kategori'] . '</td>';
        echo '<td>' . $item['prioritas'] . '</td>';
        echo '<td>' . ($item['status'] == 'diterima' ? 'Diterima' : ($item['status'] == 'dikerjakan' ? 'Dikerjakan' : 'Selesai')) . '</td>';
        echo '<td>' . htmlspecialchars($item['tindakan'] ?? '-') . '</td>';
        echo '<td>' . htmlspecialchars($item['sparepart'] ?? '-') . '</td>';
        echo '<td>Rp ' . number_format($item['estimasi_biaya'] ?? 0, 0, ',', '.') . '</td>';
        echo '<td>' . ($item['durasi_pengerjaan'] ? formatDuration($item['durasi_pengerjaan']) : '-') . '</td>';
        echo '<td>' . ($item['tgl_selesai'] ? date('d/m/Y H:i', strtotime($item['tgl_selesai'])) : '-') . '</td>';
        echo '</tr>';
    }
    
    echo '</table></body></html>';
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Tugas - AssetCare Teknisi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #1B3C53;
            --secondary: #234C6A;
            --accent: #456882;
            --light: #E3E3E3;
        }
        
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', sans-serif;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }
        
        .main-content {
            flex: 1;
            padding: 20px 0;
        }
        
        .page-title {
            color: var(--primary);
            font-weight: 700;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 3px solid var(--accent);
        }
        
        .btn-primary-custom {
            background: var(--primary);
            border: none;
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .btn-primary-custom:hover {
            background: var(--secondary);
            transform: translateY(-2px);
            color: white;
        }
        
        .btn-export {
            background: #28a745;
            border: none;
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
        }
        
        .btn-export:hover {
            background: #218838;
            color: white;
        }
        
        .filter-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .table-container {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }
        
        .table th {
            background: var(--light);
            color: var(--primary);
            font-weight: 600;
            padding: 15px;
        }
        
        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .status-diterima { background: #ffc107; color: #212529; }
        .status-dikerjakan { background: #17a2b8; color: white; }
        .status-selesai { background: #28a745; color: white; }
        
        .priority-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .priority-Rendah { background: #28a745; color: white; }
        .priority-Sedang { background: #ffc107; color: #212529; }
        .priority-Tinggi { background: #dc3545; color: white; }
        .priority-Darurat { background: #2c2c2c; color: white; }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 15px;
        }
        
        @media (max-width: 768px) {
            .page-title {
                font-size: 1.5rem;
            }
            .table-responsive-custom {
                overflow-x: auto;
            }
            .filter-card .row > div {
                margin-bottom: 10px;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="main-content">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <h1 class="page-title"><i class="fas fa-history me-2"></i>Riwayat Tugas</h1>
                <a href="riwayat.php?export=excel<?php echo isset($_GET['status']) ? '&status=' . urlencode($_GET['status']) : ''; ?><?php echo isset($_GET['search']) ? '&search=' . urlencode($_GET['search']) : ''; ?>" class="btn btn-export">
                    <i class="fas fa-file-excel me-2"></i>Export Excel
                </a>
            </div>
            
            <div class="filter-card">
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Status</label>
                        <select class="form-select" name="status">
                            <option value="">Semua Status</option>
                            <option value="diterima" <?php echo $filter_status == 'diterima' ? 'selected' : ''; ?>>Diterima</option>
                            <option value="dikerjakan" <?php echo $filter_status == 'dikerjakan' ? 'selected' : ''; ?>>Dikerjakan</option>
                            <option value="selesai" <?php echo $filter_status == 'selesai' ? 'selected' : ''; ?>>Selesai</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Pencarian</label>
                        <input type="text" class="form-control" name="search" placeholder="Cari judul atau deskripsi..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary-custom w-100">
                            <i class="fas fa-search me-1"></i> Filter
                        </button>
                    </div>
                </form>
            </div>
            
            <div class="table-container">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>ID Pengaduan</th>
                                <th>Judul</th>
                                <th>Kategori</th>
                                <th>Prioritas</th>
                                <th>Status</th>
                                <th>Tindakan</th>
                                <th>Estimasi Biaya</th>
                                <th>Durasi</th>
                                <th>Tanggal Selesai</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($riwayat_list)): ?>
                                <tr>
                                    <td colspan="10" class="text-center py-5 text-muted">
                                        <div class="empty-state">
                                            <i class="fas fa-inbox fa-3x mb-3"></i>
                                            <h5>Belum ada riwayat tugas</h5>
                                            <p class="mb-0">Tugas yang sudah Anda kerjakan akan muncul di sini</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($riwayat_list as $index => $item): ?>
                                    <tr>
                                        <td><?php echo $index + 1; ?></td>
                                        <td>#<?php echo str_pad($item['pengaduan_id'], 6, '0', STR_PAD_LEFT); ?></td>
                                        <td><strong><?php echo htmlspecialchars($item['judul']); ?></strong></td>
                                        <td><?php echo $item['kategori']; ?></td>
                                        <td><span class="priority-badge priority-<?php echo $item['prioritas']; ?>"><?php echo $item['prioritas']; ?></span></td>
                                        <td><span class="status-badge status-<?php echo $item['status']; ?>"><?php echo $item['status'] == 'diterima' ? 'Diterima' : ($item['status'] == 'dikerjakan' ? 'Dikerjakan' : 'Selesai'); ?></span></td>
                                        <td><?php echo htmlspecialchars(substr($item['tindakan'] ?? '-', 0, 50)); ?></td>
                                        <td>Rp <?php echo number_format($item['estimasi_biaya'] ?? 0, 0, ',', '.'); ?></td>
                                        <td><?php echo $item['durasi_pengerjaan'] ? formatDuration($item['durasi_pengerjaan']) : '-'; ?></td>
                                        <td><?php echo $item['tgl_selesai'] ? date('d/m/Y H:i', strtotime($item['tgl_selesai'])) : '-'; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <?php include 'footer.php'; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>