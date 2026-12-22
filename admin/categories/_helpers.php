<?php
// =====================================================
// admin/categories/_helpers.php
// Logika bersama untuk tambah dan ubah kategori.
// =====================================================
require_once __DIR__ . '/../includes/admin_functions.php';

/** Membaca dan memvalidasi form kategori. Hasil: [$form, $errors] */
function read_category_form(): array
{
    $errors = [];
    $form   = [
        'name'        => clean_input($_POST['name'] ?? ''),
        'description' => clean_input($_POST['description'] ?? ''),
        'is_active'   => isset($_POST['is_active']) ? 1 : 0,
    ];

    if (mb_strlen($form['name']) < 2 || mb_strlen($form['name']) > 80) {
        $errors[] = 'Nama kategori harus 2 sampai 80 karakter.';
    }
    if (mb_strlen($form['description']) > 255) {
        $errors[] = 'Deskripsi maksimal 255 karakter.';
    }
    return [$form, $errors];
}

/**
 * Menyimpan kategori (tambah jika $id null, ubah jika ada), lengkap dengan gambar.
 * Hasil: ['success' => bool, 'message' => string]
 */
function save_category(?int $id, array $form, array $file, bool $hapusGambar): array
{
    $pdo        = db();
    $gambarBaru = null;

    try {
        $lama = null;
        if ($id !== null) {
            $stmt = $pdo->prepare('SELECT image FROM categories WHERE id = ? LIMIT 1');
            $stmt->execute([$id]);
            $lama = $stmt->fetch();
            if (!$lama) {
                return ['success' => false, 'message' => 'Kategori tidak ditemukan.'];
            }
        }

        if (isset($file['error']) && $file['error'] !== UPLOAD_ERR_NO_FILE) {
            $upload = upload_image($file, 'categories');
            if (!$upload['success']) {
                return ['success' => false, 'message' => $upload['error']];
            }
            $gambarBaru = $upload['filename'];
        }

        $namaGambar = $lama['image'] ?? null;
        if ($gambarBaru !== null) {
            $namaGambar = $gambarBaru;
        } elseif ($hapusGambar) {
            $namaGambar = null;
        }

        $deskripsi = $form['description'] !== '' ? $form['description'] : null;

        if ($id === null) {
            $pdo->prepare(
                'INSERT INTO categories (name, slug, description, image, is_active) VALUES (?, ?, ?, ?, ?)'
            )->execute([$form['name'], unique_slug('categories', $form['name']), $deskripsi, $namaGambar, $form['is_active']]);
            $pesan = 'Kategori "' . $form['name'] . '" ditambahkan.';
        } else {
            // Slug tidak diubah agar alamat filter kategori tetap sama
            $pdo->prepare(
                'UPDATE categories SET name = ?, description = ?, image = ?, is_active = ? WHERE id = ?'
            )->execute([$form['name'], $deskripsi, $namaGambar, $form['is_active'], $id]);
            $pesan = 'Kategori "' . $form['name'] . '" diperbarui.';
        }

        if ($lama && !empty($lama['image']) && $namaGambar !== $lama['image']) {
            delete_upload('categories', $lama['image']);
        }
        return ['success' => true, 'message' => $pesan];

    } catch (Throwable $ex) {
        delete_upload('categories', $gambarBaru);
        error_log('Gagal menyimpan kategori: ' . $ex->getMessage());
        return ['success' => false, 'message' => 'Terjadi kesalahan pada server. Silakan coba lagi.'];
    }
}