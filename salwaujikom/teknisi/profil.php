<?php
require_once '../config/database.php';
$db = new Database();

if (!isLoggedIn() || !isTeknisi()) {
    redirect('../auth/login.php');
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Ambil data user
$result = $db->query("SELECT * FROM users WHERE id = '$user_id'");
$user = $result->fetch_assoc();

// Handle edit profil
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['edit_profil'])) {
        $nama = $db->escape_string($_POST['nama']);
        $email = $db->escape_string($_POST['email']);
        
        $check = $db->query("SELECT id FROM users WHERE email = '$email' AND id != '$user_id'");
        if ($check->num_rows > 0) {
            $error = "Email sudah digunakan oleh user lain!";
        } else {
            $query = "UPDATE users SET nama = '$nama', email = '$email' WHERE id = '$user_id'";
            if ($db->conn->query($query)) {
                $_SESSION['nama'] = $nama;
                $_SESSION['email'] = $email;
                $_SESSION['success'] = "Profil berhasil diperbarui!";
                redirect('profil.php');
            } else {
                $error = "Gagal memperbarui profil: " . $db->conn->error;
            }
        }
    }
    
    // Handle ganti password
    if (isset($_POST['ganti_password'])) {
        $password_lama = $_POST['password_lama'];
        $password_baru = $_POST['password_baru'];
        $konfirmasi_password = $_POST['konfirmasi_password'];
        
        if (empty($password_lama) || empty($password_baru) || empty($konfirmasi_password)) {
            $error = "Semua field password harus diisi!";
        } elseif ($password_baru !== $konfirmasi_password) {
            $error = "Password baru tidak cocok!";
        } elseif (strlen($password_baru) < 6) {
            $error = "Password minimal 6 karakter!";
        } else {
            $check = $db->query("SELECT password FROM users WHERE id = '$user_id'");
            if ($check->num_rows > 0) {
                $user_data = $check->fetch_assoc();
                if (password_verify($password_lama, $user_data['password'])) {
                    $hashed_password = password_hash($password_baru, PASSWORD_DEFAULT);
                    $query = "UPDATE users SET password = '$hashed_password' WHERE id = '$user_id'";
                    
                    if ($db->conn->query($query)) {
                        $_SESSION['success'] = "Password berhasil diubah!";
                        redirect('profil.php');
                    } else {
                        $error = "Gagal mengubah password: " . $db->conn->error;
                    }
                } else {
                    $error = "Password lama salah!";
                }
            }
        }
    }
}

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
    <title>Profil - AssetCare Teknisi</title>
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
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }
        
        .main-content {
            flex: 1;
            padding: 20px 0;
        }
        
        .profile-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            padding: 50px 0;
            border-radius: 0 0 20px 20px;
            margin-bottom: 30px;
            text-align: center;
        }
        
        .profile-avatar-large {
            width: 120px;
            height: 120px;
            background: white;
            color: var(--primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 3rem;
            margin: 0 auto 20px;
            border: 4px solid rgba(255, 255, 255, 0.3);
        }
        
        .btn-primary-custom {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            border: none;
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .btn-primary-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(27, 60, 83, 0.3);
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
        
        .card-profile {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            overflow: hidden;
        }
        
        .card-profile .card-header {
            background: var(--light);
            border-bottom: 2px solid var(--accent);
            color: var(--primary);
            font-weight: 700;
            padding: 20px;
        }
        
        .info-item {
            padding: 15px 0;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .info-item:last-child {
            border-bottom: none;
        }
        
        .info-label {
            color: #666;
            font-weight: 600;
            min-width: 120px;
        }
        
        .info-value {
            color: #333;
            font-weight: 500;
            text-align: right;
            flex: 1;
        }
        
        .badge-role {
            background: var(--accent);
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        
        .modal-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            border-radius: 15px 15px 0 0;
        }
        
        .modal-content {
            border-radius: 15px;
            border: none;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 0.2rem rgba(69, 104, 130, 0.25);
        }
        
        .password-input {
            position: relative;
        }
        
        .toggle-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: var(--secondary);
            background: none;
            border: none;
            z-index: 10;
        }
        
        @media (max-width: 768px) {
            .profile-header {
                padding: 40px 0;
            }
            
            .profile-avatar-large {
                width: 100px;
                height: 100px;
                font-size: 2.5rem;
            }
            
            .info-item {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .info-value {
                text-align: left;
                margin-top: 5px;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="main-content">
        <div class="container">
            <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show animate__animated animate__fadeInDown" role="alert">
                    <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show animate__animated animate__fadeInDown" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <div class="profile-header animate__animated animate__fadeIn">
                <div class="profile-avatar-large">
                    <?php echo generateInitials($user['nama']); ?>
                </div>
                <h1 class="display-6 fw-bold mb-2"><?php echo htmlspecialchars($user['nama']); ?></h1>
                <p class="lead mb-0">
                    <span class="badge-role me-2">Teknisi</span>
                    <span class="opacity-75">Bergabung sejak <?php echo date('F Y', strtotime($user['created_at'])); ?></span>
                </p>
            </div>
            
            <div class="row">
                <div class="col-lg-8 mb-4">
                    <div class="card-profile animate__animated animate__fadeInLeft">
                        <div class="card-header">
                            <i class="fas fa-user-circle me-2"></i>Informasi Profil
                        </div>
                        <div class="card-body">
                            <div class="info-item">
                                <span class="info-label">Nama Lengkap</span>
                                <span class="info-value"><?php echo htmlspecialchars($user['nama']); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Email</span>
                                <span class="info-value"><?php echo htmlspecialchars($user['email']); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Role</span>
                                <span class="info-value">
                                    <span class="badge-role">Teknisi</span>
                                </span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">Tanggal Bergabung</span>
                                <span class="info-value"><?php echo date('d F Y', strtotime($user['created_at'])); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">ID User</span>
                                <span class="info-value font-monospace">#<?php echo str_pad($user['id'], 6, '0', STR_PAD_LEFT); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4 mb-4">
                    <div class="card-profile animate__animated animate__fadeInRight">
                        <div class="card-header">
                            <i class="fas fa-cogs me-2"></i>Aksi Profil
                        </div>
                        <div class="card-body">
                            <div class="d-grid gap-3">
                                <button class="btn btn-primary-custom btn-lg" data-bs-toggle="modal" data-bs-target="#editProfilModal">
                                    <i class="fas fa-edit me-2"></i>Edit Profil
                                </button>
                                
                                <button class="btn btn-outline-custom btn-lg" data-bs-toggle="modal" data-bs-target="#gantiPasswordModal">
                                    <i class="fas fa-key me-2"></i>Ganti Password
                                </button>
                                
                                <a href="riwayat.php" class="btn btn-outline-custom btn-lg">
                                    <i class="fas fa-history me-2"></i>Riwayat Tugas
                                </a>
                                
                                <a href="../auth/logout.php" class="btn btn-outline-danger btn-lg">
                                    <i class="fas fa-sign-out-alt me-2"></i>Logout
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal Edit Profil -->
    <div class="modal fade" id="editProfilModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-edit me-2"></i>Edit Profil</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Nama Lengkap</label>
                            <input type="text" class="form-control" name="nama" value="<?php echo htmlspecialchars($user['nama']); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="edit_profil" class="btn btn-primary-custom">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Modal Ganti Password -->
    <div class="modal fade" id="gantiPasswordModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-key me-2"></i>Ganti Password</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Password Lama</label>
                            <div class="password-input">
                                <input type="password" class="form-control" name="password_lama" required id="oldPassword">
                                <button type="button" class="toggle-password" onclick="togglePassword('oldPassword')">
                                    <i class="far fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password Baru</label>
                            <div class="password-input">
                                <input type="password" class="form-control" name="password_baru" required id="newPassword">
                                <button type="button" class="toggle-password" onclick="togglePassword('newPassword')">
                                    <i class="far fa-eye"></i>
                                </button>
                            </div>
                            <small class="text-muted">Minimal 6 karakter</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Konfirmasi Password Baru</label>
                            <div class="password-input">
                                <input type="password" class="form-control" name="konfirmasi_password" required id="confirmPassword">
                                <button type="button" class="toggle-password" onclick="togglePassword('confirmPassword')">
                                    <i class="far fa-eye"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="ganti_password" class="btn btn-primary-custom">Ganti Password</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <?php include 'footer.php'; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function togglePassword(inputId) {
            const input = document.getElementById(inputId);
            const icon = input.parentNode.querySelector('i');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
        
        document.querySelectorAll('.modal').forEach(modal => {
            modal.addEventListener('show.bs.modal', function() {
                this.classList.add('animate__animated', 'animate__fadeIn');
            });
        });
    </script>
</body>
</html>