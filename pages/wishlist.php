<?php
// =====================================================
// pages/wishlist.php
// Daftar menu favorit pelanggan.
// Menerima POST dari tombol di halaman detail produk:
//   action=toggle (product_id, return)  -> tambah/hapus
//   action=remove (product_id)          -> hapus
// =====================================================
require_once __DIR__ . '/../includes/auth.php';

require_customer();

$pdo        = db();
$customerId = current_customer_id();

/**
 * Alamat kembali hanya boleh berupa halaman di website ini
 * (index.php atau pages/xxx.php), agar tidak bisa dibelokkan ke situs lain.
 */
function safe_return_path(string $path, string $fallback): string
{
    if (preg_match('#^(index\.php|pages/[a-z0-9-]+\.php)(\?[A-Za-z0-9=&%_.\-]*)?$#', $path)) {
        return $path;
    }
    return $fallback;
}

// ---------- Proses form ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $kembali = safe_return_path(clean_input($_POST['return'] ?? ''), 'pages/wishlist.php');

    if (!csrf_verify()) {
        set_flash('danger', 'Sesi form tidak valid. Muat ulang halaman lalu coba lagi.');
        redirect($kembali);
    }

    $action    = clean_input($_POST['action'] ?? '');
    $productId = (int) ($_POST['product_id'] ?? 0);

    if (in_array($action, ['toggle', 'remove'], true) && $productId > 0) {

        $stmt = $pdo->prepare('SELECT id FROM wishlists WHERE customer_id = ? AND product_id = ? LIMIT 1');
        $stmt->execute([$customerId, $productId]);
        $sudahAda = $stmt->fetchColumn();

        if ($sudahAda) {
            $pdo->prepare('DELETE FROM wishlists WHERE id = ?')->execute([$sudahAda]);
            set_flash('success', 'Menu dihapus dari wishlist.');

        } elseif ($action === 'toggle') {
            // Hanya menu yang masih dijual yang boleh ditambahkan
            $stmt = $pdo->prepare(
                'SELECT p.id FROM products p JOIN categories c ON c.id = p.category_id
                  WHERE p.id = ? AND p.is_available = 1 AND c.is_active = 1 LIMIT 1'
            );
            $stmt->execute([$productId]);

            if ($stmt->fetchColumn()) {
                $pdo->prepare('INSERT IGNORE INTO wishlists (customer_id, product_id) VALUES (?, ?)')
                    ->execute([$customerId, $productId]);
                set_flash('success', 'Menu disimpan ke wishlist.');
            } else {
                set_flash('danger', 'Menu tidak ditemukan atau sedang tidak dijual.');
            }
        }
    }

    redirect($kembali);
}

// ---------- Ambil daftar wishlist ----------
$stmt = $pdo->prepare(
    'SELECT p.id, p.name, p.slug, p.description, p.price, p.price_is_dummy, p.image,
            c.name AS category_name,
            (SELECT MIN(FLOOR(s.quantity / ps.qty_used))
               FROM product_stocks ps
               JOIN stocks s ON s.id = ps.stock_id
              WHERE ps.product_id = p.id) AS available_portions
       FROM wishlists w
       JOIN products p   ON p.id = w.product_id
       JOIN categories c ON c.id = p.category_id
      WHERE w.customer_id = ? AND p.is_available = 1 AND c.is_active = 1
      ORDER BY w.created_at DESC, w.id DESC'
);
$stmt->execute([$customerId]);
$products = $stmt->fetchAll();

$pageTitle = 'Wishlist';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <h1 class="h3 mb-3"><i class="fa-solid fa-heart me-2 brand-text"></i>Wishlist Saya</h1>

    <?php if ($products): ?>
        <div class="row g-3">
            <?php foreach ($products as $product): ?>
                <div class="col-6 col-md-4 col-lg-3">
                    <?php require __DIR__ . '/../includes/product_card.php'; ?>

                    <form method="post" action="<?= e(url('pages/wishlist.php')) ?>" class="mt-2">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="remove">
                        <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-outline-secondary w-100"
                                data-confirm="Hapus <?= e($product['name']) ?> dari wishlist?">
                            <i class="fa-solid fa-heart-crack me-1"></i> Hapus dari wishlist
                        </button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="text-center py-5">
            <i class="fa-regular fa-heart fa-3x text-muted mb-3"></i>
            <p class="mb-3">Wishlist Anda masih kosong. Simpan menu favorit dari halaman detail menu.</p>
            <a href="<?= e(url('pages/products.php')) ?>" class="btn btn-brand">Lihat Menu</a>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>