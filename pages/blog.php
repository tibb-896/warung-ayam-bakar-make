<?php
// =====================================================
// pages/blog.php
// Daftar artikel/berita yang sudah diterbitkan (tabel blogs), 6 per halaman.
// =====================================================
require_once __DIR__ . '/../includes/auth.php';

$pdo     = db();
$perPage = 6;
$page    = max(1, (int) ($_GET['page'] ?? 1));

$kondisi = 'is_published = 1 AND COALESCE(published_at, created_at) <= NOW()';

$totalItems = (int) $pdo->query("SELECT COUNT(*) FROM blogs WHERE $kondisi")->fetchColumn();
$totalPages = max(1, (int) ceil($totalItems / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;

$artikel = $pdo->query(
    "SELECT title, slug, content, image, COALESCE(published_at, created_at) AS tanggal
       FROM blogs
      WHERE $kondisi
      ORDER BY tanggal DESC, id DESC
      LIMIT $perPage OFFSET $offset"
)->fetchAll();

$pageTitle = 'Blog';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section-alt py-4">
    <div class="container">
        <h1 class="h3 mb-1">Blog &amp; Berita</h1>
        <p class="text-muted mb-0">Kabar dan informasi terbaru dari warung.</p>
    </div>
</section>

<div class="container py-4">
    <?php if ($artikel): ?>
        <div class="row g-3">
            <?php foreach ($artikel as $post): ?>
                <?php
                $link   = url('pages/blog-detail.php?slug=' . urlencode($post['slug']));
                $gambar = !empty($post['image']) ? UPLOAD_URL . 'blogs/' . rawurlencode($post['image']) : null;
                ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 border-0 shadow-sm product-card">
                        <a href="<?= e($link) ?>">
                            <?php if ($gambar): ?>
                                <img src="<?= e($gambar) ?>" alt="<?= e($post['title']) ?>"
                                     class="card-img-top product-img" loading="lazy">
                            <?php else: ?>
                                <div class="product-img product-img-placeholder"><i class="fa-regular fa-newspaper"></i></div>
                            <?php endif; ?>
                        </a>
                        <div class="card-body d-flex flex-column">
                            <small class="text-muted mb-1"><?= e(format_tanggal($post['tanggal'], false)) ?></small>
                            <h2 class="h6">
                                <a href="<?= e($link) ?>" class="text-dark text-decoration-none"><?= e($post['title']) ?></a>
                            </h2>
                            <p class="small text-muted flex-grow-1">
                                <?= e(mb_strimwidth(preg_replace('/\s+/', ' ', (string) $post['content']), 0, 140, '...')) ?>
                            </p>
                            <a href="<?= e($link) ?>" class="small">Baca selengkapnya <i class="fa-solid fa-arrow-right"></i></a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($totalPages > 1): ?>
            <nav class="mt-4" aria-label="Halaman blog">
                <ul class="pagination justify-content-center flex-wrap">
                    <li class="page-item<?= $page <= 1 ? ' disabled' : '' ?>">
                        <a class="page-link" href="<?= e(url('pages/blog.php' . ($page > 2 ? '?page=' . ($page - 1) : ''))) ?>">&laquo;</a>
                    </li>
                    <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                        <li class="page-item<?= $i === $page ? ' active' : '' ?>">
                            <a class="page-link" href="<?= e(url('pages/blog.php' . ($i > 1 ? '?page=' . $i : ''))) ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item<?= $page >= $totalPages ? ' disabled' : '' ?>">
                        <a class="page-link" href="<?= e(url('pages/blog.php?page=' . ($page + 1))) ?>">&raquo;</a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>

    <?php else: ?>
        <div class="text-center py-5 text-muted">
            <i class="fa-regular fa-newspaper fa-3x mb-3"></i>
            <p class="mb-0">Belum ada artikel yang diterbitkan.</p>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>