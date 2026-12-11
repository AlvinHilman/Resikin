<?php
session_start();
require_once '../config/koneksi.php'; // Sesuaikan path file koneksi MySQL kamu

// Proteksi akses khusus admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    exit('Akses ditolak');
}

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status = isset($_GET['status']) ? trim($_GET['status']) : '';
$page   = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$limit  = 10;
$offset = ($page - 1) * $limit;

// Bangun klausa WHERE dinamis
$where  = [];
$params = [];
$types  = '';

if ($search !== '') {
    $where[]  = "(u.nama LIKE ? OR l.nama_layanan LIKE ? OR b.kode_booking LIKE ?)";
    $like     = "%{$search}%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types   .= 'sss';
}

if ($status !== '') {
    $where[]  = "b.status = ?";
    $params[] = $status;
    $types   .= 's';
}

$whereSql = count($where) > 0 ? 'WHERE ' . implode(' AND ', $where) : '';

// 1. Hitung total data untuk pagination
$countSql  = "SELECT COUNT(*) AS total 
              FROM bookings b 
              JOIN users u ON b.user_id = u.id 
              JOIN layanan l ON b.layanan_id = l.id 
              $whereSql";
$stmtCount = $conn->prepare($countSql);
if (!empty($params)) {
    $stmtCount->bind_param($types, ...$params);
}
$stmtCount->execute();
$totalRows  = $stmtCount->get_result()->fetch_assoc()['total'];
$totalPages = ceil($totalRows / $limit);

// 2. Ambil data sesuai halaman
$dataSql = "SELECT b.*, u.nama AS nama_pelanggan, l.nama_layanan 
            FROM bookings b 
            JOIN users u ON b.user_id = u.id 
            JOIN layanan l ON b.layanan_id = l.id 
            $whereSql 
            ORDER BY b.created_at DESC 
            LIMIT ? OFFSET ?";

$dataParams = array_merge($params, [$limit, $offset]);
$dataTypes  = $types . 'ii';

$stmtData = $conn->prepare($dataSql);
$stmtData->bind_param($dataTypes, ...$dataParams);
$stmtData->execute();
$result = $stmtData->get_result();

// Render baris tabel
ob_start();
if ($result->num_rows > 0):
    $no = $offset + 1;
    while ($row = $result->fetch_assoc()):
?>
    <tr>
        <td><?= $no++ ?></td>
        <td><strong><?= htmlspecialchars($row['kode_booking'] ?? '#' . $row['id']) ?></strong></td>
        <td><?= htmlspecialchars($row['nama_pelanggan']) ?></td>
        <td><?= htmlspecialchars($row['nama_layanan']) ?></td>
        <td><?= htmlspecialchars($row['tanggal_booking']) ?></td>
        <td>Rp <?= number_format($row['total_harga'], 0, ',', '.') ?></td>
        <td>
            <span id="badge-status-<?= $row['id'] ?>" class="badge bg-secondary">
                <?= htmlspecialchars(ucfirst($row['status'])) ?>
            </span>
        </td>
        <td>
            <?php if ($row['status'] === 'pending'): ?>
                <button class="btn btn-sm btn-primary btn-quick-status" data-id="<?= $row['id'] ?>" data-status="diproses">
                    Terima
                </button>
            <?php elseif ($row['status'] === 'diproses'): ?>
                <button class="btn btn-sm btn-success btn-quick-status" data-id="<?= $row['id'] ?>" data-status="selesai">
                    Selesaikan
                </button>
            <?php else: ?>
                <span class="text-muted small">-</span>
            <?php endif; ?>
        </td>
    </tr>
<?php
    endwhile;
else:
?>
    <tr>
        <td colspan="8" class="text-center py-4 text-muted">Data pesanan tidak ditemukan.</td>
    </tr>
<?php
endif;
$tableHtml = ob_get_clean();

// Render pagination sederhana
ob_start();
if ($totalPages > 1):
    for ($i = 1; $i <= $totalPages; $i++):
        $active = ($i === $page) ? 'active' : '';
        echo "<li class='page-item $active'><a class='page-link ajax-page' href='#' data-page='$i'>$i</a></li>";
    endfor;
endif;
$paginationHtml = ob_get_clean();

header('Content-Type: application/json');
echo json_encode([
    'table'      => $tableHtml,
    'pagination' => $paginationHtml
]);