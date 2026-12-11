<?php
/**
 * FILE: home.php — Landing Page v3.0 (UAS Edition)
 * Perubahan:
 * 1. Navbar: tambah link Riwayat & Profil
 * 2. Testimoni: DINAMIS dari database (tabel ulasan), bukan hardcode
 * 3. Riwayat alert dari redirect ulasan_simpan.php
 */
require_once 'config/koneksi.php';
requireLogin();

$user_nama   = $_SESSION['user_nama']   ?? 'Pengguna';
$user_avatar = $_SESSION['user_avatar'] ?? '👤';
$user_role   = $_SESSION['user_role']   ?? 'pelanggan';

// ============================================================
// AMBIL 3 ULASAN TERBARU DARI DATABASE (DINAMIS)
// Join dengan tabel users untuk mendapat nama & avatar
// Join dengan tabel pesanan untuk mendapat jenis layanan
// ============================================================
$stmt_testi = $pdo->query(
    "SELECT u.rating, u.komentar, u.created_at,
            us.nama AS nama_user, us.avatar,
            p.jenis_layanan, p.alamat
     FROM ulasan u
     JOIN users   us ON us.id = u.user_id
     JOIN pesanan p  ON p.id  = u.pesanan_id
     WHERE u.komentar IS NOT NULL AND u.komentar != ''
     ORDER BY u.created_at DESC
     LIMIT 3"
);
$testimoni_db = $stmt_testi->fetchAll();

// Hitung rata-rata rating keseluruhan untuk ditampilkan di heading
$avg_stmt = $pdo->query("SELECT AVG(rating) FROM ulasan");
$avg_rating_global = round((float)$avg_stmt->fetchColumn(), 1);
$total_ulasan_count = (int) $pdo->query("SELECT COUNT(*) FROM ulasan")->fetchColumn();

