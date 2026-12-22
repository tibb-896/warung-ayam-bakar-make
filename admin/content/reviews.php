<?php
// =====================================================
// admin/content/reviews.php
// Moderasi testimoni: setujui, sembunyikan, hapus.
// Testimoni baru dari pelanggan berstatus "menunggu" sampai disetujui di sini.
// =====================================================
require_once __DIR__ . '/../includes/admin_functions.php';

$pdo     = db();
$perPage = 10;
$kembali = 'admin/content/reviews.php';

// ---------- Aksi (POST) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tampilKembali = clean_input($_POST['show'] ?? '');
    $tujuan = admin_url_with($kembali, ['show' => in_array($tampilKembali, ['approved', 'all', 'demo'], true) ? $tampilKembali : '']);
    $tujuan = substr($tujuan, strlen(BASE_URL));        // redirect() menambahkan BASE_URL sendiri
    require_post_csrf($tujuan);

    $aksi = clean_input($_POST['action'] ?? '');
    $id   = (int) ($_POST['id'] ?? 0);

    if ($aksi === 'approve') {
        $pdo->prepare('UPDATE reviews SET is_approved = 1 WHERE id = ?')->execute([$id]);
        set_flash('success', 'Testimoni disetujui dan tampil di website.');
    } elseif ($aksi === 'hide') {
        $pdo->prepare('UPDATE reviews SET is_approved = 0 WHERE id = ?')->execute([$id]);
        set_flash('success', 'Testimoni disembunyikan dari website.');
    } elseif ($aksi === 'delete') {
        $pdo->prepare('DELETE FROM reviews WHERE id = ?')->execute([$id]);
        set_flash('success', 'Testimoni dihapus.');
    } elseif ($aksi === 'delete_demo') {
        $n = $pdo->exec('DELETE FROM reviews WHERE is_demo = 1');
        set_flash('success', $n . ' testimoni demo dihapus.');
    }
    redirect($tujuan);
}

// ---------- Filter ----------
$tampil = clean_input($_GET['show'] ?? '');
if (!in_array($tampil, ['approved', 'all', 'demo'], true)) {
    $tampil = '';                                   // bawaan: yang menunggu persetujuan
}
$page = max(1, (int) ($_GET['page'] ?? 1));

$kondisi = [
    ''         => 'r.is_approved = 0',
    'approved' => 'r.is_approved = 1',
    'demo'     => 'r.is_demo = 1',
    'all'      => '1 = 1',
][$tampil];

$totalItems = (int) $pdo->query("SELECT COUNT(*) FROM reviews r WHERE $kondisi")->fetchColumn();
$totalPages = max(1, (int) ceil($totalItems / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;

$reviews = $pdo->query(
    "SELECT r.id, r.display_name, r.rating, r.comment, r.is_demo, r.is_approved, r.created_at,
            p.name AS product_name, o.order_code
       FROM reviews r
       LEFT JOIN products p ON p.id = r.product_id
       LEFT JOIN orders   o ON o.id = r.order_id
      WHERE $kondisi
      ORDER BY r.created_at DESC, r.id DESC
      LIMIT $perPage OFFSET $offset"
)->fetchAll();

$jumlahDemo = (int) $pdo->query('SELECT COUNT(*) FROM reviews WHERE is_demo = 1')->fetchColumn();
$buatUrl    = fn(int $h): string => admin_url_with($kembali, ['show' => $tampil, 'page' => $h > 1 ? $h : null]);

$pageTitle = 'Testimoni';
require_once __DIR__ . '/../includes/header.php';
require __DIR__ . '/_nav.php';
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h1 class="h4 mb-0">Moderasi Testimoni</h1>
    <?php if ($jumlahDemo > 0): ?>
        <form method="post" action="<?= e(url($kembali)) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete_demo">
            <button type="submit" class="btn btn-sm btn-outline-danger"
                    data-confirm="Hapus semua <?= (int) $jumlahDemo ?> testimoni demo? Testimoni asli tidak terpengaruh.">
                <i class="fa-solid fa-broom me-1"></i> Hapus <?= (int) $jumlahDemo ?> testimoni demo
            </button>
        </form>
    <?php endif; ?>
</div>

<ul class="nav nav-tabs mb-3">
    <?php foreach (['' => 'Menunggu', 'approved' => 'Disetujui', 'demo' => 'Data demo', 'all' => 'Semua'] as $k => $label): ?>
        <li class="nav-item">
            <a class="nav-link<?= $tampil === $k ? ' active' : '' ?>"
               href="<?= e(admin_url_with($kembali, ['show' => $k])) ?>"><?= e($label) ?></a>
        </li>
    <?php endforeach; ?>
</ul>

<?php if ($reviews): ?>
    <?php foreach ($reviews as $r): ?>
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between flex-wrap gap-2">
                    <div>
                        <span class="fw-semibold"><?= e($r['display_name']) ?></span>
                        <span class="text-warning ms-2" aria-label="Nilai <?= (int) $r['rating'] ?> dari 5">
                            <?= str_repeat('★', (int) $r['rating']) . str_repeat('☆', 5 - (int) $r['rating']) ?>
                        </span>
                        <?php if ($r['is_demo']): ?><span class="badge bg-warning text-dark ms-1">DATA DEMO</span><?php endif; ?>
                        <?= $r['is_approved']
                            ? '<span class="badge bg-success ms-1">Tampil</span>'
                            : '<span class="badge bg-secondary ms-1">Menunggu</span>' ?>
                    </div>
                    <div class="small text-muted"><?= e(format_tanggal($r['created_at'])) ?></div>
                </div>
                <?php if ($r['order_code'] || $r['product_name']): ?>
                    <div class="small text-muted">
                        <?= $r['order_code'] ? 'Pesanan ' . e($r['order_code']) : '' ?>
                        <?= $r['product_name'] ? ' &middot; ' . e($r['product_name']) : '' ?>
                    </div>
                <?php endif; ?>

                <p class="my-3"><?= nl2br(e((string) $r['comment'])) ?></p>

                <div class="d-flex gap-2">
                    <form method="post" action="<?= e(url($kembali)) ?>" class="d-inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                        <input type="hidden" name="show" value="<?= e($tampil) ?>">
                        <?php if ($r['is_approved']): ?>
                            <input type="hidden" name="action" value="hide">
                            <button type="submit" class="btn btn-sm btn-outline-secondary">
                                <i class="fa-regular fa-eye-slash me-1"></i> Sembunyikan</button>
                        <?php else: ?>
                            <input type="hidden" name="action" value="approve">
                            <button type="submit" class="btn btn-sm btn-success">
                                <i class="fa-solid fa-check me-1"></i> Setujui</button>
                        <?php endif; ?>
                    </form>
                    <form method="post" action="<?= e(url($kembali)) ?>" class="d-inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                        <input type="hidden" name="show" value="<?= e($tampil) ?>">
                        <input type="hidden" name="action" value="delete">
                        <button type="submit" class="btn btn-sm btn-outline-danger"
                                data-confirm="Hapus testimoni dari <?= e($r['display_name']) ?>?">
                            <i class="fa-solid fa-trash"></i></button>
                    </form>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
    <?= admin_pagination($page, $totalPages, $buatUrl) ?>
<?php else: ?>
    <div class="card border-0 shadow-sm">
        <div class="card-body text-center text-muted py-5">
            <i class="fa-regular fa-star fa-2x mb-2"></i>
            <p class="mb-0">Tidak ada testimoni pada kategori ini.</p>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
