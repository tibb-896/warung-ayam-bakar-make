<?php
// =====================================================
// admin/payments/detail.php
// Detail satu pembayaran: lihat bukti, lalu tandai Lunas / tolak (Gagal) / refund.
// Dibuka lewat: detail.php?id=3  (id = id pembayaran)
// =====================================================
require_once __DIR__ . '/../includes/admin_functions.php';
require_once __DIR__ . '/../../includes/order_functions.php';

$pdo = db();
$id  = (int) ($_GET['id'] ?? 0);
$self = 'admin/payments/detail.php?id=' . $id;

// ---------- Proses aksi ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        set_flash('danger', 'Sesi form tidak valid. Muat ulang halaman lalu coba lagi.');
        redirect($self);
    }

    $peta   = ['verify' => 'Lunas', 'reject' => 'Gagal', 'refund' => 'Dikembalikan'];
    $action = clean_input($_POST['action'] ?? '');

    if (isset($peta[$action])) {
        $hasil = update_payment_status($id, $peta[$action], (int) $_SESSION['user_id'], clean_input($_POST['note'] ?? ''));
        set_flash($hasil['success'] ? 'success' : 'danger', $hasil['message']);
    } else {
        set_flash('danger', 'Aksi tidak dikenal.');
    }
    redirect($self);
}

// ---------- Data ----------
$stmt = $pdo->prepare(
    'SELECT p.*, o.id AS order_id, o.order_code, o.order_status, o.total_amount,
            cu.name AS customer_name, u.name AS verifier_name
       FROM payments p
       JOIN orders o ON o.id = p.order_id
       JOIN customers cu ON cu.id = o.customer_id
       LEFT JOIN users u ON u.id = p.verified_by
      WHERE p.id = ? LIMIT 1'
);
$stmt->execute([$id]);
$bayar = $stmt->fetch();

if (!$bayar) {
    set_flash('danger', 'Data pembayaran tidak ditemukan.');
    redirect('admin/payments/index.php');
}

$transisi = payment_transitions()[$bayar['payment_status']] ?? [];
$batal    = $bayar['order_status'] === 'Dibatalkan';

$pageTitle = 'Pembayaran ' . $bayar['order_code'];
require_once __DIR__ . '/../includes/header.php';
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= e(url('admin/payments/index.php')) ?>">Pembayaran</a></li>
        <li class="breadcrumb-item active" aria-current="page"><?= e($bayar['order_code']) ?></li>
    </ol>
</nav>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h1 class="h5 mb-3">Pembayaran Pesanan
                    <a href="<?= e(url('admin/orders/detail.php?id=' . (int) $bayar['order_id'])) ?>"><?= e($bayar['order_code']) ?></a></h1>

                <dl class="row mb-0">
                    <dt class="col-sm-4">Pelanggan</dt><dd class="col-sm-8"><?= e($bayar['customer_name']) ?></dd>
                    <dt class="col-sm-4">Metode</dt><dd class="col-sm-8"><?= e($bayar['method']) ?></dd>
                    <dt class="col-sm-4">Jumlah</dt><dd class="col-sm-8 fw-bold price-text"><?= e(format_rupiah($bayar['amount'])) ?></dd>
                    <dt class="col-sm-4">Status</dt><dd class="col-sm-8"><?= status_badge($bayar['payment_status']) ?></dd>
                    <dt class="col-sm-4">Pesanan</dt><dd class="col-sm-8"><?= status_badge($bayar['order_status']) ?></dd>
                    <dt class="col-sm-4">Dibuat</dt><dd class="col-sm-8"><?= e(format_tanggal($bayar['created_at'])) ?></dd>
                    <?php if ($bayar['paid_at']): ?>
                        <dt class="col-sm-4">Lunas pada</dt><dd class="col-sm-8"><?= e(format_tanggal($bayar['paid_at'])) ?></dd>
                    <?php endif; ?>
                    <?php if ($bayar['verifier_name']): ?>
                        <dt class="col-sm-4">Diproses oleh</dt><dd class="col-sm-8"><?= e($bayar['verifier_name']) ?></dd>
                    <?php endif; ?>
                    <?php if (!empty($bayar['notes'])): ?>
                        <dt class="col-sm-4">Catatan</dt><dd class="col-sm-8"><?= e($bayar['notes']) ?></dd>
                    <?php endif; ?>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <h2 class="h6 mb-3">Bukti Pembayaran</h2>
                <?php if (!empty($bayar['proof_image'])): ?>
                    <?php $urlBukti = UPLOAD_URL . 'payments/' . rawurlencode($bayar['proof_image']); ?>
                    <a href="<?= e($urlBukti) ?>" target="_blank" rel="noopener">
                        <img src="<?= e($urlBukti) ?>" alt="Bukti pembayaran" class="img-fluid rounded border" style="max-height: 340px;">
                    </a>
                    <p class="small text-muted mt-2 mb-0">Klik gambar untuk memperbesar. Cocokkan nominal dan tanggal dengan mutasi rekening/QRIS.</p>
                <?php else: ?>
                    <p class="small text-muted mb-0">
                        <?= $bayar['method'] === 'Cash' ? 'Pembayaran tunai tidak memerlukan bukti.' : 'Pelanggan belum mengunggah bukti.' ?>
                    </p>
                <?php endif; ?>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h2 class="h6 mb-3">Tindakan</h2>
                <?php if ($transisi): ?>
                    <form method="post" action="<?= e(url($self)) ?>">
                        <?= csrf_field() ?>
                        <label for="note" class="form-label small">Catatan
                            <span class="text-muted">(wajib untuk Tolak dan Refund; pelanggan dapat membaca catatan Tolak)</span></label>
                        <textarea class="form-control mb-3" id="note" name="note" rows="2" maxlength="255"></textarea>

                        <div class="d-flex flex-wrap gap-2">
                            <?php if (in_array('Lunas', $transisi, true) && !$batal): ?>
                                <button type="submit" name="action" value="verify" class="btn btn-success"
                                        data-confirm="Tandai pembayaran ini LUNAS?">
                                    <i class="fa-solid fa-circle-check me-1"></i> Tandai Lunas</button>
                            <?php endif; ?>
                            <?php if (in_array('Gagal', $transisi, true) && !$batal): ?>
                                <button type="submit" name="action" value="reject" class="btn btn-outline-danger"
                                        data-confirm="Tolak pembayaran ini? Pelanggan akan diminta mengunggah ulang bukti.">
                                    <i class="fa-solid fa-circle-xmark me-1"></i> Tolak (Gagal)</button>
                            <?php endif; ?>
                            <?php if (in_array('Dikembalikan', $transisi, true)): ?>
                                <button type="submit" name="action" value="refund" class="btn btn-outline-secondary"
                                        data-confirm="Tandai pembayaran sebagai DIKEMBALIKAN? Pastikan dana sudah dikembalikan ke pelanggan.">
                                    <i class="fa-solid fa-rotate-left me-1"></i> Tandai Dikembalikan</button>
                            <?php endif; ?>
                        </div>
                        <?php if ($batal): ?>
                            <p class="small text-muted mt-2 mb-0">Pesanan ini dibatalkan, sehingga pembayaran tidak dapat diverifikasi.</p>
                        <?php endif; ?>
                    </form>
                <?php else: ?>
                    <p class="small text-muted mb-0">Tidak ada tindakan lanjutan untuk status "<?= e($bayar['payment_status']) ?>".</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>