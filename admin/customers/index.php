<?php
// =====================================================
// admin/customers/index.php
// Daftar pelanggan: cari, urutkan, lihat total pesanan dan total belanja.
// =====================================================
require_once __DIR__ . '/../includes/admin_functions.php';

$pdo     = db();
$perPage = 12;
$self    = 'admin/customers/index.php';

$q     = mb_substr(clean_input($_GET['q'] ?? ''), 0, 60);
$urut  = clean_input($_GET['sort'] ?? 'baru');
$page  = max(1, (int) ($_GET['page'] ?? 1));

$urutan = [
    'baru'    => ['Pelanggan terbaru',      'cu.created_at DESC, cu.id DESC'],
    'belanja' => ['Belanja terbanyak',      'total_belanja DESC, cu.id DESC'],
    'pesanan' => ['Pesanan terbanyak',      'total_pesanan DESC, cu.id DESC'],
    'terakhir'=> ['Pesan terakhir terbaru', 'terakhir IS NULL, terakhir DESC, cu.id DESC'],
    'nama'    => ['Nama (A-Z)',             'cu.name ASC, cu.id ASC'],
];
if (!isset($urutan[$urut])) {
    $urut = 'baru';
}

$where  = ['1 = 1'];
$params = [];
if ($q !== '') {
    $like    = '%' . addcslashes($q, '%_\\') . '%';
    $where[] = '(cu.name LIKE ? OR cu.phone LIKE ? OR cu.email LIKE ?)';
    array_push($params, $like, $like, $like);
}
$whereSql = implode(' AND ', $where);

$stmt = $pdo->prepare("SELECT COUNT(*) FROM customers cu WHERE $whereSql");
$stmt->execute($params);
$totalItems = (int) $stmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalItems / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;

$orderBy = $urutan[$urut][1];     // dari daftar tetap di atas, bukan input pengguna
$stmt = $pdo->prepare(
    "SELECT cu.id, cu.name, cu.phone, cu.email, cu.created_at, cu.user_id,
            (SELECT COUNT(*) FROM orders o WHERE o.customer_id = cu.id AND o.order_status <> 'Dibatalkan') AS total_pesanan,
            (SELECT COALESCE(SUM(o.total_amount), 0) FROM orders o WHERE o.customer_id = cu.id AND o.order_status = 'Selesai') AS total_belanja,
            (SELECT MAX(o.created_at) FROM orders o WHERE o.customer_id = cu.id) AS terakhir
       FROM customers cu
      WHERE $whereSql
      ORDER BY $orderBy
      LIMIT $perPage OFFSET $offset"
);
$stmt->execute($params);
$pelanggan = $stmt->fetchAll();

$ringkas = $pdo->query(
    "SELECT COUNT(*) AS total,
            SUM(created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)) AS baru30,
            (SELECT COUNT(DISTINCT customer_id) FROM orders WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)) AS aktif30
       FROM customers"
)->fetch();

$buatUrl = fn(int $h): string => admin_url_with($self, ['q' => $q, 'sort' => $urut !== 'baru' ? $urut : '', 'page' => $h > 1 ? $h : null]);

$pageTitle = 'Pelanggan';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h1 class="h4 mb-0">Pelanggan</h1>
    <a href="<?= e(url('admin/crm/index.php')) ?>" class="btn btn-sm btn-outline-secondary">
        <i class="fa-solid fa-address-book me-1"></i> Segmentasi CRM</a>
</div>

<div class="row g-3 mb-3">
    <?php foreach ([
        ['Total pelanggan',           (int) $ringkas['total'],  'fa-users'],
        ['Bergabung 30 hari terakhir',(int) $ringkas['baru30'], 'fa-user-plus'],
        ['Memesan 30 hari terakhir',  (int) $ringkas['aktif30'],'fa-bag-shopping'],
    ] as [$label, $nilai, $ikon]): ?>
        <div class="col-md-4">
            <div class="card stat-card h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="stat-icon"><i class="fa-solid <?= e($ikon) ?>"></i></span>
                    <div><div class="small text-muted"><?= e($label) ?></div><div class="stat-value"><?= $nilai ?></div></div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<form method="get" class="row g-2 mb-3">
    <div class="col-md-5">
        <input type="search" name="q" class="form-control" placeholder="Cari nama, telepon, atau email"
               value="<?= e($q) ?>" aria-label="Cari pelanggan">
    </div>
    <div class="col-md-4">
        <select name="sort" class="form-select" aria-label="Urutkan">
            <?php foreach ($urutan as $k => [$label]): ?>
                <option value="<?= e($k) ?>"<?= $urut === $k ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-3 d-flex gap-2">
        <button class="btn btn-brand" type="submit"><i class="fa-solid fa-magnifying-glass me-1"></i> Cari</button>
        <a class="btn btn-outline-secondary" href="<?= e(url($self)) ?>">Reset</a>
    </div>
</form>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <?php if ($pelanggan): ?>
            <div class="table-responsive">
                <table class="table table-hover table-admin align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Pelanggan</th><th>Kontak</th><th class="text-center">Pesanan</th>
                            <th class="text-end">Total belanja</th><th>Pesan terakhir</th><th class="text-end">Aksi</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($pelanggan as $c): ?>
                        <?php $wa = whatsapp_url($c['phone']); ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= e($c['name']) ?></div>
                                <div class="small text-muted">Bergabung <?= e(format_tanggal($c['created_at'], false)) ?>
                                    <?= $c['user_id'] ? '' : '&middot; offline' ?></div>
                            </td>
                            <td class="small">
                                <?= e((string) ($c['phone'] ?? '-')) ?>
                                <?php if (!empty($c['email'])): ?><div class="text-muted"><?= e($c['email']) ?></div><?php endif; ?>
                            </td>
                            <td class="text-center"><?= (int) $c['total_pesanan'] ?></td>
                            <td class="text-end"><?= e(format_rupiah($c['total_belanja'])) ?></td>
                            <td class="small text-nowrap"><?= e(format_tanggal($c['terakhir'], false)) ?></td>
                            <td class="text-end text-nowrap">
                                <?php if ($wa): ?>
                                    <a href="<?= e($wa) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-success"
                                       title="WhatsApp"><i class="fa-brands fa-whatsapp"></i></a>
                                <?php endif; ?>
                                <a href="<?= e(url('admin/customers/detail.php?id=' . (int) $c['id'])) ?>"
                                   class="btn btn-sm btn-outline-secondary">Profil</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="mt-3"><?= admin_pagination($page, $totalPages, $buatUrl) ?></div>
        <?php else: ?>
            <p class="text-muted text-center py-4 mb-0">Belum ada pelanggan<?= $q !== '' ? ' yang cocok dengan pencarian' : '' ?>.</p>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
