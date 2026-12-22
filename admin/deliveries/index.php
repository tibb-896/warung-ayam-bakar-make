<?php
// =====================================================
// admin/deliveries/index.php
// Daftar pengiriman/pickup: metode, biaya, status, kurir.
// =====================================================
require_once __DIR__ . '/../includes/admin_functions.php';
require_once __DIR__ . '/../../includes/order_functions.php';

$pdo     = db();
$perPage = 10;

$statusKirim = ['Menunggu', 'Disiapkan', 'Dikirim', 'Terkirim', 'Diambil'];

$metode = clean_input($_GET['method'] ?? '');
$status = clean_input($_GET['status'] ?? '');
$page   = max(1, (int) ($_GET['page'] ?? 1));
if (!in_array($metode, DELIVERY_METHODS, true)) { $metode = ''; }
if (!in_array($status, $statusKirim, true))     { $status = ''; }

$where  = ['1 = 1'];
$params = [];
if ($metode !== '') { $where[] = 'd.delivery_method = ?'; $params[] = $metode; }
if ($status !== '') { $where[] = 'd.delivery_status = ?'; $params[] = $status; }
$whereSql = implode(' AND ', $where);

$stmt = $pdo->prepare("SELECT COUNT(*) FROM deliveries d WHERE $whereSql");
$stmt->execute($params);
$totalItems = (int) $stmt->fetchColumn();

$totalPages = max(1, (int) ceil($totalItems / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;

$stmt = $pdo->prepare(
    "SELECT d.id, d.delivery_method, d.recipient_name, d.phone, d.address, d.delivery_fee,
            d.delivery_status, d.courier_type, o.id AS order_id, o.order_code, o.order_status
       FROM deliveries d
       JOIN orders o ON o.id = d.order_id
      WHERE $whereSql
      ORDER BY o.created_at DESC, d.id DESC
      LIMIT $perPage OFFSET $offset"
);
$stmt->execute($params);
$deliveries = $stmt->fetchAll();

$makeUrl = function (array $override = []) use ($metode, $status): string {
    $p  = array_filter(array_merge(['method' => $metode, 'status' => $status], $override), fn($v) => $v !== '' && $v !== null);
    $qs = http_build_query($p);
    return url('admin/deliveries/index.php') . ($qs !== '' ? '?' . $qs : '');
};

$pageTitle = 'Pengiriman';
require_once __DIR__ . '/../includes/header.php';
?>

<h1 class="h4 mb-3">Manajemen Pengiriman</h1>

<form method="get" action="<?= e(url('admin/deliveries/index.php')) ?>" class="row g-2 mb-3">
    <div class="col-md-3">
        <select name="method" class="form-select" aria-label="Metode">
            <option value="">Semua metode</option>
            <option value="Pickup" <?= $metode === 'Pickup' ? 'selected' : '' ?>>Ambil di warung</option>
            <option value="Delivery" <?= $metode === 'Delivery' ? 'selected' : '' ?>>Delivery</option>
        </select>
    </div>
    <div class="col-md-3">
        <select name="status" class="form-select" aria-label="Status pengiriman">
            <option value="">Semua status</option>
            <?php foreach ($statusKirim as $s): ?>
                <option value="<?= e($s) ?>" <?= $s === $status ? 'selected' : '' ?>><?= e($s) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-3 d-flex gap-2">
        <button class="btn btn-brand" type="submit"><i class="fa-solid fa-filter me-1"></i> Terapkan</button>
        <a href="<?= e(url('admin/deliveries/index.php')) ?>" class="btn btn-outline-secondary">Reset</a>
    </div>
</form>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <?php if ($deliveries): ?>
            <div class="table-responsive">
                <table class="table table-hover table-admin align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Pesanan</th><th>Penerima</th><th>Metode</th><th>Alamat</th>
                            <th class="text-end">Biaya</th><th>Kurir</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($deliveries as $dv): ?>
                        <tr>
                            <td>
                                <a href="<?= e(url('admin/orders/detail.php?id=' . (int) $dv['order_id'])) ?>" class="fw-semibold">
                                    <?= e($dv['order_code']) ?></a>
                                <?php if ($dv['order_status'] === 'Dibatalkan'): ?><span class="badge bg-danger">Dibatalkan</span><?php endif; ?>
                            </td>
                            <td><?= e($dv['recipient_name']) ?><div class="small text-muted"><?= e($dv['phone']) ?></div></td>
                            <td><?= $dv['delivery_method'] === 'Delivery' ? 'Delivery' : 'Ambil di warung' ?></td>
                            <td class="small"><?= $dv['address'] ? e(mb_strimwidth((string) $dv['address'], 0, 50, '...')) : '<span class="text-muted">&ndash;</span>' ?></td>
                            <td class="text-end"><?= e(format_rupiah($dv['delivery_fee'])) ?></td>
                            <td class="small"><?= $dv['courier_type'] ? e($dv['courier_type']) : '<span class="text-muted">&ndash;</span>' ?></td>
                            <td><?= status_badge($dv['delivery_status']) ?></td>
                            <td class="text-end">
                                <a href="<?= e(url('admin/deliveries/edit.php?id=' . (int) $dv['id'])) ?>"
                                   class="btn btn-sm btn-outline-danger">Kelola</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($totalPages > 1): ?>
                <nav class="mt-3" aria-label="Halaman pengiriman">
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
            <p class="small text-muted mt-2 mb-0">Total <?= $totalItems ?> data. Status pengiriman mengikuti status pesanan.</p>
        <?php else: ?>
            <p class="text-muted text-center py-4 mb-0">Tidak ada data pengiriman.</p>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>