<?php
// =====================================================
// admin/categories/delete.php
// Hapus kategori (hanya lewat POST). Kategori yang masih punya produk tidak dapat dihapus.
// =====================================================
require_once __DIR__ . '/../includes/admin_functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/categories/index.php');
}
if (!csrf_verify()) {
    set_flash('danger', 'Sesi form tidak valid. Muat ulang halaman lalu coba lagi.');
    redirect('admin/categories/index.php');
}

$pdo = db();
$id  = (int) ($_POST['id'] ?? 0);

$stmt = $pdo->prepare('SELECT name, image FROM categories WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$kategori = $stmt->fetch();

if (!$kategori) {
    set_flash('danger', 'Kategori tidak ditemukan.');
    redirect('admin/categories/index.php');
}

$stmt = $pdo->prepare('SELECT COUNT(*) FROM products WHERE category_id = ?');
$stmt->execute([$id]);
$jumlahProduk = (int) $stmt->fetchColumn();

if ($jumlahProduk > 0) {
    set_flash('warning', 'Kategori "' . $kategori['name'] . '" masih dipakai oleh ' . $jumlahProduk
        . ' produk. Pindahkan produknya ke kategori lain dulu, atau nonaktifkan kategori ini.');
    redirect('admin/categories/index.php');
}

try {
    $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
    delete_upload('categories', $kategori['image']);
    set_flash('success', 'Kategori "' . $kategori['name'] . '" dihapus.');
} catch (PDOException $ex) {
    error_log('Gagal menghapus kategori: ' . $ex->getMessage());
    set_flash('danger', 'Kategori tidak dapat dihapus karena masih terhubung dengan data lain.');
}

redirect('admin/categories/index.php');