<?php
require_once '../config/database.php';
$db = new Database();

if (!isLoggedIn() || !isTeknisi()) {
    redirect('../auth/login.php');
}

$teknisi_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Handle update tugas
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_tugas'])) {
    $tugas_id = (int)$_POST['tugas_id'];
    $status = $db->escape_string($_POST['status']);
    $tindakan = $db->escape_string($_POST['tindakan']);
    $sparepart = $db->escape_string($_POST['sparepart']);
    $estimasi_biaya = (float)$_POST['estimasi_biaya'];
    $durasi = (int)$_POST['durasi'];
    
    if ($status == 'dikerjakan') {
        $query = "UPDATE tugas_teknisi SET status = '$status', tindakan = '$tindakan', sparepart = '$sparepart', 
                  estimasi_biaya = '$estimasi_biaya', tgl_mulai = NOW() WHERE id = '$tugas_id' AND teknisi_id = '$teknisi_id'";
    } elseif ($status == 'selesai') {
        $query = "UPDATE tugas_teknisi SET status = '$status', tindakan = '$tindakan', sparepart = '$sparepart', 
                  estimasi_biaya = '$estimasi_biaya', durasi_pengerjaan = '$durasi', tgl_selesai = NOW() WHERE id = '$tugas_id' AND teknisi_id = '$teknisi_id'";
        
        // Update status pengaduan menjadi Selesai
        $tugas = $db->query("SELECT pengaduan_id FROM tugas_teknisi WHERE id = '$tugas_id'")->fetch_assoc();
        if ($tugas) {
            $db->query("UPDATE pengaduan SET status = 'Selesai', updated_at = NOW() WHERE id = '{$tugas['pengaduan_id']}'");
        }
    } else {
        $query = "UPDATE tugas_teknisi SET status = '$status' WHERE id = '$tugas_id' AND teknisi_id = '$teknisi_id'";
    }
    
    if ($db->conn->query($query)) {
        $_SESSION['success'] = "Status tugas berhasil diupdate!";
        redirect('tugas.php');
    } else {
        $error = "Gagal update: " . $db->conn->error;
    }
}

