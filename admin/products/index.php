<?php
// =====================================================
// admin/products/index.php
// Daftar produk: cari, filter kategori/status, pagination, tombol Tambah/Edit/Hapus.
// =====================================================
require_once __DIR__ . '/../includes/admin_functions.php';

$pdo     = db();
$perPage = 10;

// ---------- Parameter ----------
$q      = mb_substr(clean_input($_GET['q'] ?? ''), 0, 60);
$catId  = (int) ($_GET['category'] ?? 0);
$status = clean_input($_GET['status'] ?? '');
if (!in_array($status, ['1', '0'], true)) {
    $status = '';
}
$page = max(1, (int) ($_GET['page'] ?? 1));

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();

// ---------- Kondisi ----------
$where  = ['1 = 1'];
$params = [];
if ($q !== '') {
    $where[]  = 'p.name LIKE ?';
    $params[] = '%' . addcslashes($q, '%_\\') . '%';
}
if ($catId > 0) {
    $where[]  = 'p.category_id = ?';
    $params[] = $catId;
}
if ($status !== '') {
    $where[]  = 'p.is_available = ?';
    $params[] = (int) $status;
}
$whereSql = implode(' AND ', $where);

$stmt = $pdo->prepare("SELECT COUNT(*) FROM products p WHERE $whereSql");
$stmt->execute($params);
$totalItems = (int) $stmt->fetchColumn();

$totalPages = max(1, (int) ceil($totalItems / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;

$stmt = $pdo->prepare(
    "SELECT p.id, p.name, p.slug, p.price, p.price_is_dummy, p.image, p.is_available,
            c.name AS category_name,
            (SELECT MIN(FLOOR(s.quantity / ps.qty_used))
               FROM product_stocks ps
               JOIN stocks s ON s.id = ps.stock_id
              WHERE ps.product_id = p.id) AS available_portions
       FROM products p
       JOIN categories c ON c.id = p.category_id
      WHERE $whereSql
      ORDER BY p.id DESC
      LIMIT $perPage OFFSET $offset"
);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Pembuat URL yang mempertahankan filter
$filters = ['q' => $q, 'category' => $catId > 0 ? $catId : '', 'status' => $status];
$makeUrl = function (array $override = []) use ($filters): string {
    $p  = array_filter(array_merge($filters, $override), fn($v) => $v !== '' && $v !== null);
    $qs = http_build_query($p);
    return url('admin/products/index.php') . ($qs !== '' ? '?' . $qs : '');
};

$pageTitle = 'Produk';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h1 class="h4 mb-0">Manajemen Produk</h1>
    <a href="<?= e(url('admin/products/add.php')) ?>" class="btn btn-brand">
        <i class="fa-solid fa-plus me-1"></i> Tambah produk
    </a>
</div>

<!-- Filter -->
<form method="get" action="<?= e(url('admin/products/index.php')) ?>" class="row g-2 mb-3">
    <div class="col-md-5">
        <input type="search" class="form-control" name="q" value="<?= e($q) ?>" placeholder="Cari nama produk" maxlength="60">
    </div>
    <div class="col-md-3">
        <select name="category" class="form-select" aria-label="Kategori">
            <option value="">Semua kategori</option>
            <?php foreach ($categories as $kategori): ?>
                <option value="<?= (int) $kategori['id'] ?>" <?= (int) $kategori['id'] === $catId ? 'selected' : '' ?>>
                    <?= e($kategori['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2">
        <select name="status" class="form-select" aria-label="Status">
            <option value="">Semua status</option>
            <option value="1" <?= $status === '1' ? 'selected' : '' ?>>Dijual</option>
            <option value="0" <?= $status === '0' ? 'selected' : '' ?>>Disembunyikan</option>
        </select>
    </div>
    <div class="col-md-2 d-grid">
        <button class="btn btn-outline-secondary" type="submit"><i class="fa-solid fa-filter me-1"></i> Terapkan</button>
    </div>
</form>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <?php if ($products): ?>
            <div class="table-responsive">
                <table class="table table-hover table-admin align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 70px;">Foto</th>
                            <th>Nama</th>
                            <th>Kategori</th>
                            <th class="text-end">Harga</th>
                            <th class="text-center">Porsi tersedia</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($products as $produk): ?>
                        <tr>
                            <td>
                                <?php if (!empty($produk['image'])): ?>
                                    <img src="<?= e(UPLOAD_URL . 'products/' . rawurlencode($produk['image'])) ?>" alt=""
                                         width="56" height="56" class="rounded" style="object-fit: cover;">
                                <?php else: ?>
                                    <div class="product-img-placeholder rounded" style="width:56px;height:56px;font-size:1.2rem;">
                                        <i class="fa-solid fa-utensils"></i>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="fw-semibold"><?= e($produk['name']) ?></div>
                                <div class="small text-muted"><?= e($produk['slug']) ?></div>
                            </td>
                            <td><?= e($produk['category_name']) ?></td>
                            <td class="text-end">
                                <?= e(format_rupiah($produk['price'])) ?>
                                <?php if ($produk['price_is_dummy']): ?>
                                    <div><span class="badge bg-warning text-dark">Harga contoh</span></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <?php if ($produk['available_portions'] === null): ?>
                                    <span class="text-muted" title="Belum dihubungkan ke bahan">&ndash;</span>
                                <?php elseif ((int) $produk['available_portions'] < 1): ?>
                                    <span class="badge bg-secondary">Habis</span>
                                <?php else: ?>
                                    <?= (int) $produk['available_portions'] ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= $produk['is_available']
                                    ? '<span class="badge bg-success">Dijual</span>'
                                    : '<span class="badge bg-secondary">Disembunyikan</span>' ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="<?= e(url('admin/products/edit.php?id=' . (int) $produk['id'])) ?>"
                                   class="btn btn-sm btn-outline-secondary" title="Edit">
                                    <i class="fa-solid fa-pen"></i></a>
                                <form method="post" action="<?= e(url('admin/products/delete.php')) ?>" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $produk['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus"
                                            data-confirm="Hapus produk <?= e($produk['name']) ?>? Tindakan ini tidak dapat dibatalkan.">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($totalPages > 1): ?>
                <nav class="mt-3" aria-label="Halaman produk">
                    <ul class="pagination justify-content-center flex-wrap mb-0">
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
            <p class="small text-muted mt-2 mb-0">Total <?= $totalItems ?> produk.</p>

        <?php else: ?>
            <p class="text-muted text-center py-4 mb-0">Tidak ada produk yang cocok.</p>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>