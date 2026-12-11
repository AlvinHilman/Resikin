<?php
/**
 * FILE: api/get_bookings.php
 * Mengambil data pesanan via AJAX dengan desain CSS asli Resikin
 */

require_once '../config/koneksi.php';

header('Content-Type: application/json');

if (!isAdmin()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Akses ditolak.']);
    exit;
}

$perPage = 5;
$keyword = trim($_GET['keyword'] ?? '');
$status  = trim($_GET['status'] ?? '');
$page    = max(1, intval($_GET['page'] ?? 1));

$where  = [];
$params = [];

if ($keyword !== '') {
    $where[] = "(nama_pelanggan LIKE :kw1 OR jenis_layanan LIKE :kw2 OR no_hp LIKE :kw3 OR alamat LIKE :kw4)";
    $like = "%$keyword%";
    $params[':kw1'] = $like;
    $params[':kw2'] = $like;
    $params[':kw3'] = $like;
    $params[':kw4'] = $like;
}

if ($status !== '') {
    $where[] = "status_pesanan = :status";
    $params[':status'] = $status;
}

$whereSql = count($where) > 0 ? 'WHERE ' . implode(' AND ', $where) : '';

try {
    // 1. Hitung total data terfilter
    $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM pesanan $whereSql");
    $stmtCount->execute($params);
    $totalFiltered = (int) $stmtCount->fetchColumn();
    $totalPages    = max(1, (int) ceil($totalFiltered / $perPage));
    if ($page > $totalPages) $page = $totalPages;
    $offset = ($page - 1) * $perPage;

    // 2. Ambil data pesanan
    $sql = "SELECT * FROM pesanan $whereSql ORDER BY created_at DESC LIMIT :lim OFFSET :off";
    $stmt = $pdo->prepare($sql);
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v, PDO::PARAM_STR);
    }
    $stmt->bindValue(':lim', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $pesanan = $stmt->fetchAll();

    // 3. Render baris tabel menggunakan class asli admin.php
    ob_start();
    if (empty($pesanan)):
?>
        <tr>
            <td colspan="10">
                <div class="empty-state">
                    <div class="empty-state-icon"><?= ($keyword !== '' || $status !== '') ? '🔍' : '📭' ?></div>
                    <div class="empty-state-text"><?= ($keyword !== '' || $status !== '') ? 'Tidak ada pesanan cocok' : 'Belum ada pesanan' ?></div>
                </div>
            </td>
        </tr>
<?php
    else:
        $n = $offset + 1;
        foreach ($pesanan as $row):
            $st = $row['status_pesanan'];
?>
        <tr id="row-<?= $row['id'] ?>">
            <td style="color:var(--text-light);font-weight:700;font-size:0.75rem;"><?= $n++ ?></td>
            <td><span class="td-id">#<?= $row['id'] ?></span></td>
            <td><div class="td-name-strong"><?= htmlspecialchars($row['nama_pelanggan']) ?></div></td>
            <td class="td-muted hide-mobile"><?= htmlspecialchars($row['no_hp']) ?></td>
            <td class="hide-mobile">
                <div style="max-width:150px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;font-size:0.78rem;color:var(--text-muted);" title="<?= htmlspecialchars($row['alamat']) ?>">
                    <?= htmlspecialchars($row['alamat']) ?>
                </div>
            </td>
            <td style="font-size:0.8rem;color:var(--teal-700);font-weight:500;max-width:140px;"><?= htmlspecialchars($row['jenis_layanan']) ?></td>
            <td class="hide-mobile" style="font-size:0.8rem;color:var(--text-muted);white-space:nowrap;"><?= tglIndo($row['tanggal_pesan']) ?></td>
            <td class="td-price"><?= rupiah($row['total_harga']) ?></td>
            <td>
                <span class="badge <?= badgeClass($st) ?>"><?= statusEmoji($st) ?> <?= htmlspecialchars($st) ?></span>
            </td>
            <td>
                <div class="action-group">
                    <!-- Quick Action 1 Klik -->
                    <?php if ($st === 'Menunggu'): ?>
                        <button type="button" class="btn btn-sm btn-primary btn-quick-status" data-id="<?= $row['id'] ?>" data-status="Diproses" title="Langsung Proses">🔄 Proses</button>
                    <?php elseif ($st === 'Diproses'): ?>
                        <button type="button" class="btn btn-sm btn-save btn-quick-status" data-id="<?= $row['id'] ?>" data-status="Selesai" title="Tandai Selesai">✅ Selesai</button>
                    <?php endif; ?>

                    <!-- Dropdown Ubah Status Manual -->
                    <div style="display:flex;gap:4px;align-items:center;">
                        <select class="status-select ajax-status-select" data-id="<?= $row['id'] ?>">
                            <?php foreach (['Menunggu', 'Diproses', 'Selesai', 'Dibatalkan'] as $s): ?>
                                <option value="<?= $s ?>" <?= $st === $s ? 'selected' : '' ?>><?= statusEmoji($s) ?> <?= $s ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="button" class="btn btn-save btn-ajax-save-status" data-id="<?= $row['id'] ?>" title="Simpan status">💾</button>
                    </div>

                    <!-- Tombol Edit Detail Modal -->
                    <button type="button" class="btn btn-ghost btn-sm btn-ajax-edit" data-id="<?= $row['id'] ?>" title="Edit detail pesanan">✏️</button>

                    <!-- Tombol Hapus AJAX -->
                    <button type="button" class="btn btn-danger btn-ajax-delete" data-id="<?= $row['id'] ?>" data-nama="<?= htmlspecialchars($row['nama_pelanggan']) ?>" title="Hapus pesanan">🗑️</button>
                </div>
            </td>
        </tr>
<?php
        endforeach;
    endif;
    $tableHtml = ob_get_clean();

    // 4. Render Pagination menggunakan class asli pagination-wrap & page-btn
    $paginationHtml = '';
    if ($totalFiltered > 0) {
        $start = $offset + 1;
        $end   = min($offset + $perPage, $totalFiltered);
        $note  = ($keyword !== '' || $status !== '') ? '(hasil filter)' : '';

        $paginationHtml .= '<div class="pagination-wrap">';
        $paginationHtml .= '<span>Menampilkan <strong>' . $start . ' – ' . $end . '</strong> dari <strong>' . $totalFiltered . '</strong> data ' . $note . '</span>';
        $paginationHtml .= '<div class="pagination-links">';

        // Prev
        $paginationHtml .= '<a href="#" data-page="' . ($page - 1) . '" class="page-btn ajax-page-btn ' . ($page <= 1 ? 'disabled' : '') . '">‹</a>';

        $startPg = max(1, $page - 2);
        $endPg   = min($totalPages, $startPg + 4);
        $startPg = max(1, $endPg - 4);

        if ($startPg > 1) {
            $paginationHtml .= '<a href="#" data-page="1" class="page-btn ajax-page-btn">1</a>';
            if ($startPg > 2) $paginationHtml .= '<span style="padding:0 4px;color:var(--gray-400);">…</span>';
        }
        for ($pg = $startPg; $pg <= $endPg; $pg++) {
            $active = ($pg === $page) ? 'active' : '';
            $paginationHtml .= '<a href="#" data-page="' . $pg . '" class="page-btn ajax-page-btn ' . $active . '">' . $pg . '</a>';
        }
        if ($endPg < $totalPages) {
            if ($endPg < $totalPages - 1) $paginationHtml .= '<span style="padding:0 4px;color:var(--gray-400);">…</span>';
            $paginationHtml .= '<a href="#" data-page="' . $totalPages . '" class="page-btn ajax-page-btn">' . $totalPages . '</a>';
        }

        // Next
        $paginationHtml .= '<a href="#" data-page="' . ($page + 1) . '" class="page-btn ajax-page-btn ' . ($page >= $totalPages ? 'disabled' : '') . '">›</a>';
        $paginationHtml .= '</div></div>';
    }

    // 5. Ambil statistik terbaru agar card dashboard ikut ter-update real-time
    $pendapatanRaw = (float) $pdo->query("SELECT COALESCE(SUM(total_harga), 0) FROM pesanan WHERE status_pesanan = 'Selesai'")->fetchColumn();

    $stats = [
        'total'      => (int) $pdo->query("SELECT COUNT(*) FROM pesanan")->fetchColumn(),
        'tunggu'     => (int) $pdo->query("SELECT COUNT(*) FROM pesanan WHERE status_pesanan = 'Menunggu'")->fetchColumn(),
        'selesai'    => (int) $pdo->query("SELECT COUNT(*) FROM pesanan WHERE status_pesanan = 'Selesai'")->fetchColumn(),
        'pendapatan' => rupiah($pendapatanRaw),
    ];

    echo json_encode([
        'success'        => true,
        'table'          => $tableHtml,
        'pagination'     => $paginationHtml,
        'total_filtered' => $totalFiltered,
        'is_filtered'    => ($keyword !== '' || $status !== ''),
        'stats'          => $stats
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error database: ' . $e->getMessage()]);
}