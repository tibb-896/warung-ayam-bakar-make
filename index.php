<?php
// =====================================================
// index.php  (root proyek)
// Beranda: banner, promo aktif, kategori, menu pilihan,
// cara pemesanan, dan informasi pengiriman/kontak.
// Semua data diambil dari database.
// =====================================================
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Beranda';
$pdo = db();

// ---------- Promo yang sedang berlaku (jika ada) ----------
$promo = $pdo->query(
    'SELECT title, code, discount_type, discount_value, min_order, end_date
       FROM promos
      WHERE is_active = 1 AND CURDATE() BETWEEN start_date AND end_date
      ORDER BY end_date ASC
      LIMIT 1'
)->fetch();

// ---------- Kategori aktif + jumlah menu ----------
$categories = $pdo->query(
    'SELECT c.id, c.name, c.slug, c.description, c.image,
            (SELECT COUNT(*) FROM products p
              WHERE p.category_id = c.id AND p.is_available = 1) AS total_products
       FROM categories c
      WHERE c.is_active = 1
      ORDER BY c.id ASC'
)->fetchAll();

// ---------- Menu pilihan (6 produk pertama) ----------
// available_portions = porsi yang masih bisa dibuat dari stok bahan
$products = $pdo->query(
    'SELECT p.id, p.name, p.slug, p.description, p.price, p.price_is_dummy, p.image,
            c.name AS category_name,
            (SELECT MIN(FLOOR(s.quantity / ps.qty_used))
               FROM product_stocks ps
               JOIN stocks s ON s.id = ps.stock_id
              WHERE ps.product_id = p.id) AS available_portions
       FROM products p
       JOIN categories c ON c.id = p.category_id
      WHERE p.is_available = 1 AND c.is_active = 1
      ORDER BY p.id ASC
      LIMIT 6'
)->fetchAll();

// Ikon kategori berdasarkan slug (jika tidak ada, pakai ikon umum)
$ikonKategori = [
    'ayam'            => 'fa-drumstick-bite',
    'ikan'            => 'fa-fish',
    'lauk-pendamping' => 'fa-bowl-food',
    'minuman'         => 'fa-glass-water',
];

// Teks potongan promo, mis. "10%" atau "Rp5.000"
$teksPotongan = '';
if ($promo) {
    $teksPotongan = $promo['discount_type'] === 'persen'
        ? rtrim(rtrim(number_format((float) $promo['discount_value'], 2, ',', '.'), '0'), ',') . '%'
        : format_rupiah($promo['discount_value']);
}

$minPorsiDelivery = get_setting('delivery_min_portions', '20');
$kontakTelepon    = get_setting('contact_phone');
$kontakAlamat     = get_setting('contact_address');
$jamOperasional   = get_setting('opening_hours');

$tampilKontak = fn(string $nilai): string => is_placeholder($nilai)
    ? '<span class="text-muted fst-italic">(belum diisi admin)</span>'
    : e($nilai);

require_once __DIR__ . '/includes/header.php';
?>

<!-- ================= PROMO AKTIF ================= -->
<?php if ($promo): ?>
    <div class="promo-strip py-2">
        <div class="container text-center small">
            <i class="fa-solid fa-tags me-1"></i>
            <strong><?= e($promo['title']) ?></strong>
            &ndash; potongan <?= e($teksPotongan) ?>
            <?php if ((float) $promo['min_order'] > 0): ?>
                untuk belanja minimal <?= e(format_rupiah($promo['min_order'])) ?>
            <?php endif; ?>
            (kode: <strong><?= e($promo['code']) ?></strong>, s.d. <?= e(format_tanggal($promo['end_date'], false)) ?>)
        </div>
    </div>
<?php endif; ?>

<!-- ================= BANNER / HERO ================= -->
<section class="hero">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-7">
                <span class="badge bg-light text-dark mb-3">Sejak 2014 &middot; Cilandak</span>
                <h1 class="display-5 mb-3">Ayam bakar dengan bumbu yang meresap sampai ke dalam</h1>
                <p class="lead mb-4">
                    Disajikan dengan sambal pedas manis khas warung kami.
                    Pesan online, lalu ambil di warung atau minta diantar.
                </p>
                <a href="<?= e(url('pages/products.php')) ?>" class="btn btn-light btn-lg me-2 mb-2">
                    <i class="fa-solid fa-utensils me-1"></i> Lihat Menu
                </a>
                <a href="#cara-pesan" class="btn btn-outline-light btn-lg mb-2">Cara Memesan</a>
            </div>
            <div class="col-lg-5 d-none d-lg-block text-center">
                <img src="<?= e(url('assets/img/hero.svg')) ?>" class="hero-img" width="520" height="428"
                     alt="Ilustrasi ayam bakar dengan nasi, sambal, dan lalapan">
            </div>
        </div>
    </div>
</section>

<!-- ================= KEUNGGULAN ================= -->
<section class="section">
    <div class="container">
        <div class="row g-4 text-center">
            <div class="col-6 col-lg-3">
                <span class="category-icon mb-2"><i class="fa-solid fa-fire-flame-curved"></i></span>
                <h2 class="h6">Bumbu Meresap</h2>
                <p class="small text-muted mb-0">Bumbu bakaran meresap sampai ke dalam daging.</p>
            </div>
            <div class="col-6 col-lg-3">
                <span class="category-icon mb-2"><i class="fa-solid fa-pepper-hot"></i></span>
                <h2 class="h6">Sambal Pedas Manis</h2>
                <p class="small text-muted mb-0">Cita rasa sambal pedas manis yang jadi ciri khas.</p>
            </div>
            <div class="col-6 col-lg-3">
                <span class="category-icon mb-2"><i class="fa-solid fa-mobile-screen-button"></i></span>
                <h2 class="h6">Pesan Online</h2>
                <p class="small text-muted mb-0">Pilih menu dan checkout dari mana saja.</p>
            </div>
            <div class="col-6 col-lg-3">
                <span class="category-icon mb-2"><i class="fa-solid fa-wallet"></i></span>
                <h2 class="h6">Bayar Fleksibel</h2>
                <p class="small text-muted mb-0">Cash, Transfer, atau QRIS.</p>
            </div>
        </div>
    </div>
