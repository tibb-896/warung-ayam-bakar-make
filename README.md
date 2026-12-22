# Warung Ayam Bakar Mak'e Cilandak — Website Pemesanan Online

Proyek Rekayasa E-Bisnis. PHP native (PDO) + MySQL + Bootstrap 5.

## 1. Cara menjalankan (XAMPP / Laragon)

1. Salin folder `ayam-bakar-make` ke `htdocs` (XAMPP) atau `www` (Laragon).
2. Jalankan **Apache** dan **MySQL**.
3. Buka phpMyAdmin → tab **Import** → pilih `database/database_lengkap.sql` → **Go**.
   File ini membuat database `db_ayam_bakar_make` beserta struktur dan data awal.
   Aman di-import berulang (tabel lama dihapus dulu, semua data kembali ke awal).
   *(Alternatif: import `schema.sql` lalu `seed.sql` secara berurutan.)*
4. Cek `config/database.php` (user/password MySQL) dan `config/config.php`
   (`BASE_URL` harus sama dengan alamat folder di browser, mis. `http://localhost/ayam-bakar-make/`).
5. Buka `http://localhost/ayam-bakar-make/`.

Kebutuhan: PHP 8.0+ (memakai `str_starts_with`), ekstensi `pdo_mysql`, `fileinfo`, dan `mbstring`. Pastikan versi PHP yang dipakai Apache/XAMPP juga mengaktifkan ekstensi tersebut (bukan hanya PHP CLI).

Jika login admin gagal karena akun belum ada / data awal belum diimpor, buka phpMyAdmin, pilih database `db_ayam_bakar_make`, tab **SQL**, lalu jalankan isi file `database/pulihkan_admin.sql`. File ini hanya memulihkan akun admin demo dan tidak menghapus data website.

## 2. Akun bawaan

| Peran | Email | Password | Alamat login |
|---|---|---|---|
| Admin | `admin@ayambakarmake.test` | `Admin#12345` | `/admin/login.php` |
| Pelanggan demo | `pelanggan@contoh.test` | `Pelanggan#123` | `/login.php` |

**Ganti password admin** setelah login pertama: Admin → menu akun (kanan atas) → *Profil saya*.

## 3. Yang HARUS Anda isi sebelum presentasi / dikumpulkan

Data berikut sengaja **tidak diisi dengan karangan**; website menampilkannya sebagai
*"(belum diisi admin)"* atau label *"Harga contoh"* / *"Draft"* / *"DATA DEMO"* sampai diisi.

| Data | Diisi di | Penanda yang hilang setelah diisi |
|---|---|---|
| Alamat, WhatsApp, email, jam buka, peta | Admin → **Pengaturan** → Kontak & Lokasi | "(belum diisi admin)" |
| Nama bank, no. rekening, atas nama, gambar QRIS | Admin → **Pengaturan** → Pembayaran | info rekening kosong di halaman bayar |
| Visi dan misi resmi | Admin → **Pengaturan** → Tentang Kami (hapus tanda `[DRAFT]`) | label "Draft" |
| Ongkir dan minimal porsi delivery | Admin → **Pengaturan** → Aturan Bisnis | nilai contoh |
| Menu, harga asli, foto produk | Admin → **Produk** (hapus centang "Harga ini masih contoh") | badge "Harga contoh" |
| Stok dan resep per porsi | Admin → **Stok Bahan** dan form Produk | — |
| Testimoni asli | Pelanggan mengirim; admin menyetujui di **Konten Website → Testimoni** | label "DATA DEMO" (tombol *Hapus testimoni demo*) |
| Logo/foto warung | Ganti `assets/img/logo.svg` dan `hero.svg` | — |

## 4. Fitur

**Pelanggan:** katalog + filter, detail produk, keranjang (cek stok bahan), checkout
(Pickup / Delivery), promo, pembayaran Cash / Transfer / QRIS (unggah bukti), lacak pesanan,
riwayat pesanan, komplain/penukaran, wishlist, testimoni, blog, FAQ, kontak.

**Admin:** dashboard, pesanan (alur status), pembayaran (verifikasi/tolak/refund), pengiriman,
komplain, produk, kategori, stok bahan + riwayat pergerakan, pengeluaran, pelanggan + CRM,
laporan penjualan (ekspor CSV, cetak), analitik (grafik), konten (pesan masuk, testimoni, FAQ,
blog, promo), pengguna, pengaturan website, profil admin.

**Keamanan:** prepared statement di semua query, token CSRF di semua form POST, password di-hash
(`password_hash`), session di-regenerate saat login, otorisasi admin dicek ke database tiap
permintaan, folder upload dikunci dari eksekusi PHP, validasi tipe file upload sebenarnya.

## 5. Keamanan dan konfigurasi

- Folder `config/` dan `database/` diblokir dari akses web melalui `.htaccess`.
- Folder upload tidak mengizinkan eksekusi skrip dan directory listing.
- Cookie session memakai HttpOnly, SameSite, Secure saat HTTPS, serta strict session mode.
- Header keamanan dasar dikirim oleh konfigurasi aplikasi.
- Kredensial database dapat diatur lewat environment `DB_HOST`, `DB_NAME`, `DB_USER`, dan `DB_PASS`;
  jika tidak diatur, aplikasi memakai default XAMPP (`localhost`, `db_ayam_bakar_make`, `root`, password kosong).

## 6. Struktur folder

```
admin/        panel admin (tiap modul satu folder)
assets/       css, js, img (logo, hero), uploads (gambar unggahan)
config/       config.php, database.php
database/     schema.sql, seed.sql, database_lengkap.sql
includes/     fungsi bersama, header/footer/navbar
pages/        halaman pelanggan
```

## 7. Checklist uji manual (disarankan sebelum dikumpulkan)

Seluruh 95 file PHP telah lolos pemeriksaan sintaks (`php -l`). Uji integrasi database dan
alur transaksi tetap perlu dijalankan di XAMPP/Laragon milik Anda karena server MySQL dan
ekstensi `pdo_mysql` tidak tersedia di lingkungan pemeriksaan. Sebelum dikumpulkan, jalankan
checklist berikut:

1. Login admin → buka **Pengaturan** → isi data → *Simpan*.
2. Login pelanggan demo → tambah menu ke keranjang → checkout (Pickup, Cash) → selesai.
3. Admin → **Pesanan** → majukan status sampai *Selesai* → cek **Laporan** dan **Analitik** terisi.
4. Pelanggan → ajukan komplain di pesanan selesai → Admin → **Komplain** → tinjau & tanggapi.
5. Admin → **Konten** → tambah FAQ / promo / artikel; kirim pesan lewat halaman Kontak dan
   pastikan muncul di **Pesan Masuk**.
6. Admin → **Pelanggan** → buka profil → tambah catatan CRM.

Bila ada layar putih, ubah sementara `APP_DEBUG = true` di `config/config.php` untuk melihat pesan error,
lalu kembalikan ke `false` setelah selesai. Periksa juga log error Apache/PHP.

## 8. Batasan yang disengaja (di luar lingkup tugas)

- Pembayaran manual (unggah bukti, diverifikasi admin), bukan payment gateway.
- Belum ada notifikasi email/WhatsApp otomatis (WhatsApp lewat tautan `wa.me`).
- Belum ada fitur "lupa password".
- Pembatasan percobaan login berbasis session (cukup untuk tugas, belum untuk produksi).

Sebelum dipasang online: `APP_DEBUG = false`, ganti `BASE_URL`, aktifkan HTTPS, ganti semua
password bawaan.
