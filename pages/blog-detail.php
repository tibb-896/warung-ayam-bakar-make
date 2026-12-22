<?php
// =====================================================
// pages/blog-detail.php
// Satu artikel. Dibuka lewat: blog-detail.php?slug=judul-artikel
// Isi artikel adalah teks biasa (di-escape), baris baru dipertahankan.
// =====================================================
require_once __DIR__ . '/../includes/auth.php';

$pdo  = db();
$slug = clean_input($_GET['slug'] ?? '');

$stmt = $pdo->prepare(
    'SELECT b.id, b.title, b.slug, b.content, b.image,
            COALESCE(b.published_at, b.created_at) AS tanggal,
            u.name AS penulis
       FROM blogs b
       LEFT JOIN users u ON u.id = b.author_id
      WHERE b.slug = ? AND b.is_published = 1 AND COALESCE(b.published_at, b.created_at) <= NOW()
      LIMIT 1'
);
$stmt->execute([$slug]);
$post = $stmt->fetch();

if (!$post) {
    http_response_code(404);
    $pageTitle = 'Artikel tidak ditemukan';
    require_once __DIR__ . '/../includes/header.php';
    ?>
    <div class="container py-5 text-center">
        <i class="fa-regular fa-face-frown fa-3x text-muted mb-3"></i>
        <h1 class="h4">Artikel tidak ditemukan</h1>
        <a href="<?= e(url('pages/blog.php')) ?>" class="btn btn-brand mt-2">Kembali ke blog</a>
    </div>
    <?php
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

// Artikel terbaru lainnya
$stmt = $pdo->prepare(
    "SELECT title, slug, COALESCE(published_at, created_at) AS tanggal
       FROM blogs
      WHERE is_published = 1 AND COALESCE(published_at, created_at) <= NOW() AND id <> ?
      ORDER BY tanggal DESC, id DESC
      LIMIT 5"
);
$stmt->execute([$post['id']]);
$lainnya = $stmt->fetchAll();

$gambar = !empty($post['image']) ? UPLOAD_URL . 'blogs/' . rawurlencode($post['image']) : null;

$pageTitle       = $post['title'];
$metaDescription = mb_strimwidth(preg_replace('/\s+/', ' ', (string) $post['content']), 0, 150, '...');
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= e(url('index.php')) ?>">Beranda</a></li>
            <li class="breadcrumb-item"><a href="<?= e(url('pages/blog.php')) ?>">Blog</a></li>
            <li class="breadcrumb-item active" aria-current="page"><?= e(mb_strimwidth($post['title'], 0, 40, '...')) ?></li>
        </ol>
    </nav>

    <div class="row g-4">
        <article class="col-lg-8">
            <h1 class="h3"><?= e($post['title']) ?></h1>
            <p class="text-muted small">
                <?= e(format_tanggal($post['tanggal'], false)) ?>
                <?= $post['penulis'] ? ' &middot; oleh ' . e($post['penulis']) : '' ?>
            </p>
            <?php if ($gambar): ?>
                <img src="<?= e($gambar) ?>" alt="<?= e($post['title']) ?>" class="img-fluid rounded mb-3">
            <?php endif; ?>
            <div><?= nl2br(e($post['content'])) ?></div>
        </article>

        <aside class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h6 mb-3">Artikel lainnya</h2>
                    <?php if ($lainnya): ?>
                        <ul class="list-unstyled mb-0">
                            <?php foreach ($lainnya as $item): ?>
                                <li class="mb-2">
                                    <a href="<?= e(url('pages/blog-detail.php?slug=' . urlencode($item['slug']))) ?>"
                                       class="text-decoration-none"><?= e($item['title']) ?></a>
                                    <div class="small text-muted"><?= e(format_tanggal($item['tanggal'], false)) ?></div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p class="small text-muted mb-0">Belum ada artikel lain.</p>
                    <?php endif; ?>
                </div>
            </div>
        </aside>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>