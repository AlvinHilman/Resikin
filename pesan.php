<?php
/**
 * FILE: pesan.php — Halaman Form Pemesanan
 */
require_once 'config/koneksi.php';
requireLogin();

$user_nama   = $_SESSION['user_nama']   ?? '';
$user_avatar = $_SESSION['user_avatar'] ?? '👤';
$user_id     = $_SESSION['user_id']     ?? null;

// Pre-fill paket dari query string (dari tombol "Pesan Paket Ini")
$paket_preset = $_GET['paket'] ?? '';

$alert = $alert_type = '';

// Paket list
$paket_list = [
    "Paket Kamar (1 Kamar)"         => ['harga'=>80000,  'icon'=>'🛏️'],
    "Paket Kamar (2 Kamar)"         => ['harga'=>140000, 'icon'=>'🛏️'],
    "Paket Rumah Tipe 36"           => ['harga'=>250000, 'icon'=>'🏠'],
    "Paket Rumah Tipe 45"           => ['harga'=>350000, 'icon'=>'🏠'],
    "Paket Komplit (Seluruh Rumah)" => ['harga'=>500000, 'icon'=>'🏡'],
    "Paket Deep Cleaning"           => ['harga'=>750000, 'icon'=>'✨'],
];

// ============================================================
// PROSES INSERT
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_pelanggan = htmlspecialchars(trim($_POST['nama_pelanggan'] ?? ''));
    $no_hp          = htmlspecialchars(trim($_POST['no_hp']          ?? ''));
    $alamat         = htmlspecialchars(trim($_POST['alamat']         ?? ''));
    $jenis_layanan  = htmlspecialchars(trim($_POST['jenis_layanan']  ?? ''));
    $tanggal_pesan  = $_POST['tanggal_pesan'] ?? '';
    $catatan        = htmlspecialchars(trim($_POST['catatan']        ?? ''));
    $total_harga    = floatval($_POST['total_harga'] ?? 0);

    $errors = [];
    if (empty($nama_pelanggan)) $errors[] = "Nama wajib diisi.";
    if (empty($no_hp))          $errors[] = "Nomor HP wajib diisi.";
    if (empty($alamat))         $errors[] = "Alamat wajib diisi.";
    if (empty($jenis_layanan))  $errors[] = "Paket layanan wajib dipilih.";
    if (empty($tanggal_pesan))  $errors[] = "Tanggal wajib diisi.";
    if ($total_harga <= 0)      $errors[] = "Pilih paket yang valid.";
    if (!empty($tanggal_pesan) && strtotime($tanggal_pesan) < strtotime('today')) $errors[] = "Tanggal tidak boleh di masa lalu.";

    if (empty($errors)) {
        $sql = "INSERT INTO pesanan (user_id,nama_pelanggan,no_hp,alamat,jenis_layanan,tanggal_pesan,total_harga,catatan)
                VALUES (:uid,:nama,:hp,:alamat,:layanan,:tgl,:harga,:catatan)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':uid'     => $user_id,
            ':nama'    => $nama_pelanggan,
            ':hp'      => $no_hp,
            ':alamat'  => $alamat,
            ':layanan' => $jenis_layanan,
            ':tgl'     => $tanggal_pesan,
            ':harga'   => $total_harga,
            ':catatan' => $catatan ?: null,
        ]);
        $alert = "Pesanan berhasil dikirim! Tim kami akan menghubungi <strong>{$no_hp}</strong> untuk konfirmasi dalam 1×24 jam. 🎉";
        $alert_type = 'success';
        // Reset form
        $nama_pelanggan = $no_hp = $alamat = $jenis_layanan = $tanggal_pesan = $catatan = '';
        $total_harga = 0;
    } else {
        $alert = implode('<br>• ', $errors);
        $alert = '• ' . $alert;
        $alert_type = 'error';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Pesan Layanan — Resikin</title>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🧹</text></svg>">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<nav class="navbar">
  <div class="nav-inner">
    <a href="home.php" class="nav-brand">
      <div class="nav-logo">🧹</div>
      <span class="nav-brand-name">Resikin</span>
    </a>
    <ul class="nav-links">
      <li><a href="home.php" class="nav-link-item">🏠 Home</a></li>
      <li><a href="home.php#layanan" class="nav-link-item">🧺 Layanan</a></li>
      <li><a href="pesan.php" class="nav-link-item active">📋 Pesan</a></li>
    </ul>
    <div class="nav-actions">
      <div class="nav-user-pill">
        <div class="nav-avatar" style="overflow:hidden;"><?= renderAvatarInner($user_avatar) ?></div>
        <span><?= htmlspecialchars(explode(' ', $user_nama)[0]) ?></span>
      </div>
      <a href="logout.php" class="btn btn-ghost btn-sm">Keluar</a>
    </div>
    <button class="nav-hamburger"><span></span><span></span><span></span></button>
  </div>
</nav>

<div class="order-page">

  <div class="order-header">
    <div class="order-header-title">📋 Form Pemesanan Layanan</div>
    <p class="order-header-sub">Isi data di bawah ini dengan lengkap dan benar</p>
  </div>

  <div class="order-wrap">

    <?php if ($alert): ?>
      <div class="alert alert-<?= $alert_type ?>" id="order-alert">
        <span class="alert-icon"><?= $alert_type==='success' ? '✅' : '❌' ?></span>
        <div class="alert-content">
          <strong><?= $alert_type==='success' ? 'Pesanan Terkirim!' : 'Ada Kesalahan' ?></strong>
          <?= $alert ?>
        </div>
        <button class="alert-close" onclick="tutupAlert('order-alert')">✕</button>
      </div>
    <?php endif; ?>

    <div class="order-steps">
      <div class="order-step active" id="step-1">
        <div class="order-step-num">1</div>
        <div class="order-step-label">Data Diri</div>
      </div>
      <div class="order-step-line" id="line-1"></div>
      <div class="order-step" id="step-2">
        <div class="order-step-num">2</div>
        <div class="order-step-label">Pilih Paket</div>
      </div>
      <div class="order-step-line" id="line-2"></div>
      <div class="order-step" id="step-3">
        <div class="order-step-num">3</div>
        <div class="order-step-label">Konfirmasi</div>
      </div>
    </div>

    <div class="card">
      <div class="card-header">
        <div class="card-header-icon">📋</div>
        <div>
          <div class="card-title">Detail Pemesanan</div>
          <div class="card-subtitle">Semua field bertanda * wajib diisi</div>
        </div>
      </div>
      <div class="card-body">

        <form method="POST" action="pesan.php" id="form-pesan">
          <div class="form-grid-2">

            <div class="form-group">
              <label class="form-label" for="nama_pelanggan">Nama Lengkap <span class="required">*</span></label>
              <div class="input-wrap">
                <span class="input-icon">👤</span>
                <input type="text" id="nama_pelanggan" name="nama_pelanggan" class="form-control"
                       placeholder="Nama lengkap Anda"
                       value="<?= htmlspecialchars($nama_pelanggan ?? $user_nama) ?>" required>
              </div>
            </div>

            <div class="form-group">
              <label class="form-label" for="no_hp">Nomor HP / WA <span class="required">*</span></label>
              <div class="input-wrap">
                <span class="input-icon">📱</span>
                <input type="tel" id="no_hp" name="no_hp" class="form-control"
                       placeholder="08xxxxxxxxxx"
                       value="<?= htmlspecialchars($no_hp ?? '') ?>" required>
              </div>
            </div>

            <div class="form-group form-full">
              <label class="form-label" for="alamat">Alamat Lengkap <span class="required">*</span></label>
              <textarea id="alamat" name="alamat" class="form-control"
                        placeholder="Jl. Nama Jalan No. XX, Kelurahan, Kecamatan, Kota"
                        rows="3" required><?= htmlspecialchars($alamat ?? '') ?></textarea>
            </div>

            <div class="form-group">
              <label class="form-label" for="jenis_layanan">Paket Layanan <span class="required">*</span></label>
              <div class="input-wrap">
                <span class="input-icon">🧹</span>
                <select id="jenis_layanan" name="jenis_layanan" class="form-control"
                        onchange="updateHarga()" required>
                  <option value="">-- Pilih Paket --</option>
                  <?php foreach ($paket_list as $nama => $info): ?>
                    <option value="<?= $nama ?>"
                      <?= (($jenis_layanan ?? $paket_preset) === $nama) ? 'selected' : '' ?>>
                      <?= $info['icon'] ?> <?= $nama ?> — <?= rupiah($info['harga']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>

            <div class="form-group">
              <label class="form-label" for="tanggal_pesan">Tanggal Pelaksanaan <span class="required">*</span></label>
              <div class="input-wrap">
                <span class="input-icon">📅</span>
                <input type="date" id="tanggal_pesan" name="tanggal_pesan" class="form-control"
                       value="<?= htmlspecialchars($tanggal_pesan ?? '') ?>" required>
              </div>
            </div>

            <div class="form-full">
              <div class="price-preview" id="price-preview">
                <div class="price-preview-lbl">💰 Estimasi Total Biaya</div>
                <div id="prev-name" class="price-preview-name">—</div>
                <div id="prev-amount" class="price-preview-amount">Rp 0</div>
                <div id="prev-note"   class="price-preview-note">—</div>
              </div>
            </div>

            <div class="form-group form-full">
              <label class="form-label" for="catatan">Catatan Tambahan <span style="color:var(--text-muted); font-weight:400;">(opsional)</span></label>
              <textarea id="catatan" name="catatan" class="form-control"
                        placeholder="Contoh: Ada anjing peliharaan, fokus di dapur, ada area yang tidak boleh dimasuki, dll."
                        rows="2"><?= htmlspecialchars($catatan ?? '') ?></textarea>
            </div>

            <input type="hidden" id="total_harga" name="total_harga"
                   value="<?= htmlspecialchars($total_harga ?? '') ?>">

            <div class="form-full" style="margin-top:0.5rem;">
              <button type="submit" class="btn btn-primary btn-full" id="btn-submit" style="font-size:1rem; padding:0.9rem;">
                🚀 Kirim Pesanan Sekarang
              </button>
              <p style="text-align:center; font-size:0.76rem; color:var(--text-muted); margin-top:0.75rem;">
                🔒 Data Anda aman & terlindungi. Konfirmasi via WhatsApp dalam 1×24 jam.
              </p>
            </div>

          </div>
        </form>
      </div>
    </div>

    <div style="text-align:center; margin-top:1.5rem;">
      <a href="home.php#layanan" style="color:var(--teal-600); font-size:0.87rem; font-weight:600;">
        ← Kembali ke Daftar Layanan
      </a>
    </div>

  </div>
</div><script src="assets/js/script.js"></script>
<script>
  // Pre-trigger harga jika ada paket preset dari URL
  document.addEventListener('DOMContentLoaded', function() {
    const sel = document.getElementById('jenis_layanan');
    if (sel && sel.value) updateHarga();
  });
</script>
</body>
</html>