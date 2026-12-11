<?php
/**
 * FILE: ulasan_simpan.php — Proses Simpan Ulasan
 * Dipanggil via form POST dari riwayat.php (modal ulasan)
 */
require_once 'config/koneksi.php';
requireLogin();

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: riwayat.php');
    exit;
}

$pesanan_id = intval($_POST['pesanan_id'] ?? 0);
$rating     = intval($_POST['rating']     ?? 0);
$komentar   = htmlspecialchars(trim($_POST['komentar'] ?? ''));

// ============================================================
// VALIDASI
// ============================================================
if ($pesanan_id <= 0 || $rating < 1 || $rating > 5) {
    header('Location: riwayat.php?alert=error&msg=' . urlencode('Data ulasan tidak valid.'));
    exit;
}

// Verifikasi: pesanan ini milik user yang login dan statusnya Selesai
$cek = $pdo->prepare(
    "SELECT id FROM pesanan
     WHERE id = :pid AND user_id = :uid AND status_pesanan = 'Selesai'
     LIMIT 1"
);
$cek->execute([':pid' => $pesanan_id, ':uid' => $user_id]);
if (!$cek->fetch()) {
    header('Location: riwayat.php?alert=error&msg=' . urlencode('Pesanan tidak ditemukan atau belum selesai.'));
    exit;
}

// Cek apakah sudah pernah mengulas pesanan ini
$cek2 = $pdo->prepare("SELECT id FROM ulasan WHERE pesanan_id = :pid AND user_id = :uid");
$cek2->execute([':pid' => $pesanan_id, ':uid' => $user_id]);
if ($cek2->fetch()) {
    header('Location: riwayat.php?alert=error&msg=' . urlencode('Anda sudah memberikan ulasan untuk pesanan ini.'));
    exit;
}

// ============================================================
// SIMPAN ULASAN
// ============================================================
$ins = $pdo->prepare(
    "INSERT INTO ulasan (user_id, pesanan_id, rating, komentar)
     VALUES (:uid, :pid, :rating, :komentar)"
);
$ins->execute([
    ':uid'      => $user_id,
    ':pid'      => $pesanan_id,
    ':rating'   => $rating,
    ':komentar' => $komentar ?: null,
]);

header('Location: riwayat.php?alert=success&msg=' . urlencode('Ulasan berhasil dikirim! Terima kasih 😊'));
exit;
