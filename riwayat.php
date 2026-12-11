<?php
/**
 * FILE: riwayat.php — Riwayat Pesanan Pelanggan
 * Menampilkan semua pesanan milik user yang sedang login.
 * Fitur: Tombol "Lihat Invoice" & "Beri Ulasan" (jika status Selesai)
 */
require_once 'config/koneksi.php';
requireLogin(); // Hanya user yang sudah login

$user_id     = $_SESSION['user_id'];
$user_nama   = $_SESSION['user_nama']   ?? 'Pengguna';
$user_avatar = $_SESSION['user_avatar'] ?? '👤';

// ============================================================
// AMBIL SEMUA PESANAN MILIK USER INI
// Filter dengan WHERE user_id = user yang login
// ============================================================
$stmt = $pdo->prepare(
    "SELECT p.*,
            -- Sub-query: cek apakah pesanan ini sudah diulas
            (SELECT COUNT(*) FROM ulasan u
             WHERE u.pesanan_id = p.id AND u.user_id = :uid2) AS sudah_diulas
     FROM pesanan p
     WHERE p.user_id = :uid
     ORDER BY p.created_at DESC"
);
$stmt->execute([':uid' => $user_id, ':uid2' => $user_id]);
$riwayat = $stmt->fetchAll();

// Hitung ringkasan statistik user ini
$total_p   = count($riwayat);
$selesai_p = count(array_filter($riwayat, fn($r) => $r['status_pesanan'] === 'Selesai'));
$total_b   = array_sum(array_map(fn($r) => $r['status_pesanan']==='Selesai' ? $r['total_harga'] : 0, $riwayat));
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Riwayat Pesanan — Resikin</title>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🧹</text></svg>">
  <link rel="stylesheet" href="assets/css/style.css">
  <style>
    /* Modal Ulasan */
    .modal-overlay {
      position: fixed; inset: 0; z-index: 2000;
      background: rgba(15,23,42,0.6);
      display: flex; align-items: center; justify-content: center;
      padding: 1rem;
      animation: fadeIn 0.2s ease;
      display: none; /* JS akan mengubah ke flex */
    }
    .modal-overlay.open { display: flex; }
    @keyframes fadeIn { from { opacity:0; } to { opacity:1; } }
    .modal-box {
      background: #fff; border-radius: var(--r-xl);
      padding: 2rem; max-width: 480px; width: 100%;
      box-shadow: 0 20px 60px rgba(0,0,0,0.2);
      animation: slideUp 0.3s ease;
    }
    @keyframes slideUp { from { transform:translateY(20px); opacity:0; } to { transform:translateY(0); opacity:1; } }
    .modal-title { font-family:var(--font-display); font-weight:800; font-size:1.2rem; color:var(--gray-900); margin-bottom:0.3rem; }
    .modal-sub   { font-size:0.83rem; color:var(--text-muted); margin-bottom:1.5rem; }
    .star-picker { display:flex; gap:6px; margin-bottom:1.5rem; }
    .star-btn {
      font-size:2rem; background:none; border:none; cursor:pointer;
      color:var(--gray-300); transition:color 0.15s, transform 0.15s;
      padding:0;
    }
    .star-btn:hover, .star-btn.selected { color:var(--amber-400); transform:scale(1.15); }
    .star-rating-label { font-size:0.82rem; color:var(--text-muted); margin-bottom:0.6rem; font-weight:600; }
  </style>
</head>
<body>

<nav class="navbar">
  <div class="nav-inner">
    <a href="home.php" class="nav-brand">
      <div class="nav-logo">🧹</div>
      <span class="nav-brand-name">Resikin</span>
    </a>
    <ul class="nav-links">
      <li><a href="home.php"   class="nav-link-item">🏠 Home</a></li>
      <li><a href="pesan.php"  class="nav-link-item">📋 Pesan</a></li>
      <li><a href="riwayat.php" class="nav-link-item active">📂 Riwayat</a></li>
      <li><a href="profil.php" class="nav-link-item">👤 Profil</a></li>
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

