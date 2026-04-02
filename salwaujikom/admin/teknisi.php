<?php
require_once '../config/database.php';
$db = new Database();

if (!isLoggedIn() || !isAdmin()) {
    redirect('../auth/login.php');
}

$error = '';
$success = '';

// Handle tambah teknisi
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah_teknisi'])) {
    $nama = $db->escape_string($_POST['nama']);
    $email = $db->escape_string($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    $errors = [];
    
    if (empty($nama)) $errors[] = "Nama harus diisi";
    if (empty($email)) $errors[] = "Email harus diisi";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Format email tidak valid";
    if (empty($password)) $errors[] = "Password harus diisi";
    if ($password != $confirm_password) $errors[] = "Password tidak cocok";
    if (strlen($password) < 6) $errors[] = "Password minimal 6 karakter";
    
    $check = $db->query("SELECT id FROM users WHERE email = '$email'");
    if ($check->num_rows > 0) $errors[] = "Email sudah terdaftar";
    
    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $query = "INSERT INTO users (nama, email, password, role) VALUES ('$nama', '$email', '$hashed_password', 'teknisi')";
        
        if ($db->conn->query($query)) {
            $_SESSION['success'] = "Akun teknisi berhasil ditambahkan!";
            redirect('teknisi.php');
        } else {
            $error = "Gagal menambahkan: " . $db->conn->error;
        }
    } else {
        $error = implode("<br>", $errors);
    }
}

// Handle hapus teknisi
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['hapus_teknisi'])) {
    $teknisi_id = $db->escape_string($_POST['teknisi_id']);
    
    if ($teknisi_id == $_SESSION['user_id']) {
        $error = "Tidak dapat menghapus akun sendiri!";
    } else {
        $query = "DELETE FROM users WHERE id = '$teknisi_id' AND role = 'teknisi'";
        if ($db->conn->query($query)) {
            $_SESSION['success'] = "Akun teknisi berhasil dihapus!";
            redirect('teknisi.php');
        } else {
            $error = "Gagal menghapus: " . $db->conn->error;
        }
    }
}

// Handle edit teknisi
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_teknisi'])) {
    $teknisi_id = $db->escape_string($_POST['teknisi_id']);
    $nama = $db->escape_string($_POST['nama']);
    $email = $db->escape_string($_POST['email']);
    
    $check = $db->query("SELECT id FROM users WHERE email = '$email' AND id != '$teknisi_id'");
    if ($check->num_rows > 0) {
        $error = "Email sudah digunakan oleh user lain!";
    } else {
        $query = "UPDATE users SET nama = '$nama', email = '$email' WHERE id = '$teknisi_id' AND role = 'teknisi'";
        if ($db->conn->query($query)) {
            $_SESSION['success'] = "Akun teknisi berhasil diupdate!";
            redirect('teknisi.php');
        } else {
            $error = "Gagal mengupdate: " . $db->conn->error;
        }
    }
}

