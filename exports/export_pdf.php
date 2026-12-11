<?php
/**
 * FILE: exports/export_pdf.php
 * Ekspor laporan data pesanan Resikin ke format .pdf (Dompdf)
 */

require_once '../config/koneksi.php';
require_once '../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

if (!isAdmin()) {
    http_response_code(403);
    exit('Akses ditolak.');
}

$keyword = trim($_GET['keyword'] ?? '');
$status  = trim($_GET['status'] ?? '');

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

$stmt = $pdo->prepare("SELECT * FROM pesanan $whereSql ORDER BY created_at DESC");
$stmt->execute($params);
$data = $stmt->fetchAll();

$totalSemua = 0;
$totalSelesai = 0;
foreach ($data as $d) {
    $totalSemua += (float) $d['total_harga'];
    if ($d['status_pesanan'] === 'Selesai') {
        $totalSelesai += (float) $d['total_harga'];
    }
}

$filterLabel = ($status !== '' ? "Status: <strong>" . htmlspecialchars($status) . "</strong>" : "Semua Status")
             . ($keyword !== '' ? " | Kata Kunci: <strong>\"" . htmlspecialchars($keyword) . "\"</strong>" : "");

ob_start();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<style>
  body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; }
  .header { border-bottom: 2px solid #0d9488; padding-bottom: 10px; margin-bottom: 14px; }
  .brand { font-size: 18px; font-weight: bold; color: #0f766e; }
  .sub { font-size: 9px; color: #64748b; margin-top: 2px; }
  .meta { background: #f8fafc; border: 1px solid #e2e8f0; padding: 8px 10px; border-radius: 4px; margin-bottom: 12px; font-size: 9.5px; }
  table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
  th { background-color: #0d9488; color: #ffffff; padding: 7px 6px; text-align: left; font-size: 9.5px; border: 1px solid #0d9488; }
  td { padding: 6px; border: 1px solid #cbd5e1; vertical-align: top; }
  tr:nth-child(even) td { background-color: #f8fafc; }
  .text-center { text-align: center; }
  .text-right { text-align: right; }
  .badge { padding: 2px 6px; border-radius: 4px; font-size: 8.5px; font-weight: bold; }
  .st-Menunggu { background: #fef3c7; color: #92400e; }
  .st-Diproses { background: #e0f2fe; color: #075985; }
  .st-Selesai { background: #dcfce7; color: #166534; }
  .st-Dibatalkan { background: #fee2e2; color: #991b1b; }
  .summary-box { width: 45%; margin-left: auto; border: 1px solid #cbd5e1; border-collapse: collapse; }
  .summary-box td { padding: 6px 8px; font-size: 9.5px; }
  .summary-highlight { background-color: #ccfbf1 !important; color: #0f766e; font-weight: bold; }
  .footer { margin-top: 20px; text-align: right; font-size: 9px; color: #64748b; }
</style>
</head>
<body>

<div class="header">
  <div class="brand">RESIKIN — Layanan Kebersihan Rumah Profesional</div>
  <div class="sub">Laporan Rekapitulasi Data Pesanan & Pendapatan</div>
</div>

<div class="meta">
  <strong>Keterangan Laporan:</strong> <?= $filterLabel ?><br>
  <strong>Dicetak oleh:</strong> <?= htmlspecialchars($_SESSION['user_nama'] ?? 'Admin') ?> &nbsp;|&nbsp;
  <strong>Waktu Cetak:</strong> <?= date('d F Y, H:i') ?> WIB &nbsp;|&nbsp;
  <strong>Jumlah Data:</strong> <?= count($data) ?> pesanan
</div>

<table>
  <thead>
    <tr>
      <th class="text-center" width="4%">No</th>
      <th class="text-center" width="6%">ID</th>
      <th width="16%">Pelanggan</th>
      <th width="22%">Alamat</th>
      <th width="18%">Paket Layanan</th>
      <th class="text-center" width="11%">Tanggal</th>
      <th class="text-center" width="10%">Status</th>
      <th class="text-right" width="13%">Total</th>
    </tr>
  </thead>
  <tbody>
    <?php if (empty($data)): ?>
      <tr><td colspan="8" class="text-center">Tidak ada data pesanan untuk filter ini.</td></tr>
    <?php else: $no = 1; foreach ($data as $row): ?>
      <tr>
        <td class="text-center"><?= $no++ ?></td>
        <td class="text-center">#<?= $row['id'] ?></td>
        <td>
          <strong><?= htmlspecialchars($row['nama_pelanggan']) ?></strong><br>
          <span style="color:#64748b;font-size:8.5px;"><?= htmlspecialchars($row['no_hp']) ?></span>
        </td>
        <td><?= htmlspecialchars($row['alamat']) ?></td>
        <td><?= htmlspecialchars($row['jenis_layanan']) ?></td>
        <td class="text-center"><?= tglIndo($row['tanggal_pesan']) ?></td>
        <td class="text-center">
          <span class="badge st-<?= htmlspecialchars($row['status_pesanan']) ?>">
            <?= htmlspecialchars($row['status_pesanan']) ?>
          </span>
        </td>
        <td class="text-right"><?= rupiah($row['total_harga']) ?></td>
      </tr>
    <?php endforeach; endif; ?>
  </tbody>
</table>

<table class="summary-box">
  <tr>
    <td><strong>Total Nilai Semua Pesanan</strong></td>
    <td class="text-right"><strong><?= rupiah($totalSemua) ?></strong></td>
  </tr>
  <tr class="summary-highlight">
    <td>Total Pendapatan (Selesai)</td>
    <td class="text-right"><?= rupiah($totalSelesai) ?></td>
  </tr>
</table>

<div class="footer">
  Dokumen ini dihasilkan secara otomatis oleh Sistem Manajemen Admin Resikin.
</div>

</body>
</html>
<?php
$html = ob_get_clean();

$options = new Options();
$options->set('isRemoteEnabled', true);
$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'landscape');
$dompdf->render();

$filename = 'Laporan_Pesanan_Resikin_' . date('Ymd_His') . '.pdf';
$dompdf->stream($filename, ['Attachment' => true]);
exit;