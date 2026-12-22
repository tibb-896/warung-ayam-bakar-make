<?php
// =====================================================
// admin/orders/index.php
// Daftar pesanan masuk: cari, filter status/pembayaran/pengiriman/tanggal, pagination.
// =====================================================
require_once __DIR__ . '/../includes/admin_functions.php';
require_once __DIR__ . '/../../includes/order_functions.php';

$pdo     = db();
$perPage = 10;

// ---------- Parameter (semua divalidasi) ----------
$q      = mb_substr(clean_input($_GET['q'] ?? ''), 0, 60);
$status = clean_input($_GET['status'] ?? '');
$bayar  = clean_input($_GET['payment'] ?? '');
$kirim  = clean_input($_GET['delivery'] ?? '');
$dari   = clean_input($_GET['from'] ?? '');
$sampai = clean_input($_GET['to'] ?? '');
$page   = max(1, (int) ($_GET['page'] ?? 1));

if (!in_array($status, ORDER_STATUSES, true))    { $status = ''; }
if (!in_array($bayar, PAYMENT_STATUSES, true))   { $bayar  = ''; }
if (!in_array($kirim, DELIVERY_METHODS, true))   { $kirim  = ''; }

$tanggalValid = function (string $tgl): bool {
    return (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl)
        && checkdate((int) substr($tgl, 5, 2), (int) substr($tgl, 8, 2), (int) substr($tgl, 0, 4));
};
if (!$tanggalValid($dari))   { $dari   = ''; }
if (!$tanggalValid($sampai)) { $sampai = ''; }

// ---------- Kondisi ----------
$where  = ['1 = 1'];
$params = [];
if ($q !== '') {
    $like     = '%' . addcslashes($q, '%_\\') . '%';
    $where[]  = '(o.order_code LIKE ? OR cu.name LIKE ? OR d.phone LIKE ?)';
    array_push($params, $like, $like, $like);
}
if ($status !== '') { $where[] = 'o.order_status = ?';   $params[] = $status; }
if ($bayar !== '')  { $where[] = 'p.payment_status = ?'; $params[] = $bayar; }
if ($kirim !== '')  { $where[] = 'd.delivery_method = ?'; $params[] = $kirim; }
if ($dari !== '')   { $where[] = 'DATE(o.created_at) >= ?'; $params[] = $dari; }
if ($sampai !== '') { $where[] = 'DATE(o.created_at) <= ?'; $params[] = $sampai; }
$whereSql = implode(' AND ', $where);

$dasar = 'FROM orders o
          JOIN customers cu ON cu.id = o.customer_id
          LEFT JOIN payments p ON p.order_id = o.id
          LEFT JOIN deliveries d ON d.order_id = o.id';

$stmt = $pdo->prepare("SELECT COUNT(*) $dasar WHERE $whereSql");
$stmt->execute($params);
$totalItems = (int) $stmt->fetchColumn();

$totalPages = max(1, (int) ceil($totalItems / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;

$stmt = $pdo->prepare(
    "SELECT o.id, o.order_code, o.order_status, o.total_amount, o.created_at,
            cu.name AS customer_name, p.method AS payment_method, p.payment_status, d.delivery_method,
            (SELECT COALESCE(SUM(od.quantity), 0) FROM order_details od WHERE od.order_id = o.id) AS porsi
       $dasar
      WHERE $whereSql
      ORDER BY o.created_at DESC, o.id DESC
      LIMIT $perPage OFFSET $offset"
);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$filters = ['q' => $q, 'status' => $status, 'payment' => $bayar, 'delivery' => $kirim, 'from' => $dari, 'to' => $sampai];
$makeUrl = function (array $override = []) use ($filters): string {
    $p  = array_filter(array_merge($filters, $override), fn($v) => $v !== '' && $v !== null);
    $qs = http_build_query($p);
    return url('admin/orders/index.php') . ($qs !== '' ? '?' . $qs : '');
};

$pageTitle = 'Pesanan';
require_once __DIR__ . '/../includes/header.php';
?>

<h1 class="h4 mb-3">Manajemen Pesanan</h1>

<form method="get" action="<?= e(url('admin/orders/index.php')) ?>" class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <div class="row g-2">
            <div class="col-md-4">
                <input type="search" class="form-control" name="q" value="<?= e($q) ?>" maxlength="60"
                       placeholder="Cari nomor pesanan, nama, atau telepon">
            </div>
            <div class="col-6 col-md-2">
                <select name="status" class="form-select" aria-label="Status pesanan">
                    <option value="">Semua status</option>
                    <?php foreach (ORDER_STATUSES as $s): ?>
                        <option value="<?= e($s) ?>" <?= $s === $status ? 'selected' : '' ?>><?= e($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-3">
                <select name="payment" class="form-select" aria-label="Status pembayaran">
                    <option value="">Semua pembayaran</option>
                    <?php foreach (PAYMENT_STATUSES as $s): ?>
                        <option value="<?= e($s) ?>" <?= $s === $bayar ? 'selected' : '' ?>><?= e($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-3">
                <select name="delivery" class="form-select" aria-label="Pengiriman">
                    <option value="">Semua pengiriman</option>
                    <option value="Pickup" <?= $kirim === 'Pickup' ? 'selected' : '' ?>>Ambil di warung</option>
                    <option value="Delivery" <?= $kirim === 'Delivery' ? 'selected' : '' ?>>Delivery</option>
                </select>
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small mb-0" for="from">Dari tanggal</label>
                <input type="date" class="form-control" id="from" name="from" value="<?= e($dari) ?>">
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small mb-0" for="to">Sampai tanggal</label>
                <input type="date" class="form-control" id="to" name="to" value="<?= e($sampai) ?>">
            </div>
            <div class="col-12 col-md-6 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-brand"><i class="fa-solid fa-filter me-1"></i> Terapkan</button>
                <a href="<?= e(url('admin/orders/index.php')) ?>" class="btn btn-outline-secondary">Reset</a>
            </div>
        </div>
    </div>
</form>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <?php if ($orders): ?>
            <div class="table-responsive">
                <table class="table table-hover table-admin align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Nomor</th><th>Pelanggan</th><th>Waktu</th><th class="text-center">Porsi</th>
                            <th class="text-end">Total</th><th>Kirim</th><th>Pesanan</th><th>Pembayaran</th><th></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($orders as $po): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($po['order_code']) ?></td>
                            <td><?= e($po['customer_name']) ?></td>
                            <td class="small"><?= e(format_tanggal($po['created_at'])) ?></td>
                            <td class="text-center"><?= (int) $po['porsi'] ?></td>
                            <td class="text-end"><?= e(format_rupiah($po['total_amount'])) ?></td>
                            <td class="small"><?= $po['delivery_method'] === 'Delivery' ? 'Delivery' : 'Ambil' ?></td>
                            <td><?= status_badge($po['order_status']) ?></td>
                            <td>
                                <span class="small"><?= e((string) $po['payment_method']) ?></span><br>
                                <?= status_badge((string) ($po['payment_status'] ?? 'Belum Dibayar')) ?>
                            </td>
                            <td class="text-end">
                                <a href="<?= e(url('admin/orders/detail.php?id=' . (int) $po['id'])) ?>"
                                   class="btn btn-sm btn-outline-danger">Detail</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($totalPages > 1): ?>
                <nav class="mt-3" aria-label="Halaman pesanan">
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
            <p class="small text-muted mt-2 mb-0">Total <?= $totalItems ?> pesanan.</p>
        <?php else: ?>
            <p class="text-muted text-center py-4 mb-0">Tidak ada pesanan yang cocok.</p>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>