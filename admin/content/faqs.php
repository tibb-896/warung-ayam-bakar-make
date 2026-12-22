<?php
// =====================================================
// admin/content/faqs.php
// Kelola FAQ (pertanyaan yang sering diajukan): tambah, ubah, urutkan, hapus.
// Form tambah/ubah ada di halaman yang sama. Ubah: faqs.php?edit=ID
// =====================================================
require_once __DIR__ . '/../includes/admin_functions.php';

$pdo     = db();
$kembali = 'admin/content/faqs.php';
$errors  = [];

$form = ['id' => 0, 'question' => '', 'answer' => '', 'sort_order' => 0, 'is_active' => 1];

// ---------- Aksi (POST) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Sesi form tidak valid. Muat ulang halaman lalu coba lagi.';
    } else {
        $aksi = clean_input($_POST['action'] ?? '');
        $id   = (int) ($_POST['id'] ?? 0);

        if ($aksi === 'delete') {
            $pdo->prepare('DELETE FROM faqs WHERE id = ?')->execute([$id]);
            set_flash('success', 'FAQ dihapus.');
            redirect($kembali);
        }
        if ($aksi === 'toggle') {
            $pdo->prepare('UPDATE faqs SET is_active = 1 - is_active WHERE id = ?')->execute([$id]);
            set_flash('success', 'Status FAQ diperbarui.');
            redirect($kembali);
        }

        // aksi "save"
        $form = [
            'id'         => $id,
            'question'   => clean_input($_POST['question'] ?? ''),
            'answer'     => clean_input($_POST['answer'] ?? ''),
            'sort_order' => (int) ($_POST['sort_order'] ?? 0),
            'is_active'  => isset($_POST['is_active']) ? 1 : 0,
        ];
        if (mb_strlen($form['question']) < 5 || mb_strlen($form['question']) > 255) {
            $errors[] = 'Pertanyaan harus 5 sampai 255 karakter.';
        }
        if (mb_strlen($form['answer']) < 5 || mb_strlen($form['answer']) > 2000) {
            $errors[] = 'Jawaban harus 5 sampai 2000 karakter.';
        }
        if ($form['sort_order'] < 0 || $form['sort_order'] > 9999) {
            $errors[] = 'Urutan harus antara 0 dan 9999.';
        }

        if (!$errors) {
            if ($id > 0) {
                $pdo->prepare('UPDATE faqs SET question = ?, answer = ?, sort_order = ?, is_active = ? WHERE id = ?')
                    ->execute([$form['question'], $form['answer'], $form['sort_order'], $form['is_active'], $id]);
                set_flash('success', 'FAQ diperbarui.');
            } else {
                $pdo->prepare('INSERT INTO faqs (question, answer, sort_order, is_active) VALUES (?, ?, ?, ?)')
                    ->execute([$form['question'], $form['answer'], $form['sort_order'], $form['is_active']]);
                set_flash('success', 'FAQ ditambahkan.');
            }
            redirect($kembali);
        }
    }
} elseif (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT id, question, answer, sort_order, is_active FROM faqs WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $_GET['edit']]);
    $ditemukan = $stmt->fetch();
    if ($ditemukan) {
        $form = [
            'id' => (int) $ditemukan['id'], 'question' => $ditemukan['question'], 'answer' => $ditemukan['answer'],
            'sort_order' => (int) $ditemukan['sort_order'], 'is_active' => (int) $ditemukan['is_active'],
        ];
    }
}

$faqs      = $pdo->query('SELECT id, question, answer, sort_order, is_active FROM faqs ORDER BY sort_order ASC, id ASC')->fetchAll();
$modeEdit  = $form['id'] > 0;
$pageTitle = 'FAQ';
require_once __DIR__ . '/../includes/header.php';
require __DIR__ . '/_nav.php';
?>

<h1 class="h4 mb-3">Kelola FAQ</h1>

<?php if ($errors): ?>
    <div class="alert alert-danger" role="alert">
        <ul class="mb-0 ps-3"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-5">
        <form method="post" action="<?= e(url($kembali)) ?>" class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold"><?= $modeEdit ? 'Ubah FAQ' : 'Tambah FAQ' ?></div>
            <div class="card-body">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">

                <div class="mb-3">
                    <label for="question" class="form-label">Pertanyaan</label>
                    <input type="text" class="form-control" id="question" name="question" maxlength="255"
                           value="<?= e($form['question']) ?>" required>
                </div>
                <div class="mb-3">
                    <label for="answer" class="form-label">Jawaban</label>
                    <textarea class="form-control" id="answer" name="answer" rows="5" maxlength="2000" required><?= e($form['answer']) ?></textarea>
                </div>
                <div class="mb-3">
                    <label for="sort_order" class="form-label">Urutan tampil</label>
                    <input type="number" class="form-control" id="sort_order" name="sort_order" min="0" max="9999"
                           value="<?= (int) $form['sort_order'] ?>">
                    <div class="form-text">Angka kecil tampil lebih dulu.</div>
                </div>
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active"
                           <?= $form['is_active'] ? 'checked' : '' ?>>
                    <label class="form-check-label" for="is_active">Tampil di website</label>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-brand">
                        <i class="fa-solid fa-floppy-disk me-1"></i> <?= $modeEdit ? 'Simpan perubahan' : 'Tambah FAQ' ?></button>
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
                <?php if ($faqs): ?>
                    <div class="table-responsive">
                        <table class="table table-hover table-admin align-middle mb-0">
                            <thead class="table-light">
                                <tr><th style="width:60px;">Urut</th><th>Pertanyaan</th><th>Status</th><th class="text-end">Aksi</th></tr>
                            </thead>
                            <tbody>
                            <?php foreach ($faqs as $f): ?>
                                <tr>
                                    <td><?= (int) $f['sort_order'] ?></td>
                                    <td>
                                        <div class="fw-semibold"><?= e($f['question']) ?></div>
                                        <div class="small text-muted"><?= e(ringkas_teks($f['answer'], 90)) ?></div>
                                    </td>
                                    <td>
                                        <form method="post" action="<?= e(url($kembali)) ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="toggle">
                                            <input type="hidden" name="id" value="<?= (int) $f['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-link p-0 text-decoration-none"
                                                    title="Klik untuk mengubah status">
                                                <?= $f['is_active'] ? '<span class="badge bg-success">Tampil</span>' : '<span class="badge bg-secondary">Sembunyi</span>' ?>
                                            </button>
                                        </form>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <a href="<?= e(url($kembali . '?edit=' . (int) $f['id'])) ?>"
                                           class="btn btn-sm btn-outline-secondary" title="Edit"><i class="fa-solid fa-pen"></i></a>
                                        <form method="post" action="<?= e(url($kembali)) ?>" class="d-inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= (int) $f['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus"
                                                    data-confirm="Hapus FAQ ini?"><i class="fa-solid fa-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-muted text-center py-4 mb-0">Belum ada FAQ.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
