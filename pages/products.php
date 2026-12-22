<?php
// =====================================================
// pages/products.php
// Katalog menu: filter kategori, pencarian, urutan, pagination.
// Semua parameter dibaca dari URL (GET), mis.:
//   products.php?category=ayam&q=bakar&sort=price_asc&page=2
// =====================================================
require_once __DIR__ . '/../includes/auth.php';

$pdo     = db();
$perPage = 8;   // jumlah menu per halaman

// ---------- 1. Baca dan validasi parameter ----------
$q            = mb_substr(clean_input($_GET['q'] ?? ''), 0, 60);
$categorySlug = clean_input($_GET['category'] ?? '');
$sort         = clean_input($_GET['sort'] ?? 'default');
$page         = max(1, (int) ($_GET['page'] ?? 1));

// Pilihan urutan. ORDER BY hanya diambil dari daftar ini (aman dari SQL Injection).
$sortOptions = [
    'default'    => ['label' => 'Urutan menu',      'sql' => 'p.id ASC'],
    'price_asc'  => ['label' => 'Harga terendah',   'sql' => 'p.price ASC, p.id ASC'],
    'price_desc' => ['label' => 'Harga tertinggi',  'sql' => 'p.price DESC, p.id ASC'],
    'name'       => ['label' => 'Nama A-Z',         'sql' => 'p.name ASC'],
];
if (!isset($sortOptions[$sort])) {
    $sort = 'default';
}

// ---------- 2. Daftar kategori untuk filter ----------
$categories = $pdo->query(
    'SELECT c.id, c.name, c.slug, c.description,
            (SELECT COUNT(*) FROM products p
              WHERE p.category_id = c.id AND p.is_available = 1) AS total
       FROM categories c
      WHERE c.is_active = 1
      ORDER BY c.id ASC'
)->fetchAll();

$activeCategory = null;
foreach ($categories as $kategori) {
    if ($kategori['slug'] === $categorySlug) {
        $activeCategory = $kategori;
        break;
    }
}
if (!$activeCategory) {
    $categorySlug = '';   // slug tidak dikenal diabaikan
}

// ---------- 3. Susun kondisi WHERE ----------
$where  = ['p.is_available = 1', 'c.is_active = 1'];
$params = [];

if ($activeCategory) {
    $where[]  = 'c.slug = ?';
    $params[] = $categorySlug;
}
if ($q !== '') {
    // Karakter khusus LIKE (% _ \) dinetralkan agar dicari apa adanya
    $like     = '%' . addcslashes($q, '%_\\') . '%';
    $where[]  = '(p.name LIKE ? OR p.description LIKE ?)';
    $params[] = $like;
    $params[] = $like;
}
$whereSql = implode(' AND ', $where);

// ---------- 4. Hitung total, lalu ambil data halaman ini ----------
$countStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM products p JOIN categories c ON c.id = p.category_id WHERE $whereSql"
);
$countStmt->execute($params);
$totalItems = (int) $countStmt->fetchColumn();

