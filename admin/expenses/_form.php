<?php
// =====================================================
// admin/expenses/_form.php
// Form pengeluaran untuk add.php dan edit.php.
// Variabel yang harus disiapkan: $form, $errors, $formAction, $modeEdit
// =====================================================
?>
<?php if ($errors): ?>
    <div class="alert alert-danger" role="alert">
        <ul class="mb-0 ps-3">
            <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" action="<?= e($formAction) ?>" class="card border-0 shadow-sm" style="max-width: 640px;">
    <div class="card-body">
        <?= csrf_field() ?>
        <div class="row g-3">
            <div class="col-md-6">
                <label for="expense_date" class="form-label">Tanggal</label>
                <input type="date" class="form-control" id="expense_date" name="expense_date"
                       value="<?= e($form['expense_date']) ?>" max="<?= e(date('Y-m-d')) ?>" required>
            </div>
            <div class="col-md-6">
                <label for="category" class="form-label">Kategori</label>
                <select class="form-select" id="category" name="category" required>
                    <?php foreach (EXPENSE_CATEGORIES as $kategori): ?>
                        <option value="<?= e($kategori) ?>" <?= $form['category'] === $kategori ? 'selected' : '' ?>>
                            <?= e($kategori) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12">
                <label for="description" class="form-label">Keterangan</label>
                <input type="text" class="form-control" id="description" name="description"
                       value="<?= e($form['description']) ?>" minlength="3" maxlength="255" required
                       placeholder="Contoh: belanja ayam dan sayur untuk besok">
            </div>
            <div class="col-md-6">
                <label for="amount" class="form-label">Jumlah (Rp)</label>
                <input type="number" class="form-control" id="amount" name="amount"
                       value="<?= e($form['amount']) ?>" min="1" max="1000000000" step="1" required>
            </div>
        </div>
        <div class="d-flex gap-2 mt-4">
            <button type="submit" class="btn btn-brand">
                <i class="fa-solid fa-floppy-disk me-1"></i> <?= $modeEdit ? 'Simpan perubahan' : 'Simpan pengeluaran' ?>
            </button>
            <a href="<?= e(url('admin/expenses/index.php')) ?>" class="btn btn-outline-secondary">Batal</a>
        </div>
    </div>
</form>