// ============================================================
// ALERT dari redirect ulasan_simpan.php atau riwayat.php
// ============================================================
$page_alert = $page_alert_type = '';
if (!empty($_GET['alert']) && !empty($_GET['msg'])) {
    $page_alert_type = htmlspecialchars($_GET['alert']);
    $page_alert      = htmlspecialchars(urldecode($_GET['msg']));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Resikin — Rumah Bersih, Hati Tenang</title>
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
      <li><a href="#layanan"    class="nav-link-item">🧺 Layanan</a></li>
      <li><a href="#cara-kerja" class="nav-link-item">📋 Cara Kerja</a></li>
      <li><a href="#testimoni"  class="nav-link-item">⭐ Ulasan</a></li>
      <li><a href="#faq"        class="nav-link-item">❓ FAQ</a></li>
      <li><a href="riwayat.php" class="nav-link-item">📂 Riwayat</a></li>
      <li><a href="profil.php"  class="nav-link-item">👤 Profil</a></li>
      <?php if ($user_role === 'admin'): ?>
        <li><a href="admin.php" class="nav-link-item">⚙️ Admin</a></li>
      <?php endif; ?>
    </ul>

    <div class="nav-actions">
      <div class="nav-user-pill">
        <div class="nav-avatar" style="overflow:hidden;"><?= renderAvatarInner($user_avatar) ?></div>
        <span><?= htmlspecialchars(explode(' ', $user_nama)[0]) ?></span>
      </div>
      <a href="pesan.php"  class="btn btn-primary btn-sm">📋 Pesan</a>
      <a href="logout.php" class="btn btn-ghost btn-sm">Keluar</a>
    </div>

    <button class="nav-hamburger" aria-label="Menu">
      <span></span><span></span><span></span>
    </button>
  </div>
</nav>

<div class="home-page">

  <?php if ($page_alert): ?>
    <div style="position:fixed;top:80px;right:1rem;z-index:500;max-width:360px;">
      <div class="alert alert-<?= $page_alert_type ?>" id="page-alert">
        <span class="alert-icon"><?= $page_alert_type==='success'?'✅':'❌' ?></span>
        <div class="alert-content"><?= $page_alert ?></div>
        <button class="alert-close" onclick="tutupAlert('page-alert')">✕</button>
      </div>
    </div>
  <?php endif; ?>

  <section class="hero-section">
    <div class="hero-deco-1"></div>
    <div class="hero-deco-2"></div>
    <div class="hero-deco-3"></div>
    <div class="hero-inner">
      <div class="hero-text">
        <div class="hero-badge">🌿 Terpercaya Sejak 2021 · 500+ Pelanggan Puas</div>
        <h1 class="hero-title">Rumah <em>Bersih</em>,<br>Hidup Lebih<br>Nyaman</h1>
        <p class="hero-desc">Jasa bersih-bersih rumah profesional dengan tenaga terlatih, peralatan modern, dan produk ramah lingkungan. Rumah bersih kilap dalam hitungan jam!</p>
        <div class="hero-cta">
          <a href="pesan.php" class="btn btn-lg" style="background:#fff;color:var(--teal-700);font-weight:700;box-shadow:0 8px 24px rgba(0,0,0,0.15);">📋 Pesan Sekarang</a>
          <a href="#layanan"  class="btn btn-lg" style="background:rgba(255,255,255,0.15);color:#fff;border:1.5px solid rgba(255,255,255,0.3);">Lihat Paket →</a>
        </div>
        <div class="hero-stats">
          <div><div class="hero-stat-num">500+</div><div class="hero-stat-lbl">Rumah Dibersihkan</div></div>
          <div>
            <div class="hero-stat-num">
              <?= $avg_rating_global > 0 ? $avg_rating_global . '★' : '4.9★' ?>
            </div>
            <div class="hero-stat-lbl">Rating Kepuasan</div>
          </div>
          <div><div class="hero-stat-num">50+</div><div class="hero-stat-lbl">Tenaga Profesional</div></div>
        </div>
      </div>
      <div class="hero-visual">
        <div class="hero-card-float"><div class="hero-card-icon">🏆</div><div class="hero-card-label">Layanan Terbaik 2024</div><div class="hero-card-value">Penghargaan Jawa Timur</div></div>
        <div class="hero-card-float"><div class="hero-card-icon">🛏️</div><div class="hero-card-label">Paket Kamar</div><div class="hero-card-price">Rp 80.000</div></div>
        <div class="hero-card-float"><div class="hero-card-icon">🏠</div><div class="hero-card-label">Paket Rumah</div><div class="hero-card-price">Rp 250.000</div></div>
        <div class="hero-card-float"><div class="hero-card-icon">✨</div><div class="hero-card-label">Deep Cleaning</div><div class="hero-card-price">Rp 750.000</div></div>
      </div>
    </div>
  </section>

  <div class="trust-bar">
    <div class="trust-bar-inner">
      <div class="trust-item"><span>🛡️</span><span>Petugas Terverifikasi</span></div>
      <div class="trust-item"><span>🌿</span><span>Ramah Lingkungan</span></div>
      <div class="trust-item"><span>⏱️</span><span>Tepat Waktu</span></div>
      <div class="trust-item"><span>💳</span><span>Harga Transparan</span></div>
      <div class="trust-item"><span>📞</span><span>Support 24/7</span></div>
    </div>
  </div>

  <section id="layanan">
    <div class="section-wrap">
      <div class="section-head centered">
        <div class="section-tag">🧺 Paket Layanan</div>
        <h2 class="section-title">Pilih Paket yang Tepat</h2>
        <p class="section-desc">Dari kamar tunggal hingga deep cleaning total, kami punya solusi untuk setiap kebutuhan</p>
      </div>
      <div class="layanan-grid">
        <div class="layanan-card">
          <div class="layanan-icon teal">🛏️</div>
          <div class="layanan-name">Paket Kamar (1 Kamar)</div>
          <p class="layanan-desc">Ideal untuk bersih cepat satu kamar tidur beserta perlengkapannya.</p>
          <div class="layanan-price">Rp 80.000 <span class="layanan-price-note">/sesi</span></div>
          <div class="layanan-includes">
            <div class="layanan-include-item">Sapu & pel lantai</div>
            <div class="layanan-include-item">Lap debu furnitur</div>
            <div class="layanan-include-item">Bersih kaca jendela</div>
          </div>
          <a href="pesan.php?paket=Paket+Kamar+(1+Kamar)" class="btn btn-secondary btn-sm" style="margin-top:1.2rem;">Pesan Paket Ini →</a>
        </div>
        <div class="layanan-card">
          <div class="layanan-icon amber">🛏️</div>
          <div class="layanan-name">Paket Kamar (2 Kamar)</div>
          <p class="layanan-desc">Dua kamar tidur plus kamar mandi, hemat dibanding pesan satuan.</p>
          <div class="layanan-price">Rp 140.000 <span class="layanan-price-note">/sesi</span></div>
          <div class="layanan-includes">
            <div class="layanan-include-item">2 kamar tidur lengkap</div>
            <div class="layanan-include-item">1 kamar mandi</div>
            <div class="layanan-include-item">Pengharum ruangan</div>
          </div>
          <a href="pesan.php?paket=Paket+Kamar+(2+Kamar)" class="btn btn-secondary btn-sm" style="margin-top:1.2rem;">Pesan Paket Ini →</a>
        </div>
        <div class="layanan-card featured">
          <div class="layanan-popular-tag">⭐ POPULER</div>
          <div class="layanan-icon teal">🏠</div>
          <div class="layanan-name">Paket Rumah Tipe 36</div>
          <p class="layanan-desc">Seluruh ruangan rumah tipe 36, dikerjakan ~3 jam oleh tim profesional.</p>
          <div class="layanan-price">Rp 250.000 <span class="layanan-price-note">/sesi</span></div>
          <div class="layanan-includes">
            <div class="layanan-include-item">Semua ruangan</div>
            <div class="layanan-include-item">Dapur & kamar mandi</div>
            <div class="layanan-include-item">Area luar (teras)</div>
          </div>
          <a href="pesan.php?paket=Paket+Rumah+Tipe+36" class="btn btn-primary btn-sm" style="margin-top:1.2rem;">Pesan Paket Ini →</a>
        </div>
        <div class="layanan-card">
          <div class="layanan-icon green">🏠</div>
          <div class="layanan-name">Paket Rumah Tipe 45</div>
          <p class="layanan-desc">Cocok untuk rumah tipe 45 dengan lebih banyak ruangan, ~4 jam.</p>
          <div class="layanan-price">Rp 350.000 <span class="layanan-price-note">/sesi</span></div>
          <div class="layanan-includes">
            <div class="layanan-include-item">Semua ruangan tipe 45</div>
            <div class="layanan-include-item">2 kamar mandi</div>
            <div class="layanan-include-item">Cuci perabot dapur</div>
          </div>
          <a href="pesan.php?paket=Paket+Rumah+Tipe+45" class="btn btn-secondary btn-sm" style="margin-top:1.2rem;">Pesan Paket Ini →</a>
        </div>
        <div class="layanan-card">
          <div class="layanan-icon blue">🏡</div>
          <div class="layanan-name">Paket Komplit</div>
          <p class="layanan-desc">Bersih total seluruh area rumah termasuk cuci semua kamar mandi.</p>
          <div class="layanan-price">Rp 500.000 <span class="layanan-price-note">/sesi</span></div>
          <div class="layanan-includes">
            <div class="layanan-include-item">Seluruh ruangan</div>
            <div class="layanan-include-item">Cuci & sikat kamar mandi</div>
            <div class="layanan-include-item">Bersih furnitur detail</div>
          </div>
          <a href="pesan.php?paket=Paket+Komplit+(Seluruh+Rumah)" class="btn btn-secondary btn-sm" style="margin-top:1.2rem;">Pesan Paket Ini →</a>
        </div>
        <div class="layanan-card">
          <div class="layanan-icon rose">✨</div>
          <div class="layanan-name">Paket Deep Cleaning</div>
          <p class="layanan-desc">Pembersihan mendalam + disinfektan seluruh ruangan, cocok pasca renovasi.</p>
          <div class="layanan-price">Rp 750.000 <span class="layanan-price-note">/sesi</span></div>
          <div class="layanan-includes">
            <div class="layanan-include-item">Deep cleaning total</div>
            <div class="layanan-include-item">Disinfektan & sanitasi</div>
            <div class="layanan-include-item">Laporan kondisi rumah</div>
          </div>
          <a href="pesan.php?paket=Paket+Deep+Cleaning" class="btn btn-secondary btn-sm" style="margin-top:1.2rem;">Pesan Paket Ini →</a>
        </div>
      </div>
    </div>
  </section>

  <section id="cara-kerja" class="how-section">
    <div class="section-wrap">
      <div class="section-head centered">
        <div class="section-tag">📋 Cara Kerja</div>
        <h2 class="section-title">Mudah dalam 4 Langkah</h2>
        <p class="section-desc">Proses pemesanan yang simple, transparan, dan tanpa ribet</p>
      </div>
      <div class="steps-grid">
        <div class="step-card"><div class="step-num">1</div><div class="step-icon">📝</div><div class="step-title">Pilih Paket</div><p class="step-desc">Pilih paket layanan yang sesuai kebutuhan dan ukuran rumah Anda</p></div>
        <div class="step-card"><div class="step-num">2</div><div class="step-icon">📅</div><div class="step-title">Tentukan Jadwal</div><p class="step-desc">Pilih tanggal dan waktu yang paling nyaman untuk Anda</p></div>
        <div class="step-card"><div class="step-num">3</div><div class="step-icon">🤝</div><div class="step-title">Konfirmasi</div><p class="step-desc">Tim kami menghubungi via WhatsApp untuk konfirmasi dan detail</p></div>
        <div class="step-card"><div class="step-num">4</div><div class="step-icon">🏠✨</div><div class="step-title">Rumah Bersih!</div><p class="step-desc">Petugas kami hadir tepat waktu dan bekerja secara profesional</p></div>
      </div>
    </div>
  </section>

  <section id="testimoni" style="background:var(--gray-50);padding:0;">
    <div class="section-wrap">
      <div class="section-head centered">
        <div class="section-tag">⭐ Ulasan Pelanggan</div>
        <h2 class="section-title">Kata Mereka tentang Resikin</h2>
        <p class="section-desc">
          <?php if ($total_ulasan_count > 0): ?>
            <?= $total_ulasan_count ?> ulasan dari pelanggan nyata ·
            Rata-rata <strong><?= $avg_rating_global ?> ★</strong>
          <?php else: ?>
            Jadilah yang pertama memberikan ulasan!
          <?php endif; ?>
        </p>
      </div>

      <?php if (!empty($testimoni_db)): ?>
        <div class="testi-grid">
          <?php foreach ($testimoni_db as $t): ?>
            <div class="testi-card">
              <div class="testi-stars">
                <?= str_repeat('★', $t['rating']) ?><?= str_repeat('☆', 5 - $t['rating']) ?>
              </div>
              <p class="testi-text">"<?= htmlspecialchars($t['komentar']) ?>"</p>
              <div class="testi-author">
                <div class="testi-avatar"><?= renderAvatarInner($t['avatar']) ?></div>
                <div>
                  <div class="testi-name"><?= htmlspecialchars($t['nama_user']) ?></div>
                  <div class="testi-loc">🧹 <?= htmlspecialchars($t['jenis_layanan']) ?></div>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>

        <div style="text-align:center;margin-top:2rem;">
          <a href="riwayat.php" class="btn btn-secondary">
            📂 Lihat Riwayat & Beri Ulasan →
          </a>
        </div>

      <?php else: ?>
        <div class="testi-grid">
          <div class="testi-card" style="opacity:0.6;">
            <div class="testi-stars">★★★★★</div>
            <p class="testi-text">"Hasilnya luar biasa! Rumah saya jadi bersih banget. Petugas nya ramah dan profesional."</p>
            <div class="testi-author">
              <div class="testi-avatar">👩</div>
              <div><div class="testi-name">Pelanggan Resikin</div><div class="testi-loc">📍 Surabaya</div></div>
            </div>
          </div>
          <div class="testi-card" style="opacity:0.6;">
            <div class="testi-stars">★★★★★</div>
            <p class="testi-text">"Sudah langganan, tidak pernah mengecewakan. Selalu on-time dan hasilnya konsisten."</p>
            <div class="testi-author">
              <div class="testi-avatar">🧑</div>
              <div><div class="testi-name">Pelanggan Setia</div><div class="testi-loc">📍 Sidoarjo</div></div>
            </div>
          </div>
          <div class="testi-card" style="text-align:center;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:0.75rem;background:var(--teal-50);border-color:var(--teal-200);">
            <div style="font-size:2rem;">⭐</div>
            <div style="font-family:var(--font-display);font-weight:700;color:var(--teal-800);">Bagikan Pengalamanmu!</div>
            <p style="font-size:0.83rem;color:var(--teal-700);">Selesaikan pesanan dan berikan ulasan untuk membantu pelanggan lain</p>
            <a href="riwayat.php" class="btn btn-primary btn-sm">Beri Ulasan →</a>
          </div>
        </div>
      <?php endif; ?>

    </div>
  </section>

  <section id="faq">
    <div class="section-wrap">
      <div class="section-head centered">
        <div class="section-tag">❓ FAQ</div>
        <h2 class="section-title">Pertanyaan Sering Ditanya</h2>
      </div>
      <div class="faq-list">
        <div class="faq-item open">
          <button class="faq-question" onclick="toggleFaq(this)">Apakah petugas membawa peralatan sendiri?<span class="faq-arrow">▼</span></button>
          <div class="faq-answer">Ya! Semua peralatan kebersihan (sapu, pel, kain lap, vacuum cleaner) dan produk pembersih sudah kami siapkan. Pelanggan tidak perlu menyediakan apapun.</div>
        </div>
        <div class="faq-item">
          <button class="faq-question" onclick="toggleFaq(this)">Berapa lama waktu pengerjaan?<span class="faq-arrow">▼</span></button>
          <div class="faq-answer">Tergantung paket: Paket Kamar ~1-1.5 jam, Tipe 36 ~3 jam, Tipe 45 ~4 jam, Komplit ~5 jam, Deep Cleaning 6-8 jam.</div>
        </div>
        <div class="faq-item">
          <button class="faq-question" onclick="toggleFaq(this)">Apakah produk pembersih aman untuk anak dan hewan peliharaan?<span class="faq-arrow">▼</span></button>
          <div class="faq-answer">Tentu! Kami menggunakan produk ramah lingkungan yang sudah tersertifikasi aman untuk keluarga, anak-anak, dan hewan peliharaan.</div>
        </div>
        <div class="faq-item">
          <button class="faq-question" onclick="toggleFaq(this)">Bagaimana jika saya tidak puas dengan hasilnya?<span class="faq-arrow">▼</span></button>
          <div class="faq-answer">Kami punya garansi kepuasan! Jika ada area yang kurang bersih, tim kami akan kembali dan membersihkan ulang tanpa biaya tambahan dalam 24 jam.</div>
        </div>
        <div class="faq-item">
          <button class="faq-question" onclick="toggleFaq(this)">Bisakah memesan untuk hari ini / urgent?<span class="faq-arrow">▼</span></button>
          <div class="faq-answer">Bisa! Untuk pemesanan urgent (same-day), hubungi WhatsApp kami langsung. Kami selalu berusaha mengakomodasi.</div>
        </div>
      </div>
    </div>
  </section>

  <section class="cta-banner">
    <div class="cta-banner-inner">
      <h2 class="cta-banner-title">Siap Punya Rumah Bersih Hari Ini?</h2>
      <p class="cta-banner-desc">Pesan sekarang dan dapatkan rumah yang bersih, segar, dan nyaman untuk keluarga Anda.</p>
      <div class="cta-banner-btns">
        <a href="pesan.php" class="btn btn-lg" style="background:#fff;color:var(--teal-700);font-weight:700;box-shadow:0 8px 24px rgba(0,0,0,0.15);">📋 Pesan Sekarang</a>
        <a href="https://wa.me/6281200000000" target="_blank" class="btn btn-lg" style="background:rgba(255,255,255,0.15);color:#fff;border:1.5px solid rgba(255,255,255,0.3);">💬 Hubungi WhatsApp</a>
      </div>
    </div>
  </section>

  <footer class="site-footer">
    <div class="footer-inner">
      <div>
        <div class="footer-brand-name">🧹 Resikin</div>
        <p class="footer-brand-desc">Layanan bersih-bersih rumah profesional yang terpercaya. Rumah bersih, hidup lebih berkualitas.</p>
        <div class="footer-socials">
          <a href="#" class="footer-social-btn">📘</a>
          <a href="#" class="footer-social-btn">📸</a>
          <a href="#" class="footer-social-btn">🐦</a>
          <a href="#" class="footer-social-btn">💬</a>
        </div>
      </div>
      <div>
        <div class="footer-col-title">Layanan</div>
        <div class="footer-links">
          <a href="pesan.php" class="footer-link">Paket Kamar</a>
          <a href="pesan.php" class="footer-link">Paket Rumah</a>
          <a href="pesan.php" class="footer-link">Paket Komplit</a>
          <a href="pesan.php" class="footer-link">Deep Cleaning</a>
        </div>
      </div>
      <div>
        <div class="footer-col-title">Akun</div>
        <div class="footer-links">
          <a href="riwayat.php" class="footer-link">Riwayat Pesanan</a>
          <a href="profil.php"  class="footer-link">Edit Profil</a>
          <a href="pesan.php"   class="footer-link">Pesan Sekarang</a>
          <a href="logout.php"  class="footer-link">Logout</a>
        </div>
      </div>
      <div>
        <div class="footer-col-title">Kontak</div>
        <div class="footer-links">
          <span class="footer-link">📞 (031) 1234-5678</span>
          <span class="footer-link">📱 0812-0000-0000</span>
          <span class="footer-link">📧 halo@resikin.id</span>
          <span class="footer-link">📍 Surabaya, Jawa Timur</span>
        </div>
      </div>
    </div>
    <div class="footer-bottom">
      <span>© <?= date("Y") ?> <strong style="color:#fff;">Resikin</strong>. Semua hak dilindungi.</span>
      <span>Dibuat dengan ❤️ di Surabaya</span>
    </div>
  </footer>

</div><script src="assets/js/script.js"></script>
</body>
</html>