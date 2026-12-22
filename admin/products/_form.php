<?php
// =====================================================
// admin/products/_form.php
// Form produk yang dipakai oleh add.php dan edit.php.
// Variabel yang harus disiapkan sebelum di-include:
//   $form, $recipe, $errors, $categories, $stocks,
//   $formAction (alamat tujuan form), $modeEdit (true/false), $gambarSekarang
// =====================================================

// Angka untuk kolom input (titik desimal, tanpa nol di belakang)
$angkaInput = fn($nilai): string => rtrim(rtrim(number_format((float) $nilai, 2, '.', ''), '0'), '.');
?>

<?php if ($errors): ?>
    <div class="alert alert-danger" role="alert">
        <ul class="mb-0 ps-3">
            <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" action="<?= e($formAction) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>

    <div class="row g-3">
        <!-- ============ Kiri: data produk dan bahan ============ -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body">
                    <h2 class="h6 mb-3">Data Produk</h2>

                    <div class="row g-3">
                        <div class="col-md-8">
                            <label for="name" class="form-label">Nama produk</label>
                            <input type="text" class="form-control" id="name" name="name"
                                   value="<?= e($form['name']) ?>" minlength="3" maxlength="120" required>
                        </div>
                        <div class="col-md-4">
                            <label for="category_id" class="form-label">Kategori</label>
                            <select class="form-select" id="category_id" name="category_id" required>
                                <option value="">Pilih...</option>
                                <?php foreach ($categories as $kategori): ?>
                                    <?php if ($kategori['is_active'] || (int) $kategori['id'] === (int) $form['category_id']): ?>
                                        <option value="<?= (int) $kategori['id'] ?>"
                                            <?= (int) $kategori['id'] === (int) $form['category_id'] ? 'selected' : '' ?>>
                                            <?= e($kategori['name']) ?><?= $kategori['is_active'] ? '' : ' (nonaktif)' ?>
                                        </option>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="price" class="form-label">Harga per porsi (Rp)</label>
                            <input type="number" class="form-control" id="price" name="price"
                                   value="<?= e($form['price']) ?>" min="1" max="10000000" step="1" required>
                        </div>
                        <div class="col-md-6 d-flex align-items-end">
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" id="price_is_dummy" name="price_is_dummy"
                                       <?= $form['price_is_dummy'] ? 'checked' : '' ?>>
                                <label class="form-check-label" for="price_is_dummy">Harga ini masih contoh</label>
                                <div class="form-text">Hilangkan centang setelah harga sesuai harga asli dari pemilik warung.</div>
                            </div>
                        </div>

                        <div class="col-12">
                            <label for="description" class="form-label">Deskripsi</label>
                            <textarea class="form-control" id="description" name="description" rows="3"
                                      maxlength="2000"><?= e($form['description']) ?></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h6 mb-1">Pemakaian Bahan per 1 Porsi</h2>
                    <p class="small text-muted">
                        Isi bahan yang terpakai untuk membuat satu porsi. Saat ada pesanan, stok bahan berkurang otomatis,
                        dan jumlah porsi tersedia dihitung dari stok bahan. Kosongkan bila bahan tidak dipakai.
                        Produk tanpa bahan dianggap selalu tersedia.
                    </p>
                    <div class="table-responsive">
                        <table class="table table-sm table-admin align-middle mb-0">
                            <thead class="table-light">
                                <tr><th>Bahan</th><th style="width: 160px;">Jumlah per porsi</th></tr>
                            </thead>
                            <tbody>
                            <?php foreach ($stocks as $bahan): ?>
                                <tr>
                                    <td><?= e($bahan['name']) ?></td>
                                    <td>
                                        <div class="input-group input-group-sm">
                                            <input type="number" class="form-control" name="recipe[<?= (int) $bahan['id'] ?>]"
                                                   value="<?= isset($recipe[$bahan['id']]) ? e($angkaInput($recipe[$bahan['id']])) : '' ?>"
                                                   min="0" max="9999" step="0.01" aria-label="Jumlah <?= e($bahan['name']) ?>">
                                            <span class="input-group-text"><?= e($bahan['unit']) ?></span>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- ============ Kanan: gambar dan status ============ -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body">
                    <h2 class="h6 mb-3">Gambar</h2>

                    <?php if ($gambarSekarang): ?>
                        <img src="<?= e(UPLOAD_URL . 'products/' . rawurlencode($gambarSekarang)) ?>"
                             alt="Gambar produk" class="img-fluid rounded mb-2">
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" id="remove_image" name="remove_image">
                            <label class="form-check-label" for="remove_image">Hapus gambar ini</label>
                        </div>
                    <?php endif; ?>

                    <label for="image" class="form-label small mb-1">
                        <?= $gambarSekarang ? 'Ganti gambar' : 'Unggah gambar' ?> (opsional)
                    </label>
                    <input type="file" class="form-control" id="image" name="image"
                           accept="image/jpeg,image/png,image/webp">
                    <div class="form-text">JPG, PNG, atau WEBP, maksimal 2 MB.</div>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h6 mb-3">Status</h2>
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" role="switch" id="is_available"
                               name="is_available" <?= $form['is_available'] ? 'checked' : '' ?>>
                        <label class="form-check-label" for="is_available">Dijual (tampil di website)</label>
                    </div>
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-brand">
                            <i class="fa-solid fa-floppy-disk me-1"></i> <?= $modeEdit ? 'Simpan perubahan' : 'Simpan produk' ?>
                        </button>
                        <a href="<?= e(url('admin/products/index.php')) ?>" class="btn btn-outline-secondary">Batal</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>