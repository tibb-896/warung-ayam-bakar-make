<?php
// =====================================================
// admin/users/index.php
// Kelola akun: aktif/nonaktif, ubah peran, tambah admin baru.
// Pengaman: admin tidak bisa menonaktifkan/menurunkan dirinya sendiri,
// dan sistem selalu menyisakan minimal satu admin aktif.
// =====================================================
require_once __DIR__ . '/../includes/admin_functions.php';

$pdo     = db();
$perPage = 12;
$self    = 'admin/users/index.php';
$saya    = (int) $_SESSION['user_id'];
$errors  = [];
$form    = ['name' => '', 'email' => ''];

/** Jumlah admin aktif selain $kecuali */
$adminAktifLain = function (int $kecuali) use ($pdo): int {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'admin' AND is_active = 1 AND id <> ?");
    $stmt->execute([$kecuali]);
    return (int) $stmt->fetchColumn();
};

// ---------- Aksi (POST) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Sesi form tidak valid. Muat ulang halaman lalu coba lagi.';
    } else {
        $aksi = clean_input($_POST['action'] ?? '');
        $id   = (int) ($_POST['id'] ?? 0);

        if (in_array($aksi, ['toggle', 'make_admin', 'make_customer'], true)) {
            $stmt = $pdo->prepare('SELECT id, name, role, is_active FROM users WHERE id = ? LIMIT 1');
            $stmt->execute([$id]);
            $u = $stmt->fetch();

            if (!$u) {
                set_flash('danger', 'Akun tidak ditemukan.');
            } elseif ($id === $saya) {
                set_flash('warning', 'Anda tidak dapat mengubah status atau peran akun Anda sendiri.');
            } elseif ($aksi === 'toggle') {
                $baru = $u['is_active'] ? 0 : 1;
                if ($baru === 0 && $u['role'] === 'admin' && $adminAktifLain($id) < 1) {
                    set_flash('danger', 'Tidak dapat menonaktifkan admin aktif terakhir.');
                } else {
                    $pdo->prepare('UPDATE users SET is_active = ? WHERE id = ?')->execute([$baru, $id]);
                    set_flash('success', 'Akun ' . $u['name'] . ($baru ? ' diaktifkan.' : ' dinonaktifkan.'));
                }
            } elseif ($aksi === 'make_admin') {
                $pdo->prepare("UPDATE users SET role = 'admin' WHERE id = ?")->execute([$id]);
                set_flash('success', $u['name'] . ' sekarang menjadi admin.');
            } else {
                if ($u['role'] === 'admin' && $u['is_active'] && $adminAktifLain($id) < 1) {
                    set_flash('danger', 'Tidak dapat menurunkan admin aktif terakhir.');
                } else {
                    $pdo->prepare("UPDATE users SET role = 'customer' WHERE id = ?")->execute([$id]);
                    set_flash('success', $u['name'] . ' sekarang menjadi pelanggan.');
                }
            }
            redirect($self);
        }

        if ($aksi === 'add_admin') {
            $form = ['name' => clean_input($_POST['name'] ?? ''), 'email' => strtolower(clean_input($_POST['email'] ?? ''))];
            $password = (string) ($_POST['password'] ?? '');

            if (mb_strlen($form['name']) < 3 || mb_strlen($form['name']) > 100) {
                $errors[] = 'Nama harus 3 sampai 100 karakter.';
            }
            if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($form['email']) > 100) {
                $errors[] = 'Email tidak valid.';
            }
            if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
                $errors[] = 'Password minimal 8 karakter dan mengandung huruf serta angka.';
            }
            if (!$errors) {
                $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = ?');
                $stmt->execute([$form['email']]);
                if ((int) $stmt->fetchColumn() > 0) {
                    $errors[] = 'Email sudah terdaftar.';
                }
            }
            if (!$errors) {
                $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'admin')")
                    ->execute([$form['name'], $form['email'], password_hash($password, PASSWORD_DEFAULT)]);
                set_flash('success', 'Admin baru "' . $form['name'] . '" ditambahkan.');
                redirect($self);
            }
        }
    }
}

// ---------- Daftar ----------
$q     = mb_substr(clean_input($_GET['q'] ?? ''), 0, 60);
$peran = clean_input($_GET['role'] ?? '');
$page  = max(1, (int) ($_GET['page'] ?? 1));
if (!in_array($peran, ['admin', 'customer'], true)) {
    $peran = '';
}

$where  = ['1 = 1'];
$params = [];
if ($q !== '') {
    $like    = '%' . addcslashes($q, '%_\\') . '%';
    $where[] = '(name LIKE ? OR email LIKE ?)';
    array_push($params, $like, $like);
}
if ($peran !== '') {
    $where[]  = 'role = ?';
    $params[] = $peran;
}
$whereSql = implode(' AND ', $where);

$stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE $whereSql");
$stmt->execute($params);
$totalItems = (int) $stmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalItems / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;

