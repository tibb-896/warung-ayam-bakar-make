<?php
// =====================================================
// admin/orders/detail.php
// Detail satu pesanan + tombol memajukan status, membatalkan pesanan,
// dan jejak pergerakan stok akibat pesanan ini.
// Dibuka lewat: detail.php?id=5
// =====================================================
require_once __DIR__ . '/../includes/admin_functions.php';
require_once __DIR__ . '/../../includes/order_functions.php';

$pdo = db();
$id  = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    'SELECT o.*, cu.name AS customer_name, cu.email AS customer_email, pr.code AS promo_code
       FROM orders o
       JOIN customers cu ON cu.id = o.customer_id
       LEFT JOIN promos pr ON pr.id = o.promo_id
      WHERE o.id = ? LIMIT 1'
);
$stmt->execute([$id]);
$order = $stmt->fetch();

if (!$order) {
    set_flash('danger', 'Pesanan tidak ditemukan.');
    redirect('admin/orders/index.php');
}

$stmt = $pdo->prepare('SELECT * FROM order_details WHERE order_id = ? ORDER BY id');
$stmt->execute([$id]);
$items = $stmt->fetchAll();

$stmt = $pdo->prepare('SELECT * FROM payments WHERE order_id = ? LIMIT 1');
$stmt->execute([$id]);
$payment = $stmt->fetch() ?: null;

$stmt = $pdo->prepare('SELECT * FROM deliveries WHERE order_id = ? LIMIT 1');
$stmt->execute([$id]);
$delivery = $stmt->fetch() ?: null;

// Pergerakan stok yang terjadi karena pesanan ini
$stmt = $pdo->prepare(
    'SELECT sm.movement_type, sm.quantity_change, sm.stock_after, sm.created_at, s.name, s.unit
       FROM stock_movements sm
       JOIN stocks s ON s.id = sm.stock_id
      WHERE sm.order_id = ?
      ORDER BY sm.id'
);
$stmt->execute([$id]);
$pergerakan = $stmt->fetchAll();

// Komplain untuk pesanan ini
$stmt = $pdo->prepare('SELECT id, return_type, status, created_at FROM returns WHERE order_id = ? ORDER BY id DESC');
$stmt->execute([$id]);
$komplain = $stmt->fetchAll();

$metodeKirim = $delivery['delivery_method'] ?? 'Pickup';
$statusBayar = $payment['payment_status'] ?? 'Belum Dibayar';
$berikutnya  = order_next_status($order['order_status'], $metodeKirim);
$bisaBatal   = !in_array($order['order_status'], ['Selesai', 'Dibatalkan'], true);

// Teks dan ikon tombol langkah berikutnya
$labelLangkah = [
    'Diproses' => ['Proses pesanan',     'fa-fire-burner'],
    'Siap'     => ['Tandai siap',        'fa-bag-shopping'],
    'Dikirim'  => ['Tandai dikirim',     'fa-truck'],
    'Selesai'  => ['Selesaikan pesanan', 'fa-circle-check'],
];

// Pesan konfirmasi saat menyelesaikan pesanan Cash yang belum tercatat lunas
$pesanLangkah = $berikutnya ? 'Ubah status pesanan menjadi ' . $berikutnya . '?' : '';
if ($berikutnya === 'Selesai' && $payment && $payment['method'] === 'Cash' && $statusBayar !== 'Lunas') {
    $pesanLangkah .= ' Pembayaran tunai akan dicatat lunas.';
}

// Tautan WhatsApp ke pelanggan (08xx -> 628xx)
$nomorTelp = (string) ($delivery['phone'] ?? '');
$linkWa    = '';
$angka     = preg_replace('/\D/', '', $nomorTelp);
if ($angka !== '') {
    $linkWa = 'https://wa.me/' . (str_starts_with($angka, '0') ? '62' . substr($angka, 1) : $angka);
}

$namaGerak = [
    'keluar_pesanan' => 'Stok keluar (pesanan)', 'pembatalan_pesanan' => 'Stok kembali (pembatalan)',
    'masuk' => 'Stok masuk', 'terbuang' => 'Terbuang', 'penyesuaian' => 'Penyesuaian',
];

$pageTitle = 'Pesanan ' . $order['order_code'];
require_once __DIR__ . '/../includes/header.php';
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= e(url('admin/orders/index.php')) ?>">Pesanan</a></li>
        <li class="breadcrumb-item active" aria-current="page"><?= e($order['order_code']) ?></li>
    </ol>
