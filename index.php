<?php

/**
 * FILE: index.php — Halaman Login & Register
 * Resikin v2.0 — Entry point aplikasi
 */
require_once 'config/koneksi.php';

// Jika sudah login, langsung ke home
if (isLoggedIn()) {
    header('Location: home.php');
    exit;
}

$mode  = $_GET['mode'] ?? 'login';   // 'login' atau 'register'
$error = '';
$success = '';

// ============================================================
// PROSES LOGIN
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_login'])) {
    $email    = trim($_POST['email']    ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($email) || empty($password)) {
        $error = 'Email dan password wajib diisi.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // Simpan data user ke session
            $_SESSION['user_id']     = $user['id'];
            $_SESSION['user_nama']   = $user['nama'];
            $_SESSION['user_email']  = $user['email'];
            $_SESSION['user_role']   = $user['role'];
            $_SESSION['user_avatar'] = $user['avatar'];

            // Redirect sesuai role
            if ($user['role'] === 'admin') {
                header('Location: admin.php');
            } else {
                header('Location: home.php');
            }
            exit;
        } else {
            $error = 'Email atau password salah. Silakan coba lagi.';
        }
    }
    $mode = 'login';
}

// ============================================================
// PROSES REGISTER
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_register'])) {
    $nama     = htmlspecialchars(trim($_POST['nama']     ?? ''));
    $email    = trim($_POST['email']    ?? '');
    $no_hp    = htmlspecialchars(trim($_POST['no_hp']    ?? ''));
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    // Validasi
    if (empty($nama) || empty($email) || empty($password)) {
        $error = 'Nama, email, dan password wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } elseif ($password !== $confirm) {
        $error = 'Konfirmasi password tidak cocok.';
    } else {
        // Cek email sudah terdaftar
        $cek = $pdo->prepare("SELECT id FROM users WHERE email = :email");
        $cek->execute([':email' => $email]);

        if ($cek->fetch()) {
            $error = 'Email sudah terdaftar. Silakan login atau gunakan email lain.';
        } else {
            // Hash password sebelum disimpan
            $hashed = password_hash($password, PASSWORD_DEFAULT);

            // Pilih avatar secara acak
            $avatars = ['🧑', '👩', '🧔', '👨', '🧕', '👱'];
            $avatar  = $avatars[array_rand($avatars)];

            $ins = $pdo->prepare("INSERT INTO users (nama, email, password, no_hp, role, avatar)
                                  VALUES (:nama, :email, :pass, :hp, 'pelanggan', :av)");
            $ins->execute([
                ':nama'  => $nama,
                ':email' => $email,
                ':pass'  => $hashed,
                ':hp'    => $no_hp,
                ':av'    => $avatar,
            ]);

            $success = 'Akun berhasil dibuat! Silakan login dengan email Anda.';
            $mode = 'login';
        }
    }
    if (empty($success)) $mode = 'register';
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resikin — Login & Daftar</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🧹</text></svg>">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* Override body untuk halaman auth full-screen */
        body {
            background: var(--white);
        }
    </style>
</head>

<body>

    <div class="auth-page">

        <!-- =====================================================
       PANEL KIRI — Visual Branding
       ===================================================== -->
        <div class="auth-visual">
            <div class="auth-visual-content">
                <div class="auth-visual-logo">🧹</div>
                <div class="auth-visual-brand">Resikin</div>
                <p class="auth-visual-tagline">
                    Solusi kebersihan rumah profesional, terpercaya, dan mudah dijangkau.
                </p>

                <div class="auth-feature-list">
                    <div class="auth-feature-item">
                        <div class="auth-feature-dot">✅</div>
                        <span>Tenaga profesional terlatih & terpercaya</span>
                    </div>
                    <div class="auth-feature-item">
                        <div class="auth-feature-dot">📅</div>
                        <span>Jadwalkan sesuai kenyamanan Anda</span>
                    </div>
                    <div class="auth-feature-item">
                        <div class="auth-feature-dot">🛡️</div>
                        <span>Peralatan higienis & ramah lingkungan</span>
                    </div>
                    <div class="auth-feature-item">
                        <div class="auth-feature-dot">💳</div>
                        <span>Harga transparan, tanpa biaya tersembunyi</span>
                    </div>
                    <div class="auth-feature-item">
                        <div class="auth-feature-dot">⭐</div>
                        <span>Rating kepuasan pelanggan 4.9/5.0</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- =====================================================
       PANEL KANAN — Form Login / Register
       ===================================================== -->
        <div class="auth-form-panel">
            <div class="auth-form-inner">

                <?php if (!empty($error)): ?>
                    <div class="alert alert-error" id="err-alert">
                        <span class="alert-icon">❌</span>
                        <div class="alert-content">
                            <strong>Terjadi Kesalahan</strong>
                            <?= $error ?>
                        </div>
                        <button class="alert-close" onclick="tutupAlert('err-alert')">✕</button>
                    </div>
                <?php endif; ?>

                <?php if (!empty($success)): ?>
                    <div class="alert alert-success" id="suc-alert">
                        <span class="alert-icon">✅</span>
                        <div class="alert-content">
                            <strong>Berhasil!</strong>
                            <?= $success ?>
                        </div>
                        <button class="alert-close" onclick="tutupAlert('suc-alert')">✕</button>
                    </div>
                <?php endif; ?>

                <!-- ========== FORM LOGIN ========== -->
                <?php if ($mode === 'login'): ?>
                    <h1 class="auth-form-title">Selamat Datang 👋</h1>
                    <p class="auth-form-subtitle">Masuk ke akun Resikin Anda</p>

                    <form method="POST" action="index.php">
                        <input type="hidden" name="aksi_login" value="1">
                        <div style="display:flex; flex-direction:column; gap:1rem;">

                            <div class="form-group">
                                <label class="form-label" for="email">Alamat Email <span class="required">*</span></label>
                                <div class="input-wrap">
                                    <span class="input-icon">📧</span>
                                    <input type="email" id="email" name="email" class="form-control"
                                        placeholder="nama@email.com" required
                                        value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="password">Password <span class="required">*</span></label>
                                <div class="input-wrap">
                                    <span class="input-icon">🔒</span>
                                    <input type="password" id="password" name="password" class="form-control"
                                        placeholder="Masukkan password" required>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary btn-full" style="margin-top:0.5rem;">
                                🚀 Masuk Sekarang
                            </button>
                        </div>
                    </form>

                    <!-- Demo credentials info -->
                    <div style="background:var(--teal-50); border:1px solid var(--teal-200); border-radius:var(--r-md);
                    padding:0.9rem 1rem; margin-top:1.2rem; font-size:0.78rem; color:var(--teal-800);">
                        <strong>🔑 Demo Login:</strong><br>
                        Admin: <code>admin@resikin.id</code> / <code>admin123</code><br>
                        Pelanggan: Buat akun baru via Register
                    </div>

                    <div class="auth-divider">atau</div>

                    <div class="auth-switch">
                        Belum punya akun?
                        <a href="index.php?mode=register">Daftar Gratis →</a>
                    </div>

                    <!-- ========== FORM REGISTER ========== -->
                <?php else: ?>
                    <h1 class="auth-form-title">Buat Akun Baru ✨</h1>
                    <p class="auth-form-subtitle">Daftar gratis dan nikmati layanan premium Resikin</p>

                    <form method="POST" action="index.php?mode=register">
                        <input type="hidden" name="aksi_register" value="1">
                        <div style="display:flex; flex-direction:column; gap:1rem;">

                            <div class="form-group">
                                <label class="form-label" for="nama">Nama Lengkap <span class="required">*</span></label>
                                <div class="input-wrap">
                                    <span class="input-icon">👤</span>
                                    <input type="text" id="nama" name="nama" class="form-control"
                                        placeholder="Nama lengkap Anda" required
                                        value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>">
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="reg-email">Email <span class="required">*</span></label>
                                <div class="input-wrap">
                                    <span class="input-icon">📧</span>
                                    <input type="email" id="reg-email" name="email" class="form-control"
                                        placeholder="nama@email.com" required
                                        value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="no_hp">Nomor HP / WA</label>
                                <div class="input-wrap">
                                    <span class="input-icon">📱</span>
                                    <input type="tel" id="no_hp" name="no_hp" class="form-control"
                                        placeholder="08xxxxxxxxxx"
                                        value="<?= htmlspecialchars($_POST['no_hp'] ?? '') ?>">
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="reg-password">Password <span class="required">*</span></label>
                                <div class="input-wrap">
                                    <span class="input-icon">🔒</span>
                                    <input type="password" id="reg-password" name="password" class="form-control"
                                        placeholder="Minimal 6 karakter" required>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="confirm_password">Konfirmasi Password <span class="required">*</span></label>
                                <div class="input-wrap">
                                    <span class="input-icon">🔒</span>
                                    <input type="password" id="confirm_password" name="confirm_password" class="form-control"
                                        placeholder="Ulangi password" required>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-accent btn-full" style="margin-top:0.3rem;">
                                ✨ Buat Akun Sekarang
                            </button>
                        </div>
                    </form>

                    <div class="auth-switch" style="margin-top:1.2rem;">
                        Sudah punya akun?
                        <a href="index.php?mode=login">Masuk di sini →</a>
                    </div>
                <?php endif; ?>

            </div>
        </div><!-- end auth-form-panel -->
    </div><!-- end auth-page -->

    <script src="assets/js/script.js"></script>
</body>

</html>