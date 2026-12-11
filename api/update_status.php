<?php
/**
 * FILE: api/update_status.php
 * Menangani aksi AJAX Ubah Status & Hapus Pesanan di Dashboard Admin
 */

require_once '../config/koneksi.php';

header('Content-Type: application/json');

if (!isAdmin()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Akses ditolak.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Metode tidak diizinkan.']);
    exit;
}

verifyCsrfToken();

$aksi = $_POST['aksi'] ?? 'update_status';
$id   = intval($_POST['id'] ?? 0);

if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID pesanan tidak valid.']);
    exit;
}

try {
    if ($aksi === 'hapus') {
        $pdo->prepare("DELETE FROM ulasan WHERE pesanan_id = :id")->execute([':id' => $id]);
        $stmt = $pdo->prepare("DELETE FROM pesanan WHERE id = :id");
        $stmt->execute([':id' => $id]);

        if ($stmt->rowCount() > 0) {
            echo json_encode(['success' => true, 'message' => "Pesanan #$id berhasil dihapus."]);
        } else {
            echo json_encode(['success' => false, 'message' => "Pesanan #$id tidak ditemukan."]);
        }
        exit;
    }

    // Aksi default: update status_pesanan
    $status = trim($_POST['status'] ?? '');
    $valid  = ['Menunggu', 'Diproses', 'Selesai', 'Dibatalkan'];

    if (!in_array($status, $valid, true)) {
        echo json_encode(['success' => false, 'message' => 'Status pesanan tidak valid.']);
        exit;
    }

    $stmt = $pdo->prepare("UPDATE pesanan SET status_pesanan = :s WHERE id = :id");
    $stmt->execute([':s' => $status, ':id' => $id]);

    echo json_encode([
        'success' => true,
        'message' => "Status pesanan #$id diubah menjadi $status."
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Kesalahan database: ' . $e->getMessage()]);
}