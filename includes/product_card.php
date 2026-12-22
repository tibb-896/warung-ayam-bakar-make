<?php
// =====================================================
// includes/product_card.php
// Satu kartu produk. Dipakai di beranda dan halaman katalog.
// Sebelum di-include, siapkan variabel $product (satu baris hasil query)
// yang memuat: id, name, slug, description, price, price_is_dummy,
// image, category_name, available_portions.
// =====================================================

// available_portions = porsi yang masih bisa dibuat dari stok bahan.
// NULL berarti produk belum dihubungkan ke stok (dianggap tersedia).
$porsi   = $product['available_portions'];
$habis   = $porsi !== null && (int) $porsi < 1;
$menipis = $porsi !== null && (int) $porsi >= 1 && (int) $porsi <= 5;

$gambar     = !empty($product['image'])
    ? UPLOAD_URL . 'products/' . rawurlencode($product['image'])
    : null;
$linkDetail = url('pages/product-detail.php?slug=' . urlencode($product['slug']));
?>
<div class="card product-card h-100 border-0 shadow-sm">
    <a href="<?= e($linkDetail) ?>" class="text-decoration-none">
        <?php if ($gambar): ?>
            <img src="<?= e($gambar) ?>" class="card-img-top product-img" alt="<?= e($product['name']) ?>" loading="lazy">
        <?php else: ?>
            <div class="product-img product-img-placeholder" role="img" aria-label="Foto belum tersedia">
                <i class="fa-solid fa-drumstick-bite"></i>
            </div>
        <?php endif; ?>
    </a>

    <div class="card-body d-flex flex-column">
        <span class="small text-muted mb-1"><?= e($product['category_name']) ?></span>
        <h3 class="h6 card-title mb-1">
            <a href="<?= e($linkDetail) ?>" class="text-dark text-decoration-none"><?= e($product['name']) ?></a>
        </h3>
        <p class="small text-muted flex-grow-1 mb-2">
            <?= e(mb_strimwidth((string) $product['description'], 0, 80, '...')) ?>
        </p>

        <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="fw-bold price-text"><?= e(format_rupiah($product['price'])) ?></span>
            <span>
                <?php if ($product['price_is_dummy']): ?>
                    <span class="badge bg-warning text-dark" title="Harga contoh, belum dari pemilik warung">Harga contoh</span>
                <?php endif; ?>
                <?php if ($habis): ?>
                    <span class="badge bg-secondary">Habis</span>
                <?php elseif ($menipis): ?>
                    <span class="badge bg-danger">Sisa <?= (int) $porsi ?></span>
                <?php endif; ?>
            </span>
        </div>

        <!-- Add to Cart: diproses oleh pages/cart.php (dibuat di modul Keranjang) -->
        <form action="<?= e(url('pages/cart.php')) ?>" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
            <input type="hidden" name="quantity" value="1">
            <button type="submit" class="btn btn-brand btn-sm w-100" <?= $habis ? 'disabled' : '' ?>>
                <i class="fa-solid fa-cart-plus me-1"></i><?= $habis ? 'Stok habis' : 'Tambah ke Keranjang' ?>
            </button>
        </form>
    </div>
</div>