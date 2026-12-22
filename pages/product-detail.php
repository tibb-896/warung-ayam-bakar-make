<?php
// =====================================================
// pages/product-detail.php
// Detail satu menu, dibuka lewat: product-detail.php?slug=ayam-bakar
// Berisi info produk, Add to Cart, wishlist, ulasan, dan menu terkait.
// =====================================================
require_once __DIR__ . '/../includes/auth.php';

$pdo  = db();
$slug = clean_input($_GET['slug'] ?? '');

// ---------- 1. Ambil produk ----------
$stmt = $pdo->prepare(
    'SELECT p.id, p.category_id, p.name, p.slug, p.description, p.price, p.price_is_dummy, p.image,
            c.name AS category_name, c.slug AS category_slug,
            (SELECT MIN(FLOOR(s.quantity / ps.qty_used))
               FROM product_stocks ps
               JOIN stocks s ON s.id = ps.stock_id
              WHERE ps.product_id = p.id) AS available_portions
       FROM products p
       JOIN categories c ON c.id = p.category_id
      WHERE p.slug = ? AND p.is_available = 1 AND c.is_active = 1
      LIMIT 1'
);
$stmt->execute([$slug]);
$detail = $stmt->fetch();

// Produk tidak ada -> halaman 404 yang ramah
if (!$detail) {
    http_response_code(404);
    $pageTitle = 'Menu tidak ditemukan';
    require_once __DIR__ . '/../includes/header.php';
    ?>
    <div class="container py-5 text-center">
        <i class="fa-regular fa-face-frown fa-3x text-muted mb-3"></i>
        <h1 class="h4">Menu tidak ditemukan</h1>
        <p class="text-muted">Menu yang Anda cari tidak tersedia atau sudah tidak dijual.</p>
        <a href="<?= e(url('pages/products.php')) ?>" class="btn btn-brand">Lihat semua menu</a>
    </div>
    <?php
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

// ---------- 2. Ketersediaan ----------
// available_portions NULL = produk belum dihubungkan ke stok (dianggap tersedia)
$porsi   = $detail['available_portions'];
$habis   = $porsi !== null && (int) $porsi < 1;
$menipis = $porsi !== null && (int) $porsi >= 1 && (int) $porsi <= 5;
$maxQty  = $porsi !== null ? max(1, (int) $porsi) : 99;

$gambar = !empty($detail['image'])
    ? UPLOAD_URL . 'products/' . rawurlencode($detail['image'])
    : null;

// ---------- 3. Status wishlist (jika customer sudah login) ----------
$inWishlist = false;
$customerId = current_customer_id();
if ($customerId) {
    $cek = $pdo->prepare('SELECT 1 FROM wishlists WHERE customer_id = ? AND product_id = ? LIMIT 1');
    $cek->execute([$customerId, $detail['id']]);
    $inWishlist = (bool) $cek->fetchColumn();
}

// ---------- 4. Ulasan yang sudah disetujui admin ----------
$reviewStmt = $pdo->prepare(
    'SELECT display_name, rating, comment, is_demo, created_at
       FROM reviews
      WHERE product_id = ? AND is_approved = 1
      ORDER BY created_at DESC
      LIMIT 10'
);
$reviewStmt->execute([$detail['id']]);
$reviews = $reviewStmt->fetchAll();

// ---------- 5. Menu terkait (kategori sama) ----------
$relatedStmt = $pdo->prepare(
    'SELECT p.id, p.name, p.slug, p.description, p.price, p.price_is_dummy, p.image,
            c.name AS category_name,
            (SELECT MIN(FLOOR(s.quantity / ps.qty_used))
               FROM product_stocks ps
               JOIN stocks s ON s.id = ps.stock_id
              WHERE ps.product_id = p.id) AS available_portions
       FROM products p
       JOIN categories c ON c.id = p.category_id
      WHERE p.category_id = ? AND p.id <> ? AND p.is_available = 1
      ORDER BY p.id ASC
      LIMIT 4'
);
$relatedStmt->execute([$detail['category_id'], $detail['id']]);
$related = $relatedStmt->fetchAll();

$minPorsiDelivery = get_setting('delivery_min_portions', '20');
$halamanIni       = 'pages/product-detail.php?slug=' . urlencode($detail['slug']);

$pageTitle       = $detail['name'];
$metaDescription = mb_strimwidth((string) $detail['description'], 0, 150, '...');
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">

    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= e(url('index.php')) ?>">Beranda</a></li>
            <li class="breadcrumb-item"><a href="<?= e(url('pages/products.php')) ?>">Menu</a></li>
            <li class="breadcrumb-item">
                <a href="<?= e(url('pages/products.php?category=' . urlencode($detail['category_slug']))) ?>">
                    <?= e($detail['category_name']) ?></a>
            </li>
            <li class="breadcrumb-item active" aria-current="page"><?= e($detail['name']) ?></li>
        </ol>
    </nav>

    <div class="row g-4">
        <!-- Foto -->
        <div class="col-md-5">
            <?php if ($gambar): ?>
                <img src="<?= e($gambar) ?>" alt="<?= e($detail['name']) ?>"
                     class="img-fluid rounded shadow-sm w-100 product-img">
            <?php else: ?>
                <div class="product-img product-img-placeholder rounded shadow-sm" role="img"
                     aria-label="Foto belum tersedia">
                    <i class="fa-solid fa-utensils"></i>
                </div>
            <?php endif; ?>
        </div>

        <!-- Info dan pembelian -->
        <div class="col-md-7">
            <span class="badge bg-light text-dark border mb-2"><?= e($detail['category_name']) ?></span>
            <h1 class="h3"><?= e($detail['name']) ?></h1>

            <p class="h4 price-text mb-2"><?= e(format_rupiah($detail['price'])) ?></p>

            <?php if ($detail['price_is_dummy']): ?>
                <div class="alert alert-warning py-2 small">
                    <i class="fa-solid fa-circle-info me-1"></i>
                    Harga contoh. Harga menu ini belum diberikan pemilik warung dan akan diperbarui admin.
                </div>
            <?php endif; ?>

            <p class="mb-3"><?= nl2br(e($detail['description'])) ?></p>

            <p class="mb-3">
                <strong>Ketersediaan:</strong>
                <?php if ($habis): ?>
                    <span class="badge bg-secondary">Habis</span>
                <?php elseif ($menipis): ?>
                    <span class="badge bg-danger">Tersisa <?= (int) $porsi ?> porsi</span>
                <?php else: ?>
                    <span class="badge bg-success">Tersedia</span>
                <?php endif; ?>
            </p>

            <!-- Add to Cart (diproses pages/cart.php di modul Keranjang) -->
            <form action="<?= e(url('pages/cart.php')) ?>" method="post" class="mb-3">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="product_id" value="<?= (int) $detail['id'] ?>">

                <div class="d-flex flex-wrap align-items-center gap-2">
                    <div class="input-group" style="width: 150px;">
                        <button class="btn btn-outline-secondary" type="button" data-qty-step="-1"
                                aria-label="Kurangi" <?= $habis ? 'disabled' : '' ?>>&minus;</button>
                        <input type="number" class="form-control text-center" id="quantity" name="quantity"
                               value="1" min="1" max="<?= $maxQty ?>" aria-label="Jumlah porsi"
                               <?= $habis ? 'disabled' : '' ?>>
                        <button class="btn btn-outline-secondary" type="button" data-qty-step="1"
                                aria-label="Tambah" <?= $habis ? 'disabled' : '' ?>>+</button>
                    </div>

                    <button type="submit" class="btn btn-brand" <?= $habis ? 'disabled' : '' ?>>
                        <i class="fa-solid fa-cart-plus me-1"></i>
                        <?= $habis ? 'Stok habis' : 'Tambah ke Keranjang' ?>
                    </button>
                </div>
            </form>

            <!-- Wishlist (diproses pages/wishlist.php di modul Wishlist) -->
            <?php if (is_logged_in() && !is_admin()): ?>
                <form action="<?= e(url('pages/wishlist.php')) ?>" method="post" class="mb-3">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="toggle">
                    <input type="hidden" name="product_id" value="<?= (int) $detail['id'] ?>">
                    <input type="hidden" name="return" value="<?= e($halamanIni) ?>">
                    <button type="submit" class="btn btn-sm btn-outline-danger">
                        <i class="fa-<?= $inWishlist ? 'solid' : 'regular' ?> fa-heart me-1"></i>
                        <?= $inWishlist ? 'Hapus dari wishlist' : 'Simpan ke wishlist' ?>
                    </button>
                </form>
            <?php elseif (!is_logged_in()): ?>
                <p class="small mb-3">
                    <a href="<?= e(url('login.php')) ?>"><i class="fa-regular fa-heart me-1"></i>Masuk</a>
                    untuk menyimpan menu ini ke wishlist.
                </p>
            <?php endif; ?>

            <!-- Info pembayaran dan pengiriman -->
            <div class="card border-0 bg-light">
                <div class="card-body small">
                    <p class="mb-1"><i class="fa-solid fa-wallet me-2 brand-text"></i>
                        Pembayaran: Cash, Transfer, atau QRIS.</p>
                    <p class="mb-0"><i class="fa-solid fa-truck me-2 brand-text"></i>
                        Ambil di warung, atau delivery untuk pesanan mulai <?= e($minPorsiDelivery) ?> porsi.</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Ulasan -->
    <section class="mt-5">
        <h2 class="h5 mb-3">Ulasan Pelanggan</h2>
        <?php if ($reviews): ?>
            <?php foreach ($reviews as $ulasan): ?>
                <div class="border rounded p-3 mb-2">
                    <div class="d-flex justify-content-between flex-wrap">
                        <strong><?= e($ulasan['display_name']) ?>
                            <?php if ($ulasan['is_demo']): ?>
                                <span class="badge bg-warning text-dark ms-1">DATA DEMO</span>
                            <?php endif; ?>
                        </strong>
                        <span class="text-warning" aria-label="Nilai <?= (int) $ulasan['rating'] ?> dari 5">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="fa-<?= $i <= (int) $ulasan['rating'] ? 'solid' : 'regular' ?> fa-star"></i>
                            <?php endfor; ?>
                        </span>
                    </div>
                    <p class="mb-0 mt-1"><?= nl2br(e($ulasan['comment'])) ?></p>
                    <small class="text-muted"><?= e(format_tanggal($ulasan['created_at'], false)) ?></small>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="text-muted">Belum ada ulasan untuk menu ini.</p>
        <?php endif; ?>
    </section>

    <!-- Menu terkait -->
    <?php if ($related): ?>
        <section class="mt-5">
            <h2 class="h5 mb-3">Menu Lainnya di <?= e($detail['category_name']) ?></h2>
            <div class="row g-3">
                <?php foreach ($related as $product): ?>
                    <div class="col-6 col-md-3">
                        <?php require __DIR__ . '/../includes/product_card.php'; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</div>

<script>
// Tombol - dan + pada jumlah porsi
document.querySelectorAll('[data-qty-step]').forEach(tombol => {
    tombol.addEventListener('click', () => {
        const input = document.getElementById('quantity');
        const langkah = parseInt(tombol.dataset.qtyStep, 10);
        const min = parseInt(input.min, 10);
        const max = parseInt(input.max, 10);
        const nilai = (parseInt(input.value, 10) || min) + langkah;
        input.value = Math.min(max, Math.max(min, nilai));
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>