</section>

<!-- ================= KATEGORI ================= -->
<?php if ($categories): ?>
<section class="section section-alt">
    <div class="container">
        <h2 class="section-title">Kategori Menu</h2>
        <p class="section-subtitle">Pilih berdasarkan jenis lauk.</p>

        <div class="row g-3">
            <?php foreach ($categories as $kategori): ?>
                <div class="col-6 col-md-3">
                    <a href="<?= e(url('pages/products.php?category=' . urlencode($kategori['slug']))) ?>"
                       class="text-decoration-none">
                        <div class="card category-card h-100 border-0 shadow-sm text-center">
                            <div class="card-body">
                                <?php if (!empty($kategori['image'])): ?>
                                    <img src="<?= e(UPLOAD_URL . 'categories/' . rawurlencode($kategori['image'])) ?>"
                                         alt="<?= e($kategori['name']) ?>" class="rounded-circle mb-2"
                                         width="56" height="56" style="object-fit: cover;">
                                <?php else: ?>
                                    <span class="category-icon mb-2">
                                        <i class="fa-solid <?= e($ikonKategori[$kategori['slug']] ?? 'fa-utensils') ?>"></i>
                                    </span>
                                <?php endif; ?>
                                <h3 class="h6 text-dark mb-1"><?= e($kategori['name']) ?></h3>
                                <p class="small text-muted mb-0"><?= (int) $kategori['total_products'] ?> menu</p>
                            </div>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ================= MENU PILIHAN ================= -->
<section class="section">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end flex-wrap mb-3">
            <div>
                <h2 class="section-title">Menu Pilihan</h2>
                <p class="section-subtitle mb-0">Tambahkan ke keranjang, lalu checkout.</p>
            </div>
            <a href="<?= e(url('pages/products.php')) ?>" class="btn btn-outline-danger btn-sm">
                Lihat semua menu <i class="fa-solid fa-arrow-right ms-1"></i>
            </a>
        </div>

        <?php if ($products): ?>
            <div class="row g-3">
                <?php foreach ($products as $product): ?>
                    <div class="col-6 col-md-4 col-lg-3">
                        <?php require __DIR__ . '/includes/product_card.php'; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="alert alert-info mb-0">Menu belum tersedia. Silakan kembali lagi nanti.</div>
        <?php endif; ?>
    </div>
</section>

<!-- ================= CARA PEMESANAN ================= -->
<section class="section section-alt" id="cara-pesan">
    <div class="container">
        <h2 class="section-title text-center">Cara Memesan</h2>
        <p class="section-subtitle text-center">Empat langkah mudah.</p>

        <div class="row g-4 text-center">
            <div class="col-6 col-lg-3">
                <span class="step-number mb-2">1</span>
                <h3 class="h6">Pilih Menu</h3>
                <p class="small text-muted mb-0">Tambahkan menu favorit ke keranjang.</p>
            </div>
            <div class="col-6 col-lg-3">
                <span class="step-number mb-2">2</span>
                <h3 class="h6">Checkout</h3>
                <p class="small text-muted mb-0">Masuk, isi data, pilih ambil di warung atau delivery.</p>
            </div>
            <div class="col-6 col-lg-3">
                <span class="step-number mb-2">3</span>
                <h3 class="h6">Bayar</h3>
                <p class="small text-muted mb-0">Cash, Transfer, atau QRIS.</p>
            </div>
            <div class="col-6 col-lg-3">
                <span class="step-number mb-2">4</span>
                <h3 class="h6">Pantau Pesanan</h3>
                <p class="small text-muted mb-0">Lihat status pesanan sampai siap diambil atau diantar.</p>
            </div>
        </div>
    </div>
</section>

<!-- ================= PENGIRIMAN & KONTAK ================= -->
<section class="section">
    <div class="container">
        <div class="row g-4">
            <div class="col-md-6">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <h2 class="h5"><i class="fa-solid fa-truck me-2 brand-text"></i>Pengiriman</h2>
                        <ul class="mb-0">
                            <li><strong>Ambil di warung:</strong> tersedia untuk semua pesanan.</li>
                            <li><strong>Delivery:</strong> tersedia untuk pesanan mulai
                                <?= e($minPorsiDelivery) ?> porsi. Biaya bergantung pada jumlah porsi.</li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card h-100 border-0 shadow-sm">
                    <div class="card-body">
                        <h2 class="h5"><i class="fa-solid fa-location-dot me-2 brand-text"></i>Hubungi Kami</h2>
                        <p class="mb-1"><strong>Alamat:</strong> <?= $tampilKontak($kontakAlamat) ?></p>
                        <p class="mb-1"><strong>WhatsApp:</strong> <?= $tampilKontak($kontakTelepon) ?></p>
                        <p class="mb-3"><strong>Jam buka:</strong> <?= $tampilKontak($jamOperasional) ?></p>
                        <a href="<?= e(url('pages/contact.php')) ?>" class="btn btn-outline-danger btn-sm">
                            Halaman kontak <i class="fa-solid fa-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>