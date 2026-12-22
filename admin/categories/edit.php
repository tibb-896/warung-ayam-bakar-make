<?php
// =====================================================
// admin/categories/edit.php
// Form ubah kategori. Dibuka lewat: edit.php?id=2
// =====================================================
require_once __DIR__ . '/_helpers.php';

$id   = (int) ($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT id, name, description, image, is_active FROM categories WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$kategori = $stmt->fetch();

if (!$kategori) {
    set_flash('danger', 'Kategori tidak ditemukan.');
    redirect('admin/categories/index.php');
}

$form = [
    'name'        => $kategori['name'],
    'description' => (string) $kategori['description'],
    'is_active'   => (int) $kategori['is_active'],
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Sesi form tidak valid. Muat ulang halaman lalu coba lagi.';
    } else {
        [$form, $errors] = read_category_form();

        if (!$errors) {
            $hasil = save_category($id, $form, $_FILES['image'] ?? [], isset($_POST['remove_image']));
            if ($hasil['success']) {
                set_flash('success', $hasil['message']);
                redirect('admin/categories/index.php');
            }
            $errors[] = $hasil['message'];
        }
    }
}

$modeEdit       = true;
$gambarSekarang = $kategori['image'];
$formAction     = url('admin/categories/edit.php?id=' . $id);

$pageTitle = 'Edit Kategori';
require_once __DIR__ . '/../includes/header.php';
?>

<h1 class="h4 mb-3">Edit Kategori</h1>
<?php require __DIR__ . '/_form.php'; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>