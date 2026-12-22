<?php
// =====================================================
// admin/expenses/add.php
// Form tambah pengeluaran.
// =====================================================
require_once __DIR__ . '/_helpers.php';

$form   = ['expense_date' => date('Y-m-d'), 'category' => 'Bahan Baku', 'description' => '', 'amount' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Sesi form tidak valid. Muat ulang halaman lalu coba lagi.';
    } else {
        [$form, $errors] = read_expense_form();

        if (!$errors) {
            $hasil = save_expense(null, $form, (int) $_SESSION['user_id']);
            if ($hasil['success']) {
                set_flash('success', $hasil['message']);
                redirect('admin/expenses/index.php');
            }
            $errors[] = $hasil['message'];
        }
    }
}

$modeEdit   = false;
$formAction = url('admin/expenses/add.php');

$pageTitle = 'Tambah Pengeluaran';
require_once __DIR__ . '/../includes/header.php';
?>

<h1 class="h4 mb-3">Tambah Pengeluaran</h1>
<?php require __DIR__ . '/_form.php'; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>