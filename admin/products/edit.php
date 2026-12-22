<?php
// =====================================================
// admin/products/edit.php
// Form ubah produk. Dibuka lewat: edit.php?id=3
// =====================================================
require_once __DIR__ . '/_helpers.php';

$pdo = db();
$id  = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    'SELECT id, category_id, name, description, price, price_is_dummy, image, is_available
       FROM products WHERE id = ? LIMIT 1'
);
$stmt->execute([$id]);
$produk = $stmt->fetch();

if (!$produk) {
    set_flash('danger', 'Produk tidak ditemukan.');
    redirect('admin/products/index.php');
}

[$categories, $stocks] = product_form_options();

$form = [
    'category_id'    => (int) $produk['category_id'],
    'name'           => $produk['name'],
    'description'    => (string) $produk['description'],
    'price'          => (int) $produk['price'],
    'price_is_dummy' => (int) $produk['price_is_dummy'],
    'is_available'   => (int) $produk['is_available'],
];

// Pemakaian bahan yang tersimpan
$stmt = $pdo->prepare('SELECT stock_id, qty_used FROM product_stocks WHERE product_id = ?');
$stmt->execute([$id]);
$recipe = array_column($stmt->fetchAll(), 'qty_used', 'stock_id');

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Sesi form tidak valid. Muat ulang halaman lalu coba lagi.';
    } else {
        [$form, $recipe, $errors] = read_product_form($categories, $stocks);

        if (!$errors) {
            $hasil = save_product($id, $form, $recipe, $_FILES['image'] ?? [], isset($_POST['remove_image']));
            if ($hasil['success']) {
                set_flash('success', $hasil['message']);
                redirect('admin/products/index.php');
            }
            $errors[] = $hasil['message'];
        }
    }
}

$modeEdit       = true;
$gambarSekarang = $produk['image'];
$formAction     = url('admin/products/edit.php?id=' . $id);

$pageTitle = 'Edit Produk';
require_once __DIR__ . '/../includes/header.php';
?>

<h1 class="h4 mb-3">Edit Produk</h1>
<?php require __DIR__ . '/_form.php'; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>