// Ambil semua tugas teknisi
$tasks = $db->query("SELECT t.*, p.judul, p.prioritas, p.deskripsi, p.tanggal_kejadian, p.lampiran, p.kategori,
                     TIMESTAMPDIFF(HOUR, NOW(), t.deadline) as deadline_hours
                     FROM tugas_teknisi t
                     JOIN pengaduan p ON t.pengaduan_id = p.id
                     WHERE t.teknisi_id = '$teknisi_id'
                     ORDER BY 
                         CASE t.status 
                             WHEN 'diterima' THEN 1
                             WHEN 'dikerjakan' THEN 2
                             WHEN 'selesai' THEN 3
                         END ASC,
                         CASE p.prioritas 
                             WHEN 'Darurat' THEN 1
                             WHEN 'Tinggi' THEN 2
                             WHEN 'Sedang' THEN 3
                             WHEN 'Rendah' THEN 4
                         END ASC,
                         t.created_at ASC");
$task_list = $tasks ? $tasks->fetch_all(MYSQLI_ASSOC) : [];

if (isset($_SESSION['success'])) {
    $success = $_SESSION['success'];
    unset($_SESSION['success']);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Tugas - AssetCare Teknisi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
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
        
        .task-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            margin-bottom: 20px;
            overflow: hidden;
            transition: all 0.3s;
            border: 1px solid #e0e0e0;
        }
        
        .task-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
        }
        
        .task-header {
            padding: 15px 20px;
            border-bottom: 1px solid #e0e0e0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            background: #fafafa;
        }
        
        .task-body {
            padding: 20px;
        }
        
        .task-footer {
            padding: 15px 20px;
            background: #fafafa;
            border-top: 1px solid #e0e0e0;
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
            color: #ffffff;
            padding: 8px 20px;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .btn-primary-custom:hover {
            background: var(--secondary);
            transform: translateY(-2px);
            color: #ffffff;
        }
        
        .btn-outline-custom {
            border: 1px solid var(--primary);
            background: transparent;
            color: var(--primary);
            padding: 8px 20px;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .btn-outline-custom:hover {
            background: var(--primary);
            color: #ffffff;
        }
        
        .modal-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: #ffffff;
            border-radius: 12px 12px 0 0;
        }
        
        .modal-header .btn-close {
            filter: brightness(0) invert(1);
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 0.2rem rgba(69, 104, 130, 0.25);
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 12px;
        }
        
        @media (max-width: 768px) {
            .page-title {
                font-size: 1.5rem;
            }
            
            .task-header {
                flex-direction: column;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="main-content">
        <div class="container">
            <h1 class="page-title"><i class="fas fa-tasks me-2"></i>Manajemen Tugas</h1>
            
            <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show animate__animated animate__fadeInDown">
                    <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show animate__animated animate__fadeInDown">
                    <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if (empty($task_list)): ?>
                <div class="empty-state animate__animated animate__fadeIn">
                    <i class="fas fa-check-circle fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">Tidak ada tugas</h5>
                    <p class="mb-0">Belum ada tugas yang diberikan kepada Anda</p>
                </div>
            <?php else: ?>
                <?php foreach ($task_list as $task): ?>
                    <?php
                    $deadline_class = '';
                    $deadline_text = '';
                    if ($task['deadline_hours'] !== null && $task['status'] != 'selesai') {
                        if ($task['deadline_hours'] < 0) {
                            $deadline_class = 'deadline-danger';
                            $deadline_text = 'Melewati deadline!';
                        } elseif ($task['deadline_hours'] < 24) {
                            $deadline_class = 'deadline-warning';
                            $deadline_text = 'Deadline kurang dari 24 jam!';
                        }
                    }
                    ?>
                    <div class="task-card animate__animated animate__fadeInUp">
                        <div class="task-header">
                            <div>
                                <span class="priority-badge priority-<?php echo $task['prioritas']; ?>">
                                    <i class="fas fa-exclamation-circle me-1"></i><?php echo $task['prioritas']; ?>
                                </span>
                                <span class="status-badge status-<?php echo $task['status']; ?> ms-2">
                                    <?php echo $task['status'] == 'diterima' ? 'Diterima' : ($task['status'] == 'dikerjakan' ? 'Dikerjakan' : 'Selesai'); ?>
                                </span>
                            </div>
                            <div>
                                <small class="text-muted">
                                    <i class="fas fa-calendar me-1"></i><?php echo date('d/m/Y', strtotime($task['tanggal_kejadian'])); ?>
                                </small>
                            </div>
                        </div>
                        <div class="task-body">
                            <h5><?php echo htmlspecialchars($task['judul']); ?></h5>
                            <p class="text-muted mb-2"><?php echo htmlspecialchars(substr($task['deskripsi'], 0, 150)); ?>...</p>
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <small class="text-muted"><i class="fas fa-tag me-1"></i>Kategori: <?php echo $task['kategori']; ?></small>
                                </div>
                                <div class="col-md-6">
                                    <small class="text-muted"><i class="fas fa-id-card me-1"></i>ID: #<?php echo str_pad($task['pengaduan_id'], 6, '0', STR_PAD_LEFT); ?></small>
                                </div>
                            </div>
                            <?php if ($task['deadline']): ?>
                                <div class="mt-2">
                                    <small class="text-muted"><i class="fas fa-hourglass-end me-1"></i>Deadline: <?php echo date('d/m/Y H:i', strtotime($task['deadline'])); ?></small>
                                </div>
                            <?php endif; ?>
                            <?php if ($deadline_class): ?>
                                <div class="<?php echo $deadline_class; ?> mt-2">
                                    <i class="fas fa-hourglass-half me-1"></i>
                                    <?php echo $deadline_text; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="task-footer">
                            <button class="btn btn-primary-custom btn-sm" data-bs-toggle="modal" data-bs-target="#updateModal<?php echo $task['id']; ?>">
                                <i class="fas fa-edit me-1"></i> Update Pengerjaan
                            </button>
                            <button class="btn btn-outline-custom btn-sm ms-2" data-bs-toggle="modal" data-bs-target="#detailModal<?php echo $task['id']; ?>">
                                <i class="fas fa-eye me-1"></i> Detail
                            </button>
                        </div>
                    </div>
                    
                    <!-- Modal Update Tugas -->
                    <div class="modal fade" id="updateModal<?php echo $task['id']; ?>" tabindex="-1">
                        <div class="modal-dialog modal-lg modal-dialog-centered">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Update Pengerjaan</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <form method="POST">
                                    <input type="hidden" name="tugas_id" value="<?php echo $task['id']; ?>">
                                    <div class="modal-body">
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">Status Pengerjaan</label>
                                            <select class="form-select" name="status" required>
                                                <option value="diterima" <?php echo $task['status'] == 'diterima' ? 'selected' : ''; ?>>Diterima (Belum Dikerjakan)</option>
                                                <option value="dikerjakan" <?php echo $task['status'] == 'dikerjakan' ? 'selected' : ''; ?>>Sedang Dikerjakan</option>
                                                <option value="selesai" <?php echo $task['status'] == 'selesai' ? 'selected' : ''; ?>>Selesai</option>
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">Tindakan yang Dilakukan</label>
                                            <textarea class="form-control" name="tindakan" rows="3" placeholder="Jelaskan tindakan perbaikan yang dilakukan..."><?php echo htmlspecialchars($task['tindakan'] ?? ''); ?></textarea>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">Sparepart yang Diganti (jika ada)</label>
                                            <input type="text" class="form-control" name="sparepart" placeholder="Contoh: Kabel VGA, RAM, Keyboard..." value="<?php echo htmlspecialchars($task['sparepart'] ?? ''); ?>">
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label fw-bold">Estimasi Biaya</label>
                                                <div class="input-group">
                                                    <span class="input-group-text">Rp</span>
                                                    <input type="number" class="form-control" name="estimasi_biaya" value="<?php echo $task['estimasi_biaya'] ?? 0; ?>">
                                                </div>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label fw-bold">Durasi Pengerjaan (menit)</label>
                                                <input type="number" class="form-control" name="durasi" placeholder="Contoh: 120" value="<?php echo $task['durasi_pengerjaan'] ?? 0; ?>">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                        <button type="submit" name="update_tugas" class="btn btn-primary-custom">Simpan</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Modal Detail Tugas -->
                    <div class="modal fade" id="detailModal<?php echo $task['id']; ?>" tabindex="-1">
                        <div class="modal-dialog modal-dialog-centered">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">Detail Tugas</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <h6 class="fw-bold text-primary">Informasi Pengaduan</h6>
                                        <table class="table table-sm table-borderless">
                                            <tr><td width="40%"><strong>ID Pengaduan</strong></td><td>#<?php echo str_pad($task['pengaduan_id'], 6, '0', STR_PAD_LEFT); ?></td></tr>
                                            <tr><td><strong>Judul</strong></td><td><?php echo htmlspecialchars($task['judul']); ?></td></tr>
                                            <tr><td><strong>Kategori</strong></td><td><?php echo $task['kategori']; ?></td></tr>
                                            <tr><td><strong>Prioritas</strong></td><td><?php echo $task['prioritas']; ?></td></tr>
                                            <tr><td><strong>Tanggal Kejadian</strong></td><td><?php echo date('d F Y', strtotime($task['tanggal_kejadian'])); ?></td></tr>
                                        </table>
                                    </div>
                                    <div class="mb-3">
                                        <h6 class="fw-bold text-primary">Deskripsi</h6>
                                        <div class="border rounded p-3 bg-light">
                                            <?php echo nl2br(htmlspecialchars($task['deskripsi'])); ?>
                                        </div>
                                    </div>
                                    <?php if ($task['lampiran']): ?>
                                    <div class="mb-3">
                                        <h6 class="fw-bold text-primary">Lampiran Foto</h6>
                                        <img src="../assets/uploads/<?php echo $task['lampiran']; ?>" class="img-fluid rounded" style="max-height: 200px;">
                                    </div>
                                    <?php endif; ?>
                                    <?php if ($task['tindakan']): ?>
                                    <div class="mb-3">
                                        <h6 class="fw-bold text-primary">Tindakan yang Dilakukan</h6>
                                        <div class="border rounded p-3 bg-light">
                                            <?php echo nl2br(htmlspecialchars($task['tindakan'])); ?>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    <?php if ($task['sparepart']): ?>
                                    <div class="mb-3">
                                        <h6 class="fw-bold text-primary">Sparepart yang Diganti</h6>
                                        <div class="border rounded p-3 bg-light">
                                            <?php echo htmlspecialchars($task['sparepart']); ?>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    <?php if ($task['estimasi_biaya'] > 0): ?>
                                    <div class="mb-3">
                                        <h6 class="fw-bold text-primary">Estimasi Biaya</h6>
                                        <div class="border rounded p-3 bg-light">
                                            Rp <?php echo number_format($task['estimasi_biaya'], 0, ',', '.'); ?>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    <?php if ($task['durasi_pengerjaan'] > 0): ?>
                                    <div class="mb-3">
                                        <h6 class="fw-bold text-primary">Durasi Pengerjaan</h6>
                                        <div class="border rounded p-3 bg-light">
                                            <?php 
                                            $durasi = $task['durasi_pengerjaan'];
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
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    
    <?php include 'footer.php'; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        .deadline-warning {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 10px;
            margin-top: 10px;
            border-radius: 8px;
        }
        .deadline-danger {
            background: #f8d7da;
            border-left: 4px solid #dc3545;
            padding: 10px;
            margin-top: 10px;
            border-radius: 8px;
            color: #dc3545;
        }
    </style>
</body>
</html>