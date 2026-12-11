<?php
/**
 * FILE: admin.php — Dashboard Admin Resikin v4.1 (Bug Fix Paginasi Tab)
 * Fitur: Pencarian, Paginasi Multi-Tab (Pesanan, Users, Ulasan)
 */
require_once 'koneksi.php';
requireAdmin();

$user_nama   = $_SESSION['user_nama']   ?? 'Admin';
$user_avatar = $_SESSION['user_avatar'] ?? '⚙️';
$alert = $alert_type = '';

// ============================================================
// AKSI HAPUS (DELETE)
// ============================================================
if (($_GET['aksi'] ?? '') === 'hapus') {
    $id = intval($_GET['id'] ?? 0);
    if ($id > 0) {
        $pdo->prepare("DELETE FROM ulasan WHERE pesanan_id = :id")->execute([':id' => $id]);
        $stmt = $pdo->prepare("DELETE FROM pesanan WHERE id = :id");
        if ($stmt->execute([':id' => $id])) {
            $alert = "Pesanan <strong>#$id</strong> berhasil dihapus.";
            $alert_type = 'success';
        }
    }
}

// ============================================================
// AKSI UPDATE STATUS (UPDATE)
// ============================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_update'])) {
    $id_up  = intval($_POST['id_update'] ?? 0);
    $status = $_POST['status_baru'] ?? '';
    $valid  = ['Menunggu', 'Diproses', 'Selesai', 'Dibatalkan'];

    if ($id_up > 0 && in_array($status, $valid)) {
        $stmt = $pdo->prepare("UPDATE pesanan SET status_pesanan = :s WHERE id = :id");
        if ($stmt->execute([':s' => $status, ':id' => $id_up])) {
            $alert = "Status pesanan <strong>#$id_up</strong> diubah menjadi <strong>$status</strong>.";
            $alert_type = 'success';
        }
    }
}

// ============================================================
// STATISTIK GLOBAL
// ============================================================
$stat_total      = (int) $pdo->query("SELECT COUNT(*) FROM pesanan")->fetchColumn();
$stat_tunggu     = (int) $pdo->query("SELECT COUNT(*) FROM pesanan WHERE status_pesanan = 'Menunggu'")->fetchColumn();
$stat_selesai    = (int) $pdo->query("SELECT COUNT(*) FROM pesanan WHERE status_pesanan = 'Selesai'")->fetchColumn();
$stat_pendapatan = (float) $pdo->query("SELECT COALESCE(SUM(total_harga),0) FROM pesanan WHERE status_pesanan = 'Selesai'")->fetchColumn();
$stat_users      = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'pelanggan'")->fetchColumn();

// ============================================================
// KONFIGURASI PAGINASI (MULTI-TAB)
// ============================================================
define('PER_PAGE', 5);
$tab          = $_GET['tab'] ?? 'pesanan';
$keyword      = htmlspecialchars(trim($_GET['keyword'] ?? ''));

// Parameter halaman terpisah agar tidak bentrok saat pindah tab
$page_pesanan = max(1, intval($_GET['p_pes'] ?? 1));
$page_users   = max(1, intval($_GET['p_usr'] ?? 1));
$page_ulasan  = max(1, intval($_GET['p_uls'] ?? 1));

// ------------------------------------------------------------
// 1. DATA PESANAN (Filter & Limit)
// ------------------------------------------------------------
if ($keyword !== '') {
    $count_stmt = $pdo->prepare("SELECT COUNT(*) FROM pesanan WHERE nama_pelanggan LIKE :kw OR jenis_layanan LIKE :kw2");
    $count_stmt->execute([':kw' => "%$keyword%", ':kw2' => "%$keyword%"]);
} else {
    $count_stmt = $pdo->query("SELECT COUNT(*) FROM pesanan");
}
$total_filtered = (int) $count_stmt->fetchColumn();
$total_pages_pesanan = max(1, ceil($total_filtered / PER_PAGE));
$offset_pesanan = ($page_pesanan - 1) * PER_PAGE;