$totalPages = max(1, (int) ceil($totalItems / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;

// $perPage dan $offset sudah berupa integer hasil hitungan sendiri, jadi aman ditulis langsung
$sql = "SELECT p.id, p.name, p.slug, p.description, p.price, p.price_is_dummy, p.image,
               c.name AS category_name,
               (SELECT MIN(FLOOR(s.quantity / ps.qty_used))
                  FROM product_stocks ps
                  JOIN stocks s ON s.id = ps.stock_id
                 WHERE ps.product_id = p.id) AS available_portions
          FROM products p
          JOIN categories c ON c.id = p.category_id
         WHERE $whereSql
         ORDER BY {$sortOptions[$sort]['sql']}
         LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// ---------- 5. Pembuat URL (mempertahankan filter yang aktif) ----------
$filters = [
    'q'        => $q,
    'category' => $categorySlug,
    'sort'     => $sort === 'default' ? '' : $sort,
];
$makeUrl = function (array $override = []) use ($filters): string {
    $params = array_filter(
        array_merge($filters, $override),
        fn($nilai) => $nilai !== '' && $nilai !== null
    );
    $queryString = http_build_query($params);
    return url('pages/products.php') . ($queryString !== '' ? '?' . $queryString : '');
};
$pageUrl = fn(int $nomor): string => $makeUrl(['page' => $nomor > 1 ? $nomor : null]);

$pageTitle = $activeCategory ? 'Menu ' . $activeCategory['name'] : 'Menu';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section-alt py-4">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-2">
                <li class="breadcrumb-item"><a href="<?= e(url('index.php')) ?>">Beranda</a></li>
                <li class="breadcrumb-item<?= $activeCategory ? '' : ' active' ?>">
                    <?php if ($activeCategory): ?>
                        <a href="<?= e($makeUrl(['category' => '', 'page' => null])) ?>">Menu</a>
                    <?php else: ?>Menu<?php endif; ?>
                </li>
                <?php if ($activeCategory): ?>
                    <li class="breadcrumb-item active" aria-current="page"><?= e($activeCategory['name']) ?></li>
                <?php endif; ?>
            </ol>
        </nav>
        <h1 class="h3 mb-1"><?= $activeCategory ? 'Menu ' . e($activeCategory['name']) : 'Semua Menu' ?></h1>
        <?php if ($activeCategory && !empty($activeCategory['description'])): ?>
            <p class="text-muted mb-0"><?= e($activeCategory['description']) ?></p>
        <?php endif; ?>
    </div>
</section>

<div class="container py-4">

    <!-- Pencarian dan urutan -->
    <form method="get" action="<?= e(url('pages/products.php')) ?>" class="row g-2 mb-3">
        <?php if ($categorySlug !== ''): ?>
            <input type="hidden" name="category" value="<?= e($categorySlug) ?>">
        <?php endif; ?>

        <div class="col-md-7">
            <div class="input-group">
                <input type="search" name="q" value="<?= e($q) ?>" class="form-control"
                       placeholder="Cari menu, mis. ayam bakar" maxlength="60" aria-label="Cari menu">
                <button class="btn btn-brand" type="submit"><i class="fa-solid fa-magnifying-glass"></i> Cari</button>
            </div>
        </div>
        <div class="col-md-5">
            <select name="sort" class="form-select" aria-label="Urutkan" onchange="this.form.submit()">
                <?php foreach ($sortOptions as $kunci => $opsi): ?>
                    <option value="<?= e($kunci) ?>"<?= $kunci === $sort ? ' selected' : '' ?>>
                        <?= e($opsi['label']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </form>

    <!-- Filter kategori -->
    <div class="d-flex flex-wrap gap-2 mb-3">
        <a href="<?= e($makeUrl(['category' => '', 'page' => null])) ?>"
           class="btn btn-sm <?= $activeCategory ? 'btn-outline-danger' : 'btn-brand' ?>">Semua</a>
        <?php foreach ($categories as $kategori): ?>
            <a href="<?= e($makeUrl(['category' => $kategori['slug'], 'page' => null])) ?>"
               class="btn btn-sm <?= $kategori['slug'] === $categorySlug ? 'btn-brand' : 'btn-outline-danger' ?>">
                <?= e($kategori['name']) ?> <span class="opacity-75">(<?= (int) $kategori['total'] ?>)</span>
            </a>
        <?php endforeach; ?>
    </div>

    <p class="text-muted small">
        <?php if ($totalItems > 0): ?>
            Menampilkan <?= $offset + 1 ?>&ndash;<?= $offset + count($products) ?> dari <?= $totalItems ?> menu
            <?php if ($q !== ''): ?>untuk "<strong><?= e($q) ?></strong>"<?php endif; ?>
        <?php else: ?>
            Tidak ada menu yang cocok.
        <?php endif; ?>
    </p>

    <?php if ($products): ?>
        <div class="row g-3">
            <?php foreach ($products as $product): ?>
                <div class="col-6 col-md-4 col-lg-3">
                    <?php require __DIR__ . '/../includes/product_card.php'; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <nav class="mt-4" aria-label="Halaman menu">
                <ul class="pagination justify-content-center flex-wrap">
                    <li class="page-item<?= $page <= 1 ? ' disabled' : '' ?>">
                        <a class="page-link" href="<?= e($pageUrl($page - 1)) ?>" aria-label="Sebelumnya">&laquo;</a>
                    </li>
                    <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                        <li class="page-item<?= $i === $page ? ' active' : '' ?>">
                            <a class="page-link" href="<?= e($pageUrl($i)) ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item<?= $page >= $totalPages ? ' disabled' : '' ?>">
                        <a class="page-link" href="<?= e($pageUrl($page + 1)) ?>" aria-label="Berikutnya">&raquo;</a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>

    <?php else: ?>
        <div class="text-center py-5">
            <i class="fa-regular fa-face-frown fa-3x text-muted mb-3"></i>
            <p class="mb-3">Menu yang Anda cari tidak ditemukan.</p>
            <a href="<?= e(url('pages/products.php')) ?>" class="btn btn-outline-danger">Lihat semua menu</a>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>