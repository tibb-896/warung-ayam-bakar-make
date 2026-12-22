<?php
// =====================================================
// admin/content/promos.php
// Kelola kode promo (potongan persen atau nominal).
// Form tambah/ubah ada di halaman yang sama. Ubah: promos.php?edit=ID
// =====================================================
require_once __DIR__ . '/../includes/admin_functions.php';

$pdo     = db();
$kembali = 'admin/content/promos.php';
$errors  = [];

$form = [
    'id' => 0, 'code' => '', 'title' => '', 'description' => '', 'discount_type' => 'persen',
    'discount_value' => '', 'min_order' => '0', 'start_date' => date('Y-m-d'),
    'end_date' => date('Y-m-d', strtotime('+30 days')), 'is_active' => 1,
];

// ---------- Aksi (POST) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Sesi form tidak valid. Muat ulang halaman lalu coba lagi.';
    } else {
        $aksi = clean_input($_POST['action'] ?? '');
        $id   = (int) ($_POST['id'] ?? 0);

        if ($aksi === 'delete') {
            // Pesanan lama tetap utuh: orders.promo_id otomatis menjadi NULL (ON DELETE SET NULL)
            $pdo->prepare('DELETE FROM promos WHERE id = ?')->execute([$id]);
            set_flash('success', 'Promo dihapus. Riwayat potongan pada pesanan lama tetap tersimpan.');
            redirect($kembali);
        }
        if ($aksi === 'toggle') {
            $pdo->prepare('UPDATE promos SET is_active = 1 - is_active WHERE id = ?')->execute([$id]);
            set_flash('success', 'Status promo diperbarui.');
            redirect($kembali);
        }

        $form = [
            'id'             => $id,
            'code'           => strtoupper(clean_input($_POST['code'] ?? '')),
            'title'          => clean_input($_POST['title'] ?? ''),
            'description'    => clean_input($_POST['description'] ?? ''),
            'discount_type'  => clean_input($_POST['discount_type'] ?? ''),
            'discount_value' => clean_input($_POST['discount_value'] ?? ''),
            'min_order'      => clean_input($_POST['min_order'] ?? '0'),
            'start_date'     => clean_input($_POST['start_date'] ?? ''),
            'end_date'       => clean_input($_POST['end_date'] ?? ''),
            'is_active'      => isset($_POST['is_active']) ? 1 : 0,
        ];

        if (!preg_match('/^[A-Z0-9]{3,30}$/', $form['code'])) {
            $errors[] = 'Kode promo 3-30 karakter, hanya huruf dan angka tanpa spasi.';
        }
        if (mb_strlen($form['title']) < 3 || mb_strlen($form['title']) > 120) {
            $errors[] = 'Judul promo harus 3 sampai 120 karakter.';
        }
        if (mb_strlen($form['description']) > 1000) {
            $errors[] = 'Keterangan maksimal 1000 karakter.';
        }
        if (!in_array($form['discount_type'], ['persen', 'nominal'], true)) {
            $errors[] = 'Jenis potongan tidak valid.';
        }
        if (!is_numeric($form['discount_value']) || (float) $form['discount_value'] <= 0) {
            $errors[] = 'Nilai potongan harus lebih dari 0.';
        } elseif ($form['discount_type'] === 'persen' && (float) $form['discount_value'] > 100) {
            $errors[] = 'Potongan persen maksimal 100.';
        } elseif ((float) $form['discount_value'] > 10000000) {
            $errors[] = 'Nilai potongan terlalu besar.';
        }
        if (!is_numeric($form['min_order']) || (float) $form['min_order'] < 0 || (float) $form['min_order'] > 100000000) {
            $errors[] = 'Minimal belanja harus berupa angka 0 atau lebih.';
        }
        if (!valid_date_ymd($form['start_date']) || !valid_date_ymd($form['end_date'])) {
            $errors[] = 'Tanggal mulai dan berakhir harus valid.';
        } elseif ($form['end_date'] < $form['start_date']) {
            $errors[] = 'Tanggal berakhir tidak boleh sebelum tanggal mulai.';
        }

        if (!$errors) {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM promos WHERE code = ? AND id <> ?');
            $stmt->execute([$form['code'], $id]);
            if ((int) $stmt->fetchColumn() > 0) {
                $errors[] = 'Kode promo "' . $form['code'] . '" sudah dipakai.';
            }
        }

        if (!$errors) {
            $deskripsi = $form['description'] !== '' ? $form['description'] : null;
            $data = [$form['code'], $form['title'], $deskripsi, $form['discount_type'],
                     (float) $form['discount_value'], (float) $form['min_order'],
                     $form['start_date'], $form['end_date'], $form['is_active']];
            if ($id > 0) {
                $pdo->prepare(
                    'UPDATE promos SET code = ?, title = ?, description = ?, discount_type = ?, discount_value = ?,
                            min_order = ?, start_date = ?, end_date = ?, is_active = ? WHERE id = ?'
                )->execute(array_merge($data, [$id]));
                set_flash('success', 'Promo diperbarui.');
            } else {
                $pdo->prepare(
                    'INSERT INTO promos (code, title, description, discount_type, discount_value, min_order,
                                         start_date, end_date, is_active)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                )->execute($data);
                set_flash('success', 'Promo ditambahkan.');
            }
            redirect($kembali);
        }
    }
} elseif (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM promos WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $_GET['edit']]);
    $p = $stmt->fetch();
    if ($p) {
        $form = [
            'id' => (int) $p['id'], 'code' => $p['code'], 'title' => $p['title'], 'description' => (string) $p['description'],
            'discount_type' => $p['discount_type'], 'discount_value' => rtrim(rtrim((string) $p['discount_value'], '0'), '.'),
            'min_order' => rtrim(rtrim((string) $p['min_order'], '0'), '.'), 'start_date' => $p['start_date'],
            'end_date' => $p['end_date'], 'is_active' => (int) $p['is_active'],
        ];
        if ($form['min_order'] === '') { $form['min_order'] = '0'; }
    }
}

