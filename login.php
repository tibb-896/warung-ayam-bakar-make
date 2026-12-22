<?php
// =====================================================
// login.php  (root proyek)
// Halaman login untuk CUSTOMER.
// Admin login lewat admin/login.php (dibuat di Tahap 6).
// =====================================================
require_once __DIR__ . '/includes/auth.php';

// Jika sudah login, tidak perlu melihat halaman login lagi
if (is_logged_in()) {
    redirect(is_admin() ? 'admin/index.php' : 'index.php');
}

$errors = [];
$email  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!csrf_verify()) {
        $errors[] = 'Sesi form tidak valid. Muat ulang halaman lalu coba lagi.';
    } elseif (($_SESSION['login_lock_until'] ?? 0) > time()) {
        // Pembatasan percobaan login (anti tebak password)
        $sisa = $_SESSION['login_lock_until'] - time();
        $errors[] = "Terlalu banyak percobaan gagal. Coba lagi dalam $sisa detik.";
    } else {
        $email    = clean_input($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $password = is_string($password) ? $password : '';

        // 1. Validasi input
        if ($email === '' || $password === '') {
            $errors[] = 'Email dan password wajib diisi.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format email tidak valid.';
        } else {
            // 2. Cari user (prepared statement = aman dari SQL Injection)
            $stmt = db()->prepare(
                'SELECT id, name, email, password, role, is_active FROM users WHERE email = ? LIMIT 1'
            );
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            // 3. Cocokkan password dengan hash di database
            if ($user && password_verify($password, $user['password'])) {

                if (!$user['is_active']) {
                    $errors[] = 'Akun Anda dinonaktifkan. Hubungi admin.';
                } elseif ($user['role'] !== 'customer') {
                    $errors[] = 'Akun admin login melalui halaman login admin.';
                } else {
                    // 4. Berhasil: simpan ke session
                    $customerId = get_or_create_customer_id($user);
                    login_user($user, $customerId);
                    unset($_SESSION['login_attempts'], $_SESSION['login_lock_until']);

                    set_flash('success', 'Selamat datang, ' . $user['name'] . '!');
                    redirect(pull_redirect_after_login());
                }
            } else {
                // Pesan sengaja umum agar tidak membocorkan apakah email terdaftar
                $errors[] = 'Email atau password salah.';
                $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;
                if ($_SESSION['login_attempts'] >= 5) {
                    $_SESSION['login_lock_until'] = time() + 60;
                    $_SESSION['login_attempts']   = 0;
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login | <?= e(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body { background: #fff8f0; }
        .auth-card { max-width: 420px; width: 100%; }
        .brand-icon { color: #c0392b; }
    </style>
</head>
<body>
<div class="container min-vh-100 d-flex align-items-center justify-content-center py-4">
    <div class="card auth-card shadow-sm border-0">
        <div class="card-body p-4">
            <div class="text-center mb-4">
                <i class="fa-solid fa-drumstick-bite fa-2x brand-icon mb-2"></i>
                <h1 class="h4 mb-1">Masuk</h1>
                <p class="text-muted small mb-0"><?= e(APP_NAME) ?></p>
            </div>

            <?php show_flash(); ?>

            <?php if ($errors): ?>
                <div class="alert alert-danger" role="alert">
                    <ul class="mb-0 ps-3">
                        <?php foreach ($errors as $error): ?>
                            <li><?= e($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="post" class="needs-validation" novalidate>
                <?= csrf_field() ?>

                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" class="form-control" id="email" name="email"
                           value="<?= e($email) ?>" required autofocus>
                    <div class="invalid-feedback">Masukkan email yang valid.</div>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" class="form-control" id="password" name="password" required>
                    <div class="invalid-feedback">Password wajib diisi.</div>
                </div>

                <button type="submit" class="btn btn-danger w-100">
                    <i class="fa-solid fa-right-to-bracket me-1"></i> Masuk
                </button>
            </form>

            <p class="text-center small mt-3 mb-1">
                Belum punya akun? <a href="<?= e(url('register.php')) ?>">Daftar di sini</a>
            </p>
            <p class="text-center small mb-0">
                <a href="<?= e(url('index.php')) ?>" class="text-muted">
                    <i class="fa-solid fa-arrow-left"></i> Kembali ke beranda
                </a>
            </p>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Validasi sisi klien (Bootstrap). Validasi server tetap dilakukan di PHP.
(() => {
    'use strict';
    document.querySelectorAll('.needs-validation').forEach(form => {
        form.addEventListener('submit', event => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });
})();
</script>
</body>
</html>