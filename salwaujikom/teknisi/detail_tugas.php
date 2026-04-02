<?php
require_once '../config/database.php';
$db = new Database();

if (!isLoggedIn() || !isTeknisi()) {
    redirect('../auth/login.php');
}

$teknisi_id = $_SESSION['user_id'];
$tugas_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$tugas_id) {
    redirect('tugas.php');
}

// Ambil detail tugas
$query = "SELECT t.*, p.judul, p.prioritas, p.deskripsi, p.tanggal_kejadian, p.lampiran, p.kategori, p.catatan_admin
          FROM tugas_teknisi t
          JOIN pengaduan p ON t.pengaduan_id = p.id
          WHERE t.id = $tugas_id AND t.teknisi_id = $teknisi_id";
$result = $db->query($query);

if (!$result || $result->num_rows == 0) {
    $_SESSION['error'] = "Tugas tidak ditemukan!";
    redirect('tugas.php');
}

$tugas = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Tugas - AssetCare Teknisi</title>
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
        
        .detail-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            padding: 30px;
        }
        
        .info-label {
            color: #666;
            font-weight: 600;
            min-width: 150px;
        }
        
        .info-value {
            color: #333;
            font-weight: 500;
        }
        
        .priority-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .priority-Darurat { background: #2c2c2c; color: #ffffff; }
        .priority-Tinggi { background: #dc3545; color: #ffffff; }
        .priority-Sedang { background: #ffc107; color: #212529; }
        .priority-Rendah { background: #28a745; color: #ffffff; }
        
        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .status-diterima { background: #ffc107; color: #212529; }
        .status-dikerjakan { background: #17a2b8; color: #ffffff; }
        .status-selesai { background: #28a745; color: #ffffff; }
        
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
        
        .btn-outline-custom {
            border: 1px solid var(--primary);
            background: transparent;
            color: var(--primary);
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .btn-outline-custom:hover {
            background: var(--primary);
            color: white;
        }
        
        .image-preview {
            max-width: 300px;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }
        
        @media (max-width: 768px) {
            .detail-card {
                padding: 20px;
            }
            .info-label {
                min-width: 100px;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="main-content">
        <div class="container">
            <div class="d-flex align-items-center gap-3 mb-4">
                <a href="tugas.php" class="btn btn-outline-custom btn-sm">
                    <i class="fas fa-arrow-left me-1"></i> Kembali
                </a>
                <h4 class="mb-0 text-primary">Detail Tugas</h4>
            </div>
            
            <div class="detail-card">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="mb-0">Informasi Pengaduan</h5>
                    <span class="priority-badge priority-<?php echo $tugas['prioritas']; ?>">
                        <i class="fas fa-exclamation-circle me-1"></i><?php echo $tugas['prioritas']; ?>
                    </span>
                </div>
                
                <div class="row mb-4">
                    <div class="col-md-6 mb-3">
                        <div class="info-label">ID Pengaduan</div>
                        <div class="info-value h6">#<?php echo str_pad($tugas['pengaduan_id'], 6, '0', STR_PAD_LEFT); ?></div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="info-label">Status Tugas</div>
                        <div class="info-value">
                            <span class="status-badge status-<?php echo $tugas['status']; ?>">
                                <?php echo $tugas['status'] == 'diterima' ? 'Diterima' : ($tugas['status'] == 'dikerjakan' ? 'Dikerjakan' : 'Selesai'); ?>
                            </span>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="info-label">Judul Pengaduan</div>
                        <div class="info-value h6"><?php echo htmlspecialchars($tugas['judul']); ?></div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="info-label">Kategori</div>
                        <div class="info-value">
                            <span class="badge bg-light text-dark"><?php echo $tugas['kategori']; ?></span>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="info-label">Tanggal Kejadian</div>
                        <div class="info-value">
                            <i class="fas fa-calendar me-1"></i>
                            <?php echo date('d F Y', strtotime($tugas['tanggal_kejadian'])); ?>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="info-label">Deadline</div>
                        <div class="info-value">
                            <i class="fas fa-hourglass-end me-1"></i>
                            <?php echo $tugas['deadline'] ? date('d F Y H:i', strtotime($tugas['deadline'])) : '-'; ?>
                        </div>
                    </div>
                    <?php if ($tugas['tgl_mulai']): ?>
                    <div class="col-md-6 mb-3">
                        <div class="info-label">Tanggal Mulai</div>
                        <div class="info-value">
                            <i class="fas fa-play me-1"></i>
                            <?php echo date('d F Y H:i', strtotime($tugas['tgl_mulai'])); ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    <?php if ($tugas['tgl_selesai']): ?>
                    <div class="col-md-6 mb-3">
                        <div class="info-label">Tanggal Selesai</div>
                        <div class="info-value">
                            <i class="fas fa-check-circle me-1"></i>
                            <?php echo date('d F Y H:i', strtotime($tugas['tgl_selesai'])); ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div class="mb-4">
                    <div class="info-label mb-2">Deskripsi Kerusakan</div>
                    <div class="border rounded p-3 bg-light">
                        <?php echo nl2br(htmlspecialchars($tugas['deskripsi'])); ?>
                    </div>
                </div>
                
                <?php if (!empty($tugas['lampiran'])): ?>
                <div class="mb-4">
                    <div class="info-label mb-2">Lampiran Foto</div>
                    <div>
                        <img src="../assets/uploads/<?php echo $tugas['lampiran']; ?>" 
                             alt="Lampiran Pengaduan" 
                             class="image-preview img-fluid"
                             data-bs-toggle="modal" data-bs-target="#imageModal">
                        <small class="d-block text-muted mt-1">Klik gambar untuk memperbesar</small>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if (!empty($tugas['catatan_admin'])): ?>
                <div class="mb-4">
                    <div class="info-label mb-2">Catatan Admin</div>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        <?php echo nl2br(htmlspecialchars($tugas['catatan_admin'])); ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if (!empty($tugas['tindakan'])): ?>
                <div class="mb-4">
                    <div class="info-label mb-2">Tindakan yang Dilakukan</div>
                    <div class="border rounded p-3 bg-light">
                        <?php echo nl2br(htmlspecialchars($tugas['tindakan'])); ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if (!empty($tugas['sparepart'])): ?>
                <div class="mb-4">
                    <div class="info-label mb-2">Sparepart yang Diganti</div>
                    <div class="border rounded p-3 bg-light">
                        <?php echo htmlspecialchars($tugas['sparepart']); ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if ($tugas['estimasi_biaya'] > 0): ?>
                <div class="mb-4">
                    <div class="info-label mb-2">Estimasi Biaya</div>
                    <div class="border rounded p-3 bg-light">
                        Rp <?php echo number_format($tugas['estimasi_biaya'], 0, ',', '.'); ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if ($tugas['durasi_pengerjaan'] > 0): ?>
                <div class="mb-4">
                    <div class="info-label mb-2">Durasi Pengerjaan</div>
                    <div class="border rounded p-3 bg-light">
                        <?php 
                        $durasi = $tugas['durasi_pengerjaan'];
                        if ($durasi < 60) {
                            echo $durasi . ' menit';
                        } else {
                            $jam = floor($durasi / 60);
                            $menit = $durasi % 60;
                            echo $jam . ' jam ' . ($menit > 0 ? $menit . ' menit' : '');
                        }
                        ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <div class="mt-4">
                    <a href="tugas.php" class="btn btn-outline-custom">
                        <i class="fas fa-arrow-left me-1"></i> Kembali ke Daftar Tugas
                    </a>
                    <?php if ($tugas['status'] != 'selesai'): ?>
                    <a href="tugas.php#updateModal<?php echo $tugas['id']; ?>" class="btn btn-primary-custom ms-2">
                        <i class="fas fa-edit me-1"></i> Update Pengerjaan
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <?php if (!empty($tugas['lampiran'])): ?>
    <div class="modal fade" id="imageModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Lampiran Foto</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center">
                    <img src="../assets/uploads/<?php echo $tugas['lampiran']; ?>" 
                         alt="Lampiran Pengaduan" 
                         class="img-fluid rounded">
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <?php include 'footer.php'; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>