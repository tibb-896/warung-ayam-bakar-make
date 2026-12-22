<?php
// =====================================================
// admin/returns/detail.php
// Tinjau satu pengajuan komplain: alasan, foto, item, lalu beri status dan tanggapan.
// Dibuka lewat: detail.php?id=1
// =====================================================
require_once __DIR__ . '/_helpers.php';

$pdo  = db();
$id   = (int) ($_GET['id'] ?? 0);
$self = 'admin/returns/detail.php?id=' . $id;

// ---------- Proses simpan ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf($self);
    $hasil = update_return($id, clean_input($_POST['status'] ?? ''), clean_input($_POST['admin_response'] ?? ''));
    set_flash($hasil['success'] ? 'success' : 'danger', $hasil['message']);
    redirect($self);
}

// ---------- Data ----------
$stmt = $pdo->prepare(
    'SELECT r.*, o.order_code, o.total_amount, o.order_status, o.completed_at,
            cu.id AS customer_id, cu.name AS customer_name, cu.phone AS customer_phone, cu.email AS customer_email,
            p.id AS payment_id, p.method AS payment_method, p.payment_status
       FROM returns r
       JOIN orders o     ON o.id = r.order_id
       JOIN customers cu ON cu.id = r.customer_id
       LEFT JOIN payments p ON p.order_id = o.id
      WHERE r.id = ? LIMIT 1'
);
$stmt->execute([$id]);
$ret = $stmt->fetch();

if (!$ret) {
    set_flash('danger', 'Pengajuan tidak ditemukan.');
    redirect('admin/returns/index.php');
}

$stmt = $pdo->prepare(
    'SELECT od.product_name, od.unit_price, od.quantity AS dipesan, rd.quantity AS dikomplain, rd.note
       FROM return_details rd JOIN order_details od ON od.id = rd.order_detail_id
      WHERE rd.return_id = ?'
);
$stmt->execute([$id]);
$items = $stmt->fetchAll();

$nilaiKomplain = 0.0;
foreach ($items as $it) {
    $nilaiKomplain += (float) $it['unit_price'] * (int) $it['dikomplain'];
}

$pilihanStatus = return_transitions()[$ret['status']] ?? [];
$final         = $pilihanStatus === [];
$wa            = whatsapp_url($ret['customer_phone']);

$pageTitle = 'Detail Komplain';
require_once __DIR__ . '/../includes/header.php';
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb small">
        <li class="breadcrumb-item"><a href="<?= e(url('admin/returns/index.php')) ?>">Komplain</a></li>
        <li class="breadcrumb-item active" aria-current="page">#<?= (int) $ret['id'] ?></li>
    </ol>