if ($keyword !== '') {
    $sql_pesanan = "SELECT * FROM pesanan WHERE nama_pelanggan LIKE :kw OR jenis_layanan LIKE :kw2 ORDER BY created_at DESC LIMIT :lim OFFSET :off";
    $stmt_pesanan = $pdo->prepare($sql_pesanan);
    $stmt_pesanan->bindValue(':kw',  "%$keyword%", PDO::PARAM_STR);
    $stmt_pesanan->bindValue(':kw2', "%$keyword%", PDO::PARAM_STR);
} else {
    $stmt_pesanan = $pdo->prepare("SELECT * FROM pesanan ORDER BY created_at DESC LIMIT :lim OFFSET :off");
}
$stmt_pesanan->bindValue(':lim', PER_PAGE, PDO::PARAM_INT);
$stmt_pesanan->bindValue(':off', $offset_pesanan,  PDO::PARAM_INT);
$stmt_pesanan->execute();
$pesanan = $stmt_pesanan->fetchAll();

// ------------------------------------------------------------
// 2. DATA PENGGUNA (Limit)
// ------------------------------------------------------------
$count_users = (int) $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$total_pages_users = max(1, ceil($count_users / PER_PAGE));
$offset_users = ($page_users - 1) * PER_PAGE;

$stmt_users = $pdo->prepare("SELECT * FROM users ORDER BY created_at DESC LIMIT :lim OFFSET :off");
$stmt_users->bindValue(':lim', PER_PAGE, PDO::PARAM_INT);
$stmt_users->bindValue(':off', $offset_users, PDO::PARAM_INT);
$stmt_users->execute();
$users = $stmt_users->fetchAll();

// ------------------------------------------------------------
// 3. DATA ULASAN (Limit)
// ------------------------------------------------------------
$count_ulasan = (int) $pdo->query("SELECT COUNT(*) FROM ulasan")->fetchColumn();
$total_pages_ulasan = max(1, ceil($count_ulasan / PER_PAGE));
$offset_ulasan = ($page_ulasan - 1) * PER_PAGE;

