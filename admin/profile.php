<?php
// =====================================================
// admin/profile.php
// Profil admin yang sedang login: ubah nama dan ganti password.
// =====================================================
require_once __DIR__ . '/includes/admin_functions.php';

$pdo    = db();
$saya   = (int) $_SESSION['user_id'];
$self   = 'admin/profile.php';
$errors = [];

$stmt = $pdo->prepare('SELECT id, name, email, password FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$saya]);
$akun = $stmt->fetch();
if (!$akun) {
    redirect('admin/login.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Sesi form tidak valid. Muat ulang halaman lalu coba lagi.';
    } else {
        $aksi = clean_input($_POST['action'] ?? '');

        if ($aksi === 'name') {
            $nama = clean_input($_POST['name'] ?? '');
            if (mb_strlen($nama) < 3 || mb_strlen($nama) > 100) {
                $errors[] = 'Nama harus 3 sampai 100 karakter.';
            } else {
                $pdo->prepare('UPDATE users SET name = ? WHERE id = ?')->execute([$nama, $saya]);
                $_SESSION['user_name'] = $nama;
                set_flash('success', 'Nama diperbarui.');
                redirect($self);
            }
        } elseif ($aksi === 'password') {
            $lama   = (string) ($_POST['current_password'] ?? '');
            $baru   = (string) ($_POST['new_password'] ?? '');
            $ulangi = (string) ($_POST['confirm_password'] ?? '');

            if (!password_verify($lama, $akun['password'])) {
                $errors[] = 'Password saat ini salah.';
            }
            if (strlen($baru) < 8 || !preg_match('/[A-Za-z]/', $baru) || !preg_match('/\d/', $baru)) {
                $errors[] = 'Password baru minimal 8 karakter dan mengandung huruf serta angka.';
            }
            if ($baru !== $ulangi) {
                $errors[] = 'Konfirmasi password baru tidak sama.';
            }
            if (!$errors && hash_equals($lama, $baru)) {
                $errors[] = 'Password baru harus berbeda dari password saat ini.';
            }
            if (!$errors) {
                $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')
                    ->execute([password_hash($baru, PASSWORD_DEFAULT), $saya]);
                session_regenerate_id(true);
                set_flash('success', 'Password berhasil diganti.');
                redirect($self);
            }
        }
    }
}

$pageTitle = 'Profil Saya';
require_once __DIR__ . '/includes/header.php';
?>

<h1 class="h4 mb-3">Profil Saya</h1>

<?php if ($errors): ?>
    <div class="alert alert-danger" role="alert">
        <ul class="mb-0 ps-3"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<div class="row g-4" style="max-width: 900px;">
    <div class="col-md-6">
        <form method="post" action="<?= e(url($self)) ?>" class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Data akun</div>
            <div class="card-body">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="name">
                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" class="form-control" id="email" value="<?= e($akun['email']) ?>" disabled>
                </div>
                <div class="mb-3">
                    <label for="name" class="form-label">Nama</label>
                    <input type="text" class="form-control" id="name" name="name" maxlength="100" value="<?= e($akun['name']) ?>" required>
                </div>
                <button type="submit" class="btn btn-brand">Simpan nama</button>
            </div>
        </form>
    </div>
    <div class="col-md-6">
        <form method="post" action="<?= e(url($self)) ?>" class="card border-0 shadow-sm" autocomplete="off">
            <div class="card-header bg-white fw-semibold">Ganti password</div>
            <div class="card-body">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="password">
                <div class="mb-3">
                    <label for="current_password" class="form-label">Password saat ini</label>
                    <input type="password" class="form-control" id="current_password" name="current_password" required autocomplete="current-password">
                </div>
                <div class="mb-3">
                    <label for="new_password" class="form-label">Password baru</label>
                    <input type="password" class="form-control" id="new_password" name="new_password" minlength="8" required autocomplete="new-password">
                    <div class="form-text">Minimal 8 karakter, huruf dan angka.</div>
                </div>
                <div class="mb-3">
                    <label for="confirm_password" class="form-label">Ulangi password baru</label>
                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" minlength="8" required autocomplete="new-password">
                </div>
                <button type="submit" class="btn btn-brand">Ganti password</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