</nav>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h1 class="h4 mb-0"><?= e($ret['return_type']) ?> <?= return_badge($ret['status']) ?></h1>
    <a href="<?= e(url('admin/orders/detail.php?id=' . (int) $ret['order_id'])) ?>" class="btn btn-sm btn-outline-secondary">
        <i class="fa-solid fa-receipt me-1"></i> Lihat pesanan <?= e($ret['order_code']) ?></a>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <h2 class="h6 mb-3">Alasan pelanggan</h2>
                <p class="mb-2"><?= nl2br(e($ret['reason'])) ?></p>
                <div class="small text-muted">Diajukan <?= e(format_tanggal($ret['created_at'])) ?></div>

                <?php if (!empty($ret['photo'])): ?>
                    <hr>
                    <div class="small text-muted mb-1">Foto bukti</div>
                    <a href="<?= e(UPLOAD_URL . 'returns/' . rawurlencode($ret['photo'])) ?>" target="_blank" rel="noopener">
                        <img src="<?= e(UPLOAD_URL . 'returns/' . rawurlencode($ret['photo'])) ?>" alt="Foto bukti komplain"
                             class="rounded border" style="max-width: 260px;">
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <h2 class="h6 mb-3">Item yang dikomplain</h2>
                <?php if ($items): ?>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr><th>Menu</th><th class="text-end">Harga</th><th class="text-center">Dipesan</th>
                                    <th class="text-center">Dikomplain</th><th class="text-end">Nilai</th></tr>
                            </thead>
                            <tbody>
                            <?php foreach ($items as $it): ?>
                                <tr>
                                    <td><?= e($it['product_name']) ?>
                                        <?php if (!empty($it['note'])): ?><div class="small text-muted"><?= e($it['note']) ?></div><?php endif; ?></td>
                                    <td class="text-end"><?= e(format_rupiah($it['unit_price'])) ?></td>
                                    <td class="text-center"><?= (int) $it['dipesan'] ?></td>
                                    <td class="text-center"><?= (int) $it['dikomplain'] ?></td>
                                    <td class="text-end"><?= e(format_rupiah((float) $it['unit_price'] * (int) $it['dikomplain'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr class="fw-semibold"><td colspan="4" class="text-end">Perkiraan nilai komplain</td>
                                    <td class="text-end"><?= e(format_rupiah($nilaiKomplain)) ?></td></tr>
                            </tfoot>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="small text-muted mb-0">Tidak ada rincian item.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h2 class="h6 mb-3">Tanggapan admin</h2>

                <?php if ($ret['status'] === 'Disetujui' && $ret['return_type'] === 'Pengembalian Dana' && $ret['payment_id']): ?>
                    <div class="alert alert-info small">
                        Pengajuan pengembalian dana disetujui. Catat refund di halaman pembayaran
                        (status pembayaran saat ini: <strong><?= e($ret['payment_status']) ?></strong>).
                        <a href="<?= e(url('admin/payments/detail.php?id=' . (int) $ret['payment_id'])) ?>" class="alert-link">Buka pembayaran</a>.
                    </div>
                <?php endif; ?>

                <?php if ($final): ?>
                    <p class="mb-1"><?= $ret['admin_response'] ? nl2br(e($ret['admin_response'])) : '<span class="text-muted">Tidak ada tanggapan.</span>' ?></p>
                    <div class="small text-muted">
                        Pengajuan sudah final<?= $ret['resolved_at'] ? ' (' . e(format_tanggal($ret['resolved_at'])) . ')' : '' ?>.
                    </div>
                <?php else: ?>
                    <form method="post" action="<?= e(url('admin/returns/detail.php?id=' . $id)) ?>">
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="<?= e($ret['status']) ?>"><?= e($ret['status']) ?> (tetap)</option>
                                <?php foreach ($pilihanStatus as $s): ?>
                                    <option value="<?= e($s) ?>"><?= e($s) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="admin_response" class="form-label">Tanggapan untuk pelanggan</label>
                            <textarea class="form-control" id="admin_response" name="admin_response" rows="4"
                                      maxlength="1000"><?= e((string) $ret['admin_response']) ?></textarea>
                            <div class="form-text">Wajib diisi saat menyetujui atau menolak. Pelanggan dapat membaca tanggapan ini.</div>
                        </div>
                        <button type="submit" class="btn btn-brand"><i class="fa-solid fa-floppy-disk me-1"></i> Simpan</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <h2 class="h6 mb-3">Pelanggan</h2>
                <p class="mb-1"><i class="fa-regular fa-user me-2"></i><?= e($ret['customer_name']) ?></p>
                <?php if ($ret['customer_phone']): ?>
                    <p class="mb-1"><i class="fa-solid fa-phone me-2"></i><?= e($ret['customer_phone']) ?></p>
                <?php endif; ?>
                <?php if ($ret['customer_email']): ?>
                    <p class="mb-2"><i class="fa-regular fa-envelope me-2"></i><?= e($ret['customer_email']) ?></p>
                <?php endif; ?>
                <div class="d-flex gap-2 flex-wrap">
                    <?php if ($wa): ?>
                        <a href="<?= e($wa) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-success">
                            <i class="fa-brands fa-whatsapp me-1"></i> WhatsApp</a>
                    <?php endif; ?>
                    <a href="<?= e(url('admin/customers/detail.php?id=' . (int) $ret['customer_id'])) ?>"
                       class="btn btn-sm btn-outline-secondary">Profil</a>
                </div>
            </div>
        </div>
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h2 class="h6 mb-3">Pesanan</h2>
                <div class="d-flex justify-content-between small mb-1"><span>Nomor</span><span><?= e($ret['order_code']) ?></span></div>
                <div class="d-flex justify-content-between small mb-1"><span>Status</span><span><?= status_badge($ret['order_status']) ?></span></div>
                <div class="d-flex justify-content-between small mb-1"><span>Total</span><span><?= e(format_rupiah($ret['total_amount'])) ?></span></div>
                <div class="d-flex justify-content-between small mb-1"><span>Pembayaran</span>
                    <span><?= e((string) $ret['payment_method']) ?> <?= $ret['payment_status'] ? status_badge($ret['payment_status']) : '' ?></span></div>
                <div class="d-flex justify-content-between small"><span>Selesai</span><span><?= e(format_tanggal($ret['completed_at'])) ?></span></div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
