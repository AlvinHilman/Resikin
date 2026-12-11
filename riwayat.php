<?php
/**
 * FILE: riwayat.php — Riwayat Pesanan Pelanggan (AJAX Filter & Real-Time Status)
 */
require_once 'config/koneksi.php';
requireLogin();

$user_id     = $_SESSION['user_id'];
$user_nama   = $_SESSION['user_nama']   ?? 'Pengguna';
$user_avatar = $_SESSION['user_avatar'] ?? '👤';

// Ambil ringkasan statistik awal user ini
$stmt = $pdo->prepare("SELECT status_pesanan, total_harga FROM pesanan WHERE user_id = :uid");
$stmt->execute([':uid' => $user_id]);
$riwayat = $stmt->fetchAll();

$total_p   = count($riwayat);
$selesai_p = count(array_filter($riwayat, fn($r) => $r['status_pesanan'] === 'Selesai'));
$total_b   = array_sum(array_map(fn($r) => $r['status_pesanan'] === 'Selesai' ? $r['total_harga'] : 0, $riwayat));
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
    /* Filter & Search Bar */
    .search-bar-wrap { display: flex; align-items: center; gap: 10px; padding: 1rem 1.5rem; border-bottom: 1px solid var(--gray-100); flex-wrap: wrap; }
    .search-input-group { display: flex; align-items: center; background: var(--gray-50); border: 1.5px solid var(--gray-200); border-radius: var(--r-md); overflow: hidden; transition: border-color var(--transition); flex: 1; min-width: 200px; }
    .search-input-group:focus-within { border-color: var(--teal-400); background: #fff; }
    .search-input-icon { padding: 0 0.75rem; font-size: 0.95rem; color: var(--gray-400); flex-shrink: 0; }
    .search-input { flex: 1; border: none; background: transparent; outline: none; font-family: var(--font-body); font-size: 0.88rem; color: var(--gray-800); padding: 0.6rem 0.5rem 0.6rem 0; }
    .filter-select { background: var(--gray-50); border: 1.5px solid var(--gray-200); border-radius: var(--r-md); font-family: var(--font-body); font-size: 0.86rem; color: var(--gray-800); padding: 0.58rem 0.85rem; outline: none; cursor: pointer; transition: border-color var(--transition); }
    .filter-select:focus { border-color: var(--teal-400); background: #fff; }
    .search-reset { color: var(--rose-500); font-size: 0.82rem; font-weight: 600; background: none; border: none; cursor: pointer; padding: 6px 10px; border-radius: var(--r-sm); transition: background var(--transition); }
    .search-reset:hover { background: #fff1f2; }
    .live-dot { display: inline-block; width: 8px; height: 8px; background: #10b981; border-radius: 50%; margin-right: 5px; animation: pulseDot 1.8s infinite; }
    @keyframes pulseDot { 0%, 100% { opacity: 1; transform: scale(1); } 50% { opacity: 0.4; transform: scale(0.8); } }

    /* Modal Ulasan */
    .modal-overlay {
      position: fixed; inset: 0; z-index: 2000;
      background: rgba(15,23,42,0.6);
      display: flex; align-items: center; justify-content: center;
      padding: 1rem;
      animation: fadeIn 0.2s ease;
      display: none;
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
    <p style="opacity:0.82;font-size:0.92rem;">Semua pesanan layanan yang pernah kamu buat · Pembaruan status otomatis</p>
  </div>
</div>

<div style="max-width:1000px;margin:0 auto;padding:2rem 1.5rem 4rem;">

  <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:1rem;margin-bottom:2rem;">
    <div class="stat-card">
      <div class="stat-icon teal">📋</div>
      <div>
        <div class="stat-value" id="stat-my-total"><?= $total_p ?></div>
        <div class="stat-label">Total Pesanan</div>
      </div>
    </div>
    <div class="stat-card">
      <div class="stat-icon green">✅</div>
      <div>
        <div class="stat-value" id="stat-my-selesai"><?= $selesai_p ?></div>
        <div class="stat-label">Pesanan Selesai</div>
      </div>
    </div>
    <div class="stat-card">
      <div class="stat-icon teal" style="font-size:1rem;">💰</div>
      <div>
        <div class="stat-value" id="stat-my-bayar" style="font-size:1.1rem;"><?= rupiah($total_b) ?></div>
        <div class="stat-label">Total Pembayaran</div>
      </div>
    </div>
  </div>

  <div class="admin-table-wrap">
    <div class="admin-table-header" style="flex-wrap:wrap;gap:10px;">
      <div>
        <div class="admin-table-title">📋 Daftar Pesanan Saya</div>
        <div class="admin-table-sub" id="my-subtitle">
          <span class="live-dot"></span><?= $total_p ?> pesanan tercatat (Live status aktif)
        </div>
      </div>
      <a href="pesan.php" class="btn btn-primary btn-sm">➕ Pesan Baru</a>
    </div>

    <!-- Live Search & Filter Status -->
    <div class="search-bar-wrap">
      <div class="search-input-group">
        <span class="search-input-icon">🔍</span>
        <input type="text" id="my-search-input" class="search-input" placeholder="Cari paket layanan atau alamat…" autocomplete="off">
      </div>
      <select id="my-filter-status" class="filter-select">
        <option value="">Semua Status</option>
        <option value="Menunggu">🕐 Menunggu</option>
        <option value="Diproses">🔄 Diproses</option>
        <option value="Selesai">✅ Selesai</option>
        <option value="Dibatalkan">❌ Dibatalkan</option>
      </select>
      <button type="button" id="btn-my-reset" class="search-reset" style="display:none;">✕ Reset</button>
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
        <tbody id="my-riwayat-tbody">
          <tr><td colspan="7" style="text-align:center;padding:2rem;color:var(--text-muted);">Memuat riwayat pesanan…</td></tr>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- MODAL ULASAN -->
<div class="modal-overlay" id="modal-ulasan">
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

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="assets/js/script.js"></script>
<script>
// ============================================================
// Modal Ulasan
// ============================================================
function bukaModalUlasan(pesananId, namaLayanan) {
    document.getElementById('input-pesanan-id').value = pesananId;
    document.getElementById('modal-layanan-nama').textContent = 'Layanan: ' + namaLayanan;
    document.getElementById('input-rating').value = '';
    document.querySelectorAll('.star-btn').forEach(b => b.classList.remove('selected'));
    document.getElementById('modal-ulasan').classList.add('open');
}

function tutupModal() {
    document.getElementById('modal-ulasan').classList.remove('open');
}

document.getElementById('modal-ulasan').addEventListener('click', function(e) {
    if (e.target === this) tutupModal();
});

function pilihBintang(nilai) {
    document.getElementById('input-rating').value = nilai;
    document.querySelectorAll('.star-btn').forEach(btn => {
        const v = parseInt(btn.dataset.val);
        btn.classList.toggle('selected', v <= nilai);
    });
}

document.getElementById('form-ulasan').addEventListener('submit', function(e) {
    if (!document.getElementById('input-rating').value) {
        e.preventDefault();
        alert('⭐ Pilih rating bintang terlebih dahulu!');
    }
});

// ============================================================
// AJAX Live Search, Filter & Auto-Refresh Real-Time
// ============================================================
$(document).ready(function() {
    let searchTimer;

    function fetchMyBookings() {
        const keyword = $('#my-search-input').val().trim();
        const status  = $('#my-filter-status').val();

        if (keyword !== '' || status !== '') {
            $('#btn-my-reset').show();
        } else {
            $('#btn-my-reset').hide();
        }

        $.ajax({
            url: 'api/get_my_bookings.php',
            type: 'GET',
            dataType: 'json',
            data: { keyword: keyword, status: status },
            success: function(res) {
                if (res.success) {
                    $('#my-riwayat-tbody').html(res.table);

                    // Update kartu statistik
                    $('#stat-my-total').text(res.stats.total_p);
                    $('#stat-my-selesai').text(res.stats.selesai_p);
                    $('#stat-my-bayar').text(res.stats.total_b);

                    if (res.is_filtered) {
                        $('#my-subtitle').html(`<span class="live-dot"></span>Menampilkan <strong>${res.total_filtered}</strong> pesanan terfilter`);
                    } else {
                        $('#my-subtitle').html(`<span class="live-dot"></span>${res.stats.total_p} pesanan tercatat (Live status aktif)`);
                    }
                }
            }
        });
    }

    // Muat pertama kali
    fetchMyBookings();

    // Live search debounce 350ms
    $('#my-search-input').on('keyup', function() {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(fetchMyBookings, 350);
    });

    // Filter status
    $('#my-filter-status').on('change', fetchMyBookings);

    // Reset filter
    $('#btn-my-reset').on('click', function() {
        $('#my-search-input').val('');
        $('#my-filter-status').val('');
        fetchMyBookings();
    });

    // Polling otomatis setiap 10 detik (tidak dijalankan saat modal ulasan terbuka)
    setInterval(function() {
        if (!$('#modal-ulasan').hasClass('open')) {
            fetchMyBookings();
        }
    }, 10000);
});
</script>
</body>
</html>