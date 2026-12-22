<?php
// =====================================================
// admin/expenses/edit.php
// Form ubah pengeluaran. Dibuka lewat: edit.php?id=7
// =====================================================
require_once __DIR__ . '/_helpers.php';

$id   = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT id, expense_date, category, description, amount FROM expenses WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$data = $stmt->fetch();

if (!$data) {
    set_flash('danger', 'Data pengeluaran tidak ditemukan.');
    redirect('admin/expenses/index.php');
}

$form = [
    'expense_date' => $data['expense_date'],
    'category'     => $data['category'],
    'description'  => $data['description'],
    'amount'       => (int) $data['amount'],
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Sesi form tidak valid. Muat ulang halaman lalu coba lagi.';
    } else {
        [$form, $errors] = read_expense_form();

        if (!$errors) {
            $hasil = save_expense($id, $form, (int) $_SESSION['user_id']);
            if ($hasil['success']) {
                set_flash('success', $hasil['message']);
                redirect('admin/expenses/index.php');
            }
            $errors[] = $hasil['message'];
        }
    }
}

$modeEdit   = true;
$formAction = url('admin/expenses/edit.php?id=' . $id);

$pageTitle = 'Edit Pengeluaran';
require_once __DIR__ . '/../includes/header.php';
?>

<h1 class="h4 mb-3">Edit Pengeluaran</h1>
<?php require __DIR__ . '/_form.php'; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>