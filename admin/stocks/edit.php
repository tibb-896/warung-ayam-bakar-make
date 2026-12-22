<?php
// =====================================================
// admin/stocks/edit.php
// Ubah data bahan (nama, satuan, minimum, catatan). Jumlah stok diubah lewat adjust.php.
// Dibuka lewat: edit.php?id=2
// =====================================================
require_once __DIR__ . '/_helpers.php';

$id   = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT id, name, unit, quantity, min_quantity, notes FROM stocks WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$stokSekarang = $stmt->fetch();

if (!$stokSekarang) {
    set_flash('danger', 'Bahan tidak ditemukan.');
    redirect('admin/stocks/index.php');
}

$form = [
    'name'             => $stokSekarang['name'],
    'unit'             => $stokSekarang['unit'],
    'min_quantity'     => $stokSekarang['min_quantity'],
    'notes'            => (string) $stokSekarang['notes'],
    'initial_quantity' => '0',
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Sesi form tidak valid. Muat ulang halaman lalu coba lagi.';
    } else {
        [$form, $errors] = read_stock_form(false);

        if (!$errors) {
            $hasil = save_stock($id, $form, false, (int) $_SESSION['user_id']);
            if ($hasil['success']) {
                set_flash('success', $hasil['message']);
                redirect('admin/stocks/index.php');
            }
            $errors[] = $hasil['message'];
        }
    }
}

$modeEdit   = true;
$formAction = url('admin/stocks/edit.php?id=' . $id);

$pageTitle = 'Edit Bahan';
require_once __DIR__ . '/../includes/header.php';
?>

<h1 class="h4 mb-3">Edit Bahan</h1>
<?php require __DIR__ . '/_form.php'; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>