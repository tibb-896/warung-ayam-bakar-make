<?php
// =====================================================
// admin/content/blogs.php
// Kelola artikel blog: tulis, ubah, terbitkan/draf, hapus. Gambar sampul opsional.
// Form tambah/ubah ada di halaman yang sama. Ubah: blogs.php?edit=ID
// =====================================================
require_once __DIR__ . '/../includes/admin_functions.php';

$pdo     = db();
$kembali = 'admin/content/blogs.php';
$errors  = [];

$form = ['id' => 0, 'title' => '', 'content' => '', 'is_published' => 1, 'published_at' => '', 'image' => null];

// ---------- Aksi (POST) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Sesi form tidak valid. Muat ulang halaman lalu coba lagi.';
    } else {
        $aksi = clean_input($_POST['action'] ?? '');
        $id   = (int) ($_POST['id'] ?? 0);

        if ($aksi === 'delete') {
            $stmt = $pdo->prepare('SELECT image FROM blogs WHERE id = ? LIMIT 1');
            $stmt->execute([$id]);
            $lama = $stmt->fetch();
            if ($lama) {
                $pdo->prepare('DELETE FROM blogs WHERE id = ?')->execute([$id]);
                delete_upload('blogs', $lama['image']);
                set_flash('success', 'Artikel dihapus.');
            }
            redirect($kembali);
        }
        if ($aksi === 'toggle') {
            $stmt = $pdo->prepare('SELECT is_published, published_at FROM blogs WHERE id = ? LIMIT 1');
            $stmt->execute([$id]);
            $baris = $stmt->fetch();
            if ($baris) {
                $statusBaru = $baris['is_published'] ? 0 : 1;
                // Baru diterbitkan dan belum punya tanggal terbit -> pakai waktu sekarang
                $tanggal = ($statusBaru === 1 && empty($baris['published_at']))
                    ? date('Y-m-d H:i:s') : $baris['published_at'];
                $pdo->prepare('UPDATE blogs SET is_published = ?, published_at = ? WHERE id = ?')
                    ->execute([$statusBaru, $tanggal, $id]);
                set_flash('success', 'Status artikel diperbarui.');
            }
            redirect($kembali);
        }

        // aksi "save"
        $form = [
            'id'           => $id,
            'title'        => clean_input($_POST['title'] ?? ''),
            'content'      => trim((string) ($_POST['content'] ?? '')),
            'is_published' => isset($_POST['is_published']) ? 1 : 0,
            'published_at' => clean_input($_POST['published_at'] ?? ''),
            'image'        => null,
        ];

        $lama = null;
        if ($id > 0) {
            $stmt = $pdo->prepare('SELECT image FROM blogs WHERE id = ? LIMIT 1');
            $stmt->execute([$id]);
            $lama = $stmt->fetch();
            if (!$lama) {
                $errors[] = 'Artikel tidak ditemukan.';
            } else {
                $form['image'] = $lama['image'];
            }
        }

        if (mb_strlen($form['title']) < 5 || mb_strlen($form['title']) > 200) {
            $errors[] = 'Judul harus 5 sampai 200 karakter.';
        }
        if (mb_strlen($form['content']) < 20 || mb_strlen($form['content']) > 20000) {
            $errors[] = 'Isi artikel harus 20 sampai 20.000 karakter.';
        }

        $tanggalTerbit = null;
        if ($form['published_at'] !== '') {
            $dt = DateTime::createFromFormat('Y-m-d\TH:i', $form['published_at']);
            if (!$dt) {
                $errors[] = 'Tanggal terbit tidak valid.';
            } else {
                $tanggalTerbit = $dt->format('Y-m-d H:i:s');
            }
        }

        // Gambar sampul
        $gambarBaru = null;
        if (!$errors && isset($_FILES['image']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = upload_image($_FILES['image'], 'blogs');
            if ($up['success']) {
                $gambarBaru = $up['filename'];
            } else {
                $errors[] = $up['error'];
            }
        }

        if (!$errors) {
            try {
                $namaGambar = $lama['image'] ?? null;
                if ($gambarBaru !== null) {
                    $namaGambar = $gambarBaru;
                } elseif (isset($_POST['remove_image'])) {
                    $namaGambar = null;
                }
                // Diterbitkan tanpa tanggal -> pakai waktu sekarang
                if ($form['is_published'] && $tanggalTerbit === null) {
                    $tanggalTerbit = date('Y-m-d H:i:s');
                }

                if ($id > 0) {
                    // Slug tidak diubah agar alamat artikel tetap sama
                    $pdo->prepare(
                        'UPDATE blogs SET title = ?, content = ?, image = ?, is_published = ?, published_at = ? WHERE id = ?'
                    )->execute([$form['title'], $form['content'], $namaGambar, $form['is_published'], $tanggalTerbit, $id]);
                    set_flash('success', 'Artikel diperbarui.');
                } else {
                    $pdo->prepare(
                        'INSERT INTO blogs (author_id, title, slug, content, image, is_published, published_at)
                         VALUES (?, ?, ?, ?, ?, ?, ?)'
                    )->execute([(int) $_SESSION['user_id'], $form['title'], unique_slug('blogs', $form['title']),
                                $form['content'], $namaGambar, $form['is_published'], $tanggalTerbit]);
                    set_flash('success', 'Artikel ditambahkan.');
                }
                if ($lama && !empty($lama['image']) && $namaGambar !== $lama['image']) {
                    delete_upload('blogs', $lama['image']);
                }
                redirect($kembali);
            } catch (Throwable $ex) {
                delete_upload('blogs', $gambarBaru);
                error_log('Gagal menyimpan artikel: ' . $ex->getMessage());
                $errors[] = 'Terjadi kesalahan pada server. Silakan coba lagi.';
            }
        } else {
            delete_upload('blogs', $gambarBaru);
        }
    }
} elseif (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT id, title, content, image, is_published, published_at FROM blogs WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $_GET['edit']]);
    $b = $stmt->fetch();
    if ($b) {
        $form = [
            'id' => (int) $b['id'], 'title' => $b['title'], 'content' => $b['content'], 'image' => $b['image'],
            'is_published' => (int) $b['is_published'],
            'published_at' => $b['published_at'] ? date('Y-m-d\TH:i', strtotime($b['published_at'])) : '',
        ];
    }
}

