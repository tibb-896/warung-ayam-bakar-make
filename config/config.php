<?php
// =====================================================
// config/config.php
// Pengaturan umum aplikasi. Dipanggil oleh semua halaman
// (lewat includes/functions.php).
// =====================================================

// Mulai session (dipakai untuk login, keranjang, dan pesan flash).
// Cookie session hanya bisa dibaca server (httponly) agar lebih aman.
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,          // berakhir saat browser ditutup
        'path'     => '/',
        'httponly' => true,
        'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_start();
}

// Header keamanan dasar untuk seluruh halaman aplikasi.
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
}

// Zona waktu Indonesia (WIB)
date_default_timezone_set('Asia/Jakarta');

// Alamat dasar website. Jika nama folder proyek diganti,
// cukup ubah baris ini (harus diakhiri tanda /).
define('BASE_URL', 'https://ayambakarmake.page.gd/');

// Lokasi folder proyek di komputer (untuk require dan upload file)
define('ROOT_PATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);

// Nama aplikasi
define('APP_NAME', "Warung Ayam Bakar Mak'e Cilandak");

// Folder dan alamat file upload
define('UPLOAD_DIR', ROOT_PATH . 'assets/uploads/');
define('UPLOAD_URL', BASE_URL . 'assets/uploads/');

// Mode pengembangan: true = tampilkan error (untuk belajar),
// ubah ke false jika website dipublikasikan.
define('APP_DEBUG', false);

error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');