$promos = $pdo->query(
    'SELECT p.*, (SELECT COUNT(*) FROM orders o WHERE o.promo_id = p.id) AS dipakai
       FROM promos p ORDER BY p.end_date DESC, p.id DESC'
)->fetchAll();

$hariIni  = date('Y-m-d');
$statusPromo = function (array $p) use ($hariIni): string {
    if (!$p['is_active'])            { return '<span class="badge bg-secondary">Nonaktif</span>'; }
    if ($hariIni < $p['start_date']) { return '<span class="badge bg-info text-dark">Belum mulai</span>'; }
    if ($hariIni > $p['end_date'])   { return '<span class="badge bg-dark">Berakhir</span>'; }
    return '<span class="badge bg-success">Berlaku</span>';
};
$teksPotongan = fn(array $p): string => $p['discount_type'] === 'persen'
    ? rtrim(rtrim(number_format((float) $p['discount_value'], 2, ',', '.'), '0'), ',') . '%'
    : format_rupiah($p['discount_value']);

$modeEdit  = $form['id'] > 0;
$pageTitle = 'Promo';
require_once __DIR__ . '/../includes/header.php';
require __DIR__ . '/_nav.php';
?>

<h1 class="h4 mb-3">Kelola Promo</h1>

<?php if ($errors): ?>
    <div class="alert alert-danger" role="alert">
        <ul class="mb-0 ps-3"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-5">
        <form method="post" action="<?= e(url($kembali)) ?>" class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold"><?= $modeEdit ? 'Ubah promo' : 'Tambah promo' ?></div>
            <div class="card-body">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">

                <div class="mb-3">
                    <label for="code" class="form-label">Kode promo</label>
                    <input type="text" class="form-control text-uppercase" id="code" name="code" maxlength="30"
                           value="<?= e($form['code']) ?>" required>
                    <div class="form-text">Huruf dan angka, mis. HEMAT10. Pelanggan mengetik kode ini saat checkout.</div>
                </div>
                <div class="mb-3">
                    <label for="title" class="form-label">Judul</label>
                    <input type="text" class="form-control" id="title" name="title" maxlength="120"
                           value="<?= e($form['title']) ?>" required>
                </div>
                <div class="mb-3">
                    <label for="description" class="form-label">Keterangan</label>
                    <textarea class="form-control" id="description" name="description" rows="3"
                              maxlength="1000"><?= e($form['description']) ?></textarea>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label for="discount_type" class="form-label">Jenis potongan</label>
                        <select class="form-select" id="discount_type" name="discount_type">
                            <option value="persen"<?= $form['discount_type'] === 'persen' ? ' selected' : '' ?>>Persen (%)</option>
                            <option value="nominal"<?= $form['discount_type'] === 'nominal' ? ' selected' : '' ?>>Nominal (Rp)</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label for="discount_value" class="form-label">Nilai potongan</label>
                        <input type="number" class="form-control" id="discount_value" name="discount_value" min="0" step="any"
                               value="<?= e($form['discount_value']) ?>" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label for="min_order" class="form-label">Minimal belanja (Rp)</label>
                    <input type="number" class="form-control" id="min_order" name="min_order" min="0" step="1"
                           value="<?= e($form['min_order']) ?>">
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label for="start_date" class="form-label">Mulai</label>
                        <input type="date" class="form-control" id="start_date" name="start_date"
                               value="<?= e($form['start_date']) ?>" required>
                    </div>
                    <div class="col-6">
                        <label for="end_date" class="form-label">Berakhir</label>
                        <input type="date" class="form-control" id="end_date" name="end_date"
                               value="<?= e($form['end_date']) ?>" required>
                    </div>
                </div>
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active"
                           <?= $form['is_active'] ? 'checked' : '' ?>>
                    <label class="form-check-label" for="is_active">Aktif</label>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-brand">
                        <i class="fa-solid fa-floppy-disk me-1"></i> <?= $modeEdit ? 'Simpan perubahan' : 'Tambah promo' ?></button>
                    <?php if ($modeEdit): ?>
                        <a href="<?= e(url($kembali)) ?>" class="btn btn-outline-secondary">Batal</a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>

    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <?php if ($promos): ?>
                    <div class="table-responsive">
                        <table class="table table-hover table-admin align-middle mb-0">
                            <thead class="table-light">
                                <tr><th>Kode</th><th>Potongan</th><th>Periode</th><th>Status</th><th class="text-center">Dipakai</th><th class="text-end">Aksi</th></tr>
                            </thead>
                            <tbody>
                            <?php foreach ($promos as $p): ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold"><?= e($p['code']) ?></div>
                                        <div class="small text-muted"><?= e($p['title']) ?></div>
                                    </td>
                                    <td>
                                        <?= e($teksPotongan($p)) ?>
                                        <div class="small text-muted">min. <?= e(format_rupiah($p['min_order'])) ?></div>
                                    </td>
                                    <td class="small text-nowrap">
                                        <?= e(format_tanggal($p['start_date'], false)) ?><br>s/d <?= e(format_tanggal($p['end_date'], false)) ?>
                                    </td>
                                    <td>
                                        <form method="post" action="<?= e(url($kembali)) ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="toggle">
                                            <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-link p-0 text-decoration-none"
                                                    title="Klik untuk aktif/nonaktifkan"><?= $statusPromo($p) ?></button>
                                        </form>
                                    </td>
                                    <td class="text-center"><?= (int) $p['dipakai'] ?>x</td>
                                    <td class="text-end text-nowrap">
                                        <a href="<?= e(url($kembali . '?edit=' . (int) $p['id'])) ?>"
                                           class="btn btn-sm btn-outline-secondary" title="Edit"><i class="fa-solid fa-pen"></i></a>
                                        <form method="post" action="<?= e(url($kembali)) ?>" class="d-inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus"
                                                    data-confirm="Hapus promo <?= e($p['code']) ?>?"><i class="fa-solid fa-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-muted text-center py-4 mb-0">Belum ada promo.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
