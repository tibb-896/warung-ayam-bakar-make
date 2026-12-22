<?php
// =====================================================
// admin/stocks/_form.php
// Form bahan untuk add.php dan edit.php.
// Variabel yang harus disiapkan: $form, $errors, $formAction, $modeEdit, $stokSekarang (hanya edit)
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
            <div class="col-md-8">
                <label for="name" class="form-label">Nama bahan</label>
                <input type="text" class="form-control" id="name" name="name"
                       value="<?= e($form['name']) ?>" minlength="2" maxlength="100" required>
            </div>
            <div class="col-md-4">
                <label for="unit" class="form-label">Satuan</label>
                <input type="text" class="form-control" id="unit" name="unit" list="daftarSatuan"
                       value="<?= e($form['unit']) ?>" maxlength="20" required>
                <datalist id="daftarSatuan">
                    <?php foreach (STOCK_UNITS as $satuan): ?><option value="<?= e($satuan) ?>"><?php endforeach; ?>
                </datalist>
            </div>

            <div class="col-md-6">
                <label for="min_quantity" class="form-label">Stok minimum</label>
                <input type="number" class="form-control" id="min_quantity" name="min_quantity"
                       value="<?= e($form['min_quantity']) ?>" min="0" max="999999" step="0.01" required>
                <div class="form-text">Peringatan muncul bila stok sama dengan atau di bawah angka ini.</div>
            </div>

            <?php if ($modeEdit): ?>
                <div class="col-md-6">
                    <label class="form-label">Stok saat ini</label>
                    <input type="text" class="form-control" value="<?= e(format_jumlah((float) $stokSekarang['quantity'])) ?> <?= e($stokSekarang['unit']) ?>" disabled>
                    <div class="form-text">Ubah stok lewat tombol <em>Stok</em> agar tercatat riwayatnya.</div>
                </div>
            <?php else: ?>
                <div class="col-md-6">
                    <label for="initial_quantity" class="form-label">Stok awal</label>
                    <input type="number" class="form-control" id="initial_quantity" name="initial_quantity"
                           value="<?= e($form['initial_quantity']) ?>" min="0" max="999999" step="0.01">
                    <div class="form-text">Dicatat sebagai stok masuk pertama.</div>
                </div>
            <?php endif; ?>

            <div class="col-12">
                <label for="notes" class="form-label">Catatan <span class="text-muted">(opsional)</span></label>
                <input type="text" class="form-control" id="notes" name="notes"
                       value="<?= e($form['notes']) ?>" maxlength="255"
                       placeholder="Contoh: ukuran ayam dari supplier kadang kecil">
            </div>
        </div>

        <div class="d-flex gap-2 mt-4">
            <button type="submit" class="btn btn-brand">
                <i class="fa-solid fa-floppy-disk me-1"></i> <?= $modeEdit ? 'Simpan perubahan' : 'Simpan bahan' ?>
            </button>
            <a href="<?= e(url('admin/stocks/index.php')) ?>" class="btn btn-outline-secondary">Batal</a>
        </div>
    </div>
</form>