<?php
session_start();

class Database {
    private $host = "localhost";
    private $username = "root";
    private $password = "";
    private $database = "sapraskantor";
    public $conn;

    public function __construct() {
        $this->conn = new mysqli($this->host, $this->username, $this->password, $this->database);
        
        if ($this->conn->connect_error) {
            die("Koneksi gagal: " . $this->conn->connect_error);
        }
        
        // Set charset to UTF-8
        $this->conn->set_charset("utf8");
    }

    public function escape_string($string) {
        return $this->conn->real_escape_string($string);
    }

    public function query($sql) {
        return $this->conn->query($sql);
    }
}

// Fungsi helper
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] == 'admin';
}

function isTeknisi() {
    return isset($_SESSION['role']) && $_SESSION['role'] == 'teknisi';
}

function isUser() {
    return isset($_SESSION['role']) && $_SESSION['role'] == 'user';
}

function redirect($url) {
    header("Location: $url");
    exit();
}

function generateInitials($name) {
    if (empty($name)) return '?';
    
    $words = explode(' ', trim($name));
    $initials = '';
    
    if (count($words) >= 2) {
        $initials = strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1));
    } else {
        $initials = strtoupper(substr($words[0], 0, 2));
    }
    
    return $initials;
}

function getStatusColor($status) {
    switch($status) {
        case 'Menunggu': return 'warning';
        case 'Diproses': return 'info';
        case 'Selesai': return 'success';
        case 'Ditolak': return 'danger';
        default: return 'secondary';
    }
}

function getPriorityColor($priority) {
    switch($priority) {
        case 'Rendah': return 'success';
        case 'Sedang': return 'warning';
        case 'Tinggi': return 'danger';
        case 'Darurat': return 'dark';
        default: return 'secondary';
    }
}

function getPriorityDeadline($priority) {
    switch($priority) {
        case 'Darurat': return '+1 day';
        case 'Tinggi': return '+2 days';
        case 'Sedang': return '+5 days';
        case 'Rendah': return '+7 days';
        default: return '+7 days';
    }
}

function formatDuration($minutes) {
    if ($minutes < 60) {
        return $minutes . ' menit';
    } elseif ($minutes < 1440) {
        $hours = floor($minutes / 60);
        $mins = $minutes % 60;
        return $hours . ' jam ' . ($mins > 0 ? $mins . ' menit' : '');
    } else {
        $days = floor($minutes / 1440);
        $hours = floor(($minutes % 1440) / 60);
        return $days . ' hari ' . ($hours > 0 ? $hours . ' jam' : '');
    }
}
?>