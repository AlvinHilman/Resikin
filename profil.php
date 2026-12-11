<?php
/**
 * FILE: profil.php — Halaman Profil & Edit Data User
 * Fitur: Update nama, no_hp, password (opsional), dan UPLOAD FOTO PROFIL (BARU)
 */
require_once 'config/koneksi.php';
requireLogin();

$user_id     = $_SESSION['user_id'];
$user_avatar = $_SESSION['user_avatar'] ?? '👤';
$alert = $alert_type = '';

// ============================================================
// KONFIGURASI BATASAN UPLOAD
// ============================================================
define('MAX_UPLOAD_SIZE', 2 * 1024 * 1024);    // Maksimal 2MB
define('ALLOWED_EXT',  ['jpg', 'jpeg', 'png']);          // Ekstensi yang diizinkan
define('ALLOWED_MIME', ['image/jpeg', 'image/png']);     // MIME type asli file

// Pastikan folder uploads/ sudah ada
if (!is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}

// ============================================================
// AMBIL DATA PROFIL TERBARU DARI DATABASE
// (Bukan dari session, agar selalu up-to-date)
// ============================================================
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $user_id]);
$user = $stmt->fetch();

if (!$user) {
    // Session ada tapi user tidak ditemukan di DB → paksa logout
    header('Location: logout.php');
    exit;
}

// ============================================================
// PROSES UPDATE PROFIL (nama, no_hp, password, & foto profil)
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_update_profil'])) {

    $nama_baru  = htmlspecialchars(trim($_POST['nama']  ?? ''));
    $hp_baru    = htmlspecialchars(trim($_POST['no_hp'] ?? ''));
    $pw_baru    = $_POST['password_baru']    ?? '';
    $pw_konfirm = $_POST['password_konfirm'] ?? '';

    $errors = [];
    $avatar_baru = null; // Akan diisi nama file baru HANYA jika upload berhasil

    // ---- Validasi Nama ----
    if (empty($nama_baru)) {
        $errors[] = 'Nama tidak boleh kosong.';
    } elseif (strlen($nama_baru) < 3) {
        $errors[] = 'Nama minimal 3 karakter.';
    }

    // ---- Validasi Nomor HP (opsional, tapi kalau diisi harus valid) ----
    if (!empty($hp_baru) && !preg_match('/^[0-9+]{10,15}$/', $hp_baru)) {
        $errors[] = 'Format nomor HP tidak valid (10-15 digit angka).';
    }

    // ---- Validasi Password (opsional — hanya diproses jika diisi) ----
    $update_password = false;
    if (!empty($pw_baru)) {
        if (strlen($pw_baru) < 6) {
            $errors[] = 'Password baru minimal 6 karakter.';
        } elseif ($pw_baru !== $pw_konfirm) {
            $errors[] = 'Konfirmasi password tidak cocok.';
        } else {
            $update_password = true;
        }
    }

    // ============================================================
    // VALIDASI & PROSES UPLOAD FOTO PROFIL (BARU)
    // Field bersifat OPSIONAL — hanya diproses jika user memilih file
    // ============================================================
    if (isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['foto_profil'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            // Kode error PHP upload (misal UPLOAD_ERR_INI_SIZE jika melebihi batas php.ini)
            $errors[] = 'Terjadi kesalahan saat upload file (kode error: ' . $file['error'] . ').';
        } elseif ($file['size'] > MAX_UPLOAD_SIZE) {
            $errors[] = 'Ukuran file maksimal 2MB.';
        } else {
            // Cek ekstensi dari nama file
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

            // Cek MIME type ASLI file menggunakan fileinfo — lebih aman daripada
            // hanya mengandalkan ekstensi nama file (mencegah file disamarkan)
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime  = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);

            if (!in_array($ext, ALLOWED_EXT) || !in_array($mime, ALLOWED_MIME)) {
                $errors[] = 'Format file harus JPG, JPEG, atau PNG.';
            } else {
                // Buat nama file UNIK: gabungan ID user + timestamp saat ini
                // Contoh hasil: 5_1718881234.jpg
                $nama_file_baru = $user_id . '_' . time() . '.' . $ext;
                $tujuan = UPLOAD_DIR . $nama_file_baru;

                if (move_uploaded_file($file['tmp_name'], $tujuan)) {
                    $avatar_baru = $nama_file_baru;
                } else {
                    $errors[] = 'Gagal menyimpan file ke server. Periksa izin folder uploads/.';
                }
            }
        }
    }

    // ============================================================
    // SIMPAN PERUBAHAN KE DATABASE (jika semua validasi lolos)
    // ============================================================
    if (empty($errors)) {

        // Bangun query UPDATE secara dinamis — kolom yang diupdate
        // menyesuaikan field mana saja yang benar-benar berubah
        $set_parts = ['nama = :nama', 'no_hp = :hp'];
        $params = [':nama' => $nama_baru, ':hp' => $hp_baru, ':id' => $user_id];

        if ($update_password) {
            $set_parts[] = 'password = :pw';
            $params[':pw'] = password_hash($pw_baru, PASSWORD_DEFAULT);
        }

        if ($avatar_baru !== null) {
            $set_parts[] = 'avatar = :avatar';
            $params[':avatar'] = $avatar_baru;
        }

        $sql = "UPDATE users SET " . implode(', ', $set_parts) . " WHERE id = :id";
        $upd = $pdo->prepare($sql);
        $upd->execute($params);

        // ============================================================
        // HAPUS FOTO LAMA DARI SERVER (BARU)
        // Hanya dihapus jika: (1) ada foto baru yang berhasil diupload, DAN
        // (2) avatar LAMA memang berupa file gambar (bukan emoji bawaan)
        // $user['avatar'] di sini masih berisi nilai LAMA (belum di-refresh)
        // ============================================================
        if ($avatar_baru !== null && isAvatarFile($user['avatar'])) {
            $old_file_path = UPLOAD_DIR . $user['avatar'];
            if (file_exists($old_file_path)) {
                unlink($old_file_path);
            }
        }

        // Perbarui session agar navbar di halaman lain ikut ter-update
        $_SESSION['user_nama'] = $nama_baru;
        if ($avatar_baru !== null) {
            $_SESSION['user_avatar'] = $avatar_baru;
        }

        // Ambil ulang data terbaru dari DB untuk ditampilkan di halaman ini
        $stmt->execute([':id' => $user_id]);
        $user = $stmt->fetch();

        $alert = 'Profil berhasil diperbarui';
        $alert .= $update_password ? ' beserta password' : '';
        $alert .= $avatar_baru !== null ? ' dan foto profil' : '';
        $alert .= '.';
        $alert_type = 'success';
    } else {
        $alert = implode('<br>• ', $errors);
        $alert = '• ' . $alert;
        $alert_type = 'error';
    }
}

