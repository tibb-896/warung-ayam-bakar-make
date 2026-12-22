<?php
// =====================================================
// admin/includes/admin_auth.php
// Penjaga halaman admin. Cukup di-require di baris pertama setiap halaman admin:
//   require_once __DIR__ . '/../includes/admin_auth.php';
// Jika pengunjung belum login atau bukan admin, halaman dihentikan di sini.
// =====================================================
require_once __DIR__ . '/../../includes/auth.php';

/**
 * Wajib login sebagai admin.
 * Status akun diperiksa ulang ke database di setiap permintaan, sehingga admin yang
 * dinonaktifkan atau diubah role-nya langsung kehilangan akses (tidak menunggu session habis).
 */
function require_admin(): void
{
    // 1. Belum login -> ke halaman login admin
    if (!is_logged_in()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? '';
        set_flash('warning', 'Silakan login sebagai admin.');
        redirect('admin/login.php');
    }

    // 2. Periksa akun di database
    $stmt = db()->prepare('SELECT role, is_active FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    // Akun sudah dihapus atau dinonaktifkan -> keluarkan
    if (!$user || !$user['is_active']) {
        logout_user();
        session_start();
        set_flash('danger', 'Akun Anda tidak aktif.');
        redirect('admin/login.php');
    }

    // 3. Login sebagai bukan admin (mis. customer) -> ditolak
    if ($user['role'] !== 'admin') {
        http_response_code(403);
        die('403 - Halaman ini khusus admin.');
    }

    $_SESSION['user_role'] = 'admin';
}

// Dijalankan otomatis begitu file ini di-require
require_admin();