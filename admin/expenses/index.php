<?php
// =====================================================
// admin/expenses/index.php
// Daftar pengeluaran: filter tanggal/kategori/kata kunci, total, dan rincian per kategori.
// Data ini dipakai dashboard dan laporan keuangan.
// =====================================================
require_once __DIR__ . '/_helpers.php';

$pdo     = db();
$perPage = 15;

$q        = mb_substr(clean_input($_GET['q'] ?? ''), 0, 60);
$kategori = clean_input($_GET['category'] ?? '');
$dari     = clean_input($_GET['from'] ?? '');
$sampai   = clean_input($_GET['to'] ?? '');
$page     = max(1, (int) ($_GET['page'] ?? 1));

if (!in_array($kategori, EXPENSE_CATEGORIES, true)) { $kategori = ''; }
$tanggalValid = fn(string $t): bool => (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $t)
    && checkdate((int) substr($t, 5, 2), (int) substr($t, 8, 2), (int) substr($t, 0, 4));
if (!$tanggalValid($dari))   { $dari = ''; }
if (!$tanggalValid($sampai)) { $sampai = ''; }

$where  = ['1 = 1'];
$params = [];
if ($q !== '')        { $where[] = 'e.description LIKE ?'; $params[] = '%' . addcslashes($q, '%_\\') . '%'; }
if ($kategori !== '') { $where[] = 'e.category = ?';       $params[] = $kategori; }
if ($dari !== '')     { $where[] = 'e.expense_date >= ?';  $params[] = $dari; }
if ($sampai !== '')   { $where[] = 'e.expense_date <= ?';  $params[] = $sampai; }
$whereSql = implode(' AND ', $where);

// Total sesuai filter
$stmt = $pdo->prepare("SELECT COUNT(*) AS jumlah, COALESCE(SUM(e.amount), 0) AS total FROM expenses e WHERE $whereSql");
$stmt->execute($params);
$total      = $stmt->fetch();
$totalItems = (int) $total['jumlah'];

// Rincian per kategori
$stmt = $pdo->prepare("SELECT e.category, SUM(e.amount) AS total FROM expenses e WHERE $whereSql GROUP BY e.category");
$stmt->execute($params);
$perKategori = array_column($stmt->fetchAll(), 'total', 'category');

// Total bulan ini (selalu tampil, tidak terpengaruh filter)
$bulanIni = (float) $pdo->query(
    "SELECT COALESCE(SUM(amount), 0) FROM expenses WHERE expense_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')"
)->fetchColumn();

$totalPages = max(1, (int) ceil($totalItems / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;

$stmt = $pdo->prepare(
    "SELECT e.id, e.expense_date, e.category, e.description, e.amount, u.name AS user_name
       FROM expenses e
       LEFT JOIN users u ON u.id = e.created_by
      WHERE $whereSql
      ORDER BY e.expense_date DESC, e.id DESC
      LIMIT $perPage OFFSET $offset"
);
$stmt->execute($params);
$expenses = $stmt->fetchAll();

$filters = ['q' => $q, 'category' => $kategori, 'from' => $dari, 'to' => $sampai];
$makeUrl = function (array $override = []) use ($filters): string {
    $p  = array_filter(array_merge($filters, $override), fn($v) => $v !== '' && $v !== null);
    $qs = http_build_query($p);
    return url('admin/expenses/index.php') . ($qs !== '' ? '?' . $qs : '');
};

$pageTitle = 'Pengeluaran';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h1 class="h4 mb-0">Pengeluaran</h1>
    <a href="<?= e(url('admin/expenses/add.php')) ?>" class="btn btn-brand">
        <i class="fa-solid fa-plus me-1"></i> Tambah pengeluaran</a>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="card stat-card h-100"><div class="card-body">
            <div class="small text-muted">Total (sesuai filter)</div>
            <div class="stat-value"><?= e(format_rupiah($total['total'])) ?></div>
            <div class="small text-muted"><?= $totalItems ?> catatan</div>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card h-100"><div class="card-body">
            <div class="small text-muted">Bulan ini</div>
            <div class="stat-value"><?= e(format_rupiah($bulanIni)) ?></div>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card h-100"><div class="card-body">
            <div class="small text-muted mb-1">Per kategori (sesuai filter)</div>
            <?php foreach (EXPENSE_CATEGORIES as $kat): ?>
                <div class="d-flex justify-content-between small">
                    <span><?= e($kat) ?></span><span><?= e(format_rupiah($perKategori[$kat] ?? 0)) ?></span>
                </div>
            <?php endforeach; ?>
        </div></div>
    </div>
</div>

<form method="get" action="<?= e(url('admin/expenses/index.php')) ?>" class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <div class="row g-2">
            <div class="col-md-3">
                <input type="search" class="form-control" name="q" value="<?= e($q) ?>" maxlength="60" placeholder="Cari keterangan">
            </div>
            <div class="col-md-3">
                <select name="category" class="form-select" aria-label="Kategori">
                    <option value="">Semua kategori</option>
                    <?php foreach (EXPENSE_CATEGORIES as $kat): ?>
                        <option value="<?= e($kat) ?>" <?= $kat === $kategori ? 'selected' : '' ?>><?= e($kat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2"><input type="date" class="form-control" name="from" value="<?= e($dari) ?>" aria-label="Dari tanggal"></div>
            <div class="col-6 col-md-2"><input type="date" class="form-control" name="to" value="<?= e($sampai) ?>" aria-label="Sampai tanggal"></div>
            <div class="col-md-2 d-flex gap-2">
                <button class="btn btn-brand" type="submit"><i class="fa-solid fa-filter"></i></button>
                <a href="<?= e(url('admin/expenses/index.php')) ?>" class="btn btn-outline-secondary">Reset</a>
            </div>
        </div>
    </div>
</form>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <?php if ($expenses): ?>
            <div class="table-responsive">
                <table class="table table-hover table-admin align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Tanggal</th><th>Kategori</th><th>Keterangan</th><th class="text-end">Jumlah</th>
                            <th>Dicatat oleh</th><th class="text-end">Aksi</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($expenses as $ex): ?>
                        <tr>
                            <td class="text-nowrap"><?= e(format_tanggal($ex['expense_date'], false)) ?></td>
                            <td><span class="badge bg-light text-dark border"><?= e($ex['category']) ?></span></td>
                            <td><?= e($ex['description']) ?></td>
                            <td class="text-end fw-semibold"><?= e(format_rupiah($ex['amount'])) ?></td>
                            <td class="small"><?= $ex['user_name'] ? e($ex['user_name']) : '<span class="text-muted">-</span>' ?></td>
                            <td class="text-end text-nowrap">
                                <a href="<?= e(url('admin/expenses/edit.php?id=' . (int) $ex['id'])) ?>"
                                   class="btn btn-sm btn-outline-secondary" title="Edit"><i class="fa-solid fa-pen"></i></a>
                                <form method="post" action="<?= e(url('admin/expenses/delete.php')) ?>" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $ex['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus"
                                            data-confirm="Hapus pengeluaran &quot;<?= e(mb_strimwidth($ex['description'], 0, 40, '...')) ?>&quot;?">
                                        <i class="fa-solid fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($totalPages > 1): ?>
                <nav class="mt-3" aria-label="Halaman pengeluaran">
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
        <?php else: ?>
            <p class="text-muted text-center py-4 mb-0">Belum ada pengeluaran yang tercatat.</p>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>