// Ringkasan aktivitas user
$stmt_cnt = $pdo->prepare("SELECT COUNT(*) FROM pesanan WHERE user_id = :id");
$stmt_cnt->execute([':id' => $user_id]);
$total_pesan = (int) $stmt_cnt->fetchColumn();

$stmt_ul = $pdo->prepare("SELECT COUNT(*) FROM ulasan WHERE user_id = :id");
$stmt_ul->execute([':id' => $user_id]);
$total_ulasan = (int) $stmt_ul->fetchColumn();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Profil Saya — Resikin</title>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>👤</text></svg>">
  <link rel="stylesheet" href="assets/css/style.css">
  <style>
    /* Toggle visibility password baru */
    .pw-section { display:none; }
    .pw-section.show { display:flex; flex-direction:column; gap:1rem; }

    /* Avatar besar di profil — overflow:hidden ditambahkan agar <img> tetap bulat */
    .profile-avatar-big {
      width: 80px; height: 80px;
      border-radius: 50%;
      background: linear-gradient(135deg, var(--teal-400), var(--emerald-500));
      display: flex; align-items: center; justify-content: center;
      font-size: 2.5rem;
      box-shadow: 0 8px 24px rgba(20,184,166,0.25);
      flex-shrink: 0;
      overflow: hidden; /* BARU: agar foto <img> tidak keluar dari lingkaran */
    }

    /* BARU: Kotak preview foto di dalam form upload */
    .avatar-preview-box {
      width: 56px; height: 56px;
      border-radius: 50%;
      overflow: hidden;
      flex-shrink: 0;
      display: flex; align-items: center; justify-content: center;
      background: linear-gradient(135deg, var(--teal-400), var(--emerald-500));
      font-size: 1.5rem;
      border: 2px solid var(--gray-100);
    }
  </style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar">
  <div class="nav-inner">
    <a href="home.php" class="nav-brand">
      <div class="nav-logo">🧹</div>
      <span class="nav-brand-name">Resikin</span>
    </a>
    <ul class="nav-links">
      <li><a href="home.php"    class="nav-link-item">🏠 Home</a></li>
      <li><a href="pesan.php"   class="nav-link-item">📋 Pesan</a></li>
      <li><a href="riwayat.php" class="nav-link-item">📂 Riwayat</a></li>
      <li><a href="profil.php"  class="nav-link-item active">👤 Profil</a></li>
    </ul>
    <div class="nav-actions">
      <!--
        BARU: nav-avatar diberi overflow:hidden inline agar <img> hasil upload
        tetap terlihat bulat mengikuti bentuk wrapper, bukan persegi.
        Isinya dirender via renderAvatarInner() — otomatis <img> atau emoji.
      -->
      <div class="nav-user-pill">
        <div class="nav-avatar" style="overflow:hidden;">
          <?= renderAvatarInner($user['avatar']) ?>
        </div>
        <span><?= htmlspecialchars(explode(' ', $user['nama'])[0]) ?></span>
      </div>
      <a href="logout.php" class="btn btn-ghost btn-sm">Keluar</a>
    </div>
    <button class="nav-hamburger"><span></span><span></span><span></span></button>
  </div>