$stmt = $pdo->prepare(
    "SELECT id, name, email, role, is_active, created_at FROM users
      WHERE $whereSql ORDER BY (role = 'admin') DESC, created_at DESC, id DESC
      LIMIT $perPage OFFSET $offset"
);
$stmt->execute($params);
$akun = $stmt->fetchAll();

$buatUrl = fn(int $h): string => admin_url_with($self, ['q' => $q, 'role' => $peran, 'page' => $h > 1 ? $h : null]);

$pageTitle = 'Pengguna';
require_once __DIR__ . '/../includes/header.php';
?>

<h1 class="h4 mb-3">Pengguna</h1>

<?php if ($errors): ?>
    <div class="alert alert-danger" role="alert">
        <ul class="mb-0 ps-3"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-8">
        <form method="get" class="row g-2 mb-3">
            <div class="col-md-5">
                <input type="search" name="q" class="form-control" placeholder="Cari nama atau email" value="<?= e($q) ?>" aria-label="Cari akun">
            </div>
            <div class="col-md-3">
                <select name="role" class="form-select" aria-label="Filter peran">
                    <option value="">Semua peran</option>
                    <option value="admin"<?= $peran === 'admin' ? ' selected' : '' ?>>Admin</option>
                    <option value="customer"<?= $peran === 'customer' ? ' selected' : '' ?>>Pelanggan</option>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button class="btn btn-brand" type="submit"><i class="fa-solid fa-magnifying-glass me-1"></i> Cari</button>
                <a class="btn btn-outline-secondary" href="<?= e(url($self)) ?>">Reset</a>
            </div>
        </form>

        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <?php if ($akun): ?>
                    <div class="table-responsive">
                        <table class="table table-hover table-admin align-middle mb-0">
                            <thead class="table-light"><tr><th>Akun</th><th>Peran</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
                            <tbody>
                            <?php foreach ($akun as $u): ?>
                                <?php $diriSendiri = (int) $u['id'] === $saya; ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold"><?= e($u['name']) ?><?= $diriSendiri ? ' <span class="badge bg-light text-dark border">Anda</span>' : '' ?></div>
                                        <div class="small text-muted"><?= e($u['email']) ?> &middot; sejak <?= e(format_tanggal($u['created_at'], false)) ?></div>
                                    </td>
                                    <td><?= $u['role'] === 'admin' ? '<span class="badge bg-danger">Admin</span>' : '<span class="badge bg-secondary">Pelanggan</span>' ?></td>
                                    <td><?= $u['is_active'] ? '<span class="badge bg-success">Aktif</span>' : '<span class="badge bg-dark">Nonaktif</span>' ?></td>
                                    <td class="text-end text-nowrap">
                                        <?php if (!$diriSendiri): ?>
                                            <form method="post" action="<?= e(url($self)) ?>" class="d-inline">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                                <input type="hidden" name="action" value="toggle">
                                                <button type="submit" class="btn btn-sm btn-outline-<?= $u['is_active'] ? 'warning' : 'success' ?>"
                                                        data-confirm="<?= $u['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?> akun <?= e($u['name']) ?>?">
                                                    <?= $u['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                                            </form>
                                            <form method="post" action="<?= e(url($self)) ?>" class="d-inline">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                                                <input type="hidden" name="action" value="<?= $u['role'] === 'admin' ? 'make_customer' : 'make_admin' ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-secondary"
                                                        data-confirm="<?= $u['role'] === 'admin' ? 'Jadikan ' . e($u['name']) . ' sebagai pelanggan biasa?' : 'Jadikan ' . e($u['name']) . ' sebagai admin? Admin dapat mengakses seluruh panel ini.' ?>">
                                                    <?= $u['role'] === 'admin' ? 'Jadikan pelanggan' : 'Jadikan admin' ?></button>
                                            </form>
                                        <?php else: ?>
                                            <a href="<?= e(url('admin/profile.php')) ?>" class="btn btn-sm btn-outline-secondary">Profil saya</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3"><?= admin_pagination($page, $totalPages, $buatUrl) ?></div>
                <?php else: ?>
                    <p class="text-muted text-center py-4 mb-0">Tidak ada akun yang cocok.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <form method="post" action="<?= e(url($self)) ?>" class="card border-0 shadow-sm" autocomplete="off">
            <div class="card-header bg-white fw-semibold">Tambah admin baru</div>
            <div class="card-body">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add_admin">
                <div class="mb-3">
                    <label for="name" class="form-label">Nama</label>
                    <input type="text" class="form-control" id="name" name="name" maxlength="100" value="<?= e($form['name']) ?>" required>
                </div>
                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" class="form-control" id="email" name="email" maxlength="100" value="<?= e($form['email']) ?>" required>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Password awal</label>
                    <input type="password" class="form-control" id="password" name="password" minlength="8" required autocomplete="new-password">
                    <div class="form-text">Minimal 8 karakter, huruf dan angka.</div>
                </div>
                <button type="submit" class="btn btn-brand"><i class="fa-solid fa-user-plus me-1"></i> Tambah admin</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
