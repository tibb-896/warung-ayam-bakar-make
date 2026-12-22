<?php
// =====================================================
// pages/account.php
// Pengaturan akun: profil, ganti password, preferensi notifikasi.
// Tiga form terpisah, dibedakan oleh field "action":
//   update_profile | change_password | update_preferences
// =====================================================
require_once __DIR__ . '/../includes/auth.php';

require_customer();

$pdo        = db();
$userId     = (int) $_SESSION['user_id'];
$customerId = current_customer_id();

// ---------- Data akun saat ini ----------
$stmt = $pdo->prepare(
    'SELECT u.name, u.email, u.password, u.created_at,
            c.phone, c.address, c.notify_order, c.notify_promo
       FROM users u
       JOIN customers c ON c.user_id = u.id
      WHERE u.id = ? AND c.id = ?
      LIMIT 1'
);
$stmt->execute([$userId, $customerId]);
$akun = $stmt->fetch();

if (!$akun) {
    set_flash('danger', 'Data akun tidak ditemukan. Silakan login ulang.');
    redirect('logout.php');
}

$errors = ['profile' => [], 'password' => []];
$form   = [
    'name'    => $akun['name'],
    'phone'   => (string) $akun['phone'],
    'address' => (string) $akun['address'],
];

// ---------- Proses form ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = clean_input($_POST['action'] ?? '');

    if (!csrf_verify()) {
        set_flash('danger', 'Sesi form tidak valid. Muat ulang halaman lalu coba lagi.');
        redirect('pages/account.php');
    }

    // ----- 1. Ubah profil -----
    if ($action === 'update_profile') {
        $form['name']    = clean_input($_POST['name'] ?? '');
        $form['phone']   = clean_input($_POST['phone'] ?? '');
        $form['address'] = clean_input($_POST['address'] ?? '');

        if (mb_strlen($form['name']) < 3 || mb_strlen($form['name']) > 100) {
            $errors['profile'][] = 'Nama harus 3 sampai 100 karakter.';
        }
        if ($form['phone'] !== '' && !preg_match('/^[0-9+]{8,15}$/', $form['phone'])) {
            $errors['profile'][] = 'Nomor telepon hanya boleh angka (8-15 digit).';
        }
        if (mb_strlen($form['address']) > 500) {
            $errors['profile'][] = 'Alamat maksimal 500 karakter.';
        }

        if (!$errors['profile']) {
            try {
                $pdo->beginTransaction();
                $pdo->prepare('UPDATE users SET name = ? WHERE id = ?')->execute([$form['name'], $userId]);
                $pdo->prepare('UPDATE customers SET name = ?, phone = ?, address = ? WHERE id = ?')->execute([
                    $form['name'],
                    $form['phone'] !== '' ? $form['phone'] : null,
                    $form['address'] !== '' ? $form['address'] : null,
                    $customerId,
                ]);
                $pdo->commit();

                $_SESSION['user_name'] = $form['name'];
                set_flash('success', 'Profil berhasil diperbarui.');
                redirect('pages/account.php');

            } catch (PDOException $ex) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Gagal memperbarui profil: ' . $ex->getMessage());
                $errors['profile'][] = 'Terjadi kesalahan pada server. Coba lagi nanti.';
            }
        }

    // ----- 2. Ganti password -----
    } elseif ($action === 'change_password') {
        $lama    = is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '';
        $baru    = is_string($_POST['new_password'] ?? null) ? $_POST['new_password'] : '';
        $konfirm = is_string($_POST['new_password_confirm'] ?? null) ? $_POST['new_password_confirm'] : '';

        if (!password_verify($lama, $akun['password'])) {
            $errors['password'][] = 'Password saat ini salah.';
        }
        if (strlen($baru) < 8 || !preg_match('/[A-Za-z]/', $baru) || !preg_match('/[0-9]/', $baru)) {
            $errors['password'][] = 'Password baru minimal 8 karakter dan mengandung huruf serta angka.';
        }
        if ($baru !== $konfirm) {
            $errors['password'][] = 'Konfirmasi password baru tidak sama.';
        }
        if (!$errors['password'] && password_verify($baru, $akun['password'])) {
            $errors['password'][] = 'Password baru tidak boleh sama dengan password lama.';
        }

        if (!$errors['password']) {
            $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')
                ->execute([password_hash($baru, PASSWORD_DEFAULT), $userId]);
            session_regenerate_id(true);   // ID session baru setelah ganti password

            set_flash('success', 'Password berhasil diganti.');
            redirect('pages/account.php#password');
        }

    // ----- 3. Preferensi notifikasi -----
    } elseif ($action === 'update_preferences') {
        $pdo->prepare('UPDATE customers SET notify_order = ?, notify_promo = ? WHERE id = ?')->execute([
            isset($_POST['notify_order']) ? 1 : 0,
            isset($_POST['notify_promo']) ? 1 : 0,
            $customerId,
        ]);
        set_flash('success', 'Preferensi notifikasi disimpan.');
        redirect('pages/account.php#preferensi');
    }
}