</nav>

<!-- PAGE HEADER -->
<div style="padding-top:70px;background:linear-gradient(135deg,var(--teal-700),var(--teal-500));color:#fff;padding:5rem 2rem 2.5rem;">
  <div style="max-width:800px;margin:0 auto;display:flex;align-items:center;gap:1.5rem;flex-wrap:wrap;">
    <!-- BARU: isi avatar besar juga dirender via renderAvatarInner() -->
    <div class="profile-avatar-big">
      <?= renderAvatarInner($user['avatar']) ?>
    </div>
    <div>
      <div style="font-family:var(--font-display);font-weight:800;font-size:1.6rem;letter-spacing:-0.5px;">
        <?= htmlspecialchars($user['nama']) ?>
      </div>
      <div style="opacity:0.82;font-size:0.88rem;margin-top:2px;">📧 <?= htmlspecialchars($user['email']) ?></div>
      <span style="display:inline-flex;align-items:center;gap:5px;background:rgba(255,255,255,0.18);border:1px solid rgba(255,255,255,0.25);color:#fff;padding:3px 10px;border-radius:99px;font-size:0.72rem;font-weight:700;margin-top:8px;text-transform:uppercase;letter-spacing:0.5px;">
        <?= $user['role'] === 'admin' ? '⚙️ Administrator' : '👤 Pelanggan' ?>
      </span>
    </div>
  </div>
</div>

