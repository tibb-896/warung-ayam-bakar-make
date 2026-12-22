<?php
// =====================================================
// includes/navbar.php
// Menu navigasi atas. Dipanggil otomatis oleh header.php.
// =====================================================

// Menandai menu yang sedang dibuka
$currentPage = basename($_SERVER['SCRIPT_NAME']);
$isActive = fn(string ...$files): string => in_array($currentPage, $files, true) ? ' active' : '';

// Jumlah item di keranjang. Keranjang disimpan di session sebagai
// [ id_produk => jumlah ]
$cartCount = 0;
if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    $cartCount = (int) array_sum($_SESSION['cart']);
}
?>
<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm sticky-top">
    <div class="container">

        <a class="navbar-brand fw-bold brand-text" href="<?= e(url('index.php')) ?>">
            <img src="<?= e(url('assets/img/logo.svg')) ?>" alt="" class="brand-logo" width="36" height="36">
            <span><?= e($siteName) ?></span>
        </a>

        <!-- Keranjang + tombol menu (mobile). Di layar besar dipindah ke kanan. -->
        <div class="d-flex align-items-center gap-2 order-lg-3 ms-auto ms-lg-0">
            <a href="<?= e(url('pages/cart.php')) ?>" class="btn btn-outline-secondary position-relative"
               aria-label="Keranjang belanja">
                <i class="fa-solid fa-cart-shopping"></i>
                <?php if ($cartCount > 0): ?>
                    <span class="badge rounded-pill bg-danger cart-badge"><?= $cartCount ?></span>
                <?php endif; ?>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
                    data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false"
                    aria-label="Buka menu">
                <span class="navbar-toggler-icon"></span>
            </button>
        </div>

        <div class="collapse navbar-collapse order-lg-2" id="mainNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link<?= $isActive('index.php') ?>" href="<?= e(url('index.php')) ?>">Beranda</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link<?= $isActive('products.php', 'product-detail.php') ?>"
                       href="<?= e(url('pages/products.php')) ?>">Menu</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link<?= $isActive('promo.php') ?>" href="<?= e(url('pages/promo.php')) ?>">Promo</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link<?= $isActive('about.php') ?>" href="<?= e(url('pages/about.php')) ?>">Tentang Kami</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link<?= $isActive('contact.php') ?>" href="<?= e(url('pages/contact.php')) ?>">Kontak</a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown"
                       aria-expanded="false">Lainnya</a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="<?= e(url('pages/track-order.php')) ?>">Lacak Pesanan</a></li>
                        <li><a class="dropdown-item" href="<?= e(url('pages/faq.php')) ?>">FAQ</a></li>
                        <li><a class="dropdown-item" href="<?= e(url('pages/testimonials.php')) ?>">Testimoni</a></li>
                        <li><a class="dropdown-item" href="<?= e(url('pages/blog.php')) ?>">Blog</a></li>
                    </ul>
                </li>
            </ul>

            <!-- Area akun -->
            <ul class="navbar-nav align-items-lg-center gap-lg-2">
                <?php if (is_logged_in()): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown"
                           aria-expanded="false">
                            <i class="fa-regular fa-circle-user me-1"></i><?= e($_SESSION['user_name'] ?? 'Akun') ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <?php if (is_admin()): ?>
                                <li><a class="dropdown-item" href="<?= e(url('admin/index.php')) ?>">
                                    <i class="fa-solid fa-gauge me-2"></i>Dashboard Admin</a></li>
                                <li><hr class="dropdown-divider"></li>
                            <?php else: ?>
                                <li><a class="dropdown-item" href="<?= e(url('pages/account.php')) ?>">
                                    <i class="fa-regular fa-user me-2"></i>Akun Saya</a></li>
                                <li><a class="dropdown-item" href="<?= e(url('pages/orders.php')) ?>">
                                    <i class="fa-solid fa-receipt me-2"></i>Pesanan Saya</a></li>
                                <li><a class="dropdown-item" href="<?= e(url('pages/wishlist.php')) ?>">
                                    <i class="fa-regular fa-heart me-2"></i>Wishlist</a></li>
                                <li><hr class="dropdown-divider"></li>
                            <?php endif; ?>
                            <li><a class="dropdown-item text-danger" href="<?= e(url('logout.php')) ?>">
                                <i class="fa-solid fa-right-from-bracket me-2"></i>Logout</a></li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="btn btn-outline-danger btn-sm" href="<?= e(url('login.php')) ?>">Masuk</a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-brand btn-sm" href="<?= e(url('register.php')) ?>">Daftar</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>