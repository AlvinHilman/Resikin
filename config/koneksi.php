<?php
/**
 * FILE: koneksi.php
 */

session_start();

define('DB_HOST',    'localhost');
define('DB_NAME',    'resikin_db');
define('DB_USER',    'root');
define('DB_PASS',    '');
define('DB_CHARSET', 'utf8mb4');

$dsn = "mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=".DB_CHARSET;
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    die('<div style="font-family:sans-serif;padding:2rem;color:#dc2626;background:#fee2e2;border-radius:12px;margin:2rem;">
        <strong>❌ Koneksi Database Gagal</strong><br>
        Pastikan MySQL berjalan dan konfigurasi di koneksi.php sudah benar.<br>
        <small>'.$e->getMessage().'</small>
    </div>');
}

/** Cek apakah user sudah login */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/** Cek apakah user adalah admin */
function isAdmin() {
    return isLoggedIn() && ($_SESSION['user_role'] ?? '') === 'admin';
}

/** Redirect paksa ke halaman login jika belum login (BUG FIXED) */
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: index.php?mode=login');
        exit;
    }
}

/** Redirect paksa ke home jika bukan admin */
function requireAdmin() {
    if (!isAdmin()) {
        header('Location: home.php');
        exit;
    }
}

/** Format Rupiah */
function rupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

/** Format tanggal Indonesia */
function tglIndo($tgl) {
    $bl = [1=>'Jan',2=>'Feb',3=>'Mar',4=>'Apr',5=>'Mei',6=>'Jun',
            7=>'Jul',8=>'Agu',9=>'Sep',10=>'Okt',11=>'Nov',12=>'Des'];
    $ts = strtotime($tgl);
    return date('d', $ts) . ' ' . $bl[(int)date('m', $ts)] . ' ' . date('Y', $ts);
}

/** Badge class untuk status */
function badgeClass($s) {
    return ['Menunggu'=>'badge-warning','Diproses'=>'badge-info',
            'Selesai'=>'badge-success','Dibatalkan'=>'badge-danger'][$s] ?? 'badge-warning';
}

/** Emoji status */
function statusEmoji($s) {
    return ['Menunggu'=>'🕐','Diproses'=>'🔄','Selesai'=>'✅','Dibatalkan'=>'❌'][$s] ?? '🕐';
}

// ============================================================
// KONFIGURASI UPLOAD & RENDER AVATAR GLOBAL
// ============================================================
define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('UPLOAD_URL', 'uploads/');

function isAvatarFile($avatar) {
    return (bool) preg_match('/\.(jpg|jpeg|png)$/i', (string) $avatar);
}

function renderAvatarInner($avatar) {
    if (isAvatarFile($avatar) && file_exists(UPLOAD_DIR . $avatar)) {
        $src = UPLOAD_URL . rawurlencode($avatar);
        return '<img src="' . htmlspecialchars($src) . '" alt="Avatar" style="width:100%;height:100%;object-fit:cover;">';
    }
    return htmlspecialchars((string) $avatar);
}

// Fungsi Global untuk menampilkan Avatar di Navbar
function renderNavbarAvatar($foto_profil) {
    // Cek apakah user punya foto dan filenya benar-benar ada di folder uploads/
    if (!empty($foto_profil) && file_exists(__DIR__ . '/uploads/' . $foto_profil)) {
        // Jika ada, tampilkan gambar. Tambahkan time() agar kebal dari cache browser (bug gambar tidak berubah)
        return '<img src="uploads/' . htmlspecialchars($foto_profil) . '?t=' . time() . '" alt="Profil" style="width: 35px; height: 35px; border-radius: 50%; object-fit: cover;">';
    } else {
        // Jika tidak ada, tampilkan icon default (sesuaikan dengan class icon di style.css kamu)
        return '<div style="width: 35px; height: 35px; border-radius: 50%; background-color: #ccc; display: flex; align-items: center; justify-content: center; font-weight: bold; color: white;">U</div>'; 
    }
}
?>