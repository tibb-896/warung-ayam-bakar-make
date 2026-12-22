<?php
// =====================================================
// admin/products/add.php
// Form tambah produk.
// =====================================================
require_once __DIR__ . '/_helpers.php';

[$categories, $stocks] = product_form_options();

$form   = ['category_id' => 0, 'name' => '', 'description' => '', 'price' => '',
           'price_is_dummy' => 0, 'is_available' => 1];
$recipe = [];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Sesi form tidak valid. Muat ulang halaman lalu coba lagi.';
    } else {
        [$form, $recipe, $errors] = read_product_form($categories, $stocks);

        if (!$errors) {
            $hasil = save_product(null, $form, $recipe, $_FILES['image'] ?? [], false);
            if ($hasil['success']) {
                set_flash('success', $hasil['message']);
                redirect('admin/products/index.php');
            }
            $errors[] = $hasil['message'];
        }
    }
}

$modeEdit       = false;
$gambarSekarang = null;
$formAction     = url('admin/products/add.php');

$pageTitle = 'Tambah Produk';
require_once __DIR__ . '/../includes/header.php';
?>

<h1 class="h4 mb-3">Tambah Produk</h1>
<?php require __DIR__ . '/_form.php'; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>