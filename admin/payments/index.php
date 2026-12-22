<?php
// =====================================================
// admin/payments/index.php
// Daftar pembayaran. Yang "Menunggu Verifikasi" ditampilkan paling atas.
// =====================================================
require_once __DIR__ . '/../includes/admin_functions.php';
require_once __DIR__ . '/../../includes/order_functions.php';

$pdo     = db();
$perPage = 10;

$status = clean_input($_GET['status'] ?? '');
$metode = clean_input($_GET['method'] ?? '');
$page   = max(1, (int) ($_GET['page'] ?? 1));
if (!in_array($status, PAYMENT_STATUSES, true)) { $status = ''; }
if (!in_array($metode, PAYMENT_METHODS, true))  { $metode = ''; }

$where  = ['1 = 1'];
$params = [];
if ($status !== '') { $where[] = 'p.payment_status = ?'; $params[] = $status; }
if ($metode !== '') { $where[] = 'p.method = ?';         $params[] = $metode; }
$whereSql = implode(' AND ', $where);

$stmt = $pdo->prepare("SELECT COUNT(*) FROM payments p WHERE $whereSql");
$stmt->execute($params);
$totalItems = (int) $stmt->fetchColumn();

$totalPages = max(1, (int) ceil($totalItems / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;

$stmt = $pdo->prepare(
    "SELECT p.id, p.method, p.amount, p.payment_status, p.proof_image, p.created_at, p.paid_at,
            o.id AS order_id, o.order_code, o.order_status, cu.name AS customer_name
       FROM payments p
       JOIN orders o ON o.id = p.order_id
       JOIN customers cu ON cu.id = o.customer_id
      WHERE $whereSql
      ORDER BY (p.payment_status = 'Menunggu Verifikasi') DESC, p.created_at DESC, p.id DESC
      LIMIT $perPage OFFSET $offset"
);
$stmt->execute($params);
$payments = $stmt->fetchAll();

$makeUrl = function (array $override = []) use ($status, $metode): string {
    $p  = array_filter(array_merge(['status' => $status, 'method' => $metode], $override), fn($v) => $v !== '' && $v !== null);
    $qs = http_build_query($p);
    return url('admin/payments/index.php') . ($qs !== '' ? '?' . $qs : '');
};

$pageTitle = 'Pembayaran';
require_once __DIR__ . '/../includes/header.php';
?>

<h1 class="h4 mb-3">Manajemen Pembayaran</h1>

<form method="get" action="<?= e(url('admin/payments/index.php')) ?>" class="row g-2 mb-3">
    <div class="col-md-4">
        <select name="status" class="form-select" aria-label="Status pembayaran">
            <option value="">Semua status</option>
            <?php foreach (PAYMENT_STATUSES as $s): ?>
                <option value="<?= e($s) ?>" <?= $s === $status ? 'selected' : '' ?>><?= e($s) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-3">
        <select name="method" class="form-select" aria-label="Metode">
            <option value="">Semua metode</option>
            <?php foreach (PAYMENT_METHODS as $m): ?>
                <option value="<?= e($m) ?>" <?= $m === $metode ? 'selected' : '' ?>><?= e($m) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-3 d-flex gap-2">
        <button class="btn btn-brand" type="submit"><i class="fa-solid fa-filter me-1"></i> Terapkan</button>
        <a href="<?= e(url('admin/payments/index.php')) ?>" class="btn btn-outline-secondary">Reset</a>
    </div>
</form>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <?php if ($payments): ?>
            <div class="table-responsive">
                <table class="table table-hover table-admin align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Pesanan</th><th>Pelanggan</th><th>Metode</th><th class="text-end">Jumlah</th>
                            <th class="text-center">Bukti</th><th>Status</th><th>Dibuat</th><th></th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($payments as $by): ?>
                        <tr>
                            <td>
                                <a href="<?= e(url('admin/orders/detail.php?id=' . (int) $by['order_id'])) ?>" class="fw-semibold">
                                    <?= e($by['order_code']) ?></a>
                                <?php if ($by['order_status'] === 'Dibatalkan'): ?>
                                    <span class="badge bg-danger">Dibatalkan</span>
                                <?php endif; ?>
                            </td>
                            <td><?= e($by['customer_name']) ?></td>
                            <td><?= e($by['method']) ?></td>
                            <td class="text-end"><?= e(format_rupiah($by['amount'])) ?></td>
                            <td class="text-center">
                                <?php if (!empty($by['proof_image'])): ?>
                                    <a href="<?= e(UPLOAD_URL . 'payments/' . rawurlencode($by['proof_image'])) ?>" target="_blank" rel="noopener"
                                       title="Lihat bukti"><i class="fa-solid fa-image"></i></a>
                                <?php else: ?>
                                    <span class="text-muted">&ndash;</span>
                                <?php endif; ?>
                            </td>
                            <td><?= status_badge($by['payment_status']) ?></td>
                            <td class="small"><?= e(format_tanggal($by['created_at'])) ?></td>
                            <td class="text-end">
                                <a href="<?= e(url('admin/payments/detail.php?id=' . (int) $by['id'])) ?>"
                                   class="btn btn-sm btn-outline-danger">Kelola</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($totalPages > 1): ?>
                <nav class="mt-3" aria-label="Halaman pembayaran">
                    <ul class="pagination justify-content-center flex-wrap mb-0">
                        <li class="page-item<?= $page <= 1 ? ' disabled' : '' ?>">
                            <a class="page-link" href="<?= e($makeUrl(['page' => $page > 2 ? $page - 1 : null])) ?>">&laquo;</a></li>
                        <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                            <li class="page-item<?= $i === $page ? ' active' : '' ?>">
                                <a class="page-link" href="<?= e($makeUrl(['page' => $i > 1 ? $i : null])) ?>"><?= $i ?></a></li>
                        <?php endfor; ?>
                        <li class="page-item<?= $page >= $totalPages ? ' disabled' : '' ?>">
                            <a class="page-link" href="<?= e($makeUrl(['page' => $page + 1])) ?>">&raquo;</a></li>
                    </ul>
                </nav>
            <?php endif; ?>
            <p class="small text-muted mt-2 mb-0">Total <?= $totalItems ?> pembayaran.</p>
        <?php else: ?>
            <p class="text-muted text-center py-4 mb-0">Tidak ada data pembayaran.</p>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>