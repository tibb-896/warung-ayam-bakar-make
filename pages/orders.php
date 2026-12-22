<?php
// =====================================================
// pages/orders.php
// Riwayat pesanan milik pelanggan yang login,
// dengan filter status dan pagination.
// =====================================================
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/order_functions.php';

require_customer();

$pdo        = db();
$customerId = current_customer_id();
$perPage    = 10;

// ---------- Parameter ----------
$status = clean_input($_GET['status'] ?? '');
if (!in_array($status, ORDER_STATUSES, true)) {
    $status = '';   // status tidak dikenal diabaikan
}
$page = max(1, (int) ($_GET['page'] ?? 1));

// ---------- Jumlah pesanan per status (untuk tab) ----------
$stmt = $pdo->prepare('SELECT order_status, COUNT(*) AS jumlah FROM orders WHERE customer_id = ? GROUP BY order_status');
$stmt->execute([$customerId]);
$perStatus = array_column($stmt->fetchAll(), 'jumlah', 'order_status');
$semua     = (int) array_sum($perStatus);

// ---------- Total untuk pagination ----------
$where  = 'o.customer_id = ?';
$params = [$customerId];
if ($status !== '') {
    $where   .= ' AND o.order_status = ?';
    $params[] = $status;
}

$stmt = $pdo->prepare("SELECT COUNT(*) FROM orders o WHERE $where");
$stmt->execute($params);
$totalItems = (int) $stmt->fetchColumn();

$totalPages = max(1, (int) ceil($totalItems / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;

// ---------- Data halaman ini ----------
$stmt = $pdo->prepare(
    "SELECT o.id, o.order_code, o.order_status, o.total_amount, o.created_at,
            p.method AS payment_method, p.payment_status, d.delivery_method,
            (SELECT COALESCE(SUM(od.quantity), 0) FROM order_details od WHERE od.order_id = o.id) AS total_porsi
       FROM orders o
       LEFT JOIN payments p ON p.order_id = o.id
       LEFT JOIN deliveries d ON d.order_id = o.id
      WHERE $where
      ORDER BY o.created_at DESC, o.id DESC
      LIMIT $perPage OFFSET $offset"
);
$stmt->execute($params);
$orders = $stmt->fetchAll();

// Pembuat URL yang mempertahankan filter status
$makeUrl = function (array $override = []) use ($status): string {
    $params = array_filter(array_merge(['status' => $status], $override), fn($v) => $v !== '' && $v !== null);
    $qs     = http_build_query($params);
    return url('pages/orders.php') . ($qs !== '' ? '?' . $qs : '');
};

$pageTitle = 'Riwayat Pesanan';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <h1 class="h3 mb-3"><i class="fa-solid fa-receipt me-2 brand-text"></i>Riwayat Pesanan</h1>

    <!-- Tab status -->
    <div class="d-flex flex-wrap gap-2 mb-3">
        <a href="<?= e($makeUrl(['status' => '', 'page' => null])) ?>"
           class="btn btn-sm <?= $status === '' ? 'btn-brand' : 'btn-outline-danger' ?>">Semua (<?= $semua ?>)</a>
        <?php foreach (ORDER_STATUSES as $namaStatus): ?>
            <a href="<?= e($makeUrl(['status' => $namaStatus, 'page' => null])) ?>"
               class="btn btn-sm <?= $status === $namaStatus ? 'btn-brand' : 'btn-outline-danger' ?>">
                <?= e($namaStatus) ?> (<?= (int) ($perStatus[$namaStatus] ?? 0) ?>)
            </a>
        <?php endforeach; ?>
    </div>

    <?php if ($orders): ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Nomor Pesanan</th>
                        <th>Tanggal</th>
                        <th class="text-center">Porsi</th>
                        <th class="text-end">Total</th>
                        <th>Pesanan</th>
                        <th>Pembayaran</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($orders as $order): ?>
                    <tr>
                        <td class="fw-semibold"><?= e($order['order_code']) ?></td>
                        <td class="small"><?= e(format_tanggal($order['created_at'])) ?></td>
                        <td class="text-center"><?= (int) $order['total_porsi'] ?></td>
                        <td class="text-end"><?= e(format_rupiah($order['total_amount'])) ?></td>
                        <td><?= status_badge($order['order_status']) ?></td>
                        <td>
                            <span class="small"><?= e((string) $order['payment_method']) ?></span><br>
                            <?= status_badge((string) ($order['payment_status'] ?? 'Belum Dibayar')) ?>
                        </td>
                        <td class="text-end">
                            <a href="<?= e(url('pages/order-detail.php?code=' . urlencode($order['order_code']))) ?>"
                               class="btn btn-sm btn-outline-danger">Detail</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
            <nav aria-label="Halaman riwayat">
                <ul class="pagination justify-content-center flex-wrap">
                    <li class="page-item<?= $page <= 1 ? ' disabled' : '' ?>">
                        <a class="page-link" href="<?= e($makeUrl(['page' => $page > 2 ? $page - 1 : null])) ?>">&laquo;</a>
                    </li>
                    <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                        <li class="page-item<?= $i === $page ? ' active' : '' ?>">
                            <a class="page-link" href="<?= e($makeUrl(['page' => $i > 1 ? $i : null])) ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item<?= $page >= $totalPages ? ' disabled' : '' ?>">
                        <a class="page-link" href="<?= e($makeUrl(['page' => $page + 1])) ?>">&raquo;</a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>

    <?php else: ?>
        <div class="text-center py-5">
            <i class="fa-solid fa-receipt fa-3x text-muted mb-3"></i>
            <p class="mb-3"><?= $status !== '' ? 'Tidak ada pesanan dengan status ini.' : 'Anda belum pernah membuat pesanan.' ?></p>
            <a href="<?= e(url('pages/products.php')) ?>" class="btn btn-brand">Lihat Menu</a>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>