<div style="max-width:800px;margin:0 auto;padding:2rem 1.5rem 4rem;">

  <!-- Ringkasan aktivitas -->
  <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:1rem;margin-bottom:2rem;">
    <div class="stat-card">
      <div class="stat-icon teal">📋</div>
      <div><div class="stat-value"><?= $total_pesan ?></div><div class="stat-label">Total Pesanan</div></div>
    </div>
    <div class="stat-card">
      <div class="stat-icon amber">⭐</div>
      <div><div class="stat-value"><?= $total_ulasan ?></div><div class="stat-label">Ulasan Diberikan</div></div>
    </div>
    <div class="stat-card">
      <div class="stat-icon green">📅</div>
      <div>
        <div class="stat-value" style="font-size:0.95rem;"><?= tglIndo($user['created_at']) ?></div>
        <div class="stat-label">Bergabung Sejak</div>
      </div>
    </div>
  </div>

  <!-- ALERT -->
  <?php if ($alert): ?>
    <div class="alert alert-<?= $alert_type ?>" id="profil-alert">
      <span class="alert-icon"><?= $alert_type==='success'?'✅':'❌' ?></span>
      <div class="alert-content">
        <strong><?= $alert_type==='success'?'Berhasil!':'Ada Kesalahan' ?></strong>
        <?= $alert ?>
      </div>
      <button class="alert-close" onclick="tutupAlert('profil-alert')">✕</button>
    </div>
  <?php endif; ?>

  <!-- FORM EDIT PROFIL -->
  <div class="card">
    <div class="card-header">
      <div class="card-header-icon">✏️</div>
      <div>
        <div class="card-title">Edit Profil</div>
        <div class="card-subtitle">Perbarui informasi akun Anda</div>
      </div>
    </div>
    <div class="card-body">

      <!--
        BARU: enctype="multipart/form-data" WAJIB ditambahkan agar PHP
        bisa membaca file yang diupload lewat $_FILES. Tanpa ini, file
        TIDAK akan terkirim sama sekali ke server.
      -->
      <form method="POST" action="profil.php" id="form-profil" enctype="multipart/form-data">
        <input type="hidden" name="aksi_update_profil" value="1">

        <div class="form-grid-2">

          <!-- Nama -->
          <div class="form-group form-full">
            <label class="form-label" for="nama">Nama Lengkap <span class="required">*</span></label>
            <div class="input-wrap">
              <span class="input-icon">👤</span>
              <input type="text" id="nama" name="nama" class="form-control"
                     value="<?= htmlspecialchars($user['nama']) ?>"
                     placeholder="Nama lengkap Anda" required>
            </div>
          </div>

          <!-- Email (readonly — tidak bisa diubah) -->
          <div class="form-group">
            <label class="form-label" for="email">Email</label>
            <div class="input-wrap">
              <span class="input-icon">📧</span>
              <input type="email" id="email" class="form-control"
                     value="<?= htmlspecialchars($user['email']) ?>"
                     readonly style="background:var(--gray-100);cursor:not-allowed;">
            </div>
            <span class="form-hint">Email tidak dapat diubah</span>
          </div>

          <!-- Nomor HP -->
          <div class="form-group">
            <label class="form-label" for="no_hp">Nomor HP / WA</label>
            <div class="input-wrap">
              <span class="input-icon">📱</span>
              <input type="tel" id="no_hp" name="no_hp" class="form-control"
                     value="<?= htmlspecialchars($user['no_hp'] ?? '') ?>"
                     placeholder="08xxxxxxxxxx">
            </div>
          </div>

          <!-- ============================================================
               BARU: Upload Foto Profil
               ============================================================ -->
          <div class="form-group form-full">
            <label class="form-label" for="foto_profil">
              Foto Profil <span style="color:var(--text-muted);font-weight:400;">(opsional, JPG/PNG maks 2MB)</span>
            </label>
            <div style="display:flex;align-items:center;gap:1rem;flex-wrap:wrap;">

              <!-- Preview avatar saat ini — akan berubah live saat user pilih file baru -->
              <div class="avatar-preview-box" id="avatar-preview-box">
                <?= renderAvatarInner($user['avatar']) ?>
              </div>

              <div style="flex:1;min-width:220px;">
                <input type="file" id="foto_profil" name="foto_profil" class="form-control"
                       accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                       style="padding:0.55rem 1rem;">
                <span class="form-hint">Format yang didukung: JPG, JPEG, PNG. Ukuran maksimal 2MB.</span>
              </div>
            </div>
          </div>

          <!-- Toggle ubah password -->
          <div class="form-full">
            <div style="background:var(--gray-50);border:1.5px solid var(--gray-200);border-radius:var(--r-md);padding:1rem 1.2rem;">
              <label style="display:flex;align-items:center;gap:10px;cursor:pointer;font-family:var(--font-display);font-weight:600;font-size:0.88rem;color:var(--gray-700);">
                <input type="checkbox" id="toggle-pw" onchange="togglePasswordSection()"
                       style="width:16px;height:16px;accent-color:var(--teal-500);">
                🔒 Ubah Password
              </label>
              <p style="font-size:0.78rem;color:var(--text-muted);margin-top:4px;margin-left:26px;">
                Biarkan kosong jika tidak ingin mengubah password
              </p>
            </div>
          </div>

          <!-- Bagian password baru (muncul jika checkbox dicentang) -->
          <div id="pw-section" class="pw-section form-full">
            <div class="form-group">
              <label class="form-label" for="password_baru">Password Baru</label>
              <div class="input-wrap">
                <span class="input-icon">🔒</span>
                <input type="password" id="password_baru" name="password_baru" class="form-control"
                       placeholder="Minimal 6 karakter">
              </div>
            </div>
            <div class="form-group">
              <label class="form-label" for="password_konfirm">Konfirmasi Password Baru</label>
              <div class="input-wrap">
                <span class="input-icon">🔒</span>
                <input type="password" id="password_konfirm" name="password_konfirm" class="form-control"
                       placeholder="Ulangi password baru">
              </div>
            </div>
          </div>

          <!-- Submit -->
          <div class="form-full" style="margin-top:0.5rem;">
            <button type="submit" class="btn btn-primary" style="padding:0.75rem 2rem;font-size:0.95rem;">
              💾 Simpan Perubahan
            </button>
          </div>

        </div><!-- end form-grid-2 -->
      </form>

    </div>
  </div><!-- end card -->

  <!-- Zona Berbahaya: Logout -->
  <div style="margin-top:2rem;padding:1.2rem 1.5rem;background:#fff;border:1.5px solid var(--gray-200);border-radius:var(--r-lg);">
    <div style="font-family:var(--font-display);font-weight:700;font-size:0.9rem;color:var(--gray-800);margin-bottom:0.4rem;">
      🚪 Keluar dari Akun
    </div>
    <p style="font-size:0.82rem;color:var(--text-muted);margin-bottom:0.8rem;">
      Anda akan keluar dari sesi ini dan diarahkan ke halaman login.
    </p>
    <a href="logout.php" class="btn btn-ghost btn-sm" style="color:var(--rose-500);border-color:var(--rose-200);">
      Logout Sekarang
    </a>
  </div>

