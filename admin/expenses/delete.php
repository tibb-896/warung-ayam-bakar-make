<?php
// =====================================================
// admin/expenses/delete.php
// Hapus pengeluaran (hanya POST dari tombol di daftar).
// =====================================================
require_once __DIR__ . '/../includes/admin_functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/expenses/index.php');
}
if (!csrf_verify()) {
    set_flash('danger', 'Sesi form tidak valid. Muat ulang halaman lalu coba lagi.');
    redirect('admin/expenses/index.php');
}

$id   = (int) ($_POST['id'] ?? 0);
$stmt = db()->prepare('DELETE FROM expenses WHERE id = ?');
$stmt->execute([$id]);

if ($stmt->rowCount() > 0) {
    set_flash('success', 'Pengeluaran dihapus.');
} else {
    set_flash('danger', 'Data pengeluaran tidak ditemukan.');
}

redirect('admin/expenses/index.php');