<?php
// =====================================================
// admin/orders/update-status.php
// Pemroses aksi pada pesanan (hanya POST dari halaman detail):
//   action=next    -> majukan status satu langkah
//   action=cancel  -> batalkan pesanan (opsi: kembalikan stok, tandai refund)
// =====================================================
require_once __DIR__ . '/../includes/admin_functions.php';
require_once __DIR__ . '/../../includes/order_functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/orders/index.php');
}

$id      = (int) ($_POST['id'] ?? 0);
$kembali = 'admin/orders/detail.php?id=' . $id;

if (!csrf_verify()) {
    set_flash('danger', 'Sesi form tidak valid. Muat ulang halaman lalu coba lagi.');
    redirect($kembali);
}

$adminId = (int) $_SESSION['user_id'];
$action  = clean_input($_POST['action'] ?? '');

if ($action === 'next') {
    // Status tujuan dihitung server, bukan dipercaya dari form
    $hasil = advance_order($id, $adminId);
    set_flash($hasil['success'] ? 'success' : 'danger', $hasil['message']);

} elseif ($action === 'cancel') {
    $hasil = cancel_order($id, null, $adminId, isset($_POST['restore_stock']));
    $pesan = $hasil['message'];

    // Opsional: tandai pembayaran yang sudah lunas sebagai dikembalikan
    if ($hasil['success'] && isset($_POST['refund'])) {
        $stmt = db()->prepare("SELECT id FROM payments WHERE order_id = ? AND payment_status = 'Lunas' LIMIT 1");
        $stmt->execute([$id]);
        $idBayar = $stmt->fetchColumn();
        if ($idBayar) {
            $refund = update_payment_status((int) $idBayar, 'Dikembalikan', $adminId, 'Pesanan dibatalkan, dana dikembalikan');
            $pesan .= $refund['success'] ? ' Pembayaran ditandai Dikembalikan.' : ' ' . $refund['message'];
        }
    }
    set_flash($hasil['success'] ? 'success' : 'danger', $pesan);

} else {
    set_flash('danger', 'Aksi tidak dikenal.');
}

redirect($kembali);