<?php
// =====================================================
// includes/auth.php
// Fungsi login, logout, dan pengecekan hak akses.
// Pakai di halaman yang butuh login:
//   require_once __DIR__ . '/../includes/auth.php';
//   require_customer();
// =====================================================
require_once __DIR__ . '/functions.php';

/** Apakah pengunjung sudah login? */
function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

/** Apakah user yang login adalah admin? */
function is_admin(): bool
{
    return is_logged_in() && ($_SESSION['user_role'] ?? '') === 'admin';
}

/** ID customers (bukan users) milik user yang login, atau null */
function current_customer_id(): ?int
{
    return isset($_SESSION['customer_id']) ? (int) $_SESSION['customer_id'] : null;
}

/**
 * Menyimpan data user ke session setelah login berhasil.
 * session_regenerate_id mencegah pembajakan session (session fixation).
 */
function login_user(array $user, ?int $customerId = null): void
{
    session_regenerate_id(true);
    $_SESSION['user_id']     = (int) $user['id'];
    $_SESSION['user_name']   = $user['name'];
    $_SESSION['user_role']   = $user['role'];
    $_SESSION['customer_id'] = $customerId;
}

/** Menghapus session dan cookie-nya */
function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/** Wajib login. Jika belum, arahkan ke halaman login dan ingat halaman tujuan. */
function require_login(): void
{
    if (!is_logged_in()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? '';
        set_flash('warning', 'Silakan login terlebih dahulu.');
        redirect('login.php');
    }
}

/** Wajib login dengan role tertentu (otorisasi) */
function require_role(string $role): void
{
    require_login();
    if (($_SESSION['user_role'] ?? '') !== $role) {
        http_response_code(403);
        die('403 - Anda tidak memiliki akses ke halaman ini.');
    }
}

/** Shortcut untuk halaman khusus customer */
function require_customer(): void
{
    require_role('customer');
}

/**
 * Mengambil halaman tujuan setelah login (yang disimpan require_login()).
 * Hanya menerima alamat di dalam website ini agar tidak bisa dibelokkan ke situs lain.
 */
function pull_redirect_after_login(): string
{
    $target = $_SESSION['redirect_after_login'] ?? '';
    unset($_SESSION['redirect_after_login']);

    $basePath = parse_url(BASE_URL, PHP_URL_PATH); // mis. /ayam-bakar-make/

    if (is_string($target) && str_starts_with($target, $basePath)) {
        $relatif = substr($target, strlen($basePath));
        // tolak alamat aneh (// atau : atau \)
        if ($relatif !== '' && !preg_match('#(//|:|\\\\)#', $relatif)) {
            return $relatif;
        }
    }
    return 'index.php';
}

/**
 * Mengambil ID customers milik user. Jika belum ada, dibuatkan.
 */
function get_or_create_customer_id(array $user): int
{
    $pdo  = db();
    $stmt = $pdo->prepare('SELECT id FROM customers WHERE user_id = ? LIMIT 1');
    $stmt->execute([$user['id']]);
    $customerId = $stmt->fetchColumn();

    if ($customerId !== false) {
        return (int) $customerId;
    }

    $insert = $pdo->prepare('INSERT INTO customers (user_id, name, email) VALUES (?, ?, ?)');
    $insert->execute([$user['id'], $user['name'], $user['email']]);
    return (int) $pdo->lastInsertId();
}