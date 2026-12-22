<?php
// =====================================================
// admin/products/delete.php
// Hapus produk (hanya lewat POST dari tombol di daftar produk).
// Produk yang sudah pernah dipesan TIDAK dihapus, supaya riwayat pesanan tetap utuh;
// sebagai gantinya produk disembunyikan dari website.
// =====================================================
require_once __DIR__ . '/../includes/admin_functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/products/index.php');
}
if (!csrf_verify()) {
    set_flash('danger', 'Sesi form tidak valid. Muat ulang halaman lalu coba lagi.');
    redirect('admin/products/index.php');
}

$pdo = db();
$id  = (int) ($_POST['id'] ?? 0);

$stmt = $pdo->prepare('SELECT name, image FROM products WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$produk = $stmt->fetch();

if (!$produk) {
    set_flash('danger', 'Produk tidak ditemukan.');
    redirect('admin/products/index.php');
}

// Sudah pernah dipesan?
$stmt = $pdo->prepare('SELECT COUNT(*) FROM order_details WHERE product_id = ?');
$stmt->execute([$id]);

if ((int) $stmt->fetchColumn() > 0) {
    $pdo->prepare('UPDATE products SET is_available = 0 WHERE id = ?')->execute([$id]);
    set_flash('warning', 'Produk "' . $produk['name'] . '" sudah pernah dipesan sehingga tidak dapat dihapus. '
        . 'Produk disembunyikan dari website sebagai gantinya.');
    redirect('admin/products/index.php');
}

try {
    // Pemakaian bahan (product_stocks) dan wishlist ikut terhapus otomatis (ON DELETE CASCADE)
    $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);
    delete_upload('products', $produk['image']);
    set_flash('success', 'Produk "' . $produk['name'] . '" dihapus.');
} catch (PDOException $ex) {
    error_log('Gagal menghapus produk: ' . $ex->getMessage());
    set_flash('danger', 'Produk tidak dapat dihapus karena masih terhubung dengan data lain.');
}

redirect('admin/products/index.php');