$pageTitle = 'Akun Saya';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <h1 class="h3 mb-3"><i class="fa-regular fa-circle-user me-2 brand-text"></i>Pengaturan Akun</h1>

    <div class="row g-4">
        <div class="col-lg-8">

            <!-- Profil -->
            <div class="card border-0 shadow-sm mb-3" id="profil">
                <div class="card-body">
                    <h2 class="h5 mb-3">Profil</h2>

                    <?php if ($errors['profile']): ?>
                        <div class="alert alert-danger"><ul class="mb-0 ps-3">
                            <?php foreach ($errors['profile'] as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
                        </ul></div>
                    <?php endif; ?>

                    <form method="post" action="<?= e(url('pages/account.php')) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="update_profile">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="name" class="form-label">Nama lengkap</label>
                                <input type="text" class="form-control" id="name" name="name"
                                       value="<?= e($form['name']) ?>" minlength="3" maxlength="100" required>
                            </div>
                            <div class="col-md-6">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" value="<?= e($akun['email']) ?>" disabled>
                                <div class="form-text">Email dipakai untuk login dan tidak dapat diubah.</div>
                            </div>
                            <div class="col-md-6">
                                <label for="phone" class="form-label">No. telepon / WhatsApp</label>
                                <input type="tel" class="form-control" id="phone" name="phone"
                                       value="<?= e($form['phone']) ?>" pattern="[0-9+]{8,15}">
                            </div>
                            <div class="col-12">
                                <label for="address" class="form-label">Alamat utama</label>
                                <textarea class="form-control" id="address" name="address" rows="2"
                                          maxlength="500"><?= e($form['address']) ?></textarea>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-brand mt-3">Simpan profil</button>
                    </form>
                </div>
            </div>

            <!-- Ganti password -->
            <div class="card border-0 shadow-sm mb-3" id="password">
                <div class="card-body">
                    <h2 class="h5 mb-3">Ganti Password</h2>

                    <?php if ($errors['password']): ?>
                        <div class="alert alert-danger"><ul class="mb-0 ps-3">
                            <?php foreach ($errors['password'] as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
                        </ul></div>
                    <?php endif; ?>

                    <form method="post" action="<?= e(url('pages/account.php')) ?>#password" class="needs-validation" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="change_password">
                        <div class="mb-3">
                            <label for="current_password" class="form-label">Password saat ini</label>
                            <input type="password" class="form-control" id="current_password" name="current_password"
                                   autocomplete="current-password" required>
                            <div class="invalid-feedback">Password saat ini wajib diisi.</div>
                        </div>
                        <div class="mb-3">
                            <label for="new_password" class="form-label">Password baru</label>
                            <input type="password" class="form-control" id="new_password" name="new_password"
                                   minlength="8" pattern="(?=.*[A-Za-z])(?=.*\d).{8,}" autocomplete="new-password" required>
                            <div class="form-text">Minimal 8 karakter, kombinasi huruf dan angka.</div>
                            <div class="invalid-feedback">Password belum memenuhi syarat.</div>
                        </div>
                        <div class="mb-3">
                            <label for="new_password_confirm" class="form-label">Konfirmasi password baru</label>
                            <input type="password" class="form-control" id="new_password_confirm"
                                   name="new_password_confirm" autocomplete="new-password" required>
                            <div class="invalid-feedback">Konfirmasi harus sama dengan password baru.</div>
                        </div>
                        <button type="submit" class="btn btn-brand">Ganti password</button>
                    </form>
                </div>
            </div>

            <!-- Preferensi notifikasi -->
            <div class="card border-0 shadow-sm" id="preferensi">
                <div class="card-body">
                    <h2 class="h5 mb-3">Preferensi Notifikasi</h2>
                    <form method="post" action="<?= e(url('pages/account.php')) ?>#preferensi">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="update_preferences">
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="notify_order" id="notify_order"
                                   <?= $akun['notify_order'] ? 'checked' : '' ?>>
                            <label class="form-check-label" for="notify_order">Informasi status pesanan</label>
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" name="notify_promo" id="notify_promo"
                                   <?= $akun['notify_promo'] ? 'checked' : '' ?>>
                            <label class="form-check-label" for="notify_promo">Informasi promo dan menu baru</label>
                        </div>
                        <button type="submit" class="btn btn-outline-danger">Simpan preferensi</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Samping -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h6 mb-3">Akun</h2>
                    <p class="small mb-1"><i class="fa-regular fa-envelope me-2"></i><?= e($akun['email']) ?></p>
                    <p class="small text-muted mb-3">Bergabung sejak <?= e(format_tanggal($akun['created_at'], false)) ?></p>
                    <div class="d-grid gap-2">
                        <a href="<?= e(url('pages/orders.php')) ?>" class="btn btn-outline-secondary btn-sm">Riwayat pesanan</a>
                        <a href="<?= e(url('pages/return-request.php')) ?>" class="btn btn-outline-secondary btn-sm">Komplain saya</a>
                        <a href="<?= e(url('pages/wishlist.php')) ?>" class="btn btn-outline-secondary btn-sm">Wishlist</a>
                        <a href="<?= e(url('logout.php')) ?>" class="btn btn-outline-danger btn-sm">Logout</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>