<div style="padding-top:70px; background:linear-gradient(135deg,var(--teal-700),var(--teal-500)); color:#fff; padding:5rem 2rem 2.5rem;">
  <div style="max-width:1000px;margin:0 auto;">
    <div style="font-family:var(--font-display);font-weight:800;font-size:1.6rem;letter-spacing:-0.5px;margin-bottom:0.3rem;">
      📂 Riwayat Pesanan Saya
    </div>
    <p style="opacity:0.82;font-size:0.92rem;">Semua pesanan layanan yang pernah kamu buat</p>
  </div>
</div>

<div style="max-width:1000px;margin:0 auto;padding:2rem 1.5rem 4rem;">

  <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:1rem;margin-bottom:2rem;">
    <div class="stat-card">
      <div class="stat-icon teal">📋</div>
      <div>
        <div class="stat-value"><?= $total_p ?></div>
        <div class="stat-label">Total Pesanan</div>
      </div>
    </div>
    <div class="stat-card">
      <div class="stat-icon green">✅</div>
      <div>
        <div class="stat-value"><?= $selesai_p ?></div>
        <div class="stat-label">Pesanan Selesai</div>
      </div>
    </div>
    <div class="stat-card">
      <div class="stat-icon teal" style="font-size:1rem;">💰</div>
      <div>
        <div class="stat-value" style="font-size:1.1rem;"><?= rupiah($total_b) ?></div>
        <div class="stat-label">Total Pembayaran</div>
      </div>
    </div>
  </div>

  <div class="admin-table-wrap">
    <div class="admin-table-header">
      <div>
        <div class="admin-table-title">📋 Daftar Pesanan Saya</div>
        <div class="admin-table-sub"><?= $total_p ?> pesanan tercatat</div>
      </div>
      <a href="pesan.php" class="btn btn-primary btn-sm">➕ Pesan Baru</a>
    </div>

    <div style="overflow-x:auto;">
      <table>
        <thead>
          <tr>
            <th>#</th>
            <th>ID</th>
            <th>Paket Layanan</th>
            <th class="hide-mobile">Tanggal</th>
            <th>Total</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($riwayat)): ?>
            <tr><td colspan="7">
              <div class="empty-state">
                <div class="empty-state-icon">📭</div>
                <div class="empty-state-text">Kamu belum punya pesanan</div>
                <a href="pesan.php" class="btn btn-primary btn-sm" style="margin-top:1rem;">➕ Pesan Sekarang</a>
              </div>
            </td></tr>
          <?php else: $n=1; foreach ($riwayat as $row): ?>
            <tr>
              <td style="color:var(--text-light);font-weight:700;font-size:0.75rem;"><?= $n++ ?></td>
              <td><span class="td-id">#<?= $row['id'] ?></span></td>
              <td>
                <div class="td-name-strong"><?= htmlspecialchars($row['jenis_layanan']) ?></div>
                <div style="font-size:0.75rem;color:var(--text-muted);margin-top:2px;">
                  📍 <?= mb_strimwidth(htmlspecialchars($row['alamat']), 0, 40, '…') ?>
                </div>
              </td>
              <td class="hide-mobile" style="font-size:0.82rem;color:var(--text-muted);white-space:nowrap;">
                <?= tglIndo($row['tanggal_pesan']) ?>
              </td>
              <td class="td-price"><?= rupiah($row['total_harga']) ?></td>
              <td>
                <span class="badge <?= badgeClass($row['status_pesanan']) ?>">
                  <?= statusEmoji($row['status_pesanan']) ?> <?= $row['status_pesanan'] ?>
                </span>
              </td>
              <td>
                <div class="action-group" style="gap:5px;">

                  <a href="invoice.php?id=<?= $row['id'] ?>"
                     class="btn btn-secondary btn-sm"
                     title="Lihat Invoice">
                    🧾 Invoice
                  </a>

                  <?php if ($row['status_pesanan'] === 'Selesai'): ?>
                    <?php if ($row['sudah_diulas']): ?>
                      <span style="color:var(--emerald-500);font-size:0.78rem;font-weight:600;">✅ Diulas</span>
                    <?php else: ?>
                      <button class="btn btn-accent btn-sm"
                              onclick="bukaModalUlasan(<?= $row['id'] ?>, '<?= addslashes(htmlspecialchars($row['jenis_layanan'])) ?>')"
                              title="Beri ulasan untuk pesanan ini">
                        ⭐ Beri Ulasan
                      </button>
                    <?php endif; ?>
                  <?php endif; ?>

                </div>
              </td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div></div><div class="modal-overlay" id="modal-ulasan">
  <div class="modal-box">
    <div class="modal-title">⭐ Beri Ulasan</div>
    <div class="modal-sub" id="modal-layanan-nama">Layanan: —</div>

    <form method="POST" action="ulasan_simpan.php" id="form-ulasan">
      <input type="hidden" name="pesanan_id" id="input-pesanan-id">

      <div class="star-rating-label">Seberapa puas kamu? <span style="color:var(--rose-500);">*</span></div>
      <div class="star-picker" id="star-picker">
        <?php for ($i = 1; $i <= 5; $i++): ?>
          <button type="button" class="star-btn" data-val="<?= $i ?>"
                  onclick="pilihBintang(<?= $i ?>)" title="<?= $i ?> bintang">★</button>
        <?php endfor; ?>
      </div>
      <input type="hidden" name="rating" id="input-rating" required>

      <div class="form-group" style="margin-bottom:1.2rem;">
        <label class="form-label" for="komentar">
          Komentar <span style="color:var(--text-muted);font-weight:400;">(opsional)</span>
        </label>
        <textarea id="komentar" name="komentar" class="form-control"
                  placeholder="Ceritakan pengalamanmu menggunakan layanan Resikin…"
                  rows="3" style="padding:0.7rem 1rem;"></textarea>
      </div>

      <div style="display:flex;gap:8px;justify-content:flex-end;">
        <button type="button" class="btn btn-ghost" onclick="tutupModal()">Batal</button>
        <button type="submit" class="btn btn-accent" id="btn-kirim-ulasan">
          ⭐ Kirim Ulasan
        </button>
      </div>
    </form>
  </div>
