<?php
/**
 * FILE: api/pesanan_crud.php
 * Menangani Create, Read (single), Update Pesanan & Delete Ulasan via AJAX
 */

require_once '../config/koneksi.php';

header('Content-Type: application/json');

if (!isAdmin()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Akses ditolak.']);
    exit;
}

$aksi = $_REQUEST['aksi'] ?? '';

try {
    // 1. AMBIL 1 DATA PESANAN (UNTUK FORM EDIT MODAL)
    if ($aksi === 'get_detail') {
        $id = intval($_GET['id'] ?? 0);
        $stmt = $pdo->prepare("SELECT * FROM pesanan WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $data = $stmt->fetch();

        if ($data) {
            echo json_encode(['success' => true, 'data' => $data]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Data pesanan tidak ditemukan.']);
        }
        exit;
    }

    // Pastikan metode POST untuk aksi ubah data
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Metode tidak diizinkan.']);
        exit;
    }

    // 2. TAMBAH PESANAN BARU (CREATE)
    if ($aksi === 'create') {
        $nama    = trim($_POST['nama_pelanggan'] ?? '');
        $no_hp   = trim($_POST['no_hp'] ?? '');
        $alamat  = trim($_POST['alamat'] ?? '');
        $layanan = trim($_POST['jenis_layanan'] ?? '');
        $tanggal = trim($_POST['tanggal_pesan'] ?? '');
        $harga   = floatval($_POST['total_harga'] ?? 0);
        $catatan = trim($_POST['catatan'] ?? '');
        $status  = trim($_POST['status_pesanan'] ?? 'Menunggu');

        if ($nama === '' || $no_hp === '' || $alamat === '' || $layanan === '' || $tanggal === '' || $harga <= 0) {
            echo json_encode(['success' => false, 'message' => 'Harap lengkapi semua kolom wajib dengan benar.']);
            exit;
        }

        $sql = "INSERT INTO pesanan (user_id, nama_pelanggan, no_hp, alamat, jenis_layanan, tanggal_pesan, total_harga, catatan, status_pesanan)
                VALUES (NULL, :nama, :hp, :alamat, :layanan, :tgl, :harga, :catatan, :status)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':nama'    => $nama,
            ':hp'      => $no_hp,
            ':alamat'  => $alamat,
            ':layanan' => $layanan,
            ':tgl'     => $tanggal,
            ':harga'   => $harga,
            ':catatan' => $catatan !== '' ? $catatan : null,
            ':status'  => $status
        ]);

        echo json_encode(['success' => true, 'message' => "Pesanan baru untuk <strong>" . htmlspecialchars($nama) . "</strong> berhasil ditambahkan."]);
        exit;
    }

    // 3. UPDATE DETAIL PESANAN (UPDATE)
    if ($aksi === 'update') {
        $id      = intval($_POST['id'] ?? 0);
        $nama    = trim($_POST['nama_pelanggan'] ?? '');
        $no_hp   = trim($_POST['no_hp'] ?? '');
        $alamat  = trim($_POST['alamat'] ?? '');
        $layanan = trim($_POST['jenis_layanan'] ?? '');
        $tanggal = trim($_POST['tanggal_pesan'] ?? '');
        $harga   = floatval($_POST['total_harga'] ?? 0);
        $catatan = trim($_POST['catatan'] ?? '');
        $status  = trim($_POST['status_pesanan'] ?? 'Menunggu');

        if ($id <= 0 || $nama === '' || $no_hp === '' || $alamat === '' || $layanan === '' || $tanggal === '' || $harga <= 0) {
            echo json_encode(['success' => false, 'message' => 'Data pembaruan tidak valid atau belum lengkap.']);
            exit;
        }

        $sql = "UPDATE pesanan 
                SET nama_pelanggan = :nama, no_hp = :hp, alamat = :alamat, jenis_layanan = :layanan, 
                    tanggal_pesan = :tgl, total_harga = :harga, catatan = :catatan, status_pesanan = :status
                WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':nama'    => $nama,
            ':hp'      => $no_hp,
            ':alamat'  => $alamat,
            ':layanan' => $layanan,
            ':tgl'     => $tanggal,
            ':harga'   => $harga,
            ':catatan' => $catatan !== '' ? $catatan : null,
            ':status'  => $status,
            ':id'      => $id
        ]);

        echo json_encode(['success' => true, 'message' => "Data pesanan <strong>#$id</strong> berhasil diperbarui."]);
        exit;
    }

    // 4. HAPUS ULASAN (MODERASI ADMIN)
    if ($aksi === 'hapus_ulasan') {
        $id = intval($_POST['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'ID ulasan tidak valid.']);
            exit;
        }
        $stmt = $pdo->prepare("DELETE FROM ulasan WHERE id = :id");
        $stmt->execute([':id' => $id]);

        echo json_encode(['success' => true, 'message' => "Ulasan #$id berhasil dihapus."]);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Aksi tidak dikenali.']);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Kesalahan database: ' . $e->getMessage()]);
}