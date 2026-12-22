<?php
// =====================================================
// admin/stocks/delete.php
// Hapus bahan (hanya POST). Bahan yang masih dipakai resep produk atau sudah punya
// riwayat pergerakan tidak dihapus, demi menjaga jejak data stok.
// =====================================================
require_once __DIR__ . '/../includes/admin_functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/stocks/index.php');
}
if (!csrf_verify()) {
    set_flash('danger', 'Sesi form tidak valid. Muat ulang halaman lalu coba lagi.');
    redirect('admin/stocks/index.php');
}

$pdo = db();
$id  = (int) ($_POST['id'] ?? 0);

$stmt = $pdo->prepare('SELECT name FROM stocks WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$bahan = $stmt->fetch();

if (!$bahan) {
    set_flash('danger', 'Bahan tidak ditemukan.');
    redirect('admin/stocks/index.php');
}

$stmt = $pdo->prepare('SELECT COUNT(*) FROM product_stocks WHERE stock_id = ?');
$stmt->execute([$id]);
$dipakai = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT COUNT(*) FROM stock_movements WHERE stock_id = ?');
$stmt->execute([$id]);
$riwayat = (int) $stmt->fetchColumn();

if ($dipakai > 0) {
    set_flash('warning', 'Bahan "' . $bahan['name'] . '" masih dipakai di resep ' . $dipakai
        . ' produk. Lepaskan dulu dari resep produk tersebut.');
} elseif ($riwayat > 0) {
    set_flash('warning', 'Bahan "' . $bahan['name'] . '" sudah punya riwayat pergerakan stok sehingga tidak dapat dihapus. '
        . 'Atur stoknya menjadi 0 lewat tombol Stok bila sudah tidak dipakai.');
} else {
    try {
        $pdo->prepare('DELETE FROM stocks WHERE id = ?')->execute([$id]);
        set_flash('success', 'Bahan "' . $bahan['name'] . '" dihapus.');
    } catch (PDOException $ex) {
        error_log('Gagal menghapus bahan: ' . $ex->getMessage());
        set_flash('danger', 'Bahan tidak dapat dihapus karena masih terhubung dengan data lain.');
    }
}

redirect('admin/stocks/index.php');