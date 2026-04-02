<?php
if (!isset($_SESSION['user_id'])) {
    return;
}
$user_name = $_SESSION['nama'] ?? 'Teknisi';
$user_role = $_SESSION['role'] ?? 'teknisi';
$current_page = basename($_SERVER['PHP_SELF']);
?>
<nav class="navbar navbar-expand-lg navbar-custom sticky-top">
    <div class="container">
        <a class="navbar-brand" href="index.php">
            <i class="fas fa-tools me-2"></i>AssetCare Teknisi
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"><i class="fas fa-bars text-white"></i></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page == 'index.php' ? 'active' : ''; ?>" href="index.php">
                        <i class="fas fa-home me-1"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page == 'tugas.php' ? 'active' : ''; ?>" href="tugas.php">
                        <i class="fas fa-tasks me-1"></i> Tugas
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page == 'galeri.php' ? 'active' : ''; ?>" href="galeri.php">
                        <i class="fas fa-images me-1"></i> Galeri
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page == 'riwayat.php' ? 'active' : ''; ?>" href="riwayat.php">
                        <i class="fas fa-history me-1"></i> Riwayat
                    </a>
                </li>
            </ul>
            <div class="d-flex align-items-center mt-3 mt-lg-0 ms-lg-3">
                <a href="profil.php" class="d-flex align-items-center text-decoration-none me-2">
                    <div class="profile-avatar me-2"><?php echo generateInitials($user_name); ?></div>
                    <div class="text-white d-none d-lg-block">
                        <span class="fw-bold"><?php echo htmlspecialchars($user_name); ?></span><br>
                        <small class="opacity-75">Teknisi</small>
                    </div>
                </a>
                <a href="../auth/logout.php" class="btn btn-outline-light btn-sm" title="Logout">
                    <i class="fas fa-sign-out-alt"></i>
                </a>
            </div>
        </div>
    </div>
</nav>

<style>
    :root {
        --primary: #1B3C53;
        --secondary: #234C6A;
        --accent: #456882;
        --light: #E3E3E3;
    }
    .navbar-custom {
        background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%) !important;
        box-shadow: 0 4px 20px rgba(27, 60, 83, 0.15);
        padding: 12px 0;
    }
    .navbar-custom .navbar-brand {
        color: white !important;
        font-weight: 700;
        font-size: 1.6rem;
    }
    .navbar-custom .nav-link {
        color: rgba(255,255,255,0.9) !important;
        font-weight: 500;
        padding: 8px 16px;
        border-radius: 8px;
        transition: all 0.3s;
        margin: 0 4px;
    }
    .navbar-custom .nav-link:hover,
    .navbar-custom .nav-link.active {
        background: rgba(255,255,255,0.15);
        color: white !important;
        transform: translateY(-2px);
    }
    .profile-avatar {
        width: 45px;
        height: 45px;
        background: white;
        color: var(--primary);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 1.2rem;
        border: 3px solid rgba(255,255,255,0.3);
        transition: 0.3s;
    }
    .profile-avatar:hover {
        transform: scale(1.1);
        border-color: white;
    }
    .btn-outline-light {
        border-color: rgba(255,255,255,0.5);
    }
    .btn-outline-light:hover {
        background: rgba(255,255,255,0.2);
        color: white;
    }
    @media (max-width: 991.98px) {
        .navbar-custom .navbar-collapse {
            background: rgba(27, 60, 83, 0.95);
            border-radius: 15px;
            padding: 15px;
            margin-top: 15px;
            max-height: 80vh;
            overflow-y: auto;
        }
        .navbar-custom .nav-link {
            padding: 12px 15px !important;
            margin: 3px 0;
            text-align: left;
        }
        .navbar-custom .nav-link i {
            width: 25px;
        }
        .d-flex.align-items-center {
            width: 100%;
            justify-content: space-between;
        }
        .d-flex.align-items-center a:first-child {
            flex-grow: 1;
        }
    }
    @media (max-width: 576px) {
        .navbar-custom .navbar-brand {
            font-size: 1.3rem;
        }
        .profile-avatar {
            width: 40px;
            height: 40px;
            font-size: 1rem;
        }
    }
</style>