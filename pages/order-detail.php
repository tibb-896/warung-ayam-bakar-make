<?php
// =====================================================
// pages/order-detail.php
// Detail satu pesanan: garis waktu status, item, pembayaran, pengiriman,
// dan tombol batalkan (hanya bila masih memenuhi syarat).
// Dibuka lewat: order-detail.php?code=ORD-20260930-0427
// =====================================================
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/order_functions.php';

require_customer();

$customerId = current_customer_id();
$kode       = clean_input($_GET['code'] ?? '');
$data       = $kode !== '' ? order_fetch_by_code($kode, $customerId) : null;
if (!$data) {
    render_order_not_found();
}

$halamanIni = 'pages/order-detail.php?code=' . urlencode($kode);

// ---------- Proses pembatalan ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        set_flash('danger', 'Sesi form tidak valid. Muat ulang halaman lalu coba lagi.');
    } elseif (clean_input($_POST['action'] ?? '') === 'cancel') {
        $hasil = cancel_order((int) $data['order']['id'], $customerId, (int) $_SESSION['user_id']);
        set_flash($hasil['success'] ? 'success' : 'danger', $hasil['message']);
    }
    redirect($halamanIni);
}

$order    = $data['order'];
$items    = $data['items'];
$payment  = $data['payment'];
$delivery = $data['delivery'];

$statusBayar = $payment['payment_status'] ?? 'Belum Dibayar';
$metodeKirim = $delivery['delivery_method'] ?? 'Pickup';

// Syarat pembatalan oleh pelanggan (sama dengan aturan di cancel_order)
$dapatBatal = $order['order_status'] === 'Pending'
    && !in_array($statusBayar, ['Menunggu Verifikasi', 'Lunas'], true);

$perluBayar = $payment
    && in_array($payment['method'], ['Transfer', 'QRIS'], true)
    && in_array($statusBayar, ['Belum Dibayar', 'Gagal', 'Menunggu Verifikasi'], true)
    && $order['order_status'] !== 'Dibatalkan';

$pageTitle = 'Detail ' . $order['order_code'];
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= e(url('pages/orders.php')) ?>">Riwayat Pesanan</a></li>
            <li class="breadcrumb-item active" aria-current="page"><?= e($order['order_code']) ?></li>
        </ol>
    </nav>

    <div class="d-flex justify-content-between flex-wrap gap-2 mb-3">
        <div>
            <h1 class="h3 mb-0"><?= e($order['order_code']) ?></h1>
            <span class="text-muted small">Dibuat <?= e(format_tanggal($order['created_at'])) ?></span>
        </div>
        <div class="text-end">
            <?= status_badge($order['order_status']) ?>
        </div>
    </div>

    <!-- Garis waktu -->
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <?= order_timeline_html($order['order_status'], $metodeKirim) ?>
        </div>
    </div>

    <div class="row g-3">
        <!-- Item dan total -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h5 mb-3">Rincian Pesanan</h2>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr><th>Menu</th><th class="text-end">Harga</th><th class="text-center">Jumlah</th><th class="text-end">Subtotal</th></tr>
                            </thead>
                            <tbody>
                            <?php foreach ($items as $item): ?>
                                <tr>
                                    <td><?= e($item['product_name']) ?></td>
                                    <td class="text-end"><?= e(format_rupiah($item['unit_price'])) ?></td>
                                    <td class="text-center"><?= (int) $item['quantity'] ?></td>
                                    <td class="text-end"><?= e(format_rupiah($item['subtotal'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between"><span>Subtotal</span><span><?= e(format_rupiah($order['subtotal'])) ?></span></div>
                    <?php if ((float) $order['discount_amount'] > 0): ?>
                        <div class="d-flex justify-content-between text-success"><span>Diskon</span><span>&minus;<?= e(format_rupiah($order['discount_amount'])) ?></span></div>
                    <?php endif; ?>
                    <div class="d-flex justify-content-between"><span>Biaya pengiriman</span><span><?= e(format_rupiah($order['delivery_fee'])) ?></span></div>
                    <div class="d-flex justify-content-between fs-5 fw-bold border-top mt-2 pt-2">
                        <span>Total</span><span class="price-text"><?= e(format_rupiah($order['total_amount'])) ?></span>
                    </div>
                    <?php if (!empty($order['customer_note'])): ?>
                        <p class="small text-muted mt-3 mb-0"><strong>Catatan:</strong> <?= e($order['customer_note']) ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Pembayaran, pengiriman, aksi -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body">
                    <h2 class="h5 mb-3">Pembayaran</h2>
                    <p class="mb-1"><strong>Metode:</strong> <?= e((string) ($payment['method'] ?? '-')) ?></p>
                    <p class="mb-2"><strong>Status:</strong> <?= status_badge($statusBayar) ?></p>
                    <?php if ($perluBayar): ?>
                        <a href="<?= e(url('pages/payment.php?code=' . urlencode($order['order_code']))) ?>"
                           class="btn btn-brand btn-sm">
                            <?= $statusBayar === 'Menunggu Verifikasi' ? 'Lihat bukti pembayaran' : 'Unggah bukti pembayaran' ?>
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($delivery): ?>
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-body">
                        <h2 class="h5 mb-3">Pengiriman</h2>
                        <p class="mb-1"><strong>Metode:</strong>
                            <?= $metodeKirim === 'Pickup' ? 'Ambil di warung' : 'Delivery (diantar)' ?></p>
                        <p class="mb-1"><strong>Penerima:</strong> <?= e($delivery['recipient_name']) ?> (<?= e($delivery['phone']) ?>)</p>
                        <?php if ($metodeKirim === 'Delivery'): ?>
                            <p class="mb-2"><strong>Alamat:</strong> <?= nl2br(e((string) $delivery['address'])) ?></p>
                        <?php endif; ?>
                        <a href="<?= e(url('pages/delivery.php?code=' . urlencode($order['order_code']))) ?>"
                           class="btn btn-outline-secondary btn-sm">Info pengiriman</a>
                    </div>
                </div>
            <?php endif; ?>

            <div class="d-grid gap-2">
                <a href="<?= e(url('pages/track-order.php?code=' . urlencode($order['order_code']))) ?>"
                   class="btn btn-outline-danger"><i class="fa-solid fa-location-crosshairs me-1"></i> Lacak pesanan</a>
                <?php if ($order['order_status'] === 'Selesai'): ?>
                    <a href="<?= e(url('pages/return-request.php?code=' . urlencode($order['order_code']))) ?>"
                       class="btn btn-outline-secondary">
                        <i class="fa-solid fa-rotate-left me-1"></i> Ajukan komplain / penukaran
                    </a>
                <?php endif; ?>
                <?php if ($dapatBatal): ?>
                    <form method="post" action="<?= e(url($halamanIni)) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="cancel">
                        <button type="submit" class="btn btn-outline-secondary w-100"
                                data-confirm="Batalkan pesanan <?= e($order['order_code']) ?>? Pesanan yang dibatalkan tidak dapat dikembalikan.">
                            <i class="fa-solid fa-ban me-1"></i> Batalkan pesanan
                        </button>
                    </form>
                <?php elseif ($order['order_status'] !== 'Dibatalkan' && $order['order_status'] !== 'Selesai'): ?>
                    <p class="small text-muted mb-0">Pesanan tidak dapat dibatalkan sendiri pada tahap ini.
                        Silakan hubungi warung bila ada kendala.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>