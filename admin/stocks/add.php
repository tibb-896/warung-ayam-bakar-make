<?php
// =====================================================
// admin/stocks/add.php
// Form tambah bahan baru (beserta stok awal).
// =====================================================
require_once __DIR__ . '/_helpers.php';

$form   = ['name' => '', 'unit' => '', 'min_quantity' => '0', 'notes' => '', 'initial_quantity' => '0'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Sesi form tidak valid. Muat ulang halaman lalu coba lagi.';
    } else {
        [$form, $errors] = read_stock_form(true);

        if (!$errors) {
            $hasil = save_stock(null, $form, true, (int) $_SESSION['user_id']);
            if ($hasil['success']) {
                set_flash('success', $hasil['message']);
                redirect('admin/stocks/index.php');
            }
            $errors[] = $hasil['message'];
        }
    }
}

$modeEdit   = false;
$formAction = url('admin/stocks/add.php');

$pageTitle = 'Tambah Bahan';
require_once __DIR__ . '/../includes/header.php';
?>

<h1 class="h4 mb-3">Tambah Bahan</h1>
<?php require __DIR__ . '/_form.php'; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>