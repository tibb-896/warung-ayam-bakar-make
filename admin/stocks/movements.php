<?php
// =====================================================
// admin/stocks/movements.php
// Riwayat pergerakan stok: dari pesanan, pembatalan, pembelian, bahan terbuang,
// dan penyesuaian. Bisa difilter per bahan, jenis, dan tanggal.
// =====================================================
require_once __DIR__ . '/_helpers.php';

$pdo     = db();
$perPage = 15;

$jenisGerak = [
    'masuk'              => ['Stok masuk',               'success'],
    'keluar_pesanan'     => ['Keluar (pesanan)',         'danger'],
    'pembatalan_pesanan' => ['Kembali (pembatalan)',     'info'],
    'terbuang'           => ['Terbuang',                 'warning text-dark'],
    'penyesuaian'        => ['Penyesuaian',              'secondary'],
];

$stokId = (int) ($_GET['stock_id'] ?? 0);
$jenis  = clean_input($_GET['type'] ?? '');
$dari   = clean_input($_GET['from'] ?? '');
$sampai = clean_input($_GET['to'] ?? '');
$page   = max(1, (int) ($_GET['page'] ?? 1));

if (!isset($jenisGerak[$jenis])) { $jenis = ''; }
$tanggalValid = fn(string $t): bool => (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $t)
    && checkdate((int) substr($t, 5, 2), (int) substr($t, 8, 2), (int) substr($t, 0, 4));
if (!$tanggalValid($dari))   { $dari = ''; }
if (!$tanggalValid($sampai)) { $sampai = ''; }

$daftarBahan = $pdo->query('SELECT id, name FROM stocks ORDER BY name')->fetchAll();

$where  = ['1 = 1'];
$params = [];
if ($stokId > 0)    { $where[] = 'sm.stock_id = ?';           $params[] = $stokId; }
if ($jenis !== '')  { $where[] = 'sm.movement_type = ?';      $params[] = $jenis; }
if ($dari !== '')   { $where[] = 'DATE(sm.created_at) >= ?';  $params[] = $dari; }
if ($sampai !== '') { $where[] = 'DATE(sm.created_at) <= ?';  $params[] = $sampai; }
$whereSql = implode(' AND ', $where);

$stmt = $pdo->prepare("SELECT COUNT(*) FROM stock_movements sm WHERE $whereSql");
$stmt->execute($params);
$totalItems = (int) $stmt->fetchColumn();

$totalPages = max(1, (int) ceil($totalItems / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;

$stmt = $pdo->prepare(
    "SELECT sm.movement_type, sm.quantity_change, sm.stock_after, sm.note, sm.created_at,
            s.name, s.unit, o.id AS order_id, o.order_code, u.name AS user_name
       FROM stock_movements sm
       JOIN stocks s ON s.id = sm.stock_id
       LEFT JOIN orders o ON o.id = sm.order_id
       LEFT JOIN users u ON u.id = sm.created_by
      WHERE $whereSql
      ORDER BY sm.id DESC
      LIMIT $perPage OFFSET $offset"
);
$stmt->execute($params);
$gerakan = $stmt->fetchAll();

$filters = ['stock_id' => $stokId > 0 ? $stokId : '', 'type' => $jenis, 'from' => $dari, 'to' => $sampai];
$makeUrl = function (array $override = []) use ($filters): string {
    $p  = array_filter(array_merge($filters, $override), fn($v) => $v !== '' && $v !== null);
    $qs = http_build_query($p);
    return url('admin/stocks/movements.php') . ($qs !== '' ? '?' . $qs : '');
};

$pageTitle = 'Riwayat Stok';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h1 class="h4 mb-0">Riwayat Pergerakan Stok</h1>
    <a href="<?= e(url('admin/stocks/index.php')) ?>" class="btn btn-outline-secondary">
        <i class="fa-solid fa-arrow-left me-1"></i> Stok bahan</a>
</div>

<form method="get" action="<?= e(url('admin/stocks/movements.php')) ?>" class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <div class="row g-2">
            <div class="col-md-3">
                <select name="stock_id" class="form-select" aria-label="Bahan">
                    <option value="">Semua bahan</option>
                    <?php foreach ($daftarBahan as $b): ?>
                        <option value="<?= (int) $b['id'] ?>" <?= (int) $b['id'] === $stokId ? 'selected' : '' ?>><?= e($b['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <select name="type" class="form-select" aria-label="Jenis">
                    <option value="">Semua jenis</option>
                    <?php foreach ($jenisGerak as $kunci => [$label]): ?>
                        <option value="<?= e($kunci) ?>" <?= $kunci === $jenis ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <input type="date" class="form-control" name="from" value="<?= e($dari) ?>" aria-label="Dari tanggal">
            </div>
            <div class="col-6 col-md-2">
                <input type="date" class="form-control" name="to" value="<?= e($sampai) ?>" aria-label="Sampai tanggal">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button class="btn btn-brand" type="submit"><i class="fa-solid fa-filter"></i></button>
                <a href="<?= e(url('admin/stocks/movements.php')) ?>" class="btn btn-outline-secondary">Reset</a>
            </div>
        </div>
    </div>
</form>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <?php if ($gerakan): ?>
            <div class="table-responsive">
                <table class="table table-hover table-admin align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Waktu</th><th>Bahan</th><th>Jenis</th><th class="text-end">Perubahan</th>
                            <th class="text-end">Stok setelahnya</th><th>Keterangan</th><th>Oleh</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($gerakan as $g): ?>
                        <?php [$labelJenis, $warna] = $jenisGerak[$g['movement_type']] ?? [$g['movement_type'], 'secondary']; ?>
                        <tr>
                            <td class="small"><?= e(format_tanggal($g['created_at'])) ?></td>
                            <td><?= e($g['name']) ?></td>
                            <td><span class="badge bg-<?= e($warna) ?>"><?= e($labelJenis) ?></span></td>
                            <td class="text-end <?= (float) $g['quantity_change'] < 0 ? 'text-danger' : 'text-success' ?>">
                                <?= (float) $g['quantity_change'] > 0 ? '+' : '' ?><?= e(format_jumlah((float) $g['quantity_change'])) ?> <?= e($g['unit']) ?></td>
                            <td class="text-end"><?= e(format_jumlah((float) $g['stock_after'])) ?> <?= e($g['unit']) ?></td>
                            <td class="small">
                                <?php if ($g['order_id']): ?>
                                    <a href="<?= e(url('admin/orders/detail.php?id=' . (int) $g['order_id'])) ?>"><?= e($g['order_code']) ?></a>
                                <?php else: ?>
                                    <?= e((string) $g['note']) ?>
                                <?php endif; ?>
                            </td>
                            <td class="small"><?= $g['user_name'] ? e($g['user_name']) : '<span class="text-muted">Sistem</span>' ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($totalPages > 1): ?>
                <nav class="mt-3" aria-label="Halaman riwayat">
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
            <p class="small text-muted mt-2 mb-0">Total <?= $totalItems ?> catatan.</p>
        <?php else: ?>
            <p class="text-muted text-center py-4 mb-0">Belum ada catatan pergerakan stok.</p>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>