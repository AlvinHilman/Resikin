<?php
/**
 * FILE: exports/export_invoice_pdf.php
 * Mengunduh bukti invoice pesanan pelanggan ke format .pdf via Dompdf
 */

require_once '../config/koneksi.php';
require_once '../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

requireLogin();

$user_id   = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'] ?? 'pelanggan';
$id        = intval($_GET['id'] ?? 0);

if ($id <= 0) {
    exit('ID pesanan tidak valid.');
}

// Validasi kepemilikan invoice (sama seperti invoice.php)
if ($user_role === 'admin') {
    $stmt = $pdo->prepare("SELECT p.*, u.nama AS nama_user, u.email FROM pesanan p LEFT JOIN users u ON u.id = p.user_id WHERE p.id = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
} else {
    $stmt = $pdo->prepare("SELECT p.*, u.nama AS nama_user, u.email FROM pesanan p LEFT JOIN users u ON u.id = p.user_id WHERE p.id = :id AND p.user_id = :uid LIMIT 1");
    $stmt->execute([':id' => $id, ':uid' => $user_id]);
}

$pesanan = $stmt->fetch();
if (!$pesanan) {
    http_response_code(403);
    exit('Invoice tidak ditemukan atau Anda tidak memiliki akses.');
}

$no_invoice = 'INV-' . date('Y', strtotime($pesanan['created_at'])) . '-' . str_pad($pesanan['id'], 6, '0', STR_PAD_LEFT);

ob_start();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<style>
  body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; margin: 0; padding: 0; }
  .inv-header { background-color: #0d9488; color: #ffffff; padding: 24px; border-radius: 6px 6px 0 0; }
  .inv-header table { width: 100%; border-collapse: collapse; }
  .brand-name { font-size: 20px; font-weight: bold; }
  .brand-sub { font-size: 9.5px; color: #ccfbf1; margin-top: 3px; }
  .inv-num { font-size: 15px; font-weight: bold; text-align: right; }
  .inv-date { font-size: 9.5px; color: #ccfbf1; text-align: right; margin-top: 4px; }
  .status-pill { display: inline-block; background: #115e59; color: #ffffff; padding: 3px 10px; border-radius: 10px; font-size: 9.5px; font-weight: bold; margin-top: 6px; }
  .inv-body { padding: 22px; border: 1px solid #e2e8f0; border-top: none; }
  .info-grid { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
  .info-grid td { width: 50%; vertical-align: top; padding-right: 12px; }
  .section-title { font-size: 9.5px; font-weight: bold; text-transform: uppercase; color: #64748b; border-bottom: 1.5px solid #e2e8f0; padding-bottom: 4px; margin-bottom: 8px; }
  .field-label { font-size: 9px; color: #64748b; }
  .field-val { font-size: 10.5px; color: #0f172a; font-weight: bold; margin-bottom: 7px; }
  .items-table { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
  .items-table th { background-color: #f8fafc; color: #475569; font-size: 9.5px; text-transform: uppercase; padding: 8px 10px; border-bottom: 2px solid #cbd5e1; text-align: left; }
  .items-table td { padding: 10px; border-bottom: 1px solid #e2e8f0; }
  .text-right { text-align: right; }
  .total-box { background-color: #f0fdfa; border: 1.5px solid #99f6e4; padding: 14px 16px; border-radius: 6px; margin-bottom: 16px; }
  .total-box table { width: 100%; border-collapse: collapse; }
  .notes-box { background-color: #fffbeb; border: 1px solid #fde68a; padding: 10px 12px; border-radius: 4px; color: #92400e; font-size: 10px; margin-bottom: 16px; }
  .footer { background-color: #f8fafc; border: 1px solid #e2e8f0; border-top: 1.5px dashed #cbd5e1; padding: 14px 22px; font-size: 9.5px; color: #64748b; }
</style>
</head>
<body>

<div class="inv-header">
  <table>
    <tr>
      <td>
        <div class="brand-name">RESIKIN</div>
        <div class="brand-sub">Jasa Bersih-Bersih Rumah Profesional</div>
        <div class="brand-sub">Telp: (031) 1234-5678 | halo@resikin.id | Surabaya, Jawa Timur</div>
      </td>
      <td style="text-align:right;">
        <div class="inv-num"><?= $no_invoice ?></div>
        <div class="inv-date">Dibuat: <?= tglIndo($pesanan['created_at']) ?></div>
        <div class="status-pill">Status: <?= htmlspecialchars($pesanan['status_pesanan']) ?></div>
      </td>
    </tr>
  </table>
</div>

<div class="inv-body">
  <table class="info-grid">
    <tr>
      <td>
        <div class="section-title">Data Pelanggan</div>
        <div class="field-label">Nama Lengkap</div>
        <div class="field-val"><?= htmlspecialchars($pesanan['nama_pelanggan']) ?></div>
        <div class="field-label">Nomor HP / WhatsApp</div>
        <div class="field-val"><?= htmlspecialchars($pesanan['no_hp']) ?></div>
        <div class="field-label">Alamat Layanan</div>
        <div class="field-val" style="font-weight:normal;"><?= htmlspecialchars($pesanan['alamat']) ?></div>
      </td>
      <td>
        <div class="section-title">Detail Pesanan</div>
        <div class="field-label">Nomor Invoice</div>
        <div class="field-val" style="color:#0f766e;"><?= $no_invoice ?></div>
        <div class="field-label">Tanggal Pelaksanaan</div>
        <div class="field-val"><?= tglIndo($pesanan['tanggal_pesan']) ?></div>
        <div class="field-label">Tanggal Pemesanan</div>
        <div class="field-val"><?= tglIndo($pesanan['created_at']) ?></div>
      </td>
    </tr>
  </table>

  <table class="items-table">
    <thead>
      <tr>
        <th width="6%">#</th>
        <th width="54%">Deskripsi Layanan</th>
        <th width="18%" class="text-right">Jumlah</th>
        <th width="22%" class="text-right">Harga</th>
      </tr>
    </thead>
    <tbody>
      <tr>
        <td>1</td>
        <td>
          <strong><?= htmlspecialchars($pesanan['jenis_layanan']) ?></strong><br>
          <span style="font-size:9.5px;color:#64748b;">Jasa bersih-bersih profesional Resikin</span>
        </td>
        <td class="text-right">1 sesi</td>
        <td class="text-right"><strong><?= rupiah($pesanan['total_harga']) ?></strong></td>
      </tr>
    </tbody>
  </table>

  <div class="total-box">
    <table>
      <tr>
        <td>
          <strong style="font-size:12px;color:#115e59;">Total Pembayaran</strong><br>
          <span style="font-size:9.5px;color:#0d9488;">Termasuk semua biaya layanan</span>
        </td>
        <td class="text-right" style="font-size:18px;font-weight:bold;color:#0f766e;">
          <?= rupiah($pesanan['total_harga']) ?>
        </td>
      </tr>
    </table>
  </div>

  <?php if (!empty($pesanan['catatan'])): ?>
    <div class="notes-box">
      <strong>Catatan Pelanggan:</strong> <?= htmlspecialchars($pesanan['catatan']) ?>
    </div>
  <?php endif; ?>

  <div style="text-align:center;padding-top:10px;border-top:1px solid #f1f5f9;">
    <strong style="color:#0f766e;font-size:11.5px;">Terima kasih telah menggunakan layanan Resikin!</strong><br>
    <span style="font-size:9.5px;color:#64748b;">Hubungi halo@resikin.id atau WhatsApp 0812-0000-0000 jika butuh bantuan.</span>
  </div>
</div>

<div class="footer">
  <strong>Resikin — Layanan Kebersihan Profesional</strong> · Jl. Contoh No. 1, Surabaya, Jawa Timur 60111<br>
  Invoice ini sah tanpa tanda tangan · Dicetak pada: <?= date('d/m/Y H:i') ?> WIB
</div>

</body>
</html>
<?php
$html = ob_get_clean();

$options = new Options();
$options->set('isRemoteEnabled', true);
$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

$dompdf->stream($no_invoice . '.pdf', ['Attachment' => true]);
exit;