<?php
// =====================================================
// pages/order-success.php
// Konfirmasi pesanan: nomor pesanan, ringkasan, dan cara membayar.
// Dibuka lewat: order-success.php?code=ORD-20260930-0427
// Hanya pemilik pesanan yang dapat melihatnya.
// =====================================================
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/order_functions.php';

require_customer();

$kode = clean_input($_GET['code'] ?? '');
$data = $kode !== '' ? order_fetch_by_code($kode, current_customer_id()) : null;

if (!$data) {
    http_response_code(404);
    $pageTitle = 'Pesanan tidak ditemukan';
    require_once __DIR__ . '/../includes/header.php';
    ?>
    <div class="container py-5 text-center">
        <i class="fa-regular fa-face-frown fa-3x text-muted mb-3"></i>
        <h1 class="h4">Pesanan tidak ditemukan</h1>
        <p class="text-muted">Nomor pesanan tidak ada atau bukan milik akun Anda.</p>
        <a href="<?= e(url('index.php')) ?>" class="btn btn-brand">Kembali ke beranda</a>
    </div>
    <?php
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

$order    = $data['order'];
$items    = $data['items'];
$payment  = $data['payment'];
$delivery = $data['delivery'];

$metodeBayar = $payment['method'] ?? '';

// Data rekening/QRIS dari pengaturan admin (placeholder tidak ditampilkan sebagai data asli)
$namaBank    = get_setting('bank_name');
$noRekening  = get_setting('bank_account_number');
$atasNama    = get_setting('bank_account_holder');
$gambarQris  = get_setting('qris_image');
$belumDiisi  = '<span class="text-muted fst-italic">(belum diisi admin)</span>';
$tampil      = fn(string $nilai): string => is_placeholder($nilai) ? $belumDiisi : e($nilai);

$pageTitle = 'Pesanan ' . $order['order_code'];
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">

    <div class="text-center mb-4">
        <i class="fa-solid fa-circle-check fa-3x text-success mb-2"></i>
        <h1 class="h3">Pesanan Berhasil Dibuat</h1>
        <p class="text-muted mb-1">Simpan nomor pesanan Anda:</p>
        <p class="display-6 fw-bold brand-text mb-1"><?= e($order['order_code']) ?></p>
        <p class="mb-0">Status pesanan: <?= status_badge($order['order_status']) ?></p>
    </div>

    <div class="row g-4">
        <!-- Kolom kiri: rincian -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm mb-3">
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

            <?php if ($delivery): ?>
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h2 class="h5 mb-3">Pengiriman</h2>
                        <p class="mb-1"><strong>Metode:</strong>
                            <?= $delivery['delivery_method'] === 'Pickup' ? 'Ambil di warung' : 'Delivery (diantar)' ?></p>
                        <p class="mb-1"><strong>Penerima:</strong> <?= e($delivery['recipient_name']) ?> (<?= e($delivery['phone']) ?>)</p>
                        <?php if ($delivery['delivery_method'] === 'Delivery'): ?>
                            <p class="mb-1"><strong>Alamat:</strong> <?= nl2br(e($delivery['address'])) ?></p>
                            <?php if (!empty($delivery['note'])): ?>
                                <p class="mb-1"><strong>Catatan:</strong> <?= e($delivery['note']) ?></p>
                            <?php endif; ?>
                        <?php endif; ?>
                        <p class="mb-0 small text-muted mt-2">
                            Estimasi pengerjaan sekitar 20&ndash;30 menit per pesanan (bisa lebih lama saat warung ramai).
                        </p>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Kolom kanan: pembayaran -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body">
                    <h2 class="h5 mb-3">Pembayaran</h2>
                    <p class="mb-1"><strong>Metode:</strong> <?= e($metodeBayar) ?></p>
                    <p class="mb-3"><strong>Status:</strong> <?= status_badge($payment['payment_status'] ?? 'Belum Dibayar') ?></p>

                    <?php if ($metodeBayar === 'Cash'): ?>
                        <div class="alert alert-info small mb-0">
                            <i class="fa-solid fa-money-bill-wave me-1"></i>
                            Siapkan uang tunai <strong><?= e(format_rupiah($order['total_amount'])) ?></strong>
                            dan bayar saat pesanan
                            <?= ($delivery['delivery_method'] ?? '') === 'Delivery' ? 'diantar' : 'diambil' ?>.
                        </div>

                    <?php elseif ($metodeBayar === 'Transfer'): ?>
                        <p class="small">Transfer sebesar <strong><?= e(format_rupiah($order['total_amount'])) ?></strong> ke:</p>
                        <ul class="list-unstyled small">
                            <li>Bank: <?= $tampil($namaBank) ?></li>
                            <li>No. rekening: <?= $tampil($noRekening) ?></li>
                            <li>Atas nama: <?= $tampil($atasNama) ?></li>
                        </ul>
                        <a href="<?= e(url('pages/payment.php?code=' . urlencode($order['order_code']))) ?>"
                           class="btn btn-brand btn-sm">Unggah bukti pembayaran</a>

                    <?php elseif ($metodeBayar === 'QRIS'): ?>
                        <p class="small">Bayar <strong><?= e(format_rupiah($order['total_amount'])) ?></strong> dengan memindai QRIS:</p>
                        <?php if ($gambarQris !== ''): ?>
                            <img src="<?= e(UPLOAD_URL . 'settings/' . rawurlencode($gambarQris)) ?>"
                                 alt="Kode QRIS" class="img-fluid rounded border mb-2" style="max-width: 240px;">
                        <?php else: ?>
                            <p class="small"><?= $belumDiisi ?> (gambar QRIS belum diunggah admin)</p>
                        <?php endif; ?>
                        <div>
                            <a href="<?= e(url('pages/payment.php?code=' . urlencode($order['order_code']))) ?>"
                               class="btn btn-brand btn-sm">Unggah bukti pembayaran</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="d-grid gap-2">
                <a href="<?= e(url('pages/track-order.php?code=' . urlencode($order['order_code']))) ?>"
                   class="btn btn-outline-danger"><i class="fa-solid fa-location-crosshairs me-1"></i> Lacak pesanan</a>
                <a href="<?= e(url('pages/orders.php')) ?>" class="btn btn-outline-secondary">
                    <i class="fa-solid fa-receipt me-1"></i> Riwayat pesanan</a>
                <a href="<?= e(url('pages/products.php')) ?>" class="btn btn-link">Pesan lagi</a>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>