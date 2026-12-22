<?php
// =====================================================
// pages/cart.php
// Halaman keranjang. Menerima permintaan POST:
//   action=add     (product_id, quantity)  -> tambah menu
//   action=update  (product_id, quantity)  -> ubah jumlah
//   action=remove  (product_id)            -> hapus satu menu
//   action=clear                           -> kosongkan keranjang
// Setelah diproses, halaman diarahkan ulang (pola Post-Redirect-Get)
// agar refresh tidak mengirim ulang form.
// =====================================================
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/cart_functions.php';

/**
 * Kembali ke halaman asal (mis. beranda atau detail produk) setelah Add to Cart.
 * Hanya alamat di dalam website ini yang diterima.
 */
function redirect_back(string $fallback): void
{
    $asal = $_SERVER['HTTP_REFERER'] ?? '';
    if (is_string($asal) && str_starts_with($asal, BASE_URL)) {
        header('Location: ' . $asal);
        exit;
    }
    redirect($fallback);
}

// ---------- Proses form ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!csrf_verify()) {
        set_flash('danger', 'Sesi form tidak valid. Muat ulang halaman lalu coba lagi.');
        redirect('pages/cart.php');
    }

    $action    = clean_input($_POST['action'] ?? '');
    $productId = (int) ($_POST['product_id'] ?? 0);
    // FILTER_VALIDATE_INT menolak teks/desimal; hasilnya false jika tidak valid
    $quantity  = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT);

    if ($action === 'add') {
        if ($productId < 1 || $quantity === false) {
            set_flash('danger', 'Data menu atau jumlah tidak valid.');
        } else {
            $hasil = cart_add($productId, $quantity);
            set_flash($hasil['success'] ? 'success' : 'danger', $hasil['message']);
        }
        redirect_back('pages/cart.php');

    } elseif ($action === 'update') {
        if ($productId < 1 || $quantity === false) {
            set_flash('danger', 'Jumlah tidak valid.');
        } else {
            $hasil = cart_update($productId, $quantity);
            set_flash($hasil['success'] ? 'success' : 'danger', $hasil['message']);
        }

    } elseif ($action === 'remove') {
        cart_remove($productId);
        set_flash('success', 'Menu dihapus dari keranjang.');

    } elseif ($action === 'clear') {
        cart_clear();
        set_flash('success', 'Keranjang dikosongkan.');
    }

    redirect('pages/cart.php');
}

// ---------- Tampilkan keranjang ----------
$items     = cart_items();
$kurang    = cart_check_stock(cart_all());   // bahan yang stoknya tidak cukup
$subtotal  = cart_subtotal($items);
$porsi     = cart_portions($items);

$adaMasalah = $kurang || array_filter($items, fn($item) => $item['problem'] !== null);

$minDelivery = (int) get_setting('delivery_min_portions', '20');

