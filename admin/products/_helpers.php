<?php
// =====================================================
// admin/products/_helpers.php
// Logika bersama untuk tambah dan ubah produk:
//   - mengambil pilihan kategori dan bahan
//   - membaca dan memvalidasi isi form
//   - menyimpan produk + gambar + pemakaian bahan dalam satu transaksi
// =====================================================
require_once __DIR__ . '/../includes/admin_functions.php';

/** Daftar kategori dan bahan baku untuk pilihan di form */
function product_form_options(): array
{
    $categories = db()->query('SELECT id, name, is_active FROM categories ORDER BY name')->fetchAll();
    $stocks     = db()->query('SELECT id, name, unit FROM stocks ORDER BY name')->fetchAll();
    return [$categories, $stocks];
}

/**
 * Membaca dan memvalidasi form produk dari $_POST.
 * Hasil: [$form, $recipe, $errors]
 *   $recipe = [id_stok => jumlah bahan per 1 porsi], hanya yang diisi lebih dari 0
 */
function read_product_form(array $categories, array $stocks): array
{
    $errors = [];
    $form   = [
        'category_id'    => (int) ($_POST['category_id'] ?? 0),
        'name'           => clean_input($_POST['name'] ?? ''),
        'description'    => clean_input($_POST['description'] ?? ''),
        'price'          => clean_input($_POST['price'] ?? ''),
        'price_is_dummy' => isset($_POST['price_is_dummy']) ? 1 : 0,
        'is_available'   => isset($_POST['is_available']) ? 1 : 0,
    ];

    // Kategori harus salah satu yang ada
    if (!in_array($form['category_id'], array_map('intval', array_column($categories, 'id')), true)) {
        $errors[] = 'Pilih kategori.';
    }
    if (mb_strlen($form['name']) < 3 || mb_strlen($form['name']) > 120) {
        $errors[] = 'Nama produk harus 3 sampai 120 karakter.';
    }
    if (mb_strlen($form['description']) > 2000) {
        $errors[] = 'Deskripsi maksimal 2000 karakter.';
    }

    // Harga: bilangan bulat Rupiah
    $harga = filter_var($form['price'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10000000]]);
    if ($harga === false) {
        $errors[] = 'Harga harus berupa angka bulat antara 1 dan 10.000.000.';
    } else {
        $form['price'] = $harga;
    }

    // Pemakaian bahan per porsi
    $recipe     = [];
    $resepPost  = is_array($_POST['recipe'] ?? null) ? $_POST['recipe'] : [];
    foreach ($stocks as $bahan) {
        $mentah = str_replace(',', '.', clean_input($resepPost[$bahan['id']] ?? ''));
        if ($mentah === '') {
            continue;
        }
        $jumlah = filter_var($mentah, FILTER_VALIDATE_FLOAT);
        if ($jumlah === false || $jumlah < 0 || $jumlah > 9999) {
            $errors[] = 'Pemakaian bahan "' . $bahan['name'] . '" harus angka 0 sampai 9999.';
        } elseif ($jumlah > 0) {
            $recipe[(int) $bahan['id']] = round($jumlah, 2);
        }
    }

    return [$form, $recipe, $errors];
}

/** Mengganti seluruh pemakaian bahan sebuah produk (dipanggil di dalam transaksi) */
function save_recipe(PDO $pdo, int $productId, array $recipe): void
{
    $pdo->prepare('DELETE FROM product_stocks WHERE product_id = ?')->execute([$productId]);

    $stmt = $pdo->prepare('INSERT INTO product_stocks (product_id, stock_id, qty_used) VALUES (?, ?, ?)');
    foreach ($recipe as $stockId => $jumlah) {
        $stmt->execute([$productId, $stockId, $jumlah]);
    }
}

/**
 * Menyimpan produk (tambah jika $id null, ubah jika ada).
 * Semua langkah dalam satu transaksi; bila gagal, gambar yang baru diunggah ikut dibuang.
 * Hasil: ['success' => bool, 'message' => string, 'id' => int|null]
 */
function save_product(?int $id, array $form, array $recipe, array $file, bool $hapusGambar): array
{
    $pdo        = db();
    $gambarBaru = null;

    try {
        // Data lama (untuk edit)
        $lama = null;
        if ($id !== null) {
            $stmt = $pdo->prepare('SELECT image FROM products WHERE id = ? LIMIT 1');
            $stmt->execute([$id]);
            $lama = $stmt->fetch();
            if (!$lama) {
                return ['success' => false, 'message' => 'Produk tidak ditemukan.', 'id' => null];
            }
        }

        // Upload gambar (opsional); dilakukan sebelum transaksi karena berupa file
        if (isset($file['error']) && $file['error'] !== UPLOAD_ERR_NO_FILE) {
            $upload = upload_image($file, 'products');
            if (!$upload['success']) {
                return ['success' => false, 'message' => $upload['error'], 'id' => null];
            }
            $gambarBaru = $upload['filename'];
        }

        $namaGambar = $lama['image'] ?? null;
        if ($gambarBaru !== null) {
            $namaGambar = $gambarBaru;
        } elseif ($hapusGambar) {
            $namaGambar = null;
        }

        $pdo->beginTransaction();

        if ($id === null) {
            $slug = unique_slug('products', $form['name']);
            $pdo->prepare(
                'INSERT INTO products (category_id, name, slug, description, price, price_is_dummy, image, is_available)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([
                $form['category_id'], $form['name'], $slug,
                $form['description'] !== '' ? $form['description'] : null,
                $form['price'], $form['price_is_dummy'], $namaGambar, $form['is_available'],
            ]);
            $id    = (int) $pdo->lastInsertId();
            $pesan = 'Produk "' . $form['name'] . '" ditambahkan.';
        } else {
            // Slug sengaja tidak diubah agar alamat halaman produk tetap sama
            $pdo->prepare(
                'UPDATE products
                    SET category_id = ?, name = ?, description = ?, price = ?, price_is_dummy = ?,
                        image = ?, is_available = ?
                  WHERE id = ?'
            )->execute([
                $form['category_id'], $form['name'],
                $form['description'] !== '' ? $form['description'] : null,
                $form['price'], $form['price_is_dummy'], $namaGambar, $form['is_available'], $id,
            ]);
            $pesan = 'Produk "' . $form['name'] . '" diperbarui.';
        }

        save_recipe($pdo, $id, $recipe);
        $pdo->commit();

        // Hapus file gambar lama bila sudah diganti atau dihapus
        if ($lama && !empty($lama['image']) && $namaGambar !== $lama['image']) {
            delete_upload('products', $lama['image']);
        }

        return ['success' => true, 'message' => $pesan, 'id' => $id];

    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        delete_upload('products', $gambarBaru);   // buang gambar yang baru diunggah
        error_log('Gagal menyimpan produk: ' . $ex->getMessage());
        return ['success' => false, 'message' => 'Terjadi kesalahan pada server. Silakan coba lagi.', 'id' => null];
    }
}