</nav>

<div class="d-flex justify-content-between flex-wrap gap-2 mb-3">
    <div>
        <h1 class="h4 mb-0"><?= e($order['order_code']) ?></h1>
        <span class="text-muted small">Dibuat <?= e(format_tanggal($order['created_at'])) ?>
            <?= $order['completed_at'] ? ' &middot; selesai ' . e(format_tanggal($order['completed_at'])) : '' ?></span>
    </div>
    <div class="d-flex align-items-center gap-2">
        <?= status_badge($order['order_status']) ?> <?= status_badge($statusBayar) ?>
    </div>
</div>

<!-- Garis waktu dan tombol langkah -->
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <?= order_timeline_html($order['order_status'], $metodeKirim) ?>

        <?php if ($berikutnya): ?>
            <form method="post" action="<?= e(url('admin/orders/update-status.php')) ?>" class="mt-3">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $order['id'] ?>">
                <input type="hidden" name="action" value="next">
                <button type="submit" class="btn btn-brand" data-confirm="<?= e($pesanLangkah) ?>">
                    <i class="fa-solid <?= e($labelLangkah[$berikutnya][1]) ?> me-1"></i>
                    <?= e($labelLangkah[$berikutnya][0]) ?>
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <!-- Item -->
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <h2 class="h6 mb-3">Rincian Pesanan</h2>
                <div class="table-responsive">
                    <table class="table table-sm table-admin align-middle mb-0">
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
                    <div class="d-flex justify-content-between text-success">
                        <span>Diskon<?= $order['promo_code'] ? ' (' . e($order['promo_code']) . ')' : '' ?></span>
                        <span>&minus;<?= e(format_rupiah($order['discount_amount'])) ?></span>
                    </div>
                <?php endif; ?>
                <div class="d-flex justify-content-between"><span>Biaya pengiriman</span><span><?= e(format_rupiah($order['delivery_fee'])) ?></span></div>
                <div class="d-flex justify-content-between fs-5 fw-bold border-top mt-2 pt-2">
                    <span>Total</span><span class="price-text"><?= e(format_rupiah($order['total_amount'])) ?></span>
                </div>
                <?php if (!empty($order['customer_note'])): ?>
                    <p class="mt-3 mb-0"><strong>Catatan pelanggan:</strong> <?= e($order['customer_note']) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Jejak stok -->
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <h2 class="h6 mb-3">Pergerakan Stok Akibat Pesanan Ini</h2>
                <?php if ($pergerakan): ?>
                    <div class="table-responsive">
                        <table class="table table-sm table-admin align-middle mb-0">
                            <thead class="table-light">
                                <tr><th>Bahan</th><th>Jenis</th><th class="text-end">Perubahan</th><th class="text-end">Stok setelahnya</th><th>Waktu</th></tr>
                            </thead>
                            <tbody>
                            <?php foreach ($pergerakan as $g): ?>
                                <tr>
                                    <td><?= e($g['name']) ?></td>
                                    <td class="small"><?= e($namaGerak[$g['movement_type']] ?? $g['movement_type']) ?></td>
                                    <td class="text-end <?= (float) $g['quantity_change'] < 0 ? 'text-danger' : 'text-success' ?>">
                                        <?= (float) $g['quantity_change'] > 0 ? '+' : '' ?><?= e(format_jumlah((float) $g['quantity_change'])) ?> <?= e($g['unit']) ?></td>
                                    <td class="text-end"><?= e(format_jumlah((float) $g['stock_after'])) ?> <?= e($g['unit']) ?></td>
                                    <td class="small"><?= e(format_tanggal($g['created_at'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="small text-muted mb-0">Tidak ada pergerakan stok (produk pada pesanan ini tidak dihubungkan ke bahan).</p>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($komplain): ?>
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h6 mb-3">Komplain</h2>
                    <?php foreach ($komplain as $k): ?>
                        <div class="d-flex justify-content-between small border-bottom py-1">
                            <a href="<?= e(url('admin/returns/detail.php?id=' . (int) $k['id'])) ?>"><?= e($k['return_type']) ?></a>
                            <span><?= e($k['status']) ?> &middot; <?= e(format_tanggal($k['created_at'])) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="col-lg-4">
        <!-- Pelanggan -->
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <h2 class="h6 mb-3">Pelanggan</h2>
                <p class="mb-1"><i class="fa-regular fa-user me-2"></i><?= e($order['customer_name']) ?></p>
                <?php if ($order['customer_email']): ?>
                    <p class="mb-1 small"><i class="fa-regular fa-envelope me-2"></i><?= e($order['customer_email']) ?></p>
                <?php endif; ?>
                <?php if ($nomorTelp !== ''): ?>
                    <p class="mb-0 small"><i class="fa-solid fa-phone me-2"></i><?= e($nomorTelp) ?>
                        <?php if ($linkWa !== ''): ?>
                            <a href="<?= e($linkWa) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-success ms-1 py-0">
                                <i class="fa-brands fa-whatsapp"></i> WhatsApp</a>
                        <?php endif; ?>
                    </p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Pembayaran -->
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <h2 class="h6 mb-3">Pembayaran</h2>
                <?php if ($payment): ?>
                    <p class="mb-1"><strong>Metode:</strong> <?= e($payment['method']) ?></p>
                    <p class="mb-1"><strong>Status:</strong> <?= status_badge($payment['payment_status']) ?></p>
                    <?php if (!empty($payment['proof_image'])): ?>
                        <p class="mb-1 small text-success"><i class="fa-solid fa-paperclip me-1"></i>Bukti pembayaran sudah diunggah</p>
                    <?php endif; ?>
                    <a href="<?= e(url('admin/payments/detail.php?id=' . (int) $payment['id'])) ?>"
                       class="btn btn-sm btn-outline-danger mt-1">Kelola pembayaran</a>
                <?php else: ?>
                    <p class="small text-muted mb-0">Data pembayaran tidak ditemukan.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Pengiriman -->
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <h2 class="h6 mb-3">Pengiriman</h2>
                <?php if ($delivery): ?>
                    <p class="mb-1"><strong>Metode:</strong> <?= $metodeKirim === 'Pickup' ? 'Ambil di warung' : 'Delivery' ?></p>
                    <p class="mb-1"><strong>Status:</strong> <?= status_badge($delivery['delivery_status']) ?></p>
                    <p class="mb-1"><strong>Penerima:</strong> <?= e($delivery['recipient_name']) ?></p>
                    <?php if ($metodeKirim === 'Delivery'): ?>
                        <p class="mb-1 small"><?= nl2br(e((string) $delivery['address'])) ?></p>
                        <?php if (!empty($delivery['courier_type'])): ?>
                            <p class="mb-1 small">Kurir: <?= e($delivery['courier_type']) ?></p>
                        <?php endif; ?>
                    <?php endif; ?>
                    <a href="<?= e(url('admin/deliveries/edit.php?id=' . (int) $delivery['id'])) ?>"
                       class="btn btn-sm btn-outline-danger mt-1">Kelola pengiriman</a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Batalkan -->
        <?php if ($bisaBatal): ?>
            <div class="card border-danger border-opacity-50 shadow-sm">
                <div class="card-body">
                    <h2 class="h6 text-danger mb-3">Batalkan Pesanan</h2>
                    <form method="post" action="<?= e(url('admin/orders/update-status.php')) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $order['id'] ?>">
                        <input type="hidden" name="action" value="cancel">

                        <div class="form-check mb-1">
                            <input class="form-check-input" type="checkbox" id="restore_stock" name="restore_stock"
                                   <?= $order['order_status'] === 'Pending' ? 'checked' : '' ?>>
                            <label class="form-check-label small" for="restore_stock">Kembalikan stok bahan</label>
                        </div>
                        <div class="form-text mb-2">Hilangkan centang bila bahan sudah diolah.</div>

                        <?php if ($statusBayar === 'Lunas'): ?>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" id="refund" name="refund">
                                <label class="form-check-label small" for="refund">
                                    Tandai pembayaran sebagai <em>Dikembalikan</em> (dana sudah dikembalikan ke pelanggan)</label>
                            </div>
                        <?php endif; ?>

                        <button type="submit" class="btn btn-outline-danger btn-sm"
                                data-confirm="Batalkan pesanan <?= e($order['order_code']) ?>? Tindakan ini tidak dapat dibatalkan.">
                            <i class="fa-solid fa-ban me-1"></i> Batalkan pesanan
                        </button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>