$pageTitle = 'Keranjang';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <h1 class="h3 mb-3"><i class="fa-solid fa-cart-shopping me-2 brand-text"></i>Keranjang Belanja</h1>

    <?php if (!$items): ?>
        <div class="text-center py-5">
            <i class="fa-solid fa-basket-shopping fa-3x text-muted mb-3"></i>
            <p class="mb-3">Keranjang Anda masih kosong.</p>
            <a href="<?= e(url('pages/products.php')) ?>" class="btn btn-brand">
                <i class="fa-solid fa-utensils me-1"></i> Lihat Menu
            </a>
        </div>

    <?php else: ?>

        <?php foreach ($kurang as $bahan): ?>
            <div class="alert alert-warning py-2">
                <i class="fa-solid fa-triangle-exclamation me-1"></i>
                <?= e(cart_shortage_text($bahan)) ?> Kurangi jumlah pesanan.
            </div>
        <?php endforeach; ?>

        <div class="row g-4">
            <!-- Daftar item -->
            <div class="col-lg-8">
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Menu</th>
                                <th class="text-end">Harga</th>
                                <th style="width: 150px;">Jumlah</th>
                                <th class="text-end">Subtotal</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($items as $item): ?>
                            <?php
                            $gambar = !empty($item['image'])
                                ? UPLOAD_URL . 'products/' . rawurlencode($item['image'])
                                : null;
                            ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <?php if ($gambar): ?>
                                            <img src="<?= e($gambar) ?>" alt="" width="64" height="64"
                                                 class="rounded" style="object-fit: cover;">
                                        <?php else: ?>
                                            <div class="product-img-placeholder rounded flex-shrink-0"
                                                 style="width: 64px; height: 64px; font-size: 1.4rem;">
                                                <i class="fa-solid fa-utensils"></i>
                                            </div>
                                        <?php endif; ?>
                                        <div>
                                            <a href="<?= e(url('pages/product-detail.php?slug=' . urlencode($item['slug']))) ?>"
                                               class="fw-semibold text-dark text-decoration-none"><?= e($item['name']) ?></a>
                                            <?php if ($item['price_is_dummy']): ?>
                                                <span class="badge bg-warning text-dark">Harga contoh</span>
                                            <?php endif; ?>
                                            <?php if ($item['problem']): ?>
                                                <div class="small text-danger"><?= e($item['problem']) ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-end"><?= e(format_rupiah($item['price'])) ?></td>
                                <td>
                                    <form action="<?= e(url('pages/cart.php')) ?>" method="post" class="d-flex gap-1">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="update">
                                        <input type="hidden" name="product_id" value="<?= (int) $item['id'] ?>">
                                        <input type="number" name="quantity" value="<?= (int) $item['quantity'] ?>"
                                               min="1" max="<?= CART_MAX_QTY ?>"
                                               class="form-control form-control-sm" aria-label="Jumlah porsi"
                                               onchange="this.form.submit()">
                                        <button type="submit" class="btn btn-sm btn-outline-secondary" title="Ubah jumlah">
                                            <i class="fa-solid fa-rotate"></i>
                                        </button>
                                    </form>
                                </td>
                                <td class="text-end fw-semibold"><?= e(format_rupiah($item['subtotal'])) ?></td>
                                <td class="text-end">
                                    <form action="<?= e(url('pages/cart.php')) ?>" method="post">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="remove">
                                        <input type="hidden" name="product_id" value="<?= (int) $item['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger"
                                                data-confirm="Hapus <?= e($item['name']) ?> dari keranjang?"
                                                aria-label="Hapus <?= e($item['name']) ?>">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="d-flex justify-content-between flex-wrap gap-2">
                    <a href="<?= e(url('pages/products.php')) ?>" class="btn btn-outline-secondary btn-sm">
                        <i class="fa-solid fa-arrow-left me-1"></i> Lanjut belanja
                    </a>
                    <form action="<?= e(url('pages/cart.php')) ?>" method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="clear">
                        <button type="submit" class="btn btn-outline-danger btn-sm"
                                data-confirm="Kosongkan seluruh keranjang?">
                            <i class="fa-solid fa-trash-can me-1"></i> Kosongkan keranjang
                        </button>
                    </form>
                </div>
            </div>

            <!-- Ringkasan -->
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h2 class="h5 mb-3">Ringkasan</h2>
                        <div class="d-flex justify-content-between mb-1">
                            <span>Jumlah porsi</span><span><?= $porsi ?></span>
                        </div>
                        <div class="d-flex justify-content-between fs-5 fw-bold mb-2">
                            <span>Subtotal</span><span class="price-text"><?= e(format_rupiah($subtotal)) ?></span>
                        </div>
                        <p class="small text-muted">Diskon dan biaya pengiriman dihitung saat checkout.</p>

                        <!-- Info syarat delivery (aturan dari hasil observasi, dapat diubah admin) -->
                        <?php if ($porsi >= $minDelivery): ?>
                            <div class="alert alert-success py-2 small">
                                <i class="fa-solid fa-truck me-1"></i>
                                Pesanan Anda memenuhi syarat delivery (minimal <?= $minDelivery ?> porsi).
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info py-2 small">
                                <i class="fa-solid fa-store me-1"></i>
                                Delivery tersedia mulai <?= $minDelivery ?> porsi
                                (kurang <?= $minDelivery - $porsi ?> porsi). Anda tetap bisa mengambil di warung.
                            </div>
                        <?php endif; ?>

                        <?php if ($adaMasalah): ?>
                            <a href="#" class="btn btn-brand w-100 disabled" aria-disabled="true" tabindex="-1">
                                Perbaiki keranjang dulu
                            </a>
                        <?php else: ?>
                            <a href="<?= e(url('pages/checkout.php')) ?>" class="btn btn-brand w-100">
                                Lanjut ke Checkout <i class="fa-solid fa-arrow-right ms-1"></i>
                            </a>
                        <?php endif; ?>

                        <?php if (!is_logged_in()): ?>
                            <p class="small text-muted mt-2 mb-0">Anda akan diminta masuk terlebih dahulu saat checkout.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>