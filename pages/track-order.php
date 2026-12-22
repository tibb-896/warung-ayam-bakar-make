<?php
// =====================================================
// pages/track-order.php
// Lacak pesanan dengan nomor pesanan. Bisa dibuka tanpa login.
// Yang ditampilkan hanya status pesanan (tanpa nama, alamat, atau isi pesanan)
// sehingga aman walau nomor pesanan diketahui orang lain.
// =====================================================
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/order_functions.php';

$kode  = strtoupper(clean_input($_GET['code'] ?? ''));
$data  = null;
$error = '';

if ($kode !== '') {
    // Batasi pencarian gagal: maksimal 10 kali per 5 menit per sesi
    $sekarang = time();
    $gagal    = array_values(array_filter(
        $_SESSION['track_fail'] ?? [],
        fn($waktu) => $waktu > $sekarang - 300
    ));

    if (count($gagal) >= 10) {
        $error = 'Terlalu banyak pencarian yang gagal. Coba lagi beberapa menit lagi.';
    } elseif (!preg_match('/^ORD-\d{8}-\d{4}$/', $kode)) {
        $error = 'Format nomor pesanan tidak valid. Contoh: ORD-20260930-0427.';
    } else {
        $data = order_fetch_by_code($kode);
        if (!$data) {
            $gagal[] = $sekarang;
            $error   = 'Pesanan dengan nomor tersebut tidak ditemukan.';
        }
    }
    $_SESSION['track_fail'] = $gagal;
}

$pageTitle = 'Lacak Pesanan';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-4" style="max-width: 760px;">
    <h1 class="h3 mb-3"><i class="fa-solid fa-location-crosshairs me-2 brand-text"></i>Lacak Pesanan</h1>

    <form method="get" action="<?= e(url('pages/track-order.php')) ?>" class="mb-4">
        <label for="code" class="form-label">Nomor pesanan</label>
        <div class="input-group">
            <input type="text" class="form-control text-uppercase" id="code" name="code"
                   value="<?= e($kode) ?>" placeholder="ORD-20260930-0427" maxlength="20" required>
            <button type="submit" class="btn btn-brand"><i class="fa-solid fa-magnifying-glass me-1"></i> Lacak</button>
        </div>
        <div class="form-text">Nomor pesanan ada di halaman konfirmasi dan riwayat pesanan Anda.</div>
    </form>

    <?php if ($error !== ''): ?>
        <div class="alert alert-warning"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if ($data): ?>
        <?php
        $order       = $data['order'];
        $metodeKirim = $data['delivery']['delivery_method'] ?? 'Pickup';
        $milikSendiri = is_logged_in() && (int) $order['customer_id'] === (int) current_customer_id();
        ?>
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between flex-wrap gap-2 mb-3">
                    <div>
                        <div class="text-muted small">Nomor pesanan</div>
                        <div class="fw-bold"><?= e($order['order_code']) ?></div>
                    </div>
                    <div>
                        <div class="text-muted small">Status</div>
                        <div><?= status_badge($order['order_status']) ?></div>
                    </div>
                    <div>
                        <div class="text-muted small">Pengiriman</div>
                        <div><?= $metodeKirim === 'Pickup' ? 'Ambil di warung' : 'Delivery' ?></div>
                    </div>
                </div>

                <?= order_timeline_html($order['order_status'], $metodeKirim) ?>

                <p class="small text-muted mt-3 mb-0">
                    Dibuat <?= e(format_tanggal($order['created_at'])) ?> &middot;
                    diperbarui <?= e(format_tanggal($order['updated_at'])) ?>
                </p>

                <?php if ($milikSendiri): ?>
                    <a href="<?= e(url('pages/order-detail.php?code=' . urlencode($order['order_code']))) ?>"
                       class="btn btn-outline-danger btn-sm mt-3">Lihat detail pesanan</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>