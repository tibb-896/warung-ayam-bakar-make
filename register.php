<?php
// =====================================================
// register.php  (root proyek)
// Pendaftaran akun CUSTOMER baru.
// Menyimpan ke tabel users (login) dan customers (profil)
// dalam satu transaksi agar keduanya selalu konsisten.
// =====================================================
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect('index.php');
}

$errors = [];
$name   = '';
$email  = '';
$phone  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!csrf_verify()) {
        $errors[] = 'Sesi form tidak valid. Muat ulang halaman lalu coba lagi.';
    } else {
        $name     = clean_input($_POST['name'] ?? '');
        $email    = clean_input($_POST['email'] ?? '');
        $phone    = clean_input($_POST['phone'] ?? '');
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $confirm  = is_string($_POST['password_confirm'] ?? null) ? $_POST['password_confirm'] : '';

        // ---------- Validasi input ----------
        if (mb_strlen($name) < 3 || mb_strlen($name) > 100) {
            $errors[] = 'Nama harus 3 sampai 100 karakter.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 100) {
            $errors[] = 'Format email tidak valid.';
        }
        if ($phone !== '' && !preg_match('/^[0-9+]{8,15}$/', $phone)) {
            $errors[] = 'Nomor telepon hanya boleh angka (8-15 digit).';
        }
        if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
            $errors[] = 'Password minimal 8 karakter dan mengandung huruf serta angka.';
        }
        if ($password !== $confirm) {
            $errors[] = 'Konfirmasi password tidak sama.';
        }

        // ---------- Cek email belum terdaftar ----------
        if (!$errors) {
            $cek = db()->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $cek->execute([$email]);
            if ($cek->fetch()) {
                $errors[] = 'Email sudah terdaftar. Silakan login.';
            }
        }

        // ---------- Simpan ke database (transaksi) ----------
        if (!$errors) {
            $pdo = db();
            try {
                $pdo->beginTransaction();

                // Password TIDAK disimpan polos, melainkan di-hash
                $hash = password_hash($password, PASSWORD_DEFAULT);

                $stmtUser = $pdo->prepare(
                    "INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'customer')"
                );
                $stmtUser->execute([$name, $email, $hash]);
                $userId = (int) $pdo->lastInsertId();

                $stmtCustomer = $pdo->prepare(
                    'INSERT INTO customers (user_id, name, phone, email) VALUES (?, ?, ?, ?)'
                );
                $stmtCustomer->execute([$userId, $name, $phone !== '' ? $phone : null, $email]);

                $pdo->commit();

                set_flash('success', 'Registrasi berhasil. Silakan login.');
                redirect('login.php');

            } catch (PDOException $ex) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();   // batalkan semua jika ada yang gagal
                }
                if ($ex->getCode() === '23000') {           // email duplikat
                    $errors[] = 'Email sudah terdaftar. Silakan login.';
                } else {
                    error_log('Register gagal: ' . $ex->getMessage());
                    $errors[] = 'Terjadi kesalahan pada server. Coba lagi nanti.';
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
    <title>Daftar | <?= e(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body { background: #fff8f0; }
        .auth-card { max-width: 460px; width: 100%; }
        .brand-icon { color: #c0392b; }
    </style>
</head>
<body>
<div class="container min-vh-100 d-flex align-items-center justify-content-center py-4">
    <div class="card auth-card shadow-sm border-0">
        <div class="card-body p-4">
            <div class="text-center mb-4">
                <i class="fa-solid fa-user-plus fa-2x brand-icon mb-2"></i>
                <h1 class="h4 mb-1">Buat Akun</h1>
                <p class="text-muted small mb-0"><?= e(APP_NAME) ?></p>
            </div>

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
                    <label for="name" class="form-label">Nama lengkap</label>
                    <input type="text" class="form-control" id="name" name="name"
                           value="<?= e($name) ?>" minlength="3" maxlength="100" required>
                    <div class="invalid-feedback">Nama minimal 3 karakter.</div>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" class="form-control" id="email" name="email"
                           value="<?= e($email) ?>" maxlength="100" required>
                    <div class="invalid-feedback">Masukkan email yang valid.</div>
                </div>

                <div class="mb-3">
                    <label for="phone" class="form-label">No. telepon / WhatsApp <span class="text-muted">(opsional)</span></label>
                    <input type="tel" class="form-control" id="phone" name="phone"
                           value="<?= e($phone) ?>" pattern="[0-9+]{8,15}">
                    <div class="invalid-feedback">Gunakan angka saja (8-15 digit).</div>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" class="form-control" id="password" name="password"
                           minlength="8" pattern="(?=.*[A-Za-z])(?=.*\d).{8,}" required>
                    <div class="form-text">Minimal 8 karakter, kombinasi huruf dan angka.</div>
                    <div class="invalid-feedback">Password belum memenuhi syarat.</div>
                </div>

                <div class="mb-3">
                    <label for="password_confirm" class="form-label">Konfirmasi password</label>
                    <input type="password" class="form-control" id="password_confirm" name="password_confirm" required>
                    <div class="invalid-feedback">Konfirmasi password harus sama.</div>
                </div>

                <button type="submit" class="btn btn-danger w-100">
                    <i class="fa-solid fa-user-plus me-1"></i> Daftar
                </button>
            </form>

            <p class="text-center small mt-3 mb-0">
                Sudah punya akun? <a href="<?= e(url('login.php')) ?>">Masuk</a>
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
            const pw = form.querySelector('#password');
            const cf = form.querySelector('#password_confirm');
            if (pw && cf) {
                cf.setCustomValidity(pw.value !== cf.value ? 'Konfirmasi tidak sama' : '');
            }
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