$stmt_ulasan = $pdo->prepare("
    SELECT u.*, us.nama AS nama_user, us.avatar, p.jenis_layanan, p.tanggal_pesan
    FROM ulasan u JOIN users us ON us.id = u.user_id JOIN pesanan p ON p.id = u.pesanan_id
    ORDER BY u.created_at DESC LIMIT :lim OFFSET :off
");
$stmt_ulasan->bindValue(':lim', PER_PAGE, PDO::PARAM_INT);
$stmt_ulasan->bindValue(':off', $offset_ulasan, PDO::PARAM_INT);
$stmt_ulasan->execute();
$ulasan_list = $stmt_ulasan->fetchAll();

$avg_rating = $count_ulasan > 0 ? round((float)$pdo->query("SELECT AVG(rating) FROM ulasan")->fetchColumn(), 1) : 0;


// ============================================================
// FUNGSI HELPER: URL & RENDER HTML PAGINATION
// ============================================================
function buildUrl(array $params): string {
    // Digunakan array_filter dengan callback agar nilai string '0' tidak ikut terhapus
    $base = array_filter([
        'tab'     => $_GET['tab']     ?? 'pesanan',
        'keyword' => $_GET['keyword'] ?? '',
        'p_pes'   => $_GET['p_pes']   ?? 1,
        'p_usr'   => $_GET['p_usr']   ?? 1,
        'p_uls'   => $_GET['p_uls']   ?? 1,
    ], fn($v) => $v !== '' && $v !== null);
    
    return 'admin.php?' . http_build_query(array_merge($base, $params));
}

// BUG FIX: Menambahkan parameter $target_tab untuk memaksa URL tertuju ke tab yang benar
function renderPagination($current_page, $total_pages, $total_items, $offset, $param_name, $target_tab, $note = '') {
    if ($total_items <= 0) return '';
    $start = $offset + 1;
    $end = min($offset + PER_PAGE, $total_items);
    
    $html = '<div class="pagination-wrap">';
    $html .= '<span>Menampilkan <strong>' . $start . ' – ' . $end . '</strong> dari <strong>' . $total_items . '</strong> data ' . $note . '</span>';
    $html .= '<div class="pagination-links">';
    
    // Prev
    $html .= '<a href="' . buildUrl(['tab' => $target_tab, $param_name => $current_page - 1]) . '" class="page-btn ' . ($current_page <= 1 ? 'disabled' : '') . '">‹</a>';
    
    $start_pg = max(1, $current_page - 2);
    $end_pg   = min($total_pages, $start_pg + 4);
    $start_pg = max(1, $end_pg - 4);
    
    if ($start_pg > 1) {
        $html .= '<a href="' . buildUrl(['tab' => $target_tab, $param_name => 1]) . '" class="page-btn">1</a>';
        if ($start_pg > 2) $html .= '<span style="padding:0 4px;color:var(--gray-400);">…</span>';
    }
    for ($pg = $start_pg; $pg <= $end_pg; $pg++) {
        $active = ($pg === $current_page) ? 'active' : '';
        $html .= '<a href="' . buildUrl(['tab' => $target_tab, $param_name => $pg]) . '" class="page-btn ' . $active . '">' . $pg . '</a>';
    }
    if ($end_pg < $total_pages) {
        if ($end_pg < $total_pages - 1) $html .= '<span style="padding:0 4px;color:var(--gray-400);">…</span>';
        $html .= '<a href="' . buildUrl(['tab' => $target_tab, $param_name => $total_pages]) . '" class="page-btn">' . $total_pages . '</a>';
    }
    
    // Next
    $html .= '<a href="' . buildUrl(['tab' => $target_tab, $param_name => $current_page + 1]) . '" class="page-btn ' . ($current_page >= $total_pages ? 'disabled' : '') . '">›</a>';
    $html .= '</div></div>';
    
    return $html;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Panel — Resikin</title>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>⚙️</text></svg>">
  <link rel="stylesheet" href="style.css">
  <style>
    /* Tab navigation */
    .admin-tabs { display:flex; gap:4px; margin-bottom:1.5rem; background:var(--white); padding:4px; border-radius:var(--r-lg); border:1px solid var(--gray-100); width:fit-content; }
    .admin-tab-btn { font-family:var(--font-display); font-weight:600; font-size:0.85rem; color:var(--gray-500); background:none; border:none; cursor:pointer; padding:0.5rem 1.2rem; border-radius:var(--r-md); transition:all var(--transition); display:flex; align-items:center; gap:6px; }
    .admin-tab-btn.active { background:linear-gradient(135deg,var(--teal-500),var(--teal-600)); color:#fff; box-shadow:0 2px 8px rgba(20,184,166,0.25); }
    .admin-tab-btn:hover:not(.active) { background:var(--gray-100); color:var(--gray-700); }
    .tab-content { display:none; }
    .tab-content.active { display:block; animation:pageFadeIn 0.3s ease; }
    /* Search bar */
    .search-bar-wrap { display: flex; align-items: center; gap: 10px; padding: 1rem 1.5rem; border-bottom: 1px solid var(--gray-100); flex-wrap: wrap; }
    .search-input-group { display: flex; align-items: center; background: var(--gray-50); border: 1.5px solid var(--gray-200); border-radius: var(--r-md); overflow: hidden; transition: border-color var(--transition); flex: 1; min-width: 200px; }
    .search-input-group:focus-within { border-color: var(--teal-400); background: #fff; }
    .search-input-icon { padding: 0 0.75rem; font-size: 0.95rem; color: var(--gray-400); flex-shrink: 0; }
    .search-input { flex: 1; border: none; background: transparent; outline: none; font-family: var(--font-body); font-size: 0.88rem; color: var(--gray-800); padding: 0.6rem 0.5rem 0.6rem 0; }
    .search-badge { display: inline-flex; align-items: center; gap: 5px; background: var(--teal-50); border: 1px solid var(--teal-200); color: var(--teal-700); font-size: 0.78rem; font-weight: 600; padding: 3px 10px; border-radius: 99px; }
    .search-reset { color: var(--rose-500); font-size: 0.82rem; font-weight: 600; background: none; border: none; cursor: pointer; padding: 4px 8px; border-radius: var(--r-sm); transition: background var(--transition); }
    .search-reset:hover { background: #fff1f2; }
    /* Pagination */
    .pagination-wrap { display: flex; align-items: center; justify-content: space-between; padding: 0.85rem 1.5rem; border-top: 1px solid var(--gray-100); flex-wrap: wrap; gap: 0.5rem; font-size: 0.8rem; color: var(--text-muted); }
    .pagination-links { display: flex; align-items: center; gap: 4px; }
    .page-btn { min-width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; border-radius: var(--r-sm); font-family: var(--font-display); font-weight: 600; font-size: 0.82rem; color: var(--gray-600); background: var(--white); border: 1.5px solid var(--gray-200); text-decoration: none; transition: all var(--transition); }
    .page-btn:hover { border-color: var(--teal-400); color: var(--teal-700); background: var(--teal-50); }
    .page-btn.active { background: linear-gradient(135deg, var(--teal-500), var(--teal-600)); border-color: transparent; color: #fff; box-shadow: 0 2px 8px rgba(20,184,166,0.3); }
    .page-btn.disabled { opacity: 0.4; pointer-events: none; }
  </style>
</head>
<body>

<nav class="navbar">
  <div class="nav-inner">
    <a href="home.php" class="nav-brand"><div class="nav-logo">🧹</div><span class="nav-brand-name">Resikin</span></a>
    <ul class="nav-links">
      <li><a href="home.php"  class="nav-link-item">🏠 Home</a></li>
      <li><a href="admin.php" class="nav-link-item active">⚙️ Admin</a></li>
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

<div class="admin-layout">
  <aside class="admin-sidebar" id="admin-sidebar">
    <div class="sidebar-section-label">Menu Utama</div>
    <button id="sidebar-link-pesanan" class="sidebar-link <?= $tab==='pesanan'?'active':'' ?>" onclick="switchTab('pesanan')">
      <span class="sidebar-link-icon">📋</span> Data Pesanan
    </button>
    <button id="sidebar-link-users" class="sidebar-link <?= $tab==='users'?'active':'' ?>" onclick="switchTab('users')">
      <span class="sidebar-link-icon">👥</span> Data Pengguna
    </button>
    <button id="sidebar-link-ulasan" class="sidebar-link <?= $tab==='ulasan'?'active':'' ?>" onclick="switchTab('ulasan')">
      <span class="sidebar-link-icon">⭐</span> Ulasan
    </button>

    <div class="sidebar-section-label">Akun</div>
    <a href="home.php"  class="sidebar-link"><span class="sidebar-link-icon">🏠</span> Ke Halaman Utama</a>
    <a href="logout.php" class="sidebar-link"><span class="sidebar-link-icon">🚪</span> Logout</a>
  </aside>

  <main class="admin-main">
    <div style="margin-bottom:1.8rem;">
      <h1 style="font-family:var(--font-display);font-weight:800;font-size:1.6rem;color:var(--gray-900);letter-spacing:-0.5px;">⚙️ Dashboard Admin</h1>
      <p style="color:var(--text-muted);font-size:0.88rem;margin-top:2px;">Selamat datang, <strong><?= htmlspecialchars($user_nama) ?></strong> · <?= date('l, d F Y') ?></p>
    </div>

    <?php if ($alert): ?>
      <div class="alert alert-<?= $alert_type ?>" id="admin-alert">
        <span class="alert-icon"><?= $alert_type==='success'?'✅':'❌' ?></span>
        <div class="alert-content"><strong><?= $alert_type==='success'?'Berhasil!':'Gagal!' ?></strong> <?= $alert ?></div>
        <button class="alert-close" onclick="tutupAlert('admin-alert')">✕</button>
      </div>
    <?php endif; ?>

    <div class="stats-grid">
      <div class="stat-card"><div class="stat-icon teal">📋</div><div><div class="stat-value"><?= $stat_total ?></div><div class="stat-label">Total Pesanan</div></div></div>
      <div class="stat-card"><div class="stat-icon amber">🕐</div><div><div class="stat-value"><?= $stat_tunggu ?></div><div class="stat-label">Menunggu Proses</div></div></div>
      <div class="stat-card"><div class="stat-icon green">✅</div><div><div class="stat-value"><?= $stat_selesai ?></div><div class="stat-label">Pesanan Selesai</div></div></div>
      <div class="stat-card"><div class="stat-icon teal">👥</div><div><div class="stat-value"><?= $stat_users ?></div><div class="stat-label">Pelanggan Terdaftar</div></div></div>
    </div>

    <div class="admin-tabs">
      <button class="admin-tab-btn <?= $tab==='pesanan'?'active':'' ?>" id="tab-btn-pesanan" onclick="switchTab('pesanan')">
        📋 Data Pesanan <?php if($stat_total>0): ?><span style="background:var(--teal-100);color:var(--teal-700);padding:1px 7px;border-radius:99px;font-size:0.72rem;"><?= $stat_total ?></span><?php endif; ?>
      </button>
      <button class="admin-tab-btn <?= $tab==='users'?'active':'' ?>" id="tab-btn-users" onclick="switchTab('users')">👥 Pengguna</button>
      <button class="admin-tab-btn <?= $tab==='ulasan'?'active':'' ?>" id="tab-btn-ulasan" onclick="switchTab('ulasan')">⭐ Ulasan</button>
    </div>

    <div class="tab-content <?= $tab==='pesanan'?'active':'' ?>" id="tab-pesanan">
      <div class="admin-table-wrap">
        <div class="admin-table-header">
          <div>
            <div class="admin-table-title">📋 Daftar Pesanan</div>
            <div class="admin-table-sub"><?= $keyword ? "<strong>$total_filtered</strong> pesanan ditemukan" : "$stat_total pesanan terdaftar" ?></div>
          </div>
          <a href="pesan.php" class="btn btn-primary btn-sm">➕ Tambah Pesanan</a>
        </div>

        <div class="search-bar-wrap">
          <form method="GET" action="admin.php" style="display:flex;align-items:center;gap:8px;flex:1;flex-wrap:wrap;">
            <input type="hidden" name="tab" value="pesanan">
            <div class="search-input-group">
              <span class="search-input-icon">🔍</span>
              <input type="text" name="keyword" class="search-input" placeholder="Cari nama pelanggan atau jenis layanan…" value="<?= htmlspecialchars($keyword) ?>" autocomplete="off">
            </div>
            <button type="submit" class="btn btn-primary btn-sm">Cari</button>
            <?php if ($keyword): ?>
              <a href="admin.php?tab=pesanan" class="search-reset">✕ Reset</a>
              <span class="search-badge">🔎 "<?= htmlspecialchars($keyword) ?>"</span>
            <?php endif; ?>
          </form>
        </div>

        <div style="overflow-x:auto;">
          <table>
            <thead>
              <tr><th>#</th><th>ID</th><th>Pelanggan</th><th class="hide-mobile">No. HP</th><th class="hide-mobile">Alamat</th><th>Paket Layanan</th><th class="hide-mobile">Tanggal</th><th>Total</th><th>Status</th><th>Aksi</th></tr>
            </thead>
            <tbody>
              <?php if (empty($pesanan)): ?>
                <tr><td colspan="10"><div class="empty-state"><div class="empty-state-icon"><?= $keyword ? '🔍' : '📭' ?></div><div class="empty-state-text"><?= $keyword ? "Tidak ada pesanan cocok" : 'Belum ada pesanan' ?></div></div></td></tr>
              <?php else: $n = $offset_pesanan + 1; foreach ($pesanan as $row): ?>
                <tr id="row-<?= $row['id'] ?>">
                  <td style="color:var(--text-light);font-weight:700;font-size:0.75rem;"><?= $n++ ?></td>
                  <td><span class="td-id">#<?= $row['id'] ?></span></td>
                  <td><div class="td-name-strong"><?= htmlspecialchars($row['nama_pelanggan']) ?></div></td>
                  <td class="td-muted hide-mobile"><?= htmlspecialchars($row['no_hp']) ?></td>
                  <td class="hide-mobile"><div style="max-width:150px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;font-size:0.78rem;color:var(--text-muted);" title="<?= htmlspecialchars($row['alamat']) ?>"><?= htmlspecialchars($row['alamat']) ?></div></td>
                  <td style="font-size:0.8rem;color:var(--teal-700);font-weight:500;max-width:140px;"><?= htmlspecialchars($row['jenis_layanan']) ?></td>
                  <td class="hide-mobile" style="font-size:0.8rem;color:var(--text-muted);white-space:nowrap;"><?= tglIndo($row['tanggal_pesan']) ?></td>
                  <td class="td-price"><?= rupiah($row['total_harga']) ?></td>
                  <td><span class="badge <?= badgeClass($row['status_pesanan']) ?>"><?= statusEmoji($row['status_pesanan']) ?> <?= $row['status_pesanan'] ?></span></td>
                  <td>
                    <div class="action-group">
                      <form method="POST" action="admin.php?tab=pesanan&keyword=<?= urlencode($keyword) ?>&p_pes=<?= $page_pesanan ?>" style="display:flex;gap:4px;align-items:center;">
                        <input type="hidden" name="aksi_update" value="1"><input type="hidden" name="id_update" value="<?= $row['id'] ?>">
                        <select name="status_baru" class="status-select">
                          <?php foreach (['Menunggu','Diproses','Selesai','Dibatalkan'] as $s): ?>
                            <option value="<?= $s ?>" <?= $row['status_pesanan']===$s?'selected':'' ?>><?= statusEmoji($s) ?> <?= $s ?></option>
                          <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-save" title="Simpan status">💾</button>
                      </form>
                      <button class="btn btn-danger" onclick="konfirmasiHapus(<?= $row['id'] ?>,'<?= addslashes(htmlspecialchars($row['nama_pelanggan'])) ?>')">🗑️</button>
                    </div>
                  </td>
                </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
        <?= renderPagination($page_pesanan, $total_pages_pesanan, $total_filtered, $offset_pesanan, 'p_pes', 'pesanan', $keyword ? '(hasil cari)' : '') ?>
      </div>
    </div>

    <div class="tab-content <?= $tab==='users'?'active':'' ?>" id="tab-users">
      <div class="admin-table-wrap">
        <div class="admin-table-header">
          <div><div class="admin-table-title">👥 Data Pengguna</div><div class="admin-table-sub">Total <?= $count_users ?> pengguna terdaftar di sistem</div></div>
        </div>
        <div style="overflow-x:auto;">
          <table>
            <thead>
              <tr><th>#</th><th>ID</th><th>Avatar</th><th>Nama</th><th>Email</th><th class="hide-mobile">No. HP</th><th>Role</th><th class="hide-mobile">Daftar</th></tr>
            </thead>
            <tbody>
              <?php if (empty($users)): ?>
                <tr><td colspan="8"><div class="empty-state"><div class="empty-state-icon">👥</div><div class="empty-state-text">Belum ada pengguna</div></div></td></tr>
              <?php else: $n = $offset_users + 1; foreach ($users as $u): ?>
                <tr>
                  <td style="color:var(--text-light);font-weight:700;font-size:0.75rem;"><?= $n++ ?></td>
                  <td><span class="td-id">#<?= $u['id'] ?></span></td>
                  <td style="text-align:center;">
                    <div style="width:36px;height:36px;border-radius:50%;overflow:hidden;margin:auto;display:flex;align-items:center;justify-content:center;background:var(--teal-100);font-size:1.2rem;">
                      <?= renderAvatarInner($u['avatar']) ?>
                    </div>
                  </td>
                  <td><div class="td-name-strong"><?= htmlspecialchars($u['nama']) ?></div></td>
                  <td style="font-size:0.82rem;color:var(--text-muted);"><?= htmlspecialchars($u['email']) ?></td>
                  <td class="td-muted hide-mobile"><?= htmlspecialchars($u['no_hp'] ?? '—') ?></td>
                  <td><?= $u['role']==='admin' ? '<span class="badge badge-info">⚙️ Admin</span>' : '<span class="badge badge-success">👤 Pelanggan</span>' ?></td>
                  <td class="hide-mobile" style="font-size:0.8rem;color:var(--text-muted);"><?= tglIndo($u['created_at']) ?></td>
                </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
        <div class="table-footer" style="border-top:none; padding-bottom:0.5rem; border-bottom: 1px dashed var(--gray-200);">
          <span>Total Keseluruhan Database: <?= $count_users ?> pengguna</span>
          <span><?= $stat_users ?> pelanggan · <?= $count_users - $stat_users ?> admin</span>
        </div>
        <?= renderPagination($page_users, $total_pages_users, $count_users, $offset_users, 'p_usr', 'users') ?>
      </div>
    </div>

    <div class="tab-content <?= $tab==='ulasan'?'active':'' ?>" id="tab-ulasan">
      <div class="admin-table-wrap">
        <div class="admin-table-header">
          <div>
            <div class="admin-table-title">⭐ Data Ulasan Pelanggan</div>
            <div class="admin-table-sub"><?= $count_ulasan ?> ulasan · Rata-rata rating: <strong style="color:var(--amber-500);"><?= $avg_rating ?> ★</strong></div>
          </div>
        </div>
        <div style="overflow-x:auto;">
          <table>
            <thead>
              <tr><th>#</th><th>Pelanggan</th><th>Layanan</th><th>Rating</th><th>Komentar</th><th class="hide-mobile">Tanggal</th></tr>
            </thead>
            <tbody>
              <?php if (empty($ulasan_list)): ?>
                <tr><td colspan="6"><div class="empty-state"><div class="empty-state-icon">⭐</div><div class="empty-state-text">Belum ada ulasan</div></div></td></tr>
              <?php else: $n = $offset_ulasan + 1; foreach ($ulasan_list as $ul): ?>
                <tr>
                  <td style="color:var(--text-light);font-weight:700;font-size:0.75rem;"><?= $n++ ?></td>
                  <td>
                    <div style="display:flex;align-items:center;gap:7px;">
                      <div style="width:32px;height:32px;border-radius:50%;overflow:hidden;display:flex;align-items:center;justify-content:center;background:var(--teal-100);font-size:1rem;flex-shrink:0;">
                        <?= renderAvatarInner($ul['avatar']) ?>
                      </div>
                      <span class="td-name-strong"><?= htmlspecialchars($ul['nama_user']) ?></span>
                    </div>
                  </td>
                  <td style="font-size:0.8rem;color:var(--teal-700);font-weight:500;"><?= htmlspecialchars($ul['jenis_layanan']) ?></td>
                  <td>
                    <span style="color:var(--amber-500);font-size:0.95rem;letter-spacing:1px;"><?= str_repeat('★', $ul['rating']) ?><?= str_repeat('☆', 5 - $ul['rating']) ?></span>
                    <span style="font-size:0.75rem;color:var(--text-muted);margin-left:4px;">(<?= $ul['rating'] ?>/5)</span>
                  </td>
                  <td style="font-size:0.83rem;color:var(--gray-600);max-width:200px;"><?= $ul['komentar'] ? '"' . htmlspecialchars($ul['komentar']) . '"' : '<em style="color:var(--text-light);">—</em>' ?></td>
                  <td class="hide-mobile" style="font-size:0.8rem;color:var(--text-muted);white-space:nowrap;"><?= tglIndo($ul['created_at']) ?></td>
                </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
        <?= renderPagination($page_ulasan, $total_pages_ulasan, $count_ulasan, $offset_ulasan, 'p_uls', 'ulasan') ?>
      </div>
    </div>

  </main>
</div>

<script src="script.js"></script>
<script>
function switchTab(name) {
    document.querySelectorAll('.admin-tab-btn').forEach(b => b.classList.remove('active'));
    document.getElementById('tab-btn-' + name)?.classList.add('active');

    document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
    document.getElementById('tab-' + name)?.classList.add('active');

    document.querySelectorAll('.sidebar-link').forEach(b => b.classList.remove('active'));
    document.getElementById('sidebar-link-' + name)?.classList.add('active');

    // Menambahkan parameter tab ke URL tanpa refresh agar saat disubmit form/reload tab tetap aktif
    const url = new URL(window.location);
    url.searchParams.set('tab', name);
    window.history.pushState({}, '', url);
}
</script>
</body>
</html>