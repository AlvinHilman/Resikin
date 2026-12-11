<?php
session_start();
require_once '../config/koneksi.php';

header('Content-Type: application/json');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Akses ditolak']);
    exit;
}

$id     = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$status = isset($_POST['status']) ? trim($_POST['status']) : '';
$allowedStatus = ['pending', 'diproses', 'selesai', 'dibatalkan'];

if ($id <= 0 || !in_array($status, $allowedStatus)) {
    echo json_encode(['success' => false, 'message' => 'Data tidak valid']);
    exit;
}

$stmt = $conn->prepare("UPDATE bookings SET status = ? WHERE id = ?");
$stmt->bind_param("si", $status, $id);

if ($stmt->execute()) {
    echo json_encode([
        'success' => true,
        'message' => 'Status pesanan berhasil diperbarui menjadi ' . ucfirst($status)
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Gagal memperbarui database']);
}