// Ambil data teknisi
$result = $db->query("SELECT * FROM users WHERE role = 'teknisi' ORDER BY created_at DESC");
$teknisi_list = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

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
    <title>Manajemen Teknisi - AssetCare Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #09637E;
            --secondary: #088395;
            --accent: #7AB2B2;
            --light: #EBF4F6;
        }
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', sans-serif;
        }
        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.8);
            padding: 12px 20px;
            margin: 5px 0;
            border-radius: 8px;
            transition: all 0.3s;
            font-weight: 500;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            background: rgba(255, 255, 255, 0.15);
            color: white;
        }
        .sidebar .nav-link i {
            width: 25px;
        }
        .sidebar {
            background: linear-gradient(180deg, var(--primary) 0%, var(--secondary) 100%);
            min-height: 100vh;
            color: white;
            position: fixed;
            width: 250px;
        }
        .main-content {
            margin-left: 250px;
            padding: 20px;
        }
        .navbar-top {
            background: white;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            padding: 15px 20px;
            margin: -20px -20px 20px;
        }
        .profile-avatar {
            width: 40px;
            height: 40px;
            background: var(--primary);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }
        .card-custom {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
            padding: 25px;
            margin-bottom: 20px;
        }
        .teknisi-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.05);
            padding: 20px;
            margin-bottom: 20px;
            transition: all 0.3s;
            height: 100%;
        }
        .teknisi-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
        .teknisi-avatar {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            font-weight: bold;
            margin: 0 auto 15px;
        }
        .btn-primary-custom {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border: none;
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s;
        }
        .btn-primary-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(9, 99, 126, 0.3);
            color: white;
        }
        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
            }
            .main-content {
                margin-left: 70px;
            }
        }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    <div class="main-content">
        <div class="navbar-top d-flex justify-content-between align-items-center">
            <h4 class="mb-0 text-primary"><i class="fas fa-tools me-2"></i>Manajemen Teknisi</h4>
            <div class="d-flex align-items-center gap-3">
                <a href="index.php" class="btn btn-outline-primary btn-sm">
                    <i class="fas fa-arrow-left me-1"></i> Dashboard
                </a>
                <div class="dropdown">
                    <a href="#" class="d-flex align-items-center text-decoration-none dropdown-toggle" data-bs-toggle="dropdown">
                        <div class="profile-avatar me-2"><?php echo generateInitials($_SESSION['nama']); ?></div>
                        <div>
                            <span class="fw-bold"><?php echo $_SESSION['nama']; ?></span><br>
                            <small class="text-muted">Admin</small>
                        </div>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="profil.php"><i class="fas fa-user me-2"></i>Profil</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="../auth/logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                    </ul>
                </div>
            </div>
        </div>
        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <div class="card-custom">
            <h5 class="mb-3"><i class="fas fa-user-plus me-2"></i>Tambah Teknisi Baru</h5>
            <form method="POST">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text" class="form-control" name="nama" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Email</label>
                        <input type="email" class="form-control" name="email" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Password</label>
                        <input type="password" class="form-control" name="password" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Konfirmasi Password</label>
                        <input type="password" class="form-control" name="confirm_password" required>
                    </div>
                    <div class="col-12">
                        <button type="submit" name="tambah_teknisi" class="btn btn-primary-custom">
                            <i class="fas fa-plus me-1"></i> Tambah Teknisi
                        </button>
                    </div>
                </div>
            </form>
        </div>
        <div class="row">
            <?php if (empty($teknisi_list)): ?>
                <div class="col-12">
                    <div class="card-custom text-center py-5">
                        <i class="fas fa-tools fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">Belum ada teknisi</h5>
                        <p class="mb-0">Tambahkan teknisi menggunakan form di atas</p>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($teknisi_list as $t): ?>
                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="teknisi-card">
                            <div class="teknisi-avatar">
                                <?php echo generateInitials($t['nama']); ?>
                            </div>
                            <div class="text-center">
                                <h5 class="mb-1"><?php echo htmlspecialchars($t['nama']); ?></h5>
                                <p class="text-muted mb-2">
                                    <i class="fas fa-envelope me-1"></i><?php echo $t['email']; ?>
                                </p>
                                <p class="text-muted mb-3">
                                    <i class="fas fa-calendar me-1"></i>Bergabung: <?php echo date('d/m/Y', strtotime($t['created_at'])); ?>
                                </p>
                                <div class="d-flex gap-2">
                                    <button class="btn btn-sm btn-outline-primary flex-fill" data-bs-toggle="modal" data-bs-target="#editModal<?php echo $t['id']; ?>">
                                        <i class="fas fa-edit me-1"></i> Edit
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger flex-fill" data-bs-toggle="modal" data-bs-target="#hapusModal<?php echo $t['id']; ?>">
                                        <i class="fas fa-trash me-1"></i> Hapus
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Modal Edit -->
                    <div class="modal fade" id="editModal<?php echo $t['id']; ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header bg-primary text-white">
                                    <h5 class="modal-title">Edit Teknisi</h5>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                </div>
                                <form method="POST">
                                    <input type="hidden" name="teknisi_id" value="<?php echo $t['id']; ?>">
                                    <div class="modal-body">
                                        <div class="mb-3">
                                            <label class="form-label">Nama Lengkap</label>
                                            <input type="text" class="form-control" name="nama" value="<?php echo htmlspecialchars($t['nama']); ?>" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Email</label>
                                            <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($t['email']); ?>" required>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                        <button type="submit" name="edit_teknisi" class="btn btn-primary">Simpan</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    <!-- Modal Hapus -->
                    <div class="modal fade" id="hapusModal<?php echo $t['id']; ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header bg-danger text-white">
                                    <h5 class="modal-title">Konfirmasi Hapus</h5>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                </div>
                                <form method="POST">
                                    <input type="hidden" name="teknisi_id" value="<?php echo $t['id']; ?>">
                                    <div class="modal-body">
                                        <p>Apakah Anda yakin ingin menghapus teknisi <strong><?php echo htmlspecialchars($t['nama']); ?></strong>?</p>
                                        <p class="text-danger mb-0"><i class="fas fa-exclamation-triangle me-1"></i>Data yang terkait dengan teknisi ini akan tetap ada.</p>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                        <button type="submit" name="hapus_teknisi" class="btn btn-danger">Ya, Hapus</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>