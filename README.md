# 🧹 Resikin — Aplikasi Pemesanan Jasa Home-Cleaning

**Resikin** adalah aplikasi web pemesanan layanan kebersihan rumah (*home-cleaning*) berbasis PHP Native dan MySQL. Aplikasi ini memudahkan pelanggan dalam memesan layanan kebersihan, memantau riwayat pesanan, mencetak invoice, hingga memberikan ulasan, serta dilengkapi panel administrator untuk pengelolaan operasional.

---

## ✨ Fitur Utama

### 👤 Pelanggan (User)
* **Autentikasi & Manajemen Profil:** Registrasi, login, serta pembaruan data diri dan foto profil.
* **Pemesanan Layanan:** Form pemesanan jasa kebersihan sesuai kebutuhan dan jadwal pelanggan.
* **Riwayat & Status Pesanan:** Pelacakan status pengerjaan secara *real-time* (`Menunggu`, `Diproses`, `Selesai`, `Dibatalkan`).
* **Cetak Invoice:** Halaman bukti transaksi / invoice untuk setiap pesanan.
* **Ulasan Layanan:** Memberikan rating dan ulasan setelah layanan selesai dikerjakan.

### 🛠️ Administrator (Admin)
* **Dashboard Admin:** Mengelola seluruh data pesanan masuk dan memperbarui status layanan.
* **Manajemen Pengguna & Layanan:** Memantau data pelanggan dan daftar ulasan yang masuk.

---

## 💻 Teknologi yang Digunakan

* **Backend:** PHP Native (PDO MySQL)
* **Database:** MySQL / MariaDB
* **Frontend:** HTML5, CSS3, JavaScript (Vanilla)
* **Server Lokal:** XAMPP (Apache & MySQL)

---

## 📁 Struktur Folder

```text
Resikin/
├── uploads/            # Direktori penyimpanan foto profil & unggahan
├── admin.php           # Halaman dashboard administrator
├── database.sql        # File ekspor struktur & data awal database
├── home.php            # Halaman utama pelanggan setelah login
├── index.php           # Landing page, login, dan registrasi
├── invoice.php         # Halaman cetak bukti pembayaran / invoice
├── koneksi.php         # Konfigurasi koneksi PDO database & helper global
├── logout.php          # Proses keluar sesi (destroy session)
├── pesan.php           # Halaman form pemesanan layanan
├── profil.php          # Halaman pengaturan profil & avatar pengguna
├── riwayat.php         # Halaman daftar riwayat transaksi pelanggan
├── script.js           # Logika interaktif sisi klien
├── style.css           # Stylesheet utama aplikasi
└── ulasan_simpan.php   # Endpoint pemrosesan simpan ulasan pelanggan