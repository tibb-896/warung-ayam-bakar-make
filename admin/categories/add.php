<?php
// =====================================================
// admin/categories/add.php
// Form tambah kategori.
// =====================================================
require_once __DIR__ . '/_helpers.php';

$form   = ['name' => '', 'description' => '', 'is_active' => 1];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Sesi form tidak valid. Muat ulang halaman lalu coba lagi.';
    } else {
        [$form, $errors] = read_category_form();

        if (!$errors) {
            $hasil = save_category(null, $form, $_FILES['image'] ?? [], false);
            if ($hasil['success']) {
                set_flash('success', $hasil['message']);
                redirect('admin/categories/index.php');
            }
            $errors[] = $hasil['message'];
        }
    }
}

$modeEdit       = false;
$gambarSekarang = null;
$formAction     = url('admin/categories/add.php');

$pageTitle = 'Tambah Kategori';
require_once __DIR__ . '/../includes/header.php';
?>

<h1 class="h4 mb-3">Tambah Kategori</h1>
<?php require __DIR__ . '/_form.php'; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>