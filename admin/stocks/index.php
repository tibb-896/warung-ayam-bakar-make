<?php
// =====================================================
// admin/stocks/index.php
// Daftar stok bahan baku dengan peringatan stok rendah/habis.
// =====================================================
require_once __DIR__ . '/_helpers.php';

$pdo     = db();
$perPage = 15;

$q      = mb_substr(clean_input($_GET['q'] ?? ''), 0, 60);
$status = clean_input($_GET['status'] ?? '');
if (!in_array($status, ['habis', 'rendah', 'aman'], true)) {
    $status = '';
}
$page = max(1, (int) ($_GET['page'] ?? 1));

// ---------- Ringkasan peringatan ----------
$ringkas = $pdo->query(
    'SELECT COUNT(*) AS total,
            COALESCE(SUM(quantity <= 0), 0) AS habis,
            COALESCE(SUM(quantity > 0 AND quantity <= min_quantity), 0) AS rendah
       FROM stocks'
)->fetch();

// ---------- Kondisi ----------
$where  = ['1 = 1'];
$params = [];
if ($q !== '') {
    $where[]  = 'name LIKE ?';
    $params[] = '%' . addcslashes($q, '%_\\') . '%';
}
if ($status === 'habis')  { $where[] = 'quantity <= 0'; }
if ($status === 'rendah') { $where[] = 'quantity > 0 AND quantity <= min_quantity'; }
if ($status === 'aman')   { $where[] = 'quantity > min_quantity'; }
$whereSql = implode(' AND ', $where);

$stmt = $pdo->prepare("SELECT COUNT(*) FROM stocks WHERE $whereSql");
$stmt->execute($params);
$totalItems = (int) $stmt->fetchColumn();

$totalPages = max(1, (int) ceil($totalItems / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;

$stmt = $pdo->prepare(
    "SELECT id, name, unit, quantity, min_quantity, notes, updated_at
       FROM stocks
      WHERE $whereSql
      ORDER BY (quantity <= min_quantity) DESC, quantity ASC, name ASC
      LIMIT $perPage OFFSET $offset"
);
$stmt->execute($params);
$stocks = $stmt->fetchAll();

$makeUrl = function (array $override = []) use ($q, $status): string {
    $p  = array_filter(array_merge(['q' => $q, 'status' => $status], $override), fn($v) => $v !== '' && $v !== null);
    $qs = http_build_query($p);
    return url('admin/stocks/index.php') . ($qs !== '' ? '?' . $qs : '');
};

$pageTitle = 'Stok Bahan';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h1 class="h4 mb-0">Manajemen Stok Bahan</h1>
    <div class="d-flex gap-2">
        <a href="<?= e(url('admin/stocks/movements.php')) ?>" class="btn btn-outline-secondary">
            <i class="fa-solid fa-clock-rotate-left me-1"></i> Riwayat stok</a>
        <a href="<?= e(url('admin/stocks/add.php')) ?>" class="btn btn-brand">
            <i class="fa-solid fa-plus me-1"></i> Tambah bahan</a>
    </div>
</div>

<?php if ((int) $ringkas['habis'] > 0): ?>
    <div class="alert alert-danger py-2">
        <i class="fa-solid fa-circle-exclamation me-1"></i>
        <strong><?= (int) $ringkas['habis'] ?> bahan habis.</strong>
        <a href="<?= e($makeUrl(['status' => 'habis', 'page' => null])) ?>" class="alert-link">Lihat</a>
    </div>
<?php endif; ?>
<?php if ((int) $ringkas['rendah'] > 0): ?>
    <div class="alert alert-warning py-2">
        <i class="fa-solid fa-triangle-exclamation me-1"></i>
        <strong><?= (int) $ringkas['rendah'] ?> bahan stoknya rendah.</strong>
        <a href="<?= e($makeUrl(['status' => 'rendah', 'page' => null])) ?>" class="alert-link">Lihat</a>
    </div>
<?php endif; ?>

<form method="get" action="<?= e(url('admin/stocks/index.php')) ?>" class="row g-2 mb-3">
    <div class="col-md-5">
        <input type="search" class="form-control" name="q" value="<?= e($q) ?>" maxlength="60" placeholder="Cari nama bahan">
    </div>
    <div class="col-md-3">
        <select name="status" class="form-select" aria-label="Status stok">
            <option value="">Semua status</option>
            <option value="habis" <?= $status === 'habis' ? 'selected' : '' ?>>Habis</option>
            <option value="rendah" <?= $status === 'rendah' ? 'selected' : '' ?>>Rendah</option>
            <option value="aman" <?= $status === 'aman' ? 'selected' : '' ?>>Aman</option>
        </select>
    </div>
    <div class="col-md-4 d-flex gap-2">
        <button class="btn btn-brand" type="submit"><i class="fa-solid fa-filter me-1"></i> Terapkan</button>
        <a href="<?= e(url('admin/stocks/index.php')) ?>" class="btn btn-outline-secondary">Reset</a>
    </div>
</form>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <?php if ($stocks): ?>
            <div class="table-responsive">
                <table class="table table-hover table-admin align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Bahan</th><th class="text-end">Stok</th><th class="text-end">Minimum</th>
                            <th>Status</th><th>Catatan</th><th class="text-end">Aksi</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($stocks as $bahan): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($bahan['name']) ?></td>
                            <td class="text-end"><?= e(format_jumlah((float) $bahan['quantity'])) ?> <?= e($bahan['unit']) ?></td>
                            <td class="text-end text-muted"><?= e(format_jumlah((float) $bahan['min_quantity'])) ?> <?= e($bahan['unit']) ?></td>
                            <td><?= stock_badge((float) $bahan['quantity'], (float) $bahan['min_quantity']) ?></td>
                            <td class="small"><?= e((string) $bahan['notes']) ?></td>
                            <td class="text-end text-nowrap">
                                <a href="<?= e(url('admin/stocks/adjust.php?id=' . (int) $bahan['id'])) ?>"
                                   class="btn btn-sm btn-brand" title="Ubah stok"><i class="fa-solid fa-boxes-stacked"></i> Stok</a>
                                <a href="<?= e(url('admin/stocks/movements.php?stock_id=' . (int) $bahan['id'])) ?>"
                                   class="btn btn-sm btn-outline-secondary" title="Riwayat"><i class="fa-solid fa-clock-rotate-left"></i></a>
                                <a href="<?= e(url('admin/stocks/edit.php?id=' . (int) $bahan['id'])) ?>"
                                   class="btn btn-sm btn-outline-secondary" title="Edit"><i class="fa-solid fa-pen"></i></a>
                                <form method="post" action="<?= e(url('admin/stocks/delete.php')) ?>" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $bahan['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus"
                                            data-confirm="Hapus bahan <?= e($bahan['name']) ?>?">
                                        <i class="fa-solid fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($totalPages > 1): ?>
                <nav class="mt-3" aria-label="Halaman stok">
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
            <p class="small text-muted mt-2 mb-0">Total <?= $totalItems ?> bahan.</p>
        <?php else: ?>
            <p class="text-muted text-center py-4 mb-0">Tidak ada bahan yang cocok.</p>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>