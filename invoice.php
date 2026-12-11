<?php
/**
 * FILE: invoice.php — Halaman Invoice / Bukti Pesanan
 * Validasi: user hanya bisa melihat invoice pesanannya sendiri
 * Fitur: Desain rapi + tombol cetak (window.print())
 */
require_once 'config/koneksi.php';
requireLogin();

$user_id   = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'] ?? 'pelanggan';

// Ambil ID pesanan dari query string
$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: riwayat.php');
    exit;
}

// ============================================================
// AMBIL DATA PESANAN
// Validasi kepemilikan: pelanggan hanya bisa akses miliknya
// Admin bisa akses semua pesanan
// ============================================================
if ($user_role === 'admin') {
    $stmt = $pdo->prepare("SELECT p.*, u.nama AS nama_user, u.email, u.no_hp AS hp_user
                           FROM pesanan p
                           LEFT JOIN users u ON u.id = p.user_id
                           WHERE p.id = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
} else {
    // Pelanggan: harus memiliki user_id yang sama
    $stmt = $pdo->prepare("SELECT p.*, u.nama AS nama_user, u.email, u.no_hp AS hp_user
                           FROM pesanan p
                           LEFT JOIN users u ON u.id = p.user_id
                           WHERE p.id = :id AND p.user_id = :uid LIMIT 1");
    $stmt->execute([':id' => $id, ':uid' => $user_id]);
}

$pesanan = $stmt->fetch();

// Jika tidak ditemukan atau bukan miliknya → redirect dengan pesan error
if (!$pesanan) {
    header('Location: riwayat.php?alert=error&msg=' . urlencode('Invoice tidak ditemukan atau Anda tidak memiliki akses.'));
    exit;
}

// Nomor invoice: format INV-YYYY-XXXXXX
$no_invoice = 'INV-' . date('Y', strtotime($pesanan['created_at'])) . '-' . str_pad($pesanan['id'], 6, '0', STR_PAD_LEFT);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Invoice <?= $no_invoice ?> — Resikin</title>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🧾</text></svg>">
  <link rel="stylesheet" href="assets/css/style.css">
  <style>
    /* ============================================================
       STYLE KHUSUS INVOICE
       ============================================================ */
    body { background: var(--gray-100); }

    .invoice-page {
      padding-top: 90px;
      padding-bottom: 3rem;
    }

    .invoice-actions {
      max-width: 760px; margin: 0 auto 1.2rem;
      padding: 0 1rem;
      display: flex; align-items: center; justify-content: space-between;
      flex-wrap: wrap; gap: 0.5rem;
    }

    /* Kontainer invoice — kertas putih */
    .invoice-paper {
      max-width: 760px;
      margin: 0 auto;
      background: #fff;
      border-radius: var(--r-xl);
      box-shadow: var(--shadow-xl);
      overflow: hidden;
    }

    /* Header invoice */
    .inv-header {
      background: linear-gradient(135deg, var(--teal-700), var(--teal-500) 60%, var(--emerald-500));
      padding: 2.5rem;
      display: flex; align-items: flex-start; justify-content: space-between;
      gap: 1rem; flex-wrap: wrap;
    }
    .inv-brand { display:flex; align-items:center; gap:12px; }
    .inv-brand-logo {
      width: 52px; height: 52px;
      background: rgba(255,255,255,0.2);
      border-radius: 14px;
      display: flex; align-items: center; justify-content: center;
      font-size: 1.6rem;
      border: 1px solid rgba(255,255,255,0.25);
    }
    .inv-brand-name { font-family:var(--font-display); font-weight:800; font-size:1.5rem; color:#fff; letter-spacing:-0.5px; }
    .inv-brand-sub  { font-size:0.78rem; color:rgba(255,255,255,0.75); margin-top:2px; }
    .inv-meta { text-align:right; }
    .inv-number { font-family:var(--font-display); font-weight:800; font-size:1.3rem; color:#fff; letter-spacing:0.5px; }
    .inv-date   { font-size:0.82rem; color:rgba(255,255,255,0.8); margin-top:4px; }
    .inv-status-pill {
      display: inline-flex; align-items: center; gap:5px;
      background: rgba(255,255,255,0.2); border:1px solid rgba(255,255,255,0.3);
      color:#fff; padding:4px 12px; border-radius:99px;
      font-family:var(--font-display); font-weight:700; font-size:0.78rem;
      margin-top:6px;
    }

    /* Body invoice */
    .inv-body { padding: 2.5rem; }

    /* Grid info pelanggan & detail pesanan */
    .inv-info-grid {
      display: grid; grid-template-columns: 1fr 1fr;
      gap: 2rem; margin-bottom: 2rem;
    }
    .inv-info-box {}
    .inv-info-label {
      font-family: var(--font-display); font-weight: 700;
      font-size: 0.7rem; text-transform: uppercase; letter-spacing: 1px;
      color: var(--text-muted); margin-bottom: 0.7rem;
      padding-bottom: 0.4rem; border-bottom: 2px solid var(--gray-100);
    }
    .inv-info-row { display:flex; flex-direction:column; gap:5px; margin-bottom:4px; }
    .inv-info-key   { font-size:0.75rem; color:var(--text-muted); font-weight:600; }
    .inv-info-value { font-size:0.88rem; color:var(--gray-800); font-weight:500; }

    /* Tabel layanan */
    .inv-table { width:100%; border-collapse:collapse; margin-bottom:1.5rem; }
    .inv-table thead tr { background:var(--gray-50); }
    .inv-table thead th {
      padding:0.7rem 1rem; text-align:left;
      font-family:var(--font-display); font-weight:700; font-size:0.72rem;
      text-transform:uppercase; letter-spacing:0.5px; color:var(--gray-500);
      border-bottom:2px solid var(--gray-200);
    }
    .inv-table tbody td { padding:0.85rem 1rem; border-bottom:1px solid var(--gray-100); font-size:0.88rem; color:var(--gray-700); }
    .inv-table tfoot td { padding:0.6rem 1rem; font-size:0.88rem; }
    .inv-table tfoot tr:last-child td { padding-top:0.8rem; border-top:2px solid var(--teal-200); }

    /* Total box */
    .inv-total-box {
      background: linear-gradient(135deg, var(--teal-50), #ecfdf5);
      border: 1.5px solid var(--teal-200);
      border-radius: var(--r-lg);
      padding: 1.2rem 1.5rem;
      display: flex; align-items: center; justify-content: space-between;
      margin-bottom: 1.5rem;
    }
    .inv-total-label { font-family:var(--font-display); font-weight:700; font-size:0.9rem; color:var(--teal-800); }
    .inv-total-amount { font-family:var(--font-display); font-weight:800; font-size:1.8rem; color:var(--teal-700); letter-spacing:-1px; }

    /* Catatan / notes */
    .inv-notes {
      background: #fffbeb; border: 1px solid #fde68a;
      border-radius: var(--r-md); padding: 0.9rem 1.2rem;
      font-size:0.83rem; color:#92400e; margin-bottom: 1.5rem;
    }

    /* Footer invoice */
    .inv-footer {
      border-top: 2px dashed var(--gray-200);
      padding: 1.5rem 2.5rem;
      display: flex; align-items: center; justify-content: space-between;
      flex-wrap: wrap; gap: 0.5rem;
      background: var(--gray-50);
    }
    .inv-footer-brand { font-family:var(--font-display); font-weight:700; color:var(--teal-700); font-size:0.88rem; }
    .inv-footer-note  { font-size:0.76rem; color:var(--text-muted); }

    /* ============================================================
       PRINT STYLES — tampil bersih saat di-print / Save as PDF
       ============================================================ */
    @media print {
      body { background: #fff !important; }
      .invoice-actions, .navbar, .no-print { display: none !important; }
      .invoice-page { padding-top: 0 !important; }
      .invoice-paper { box-shadow: none !important; border-radius: 0 !important; }
      .inv-header { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
      .inv-total-box { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
      @page { margin: 1cm; }
    }

    @media (max-width: 600px) {
      .inv-header  { flex-direction: column; }
      .inv-meta    { text-align: left; }
      .inv-info-grid { grid-template-columns: 1fr; }
      .inv-body    { padding: 1.5rem; }
      .inv-footer  { flex-direction: column; }
    }
  </style>
</head>
<body>

<!-- NAVBAR (disembunyikan saat print) -->
<nav class="navbar no-print">
  <div class="nav-inner">
    <a href="home.php" class="nav-brand">
      <div class="nav-logo">🧹</div>
      <span class="nav-brand-name">Resikin</span>
    </a>
    <div class="nav-actions">
      <a href="riwayat.php" class="btn btn-ghost btn-sm">← Kembali</a>
    </div>
  </div>
</nav>

<div class="invoice-page">

  <!-- Tombol aksi (tersembunyi saat print) -->
  <div class="invoice-actions no-print">
    <a href="riwayat.php" style="color:var(--teal-600);font-weight:600;font-size:0.88rem;display:flex;align-items:center;gap:5px;">
      ← Kembali ke Riwayat
    </a>
    <div style="display:flex;gap:8px;">
      <!-- Tombol cetak: memanggil window.print() dari JavaScript -->
      <button onclick="window.print()" class="btn btn-primary">
        🖨️ Cetak / Simpan PDF
      </button>
      <a href="riwayat.php" class="btn btn-ghost">Tutup</a>
    </div>
  </div>

  <!-- KERTAS INVOICE -->
  <div class="invoice-paper">

    <!-- HEADER -->
    <div class="inv-header">
      <div class="inv-brand">
        <div class="inv-brand-logo">🧹</div>
        <div>
          <div class="inv-brand-name">Resikin</div>
          <div class="inv-brand-sub">Jasa Bersih-Bersih Rumah Profesional</div>
          <div class="inv-brand-sub">📞 (031) 1234-5678 · halo@resikin.id · Surabaya, Jawa Timur</div>
        </div>
      </div>
      <div class="inv-meta">
        <div class="inv-number"><?= $no_invoice ?></div>
        <div class="inv-date">📅 Dibuat: <?= tglIndo($pesanan['created_at']) ?></div>
        <div>
          <span class="inv-status-pill">
            <?= statusEmoji($pesanan['status_pesanan']) ?> <?= $pesanan['status_pesanan'] ?>
          </span>
        </div>
      </div>
    </div>

    <!-- BODY -->
    <div class="inv-body">

      <!-- Info grid: Data Pelanggan & Detail Pesanan -->
      <div class="inv-info-grid">

        <!-- Kolom kiri: Data Pelanggan -->
        <div class="inv-info-box">
          <div class="inv-info-label">👤 Data Pelanggan</div>
          <div class="inv-info-row">
            <span class="inv-info-key">Nama Lengkap</span>
            <span class="inv-info-value"><?= htmlspecialchars($pesanan['nama_pelanggan']) ?></span>
          </div>
          <div class="inv-info-row">
            <span class="inv-info-key">Nomor HP / WA</span>
            <span class="inv-info-value"><?= htmlspecialchars($pesanan['no_hp']) ?></span>
          </div>
          <div class="inv-info-row">
            <span class="inv-info-key">Alamat Layanan</span>
            <span class="inv-info-value"><?= htmlspecialchars($pesanan['alamat']) ?></span>
          </div>
        </div>

        <!-- Kolom kanan: Detail Pesanan -->
        <div class="inv-info-box">
          <div class="inv-info-label">📋 Detail Pesanan</div>
          <div class="inv-info-row">
            <span class="inv-info-key">Nomor Invoice</span>
            <span class="inv-info-value" style="font-family:var(--font-display);font-weight:700;color:var(--teal-700);"><?= $no_invoice ?></span>
          </div>
          <div class="inv-info-row">
            <span class="inv-info-key">Tanggal Pelaksanaan</span>
            <span class="inv-info-value"><?= tglIndo($pesanan['tanggal_pesan']) ?></span>
          </div>
          <div class="inv-info-row">
            <span class="inv-info-key">Tanggal Pemesanan</span>
            <span class="inv-info-value"><?= tglIndo($pesanan['created_at']) ?></span>
          </div>
          <div class="inv-info-row">
            <span class="inv-info-key">Status</span>
            <span class="inv-info-value">
              <span class="badge <?= badgeClass($pesanan['status_pesanan']) ?>">
                <?= statusEmoji($pesanan['status_pesanan']) ?> <?= $pesanan['status_pesanan'] ?>
              </span>
            </span>
          </div>
        </div>
      </div>

      <!-- Tabel Layanan -->
      <table class="inv-table">
        <thead>
          <tr>
            <th style="width:40px;">#</th>
            <th>Deskripsi Layanan</th>
            <th style="text-align:right;">Jumlah</th>
            <th style="text-align:right;">Harga</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td>1</td>
            <td>
              <strong style="font-family:var(--font-display);color:var(--gray-900);">
                <?= htmlspecialchars($pesanan['jenis_layanan']) ?>
              </strong>
              <div style="font-size:0.77rem;color:var(--text-muted);margin-top:2px;">
                Jasa bersih-bersih profesional Resikin
              </div>
            </td>
            <td style="text-align:right;font-weight:600;">1 sesi</td>
            <td style="text-align:right;" class="td-price"><?= rupiah($pesanan['total_harga']) ?></td>
          </tr>
        </tbody>
        <tfoot>
          <tr>
            <td colspan="3" style="text-align:right;color:var(--text-muted);">Subtotal</td>
            <td style="text-align:right;font-weight:600;"><?= rupiah($pesanan['total_harga']) ?></td>
          </tr>
          <tr>
            <td colspan="3" style="text-align:right;color:var(--text-muted);">Diskon</td>
            <td style="text-align:right;color:var(--emerald-600);font-weight:600;">Rp 0</td>
          </tr>
          <tr>
            <td colspan="3" style="text-align:right;font-family:var(--font-display);font-weight:700;font-size:0.92rem;color:var(--teal-800);">TOTAL</td>
            <td style="text-align:right;font-family:var(--font-display);font-weight:800;font-size:1.1rem;color:var(--teal-700);"><?= rupiah($pesanan['total_harga']) ?></td>
          </tr>
        </tfoot>
      </table>

      <!-- Box total utama (highlight) -->
      <div class="inv-total-box">
        <div>
          <div class="inv-total-label">Total Pembayaran</div>
          <div style="font-size:0.77rem;color:var(--teal-600);margin-top:2px;">Termasuk semua biaya layanan</div>
        </div>
        <div class="inv-total-amount"><?= rupiah($pesanan['total_harga']) ?></div>
      </div>

      <!-- Catatan pelanggan (jika ada) -->
      <?php if (!empty($pesanan['catatan'])): ?>
        <div class="inv-notes">
          <strong>📝 Catatan:</strong> <?= htmlspecialchars($pesanan['catatan']) ?>
        </div>
      <?php endif; ?>

      <!-- Terima kasih -->
      <div style="text-align:center;padding:1.5rem 0 0;border-top:1px solid var(--gray-100);">
        <div style="font-family:var(--font-display);font-weight:700;font-size:1rem;color:var(--teal-700);margin-bottom:0.3rem;">
          🙏 Terima kasih telah menggunakan layanan Resikin!
        </div>
        <p style="font-size:0.8rem;color:var(--text-muted);">
          Jika ada pertanyaan, hubungi kami di <strong>halo@resikin.id</strong>
          atau WhatsApp <strong>0812-0000-0000</strong>
        </p>
      </div>

    </div><!-- end inv-body -->

    <!-- FOOTER INVOICE -->
    <div class="inv-footer">
      <div>
        <div class="inv-footer-brand">🧹 Resikin — Layanan Kebersihan Profesional</div>
        <div class="inv-footer-note">Jl. Contoh No. 1, Surabaya, Jawa Timur 60111</div>
      </div>
      <div style="text-align:right;">
        <div class="inv-footer-note">Invoice ini sah tanpa tanda tangan</div>
        <div class="inv-footer-note">Dicetak: <?= date('d/m/Y H:i') ?></div>
      </div>
    </div>

  </div><!-- end invoice-paper -->
</div><!-- end invoice-page -->

<script src="assets/js/script.js"></script>
</body>
</html>
