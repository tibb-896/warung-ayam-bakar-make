<?php
// =====================================================
// admin/categories/index.php
// Daftar kategori beserta jumlah produknya.
// =====================================================
require_once __DIR__ . '/../includes/admin_functions.php';

$categories = db()->query(
    'SELECT c.id, c.name, c.slug, c.description, c.image, c.is_active,
            (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS total_produk
       FROM categories c
      ORDER BY c.id ASC'
)->fetchAll();

$pageTitle = 'Kategori';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h1 class="h4 mb-0">Manajemen Kategori</h1>
    <a href="<?= e(url('admin/categories/add.php')) ?>" class="btn btn-brand">
        <i class="fa-solid fa-plus me-1"></i> Tambah kategori
    </a>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <?php if ($categories): ?>
            <div class="table-responsive">
                <table class="table table-hover table-admin align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 70px;">Gambar</th>
                            <th>Nama</th>
                            <th>Deskripsi</th>
                            <th class="text-center">Produk</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($categories as $kategori): ?>
                        <tr>
                            <td>
                                <?php if (!empty($kategori['image'])): ?>
                                    <img src="<?= e(UPLOAD_URL . 'categories/' . rawurlencode($kategori['image'])) ?>" alt=""
                                         width="48" height="48" class="rounded" style="object-fit: cover;">
                                <?php else: ?>
                                    <span class="category-icon" style="width:48px;height:48px;"><i class="fa-solid fa-utensils"></i></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="fw-semibold"><?= e($kategori['name']) ?></div>
                                <div class="small text-muted"><?= e($kategori['slug']) ?></div>
                            </td>
                            <td class="small"><?= e((string) $kategori['description']) ?></td>
                            <td class="text-center"><?= (int) $kategori['total_produk'] ?></td>
                            <td>
                                <?= $kategori['is_active']
                                    ? '<span class="badge bg-success">Aktif</span>'
                                    : '<span class="badge bg-secondary">Nonaktif</span>' ?>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="<?= e(url('admin/categories/edit.php?id=' . (int) $kategori['id'])) ?>"
                                   class="btn btn-sm btn-outline-secondary" title="Edit"><i class="fa-solid fa-pen"></i></a>
                                <form method="post" action="<?= e(url('admin/categories/delete.php')) ?>" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $kategori['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus"
                                            data-confirm="Hapus kategori <?= e($kategori['name']) ?>?">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="text-muted text-center py-4 mb-0">Belum ada kategori.</p>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>