</div>

<script src="assets/js/script.js"></script>
<script>
// ============================================================
// Modal Ulasan
// ============================================================
function bukaModalUlasan(pesananId, namaLayanan) {
    document.getElementById('input-pesanan-id').value = pesananId;
    document.getElementById('modal-layanan-nama').textContent = 'Layanan: ' + namaLayanan;
    document.getElementById('input-rating').value = ''; // Reset rating
    // Reset tampilan bintang
    document.querySelectorAll('.star-btn').forEach(b => b.classList.remove('selected'));
    document.getElementById('modal-ulasan').classList.add('open');
}

function tutupModal() {
    document.getElementById('modal-ulasan').classList.remove('open');
}

// Klik di luar modal box → tutup
document.getElementById('modal-ulasan').addEventListener('click', function(e) {
    if (e.target === this) tutupModal();
});

// Pilih bintang: warnai semua bintang hingga yang diklik
function pilihBintang(nilai) {
    document.getElementById('input-rating').value = nilai;
    document.querySelectorAll('.star-btn').forEach(btn => {
        const v = parseInt(btn.dataset.val);
        btn.classList.toggle('selected', v <= nilai);
    });
}

// Validasi: pastikan rating sudah dipilih sebelum submit
document.getElementById('form-ulasan').addEventListener('submit', function(e) {
    if (!document.getElementById('input-rating').value) {
        e.preventDefault();
        alert('⭐ Pilih rating bintang terlebih dahulu!');
    }
});
</script>
</body>
</html>