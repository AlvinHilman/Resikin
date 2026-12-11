<?php
/**
 * FILE: api/get_my_bookings.php
 * Mengambil daftar riwayat pesanan milik pelanggan yang sedang login via AJAX
 */

require_once '../config/koneksi.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Silakan login terlebih dahulu.']);
    exit;
}

$user_id = $_SESSION['user_id'];
$keyword = trim($_GET['keyword'] ?? '');
$status  = trim($_GET['status'] ?? '');

$where  = ["p.user_id = :uid"];
$params = [':uid' => $user_id, ':uid2' => $user_id];

if ($keyword !== '') {
    $where[] = "(p.jenis_layanan LIKE :kw1 OR p.alamat LIKE :kw2)";
    $like = "%$keyword%";
    $params[':kw1'] = $like;
    $params[':kw2'] = $like;
}

if ($status !== '') {
    $where[] = "p.status_pesanan = :status";
    $params[':status'] = $status;
}

$whereSql = 'WHERE ' . implode(' AND ', $where);

try {
    // 1. Ambil data pesanan terfilter
    $sql = "SELECT p.*,
                   (SELECT COUNT(*) FROM ulasan u WHERE u.pesanan_id = p.id AND u.user_id = :uid2) AS sudah_diulas
            FROM pesanan p
            $whereSql
            ORDER BY p.created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $riwayat = $stmt->fetchAll();

    // 2. Hitung statistik keseluruhan milik user ini (tanpa filter)
    $stmtAll = $pdo->prepare("SELECT status_pesanan, total_harga FROM pesanan WHERE user_id = :uid");
    $stmtAll->execute([':uid' => $user_id]);
    $allUserOrders = $stmtAll->fetchAll();

    $total_p   = count($allUserOrders);
    $selesai_p = count(array_filter($allUserOrders, fn($r) => $r['status_pesanan'] === 'Selesai'));
    $total_b   = array_sum(array_map(fn($r) => $r['status_pesanan'] === 'Selesai' ? (float)$r['total_harga'] : 0, $allUserOrders));

    // 3. Render baris tabel dengan class asli Resikin
    ob_start();
    if (empty($riwayat)):
?>
        <tr>
            <td colspan="7">
                <div class="empty-state">
                    <div class="empty-state-icon"><?= ($keyword !== '' || $status !== '') ? '🔍' : '📭' ?></div>
                    <div class="empty-state-text">
                        <?= ($keyword !== '' || $status !== '') ? 'Tidak ada pesanan yang cocok dengan filter' : 'Kamu belum punya pesanan' ?>
                    </div>
                    <?php if ($keyword === '' && $status === ''): ?>
                        <a href="pesan.php" class="btn btn-primary btn-sm" style="margin-top:1rem;">➕ Pesan Sekarang</a>
                    <?php endif; ?>
                </div>
            </td>
        </tr>
<?php
    else:
        $n = 1;
        foreach ($riwayat as $row):
?>
        <tr>
            <td style="color:var(--text-light);font-weight:700;font-size:0.75rem;"><?= $n++ ?></td>
            <td><span class="td-id">#<?= $row['id'] ?></span></td>
            <td>
                <div class="td-name-strong"><?= htmlspecialchars($row['jenis_layanan']) ?></div>
                <div style="font-size:0.75rem;color:var(--text-muted);margin-top:2px;">
                    📍 <?= mb_strimwidth(htmlspecialchars($row['alamat']), 0, 45, '…') ?>
                </div>
            </td>
            <td class="hide-mobile" style="font-size:0.82rem;color:var(--text-muted);white-space:nowrap;">
                <?= tglIndo($row['tanggal_pesan']) ?>
            </td>
            <td class="td-price"><?= rupiah($row['total_harga']) ?></td>
            <td>
                <span class="badge <?= badgeClass($row['status_pesanan']) ?>">
                    <?= statusEmoji($row['status_pesanan']) ?> <?= htmlspecialchars($row['status_pesanan']) ?>
                </span>
            </td>
            <td>
                <div class="action-group" style="gap:5px;">
                    <a href="invoice.php?id=<?= $row['id'] ?>" class="btn btn-secondary btn-sm" title="Lihat Invoice">
                        🧾 Invoice
                    </a>

                    <?php if ($row['status_pesanan'] === 'Selesai'): ?>
                        <?php if ($row['sudah_diulas']): ?>
                            <span style="color:var(--emerald-500);font-size:0.78rem;font-weight:600;">✅ Diulas</span>
                        <?php else: ?>
                            <button type="button" class="btn btn-accent btn-sm"
                                    onclick="bukaModalUlasan(<?= $row['id'] ?>, '<?= addslashes(htmlspecialchars($row['jenis_layanan'])) ?>')"
                                    title="Beri ulasan untuk pesanan ini">
                                ⭐ Beri Ulasan
                            </button>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </td>
        </tr>
<?php
        endforeach;
    endif;
    $tableHtml = ob_get_clean();

    echo json_encode([
        'success'        => true,
        'table'          => $tableHtml,
        'total_filtered' => count($riwayat),
        'is_filtered'    => ($keyword !== '' || $status !== ''),
        'stats'          => [
            'total_p'   => $total_p,
            'selesai_p' => $selesai_p,
            'total_b'   => rupiah($total_b),
        ]
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Gagal memuat data: ' . $e->getMessage()]);
}