$artikel = $pdo->query(
    'SELECT b.id, b.title, b.slug, b.image, b.is_published, COALESCE(b.published_at, b.created_at) AS tanggal, u.name AS penulis
       FROM blogs b LEFT JOIN users u ON u.id = b.author_id
      ORDER BY tanggal DESC, b.id DESC'
)->fetchAll();

$modeEdit  = $form['id'] > 0;
$pageTitle = 'Blog';
require_once __DIR__ . '/../includes/header.php';
require __DIR__ . '/_nav.php';
?>

<h1 class="h4 mb-3">Kelola Blog</h1>

<?php if ($errors): ?>
    <div class="alert alert-danger" role="alert">
        <ul class="mb-0 ps-3"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-6">
        <form method="post" action="<?= e(url($kembali)) ?>" enctype="multipart/form-data" class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold"><?= $modeEdit ? 'Ubah artikel' : 'Tulis artikel baru' ?></div>
            <div class="card-body">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">

                <div class="mb-3">
                    <label for="title" class="form-label">Judul</label>
                    <input type="text" class="form-control" id="title" name="title" maxlength="200"
                           value="<?= e($form['title']) ?>" required>
                </div>
                <div class="mb-3">
                    <label for="content" class="form-label">Isi artikel</label>
                    <textarea class="form-control" id="content" name="content" rows="10" maxlength="20000"
                              required><?= e($form['content']) ?></textarea>
                    <div class="form-text">Teks biasa. Baris baru dipertahankan di website.</div>
                </div>
                <div class="mb-3">
                    <span class="form-label d-block">Gambar sampul (opsional)</span>
                    <?php if (!empty($form['image'])): ?>
                        <img src="<?= e(UPLOAD_URL . 'blogs/' . rawurlencode($form['image'])) ?>" alt="Gambar sampul"
                             class="rounded mb-2" style="max-width: 200px;">
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" id="remove_image" name="remove_image">
                            <label class="form-check-label" for="remove_image">Hapus gambar ini</label>
                        </div>
                    <?php endif; ?>
                    <input type="file" class="form-control" name="image" accept="image/jpeg,image/png,image/webp"
                           aria-label="Gambar sampul">
                    <div class="form-text">JPG, PNG, atau WEBP, maksimal 2 MB.</div>
                </div>
                <div class="mb-3">
                    <label for="published_at" class="form-label">Tanggal terbit</label>
                    <input type="datetime-local" class="form-control" id="published_at" name="published_at"
                           value="<?= e($form['published_at']) ?>">
                    <div class="form-text">Kosongkan untuk memakai waktu sekarang. Tanggal di masa depan = terbit terjadwal.</div>
                </div>
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" role="switch" id="is_published" name="is_published"
                           <?= $form['is_published'] ? 'checked' : '' ?>>
                    <label class="form-check-label" for="is_published">Terbitkan (matikan untuk menyimpan sebagai draf)</label>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-brand">
                        <i class="fa-solid fa-floppy-disk me-1"></i> <?= $modeEdit ? 'Simpan perubahan' : 'Simpan artikel' ?></button>
                    <?php if ($modeEdit): ?>
                        <a href="<?= e(url($kembali)) ?>" class="btn btn-outline-secondary">Batal</a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <?php if ($artikel): ?>
                    <div class="table-responsive">
                        <table class="table table-hover table-admin align-middle mb-0">
                            <thead class="table-light">
                                <tr><th>Artikel</th><th>Status</th><th class="text-end">Aksi</th></tr>
                            </thead>
                            <tbody>
                            <?php foreach ($artikel as $a): ?>
                                <?php $terjadwal = $a['is_published'] && strtotime($a['tanggal']) > time(); ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold"><?= e($a['title']) ?></div>
                                        <div class="small text-muted">
                                            <?= e(format_tanggal($a['tanggal'])) ?> &middot; <?= e((string) ($a['penulis'] ?? '-')) ?>
                                        </div>
                                    </td>
                                    <td>
                                        <form method="post" action="<?= e(url($kembali)) ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="toggle">
                                            <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-link p-0 text-decoration-none"
                                                    title="Klik untuk terbit/draf">
                                                <?php if ($terjadwal): ?><span class="badge bg-info text-dark">Terjadwal</span>
                                                <?php elseif ($a['is_published']): ?><span class="badge bg-success">Terbit</span>
                                                <?php else: ?><span class="badge bg-secondary">Draf</span><?php endif; ?>
                                            </button>
                                        </form>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <?php if ($a['is_published'] && !$terjadwal): ?>
                                            <a href="<?= e(url('pages/blog-detail.php?slug=' . rawurlencode($a['slug']))) ?>" target="_blank"
                                               rel="noopener" class="btn btn-sm btn-outline-primary" title="Lihat"><i class="fa-solid fa-eye"></i></a>
                                        <?php endif; ?>
                                        <a href="<?= e(url($kembali . '?edit=' . (int) $a['id'])) ?>"
                                           class="btn btn-sm btn-outline-secondary" title="Edit"><i class="fa-solid fa-pen"></i></a>
                                        <form method="post" action="<?= e(url($kembali)) ?>" class="d-inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus"
                                                    data-confirm="Hapus artikel &quot;<?= e($a['title']) ?>&quot;?"><i class="fa-solid fa-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-muted text-center py-4 mb-0">Belum ada artikel.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
