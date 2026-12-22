<?php
// =====================================================
// admin/categories/_form.php
// Form kategori untuk add.php dan edit.php.
// Variabel yang harus disiapkan: $form, $errors, $formAction, $modeEdit, $gambarSekarang
// =====================================================
?>
<?php if ($errors): ?>
    <div class="alert alert-danger" role="alert">
        <ul class="mb-0 ps-3">
            <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" action="<?= e($formAction) ?>" enctype="multipart/form-data" class="card border-0 shadow-sm"
      style="max-width: 640px;">
    <div class="card-body">
        <?= csrf_field() ?>

        <div class="mb-3">
            <label for="name" class="form-label">Nama kategori</label>
            <input type="text" class="form-control" id="name" name="name"
                   value="<?= e($form['name']) ?>" minlength="2" maxlength="80" required>
        </div>

        <div class="mb-3">
            <label for="description" class="form-label">Deskripsi singkat</label>
            <input type="text" class="form-control" id="description" name="description"
                   value="<?= e($form['description']) ?>" maxlength="255">
        </div>

        <div class="mb-3">
            <span class="form-label d-block">Gambar kategori (opsional)</span>
            <?php if ($gambarSekarang): ?>
                <img src="<?= e(UPLOAD_URL . 'categories/' . rawurlencode($gambarSekarang)) ?>" alt="Gambar kategori"
                     class="rounded mb-2" width="96" height="96" style="object-fit: cover;">
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" id="remove_image" name="remove_image">
                    <label class="form-check-label" for="remove_image">Hapus gambar ini</label>
                </div>
            <?php endif; ?>
            <input type="file" class="form-control" name="image" accept="image/jpeg,image/png,image/webp"
                   aria-label="Gambar kategori">
            <div class="form-text">JPG, PNG, atau WEBP, maksimal 2 MB.</div>
        </div>

        <div class="form-check form-switch mb-4">
            <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active"
                   <?= $form['is_active'] ? 'checked' : '' ?>>
            <label class="form-check-label" for="is_active">Aktif (kategori dan menunya tampil di website)</label>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-brand">
                <i class="fa-solid fa-floppy-disk me-1"></i> <?= $modeEdit ? 'Simpan perubahan' : 'Simpan kategori' ?>
            </button>
            <a href="<?= e(url('admin/categories/index.php')) ?>" class="btn btn-outline-secondary">Batal</a>
        </div>
    </div>
</form>