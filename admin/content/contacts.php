<?php
// =====================================================
// admin/content/contacts.php
// Pesan masuk dari formulir Kontak: baca, tandai, balas (WhatsApp/email), hapus.
// =====================================================
require_once __DIR__ . '/../includes/admin_functions.php';

$pdo     = db();
$perPage = 10;
$kembali = 'admin/content/contacts.php';

// ---------- Aksi (POST) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf($kembali);

    $aksi = clean_input($_POST['action'] ?? '');
    $id   = (int) ($_POST['id'] ?? 0);

    if ($aksi === 'read_all') {
        $n = $pdo->exec('UPDATE contacts SET is_read = 1 WHERE is_read = 0');
        set_flash('success', $n . ' pesan ditandai sudah dibaca.');
    } elseif (in_array($aksi, ['read', 'unread'], true)) {
        $pdo->prepare('UPDATE contacts SET is_read = ? WHERE id = ?')->execute([$aksi === 'read' ? 1 : 0, $id]);
        set_flash('success', 'Status pesan diperbarui.');
    } elseif ($aksi === 'delete') {
        $pdo->prepare('DELETE FROM contacts WHERE id = ?')->execute([$id]);
        set_flash('success', 'Pesan dihapus.');
    }
    redirect($kembali);
}

// ---------- Filter ----------
$tampil = clean_input($_GET['show'] ?? '');
$q      = mb_substr(clean_input($_GET['q'] ?? ''), 0, 60);
$page   = max(1, (int) ($_GET['page'] ?? 1));

$where  = ['1 = 1'];
$params = [];
if ($tampil === 'unread') {
    $where[] = 'is_read = 0';
}
if ($q !== '') {
    $like    = '%' . addcslashes($q, '%_\\') . '%';
    $where[] = '(name LIKE ? OR subject LIKE ? OR message LIKE ? OR email LIKE ?)';
    array_push($params, $like, $like, $like, $like);
}
$whereSql = implode(' AND ', $where);

$stmt = $pdo->prepare("SELECT COUNT(*) FROM contacts WHERE $whereSql");
$stmt->execute($params);
$totalItems = (int) $stmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalItems / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;

$stmt = $pdo->prepare(
    "SELECT id, name, email, phone, subject, message, is_read, created_at
       FROM contacts WHERE $whereSql
      ORDER BY created_at DESC, id DESC
      LIMIT $perPage OFFSET $offset"
);
$stmt->execute($params);
$pesan = $stmt->fetchAll();

$buatUrl = fn(int $h): string => admin_url_with($kembali, ['show' => $tampil, 'q' => $q, 'page' => $h > 1 ? $h : null]);

$pageTitle = 'Pesan Masuk';
require_once __DIR__ . '/../includes/header.php';
require __DIR__ . '/_nav.php';
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h1 class="h4 mb-0">Pesan Masuk</h1>
    <form method="post" action="<?= e(url($kembali)) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="read_all">
        <button type="submit" class="btn btn-sm btn-outline-secondary">
            <i class="fa-solid fa-check-double me-1"></i> Tandai semua dibaca
        </button>
    </form>
</div>

<form method="get" class="row g-2 mb-3">
    <div class="col-md-5">
        <input type="search" name="q" class="form-control" placeholder="Cari nama, subjek, atau isi pesan"
               value="<?= e($q) ?>" aria-label="Cari pesan">
    </div>
    <div class="col-md-3">
        <select name="show" class="form-select" aria-label="Filter status">
            <option value="">Semua pesan</option>
            <option value="unread"<?= $tampil === 'unread' ? ' selected' : '' ?>>Belum dibaca</option>
        </select>
    </div>
    <div class="col-md-4 d-flex gap-2">
        <button class="btn btn-brand" type="submit"><i class="fa-solid fa-magnifying-glass me-1"></i> Cari</button>
        <a class="btn btn-outline-secondary" href="<?= e(url($kembali)) ?>">Reset</a>
    </div>
</form>

<?php if ($pesan): ?>
    <?php foreach ($pesan as $p): ?>
        <?php
        $wa    = whatsapp_url($p['phone']);
        $mail  = !empty($p['email'])
            ? 'mailto:' . rawurlencode($p['email']) . '?subject=' . rawurlencode('Re: ' . $p['subject'])
            : null;
        ?>
        <div class="card border-0 shadow-sm mb-3<?= $p['is_read'] ? '' : ' border-start border-4 border-danger' ?>">
            <div class="card-body">
                <div class="d-flex justify-content-between flex-wrap gap-2">
                    <div>
                        <div class="fw-semibold">
                            <?= e($p['subject']) ?>
                            <?php if (!$p['is_read']): ?><span class="badge bg-danger ms-1">Baru</span><?php endif; ?>
                        </div>
                        <div class="small text-muted">
                            <?= e($p['name']) ?>
                            <?php if (!empty($p['email'])): ?>&middot; <?= e($p['email']) ?><?php endif; ?>
                            <?php if (!empty($p['phone'])): ?>&middot; <?= e($p['phone']) ?><?php endif; ?>
                            &middot; <?= e(format_tanggal($p['created_at'])) ?>
                        </div>
                    </div>
                </div>

                <p class="mt-3 mb-3"><?= nl2br(e($p['message'])) ?></p>

                <div class="d-flex flex-wrap gap-2">
                    <?php if ($wa): ?>
                        <a href="<?= e($wa) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-success">
                            <i class="fa-brands fa-whatsapp me-1"></i> Balas WhatsApp</a>
                    <?php endif; ?>
                    <?php if ($mail): ?>
                        <a href="<?= e($mail) ?>" class="btn btn-sm btn-outline-primary">
                            <i class="fa-regular fa-envelope me-1"></i> Balas email</a>
                    <?php endif; ?>

                    <form method="post" action="<?= e(url($kembali)) ?>" class="d-inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                        <input type="hidden" name="action" value="<?= $p['is_read'] ? 'unread' : 'read' ?>">
                        <button type="submit" class="btn btn-sm btn-outline-secondary">
                            <?= $p['is_read'] ? 'Tandai belum dibaca' : 'Tandai sudah dibaca' ?>
                        </button>
                    </form>
                    <form method="post" action="<?= e(url($kembali)) ?>" class="d-inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                        <input type="hidden" name="action" value="delete">
                        <button type="submit" class="btn btn-sm btn-outline-danger"
                                data-confirm="Hapus pesan dari <?= e($p['name']) ?>?">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
    <?= admin_pagination($page, $totalPages, $buatUrl) ?>
<?php else: ?>
    <div class="card border-0 shadow-sm">
        <div class="card-body text-center text-muted py-5">
            <i class="fa-regular fa-envelope-open fa-2x mb-2"></i>
            <p class="mb-0">Belum ada pesan<?= ($q !== '' || $tampil !== '') ? ' yang sesuai filter' : '' ?>.</p>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
