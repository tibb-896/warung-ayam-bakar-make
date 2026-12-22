<?php
// =====================================================
// admin/returns/index.php
// Daftar pengajuan komplain / penukaran / pengembalian dana dari pelanggan.
// =====================================================
require_once __DIR__ . '/_helpers.php';

$pdo     = db();
$perPage = 10;
$self    = 'admin/returns/index.php';

$status = clean_input($_GET['status'] ?? '');
$tipe   = clean_input($_GET['type'] ?? '');
$q      = mb_substr(clean_input($_GET['q'] ?? ''), 0, 60);
$page   = max(1, (int) ($_GET['page'] ?? 1));

if (!in_array($status, RETURN_STATUSES, true))                    { $status = ''; }
if (!in_array($tipe, ['Penukaran', 'Pengembalian Dana'], true))   { $tipe   = ''; }

$where  = ['1 = 1'];
$params = [];
if ($status !== '') { $where[] = 'r.status = ?';      $params[] = $status; }
if ($tipe !== '')   { $where[] = 'r.return_type = ?'; $params[] = $tipe; }
if ($q !== '') {
    $like    = '%' . addcslashes($q, '%_\\') . '%';
    $where[] = '(o.order_code LIKE ? OR cu.name LIKE ?)';
    array_push($params, $like, $like);
}
$whereSql = implode(' AND ', $where);
$dasar    = 'FROM returns r JOIN orders o ON o.id = r.order_id JOIN customers cu ON cu.id = r.customer_id';

$stmt = $pdo->prepare("SELECT COUNT(*) $dasar WHERE $whereSql");
$stmt->execute($params);
$totalItems = (int) $stmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalItems / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;

$stmt = $pdo->prepare(
    "SELECT r.id, r.return_type, r.status, r.reason, r.created_at, o.id AS order_id, o.order_code, cu.name AS customer_name
       $dasar WHERE $whereSql
      ORDER BY (r.status = 'Diajukan') DESC, r.created_at DESC, r.id DESC
      LIMIT $perPage OFFSET $offset"
);
$stmt->execute($params);
$daftar = $stmt->fetchAll();

$ringkasan = $pdo->query('SELECT status, COUNT(*) AS n FROM returns GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
$buatUrl   = fn(int $h): string => admin_url_with($self, ['status' => $status, 'type' => $tipe, 'q' => $q, 'page' => $h > 1 ? $h : null]);

$pageTitle = 'Komplain';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h1 class="h4 mb-0">Komplain &amp; Penukaran</h1>
</div>

<div class="row g-3 mb-3">
    <?php foreach (RETURN_STATUSES as $s): ?>
        <div class="col-6 col-md">
            <a href="<?= e(admin_url_with($self, ['status' => $s])) ?>" class="text-decoration-none">
                <div class="card stat-card h-100">
                    <div class="card-body py-2">
                        <div class="small text-muted"><?= e($s) ?></div>
                        <div class="stat-value text-dark"><?= (int) ($ringkasan[$s] ?? 0) ?></div>
                    </div>
                </div>
            </a>
        </div>
    <?php endforeach; ?>
</div>

<form method="get" class="row g-2 mb-3">
    <div class="col-md-4">
        <input type="search" name="q" class="form-control" placeholder="Cari nomor pesanan atau nama pelanggan"
               value="<?= e($q) ?>" aria-label="Cari">
    </div>
    <div class="col-md-3">
        <select name="status" class="form-select" aria-label="Filter status">
            <option value="">Semua status</option>
            <?php foreach (RETURN_STATUSES as $s): ?>
                <option value="<?= e($s) ?>"<?= $status === $s ? ' selected' : '' ?>><?= e($s) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-3">
        <select name="type" class="form-select" aria-label="Filter jenis">
            <option value="">Semua jenis</option>
            <option value="Penukaran"<?= $tipe === 'Penukaran' ? ' selected' : '' ?>>Penukaran</option>
            <option value="Pengembalian Dana"<?= $tipe === 'Pengembalian Dana' ? ' selected' : '' ?>>Pengembalian Dana</option>
        </select>
    </div>
    <div class="col-md-2 d-flex gap-2">
        <button class="btn btn-brand" type="submit"><i class="fa-solid fa-magnifying-glass"></i></button>
        <a class="btn btn-outline-secondary" href="<?= e(url($self)) ?>">Reset</a>
    </div>
</form>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <?php if ($daftar): ?>
            <div class="table-responsive">
                <table class="table table-hover table-admin align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Pesanan</th><th>Pelanggan</th><th>Jenis</th><th>Alasan</th><th>Status</th><th>Diajukan</th><th class="text-end">Aksi</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($daftar as $r): ?>
                        <tr>
                            <td><a href="<?= e(url('admin/orders/detail.php?id=' . (int) $r['order_id'])) ?>"><?= e($r['order_code']) ?></a></td>
                            <td><?= e($r['customer_name']) ?></td>
                            <td><?= e($r['return_type']) ?></td>
                            <td class="small"><?= e(ringkas_teks($r['reason'], 60)) ?></td>
                            <td><?= return_badge($r['status']) ?></td>
                            <td class="small text-nowrap"><?= e(format_tanggal($r['created_at'])) ?></td>
                            <td class="text-end">
                                <a href="<?= e(url('admin/returns/detail.php?id=' . (int) $r['id'])) ?>"
                                   class="btn btn-sm btn-outline-secondary">Tinjau</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="mt-3"><?= admin_pagination($page, $totalPages, $buatUrl) ?></div>
        <?php else: ?>
            <p class="text-muted text-center py-4 mb-0">Belum ada pengajuan<?= ($status !== '' || $tipe !== '' || $q !== '') ? ' yang sesuai filter' : '' ?>.</p>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