</div><!-- end main wrap -->

<script src="assets/js/script.js"></script>
<script>
// Toggle tampilan bagian ganti password
function togglePasswordSection() {
    const cb   = document.getElementById('toggle-pw');
    const sect = document.getElementById('pw-section');
    sect.classList.toggle('show', cb.checked);
    // Kosongkan field password saat disembunyikan
    if (!cb.checked) {
        document.getElementById('password_baru').value    = '';
        document.getElementById('password_konfirm').value = '';
    }
}

// ============================================================
// BARU: Preview foto profil + validasi client-side sebelum upload
// Catatan: ini HANYA untuk kenyamanan pengguna (UX).
// Validasi yang SESUNGGUHNYA tetap dilakukan di server (PHP)
// karena validasi JavaScript bisa saja dilewati/dimatikan.
// ============================================================
document.getElementById('foto_profil').addEventListener('change', function (e) {
    const file = e.target.files[0];
    if (!file) return;

    // Validasi ukuran maksimal 2MB
    const maxSize = 2 * 1024 * 1024;
    if (file.size > maxSize) {
        alert('❌ Ukuran file maksimal 2MB!');
        this.value = '';
        return;
    }

    // Validasi tipe file (hanya JPG/JPEG/PNG)
    const allowedTypes = ['image/jpeg', 'image/png'];
    if (!allowedTypes.includes(file.type)) {
        alert('❌ Format file harus JPG, JPEG, atau PNG!');
        this.value = '';
        return;
    }

    // Tampilkan preview foto yang baru dipilih, menggantikan avatar lama
    const reader = new FileReader();
    reader.onload = function (ev) {
        const box = document.getElementById('avatar-preview-box');
        box.innerHTML = `<img src="${ev.target.result}" alt="Preview" style="width:100%;height:100%;object-fit:cover;">`;
    };
    reader.readAsDataURL(file);
});

// Validasi form sebelum submit
document.getElementById('form-profil').addEventListener('submit', function(e) {
    const nama = document.getElementById('nama').value.trim();
    if (!nama || nama.length < 3) {
        e.preventDefault();
        alert('❌ Nama minimal 3 karakter!');
        return;
    }

    const cbPw = document.getElementById('toggle-pw');
    if (cbPw.checked) {
        const pw1 = document.getElementById('password_baru').value;
        const pw2 = document.getElementById('password_konfirm').value;
        if (pw1.length < 6) {
            e.preventDefault();
            alert('❌ Password baru minimal 6 karakter!');
            return;
        }
        if (pw1 !== pw2) {
            e.preventDefault();
            alert('❌ Konfirmasi password tidak cocok!');
            return;
        }
    }
});
</script>
</body>
</html>
