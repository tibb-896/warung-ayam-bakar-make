<?php
// =====================================================
// admin/crm/index.php
// CRM sederhana: segmentasi pelanggan berdasarkan perilaku pesan,
// pelanggan teratas, dan interaksi terbaru.
//   Loyal       : minimal 5 pesanan selesai dan masih memesan dalam 60 hari terakhir
//   Aktif       : memesan dalam 60 hari terakhir
//   Tidak aktif : pernah memesan, tetapi terakhir lebih dari 60 hari lalu
//   Belum pesan : terdaftar tetapi belum pernah memesan
// =====================================================
require_once __DIR__ . '/../includes/admin_functions.php';

$pdo  = db();
$self = 'admin/crm/index.php';

const CRM_BATAS_HARI = 60;
const CRM_MIN_LOYAL  = 5;

$semua = $pdo->query(
    "SELECT cu.id, cu.name, cu.phone,
            COALESCE(SUM(o.order_status = 'Selesai'), 0) AS selesai,
            COALESCE(SUM(CASE WHEN o.order_status = 'Selesai' THEN o.total_amount END), 0) AS belanja,
            MAX(o.created_at) AS terakhir
       FROM customers cu
       LEFT JOIN orders o ON o.customer_id = cu.id
      GROUP BY cu.id, cu.name, cu.phone"
)->fetchAll();

$batas   = strtotime('-' . CRM_BATAS_HARI . ' days');
$segmen  = ['loyal' => [], 'aktif' => [], 'tidak_aktif' => [], 'belum_pesan' => []];
foreach ($semua as $c) {
    if ($c['terakhir'] === null) {
        $kunci = 'belum_pesan';
    } elseif (strtotime($c['terakhir']) < $batas) {
        $kunci = 'tidak_aktif';
    } elseif ((int) $c['selesai'] >= CRM_MIN_LOYAL) {
        $kunci = 'loyal';
    } else {
        $kunci = 'aktif';
    }
    $segmen[$kunci][] = $c;
}

$infoSegmen = [
    'loyal'       => ['Loyal',       'fa-crown',          'success', 'Pelanggan setia: pertahankan dengan promo khusus.'],
    'aktif'       => ['Aktif',       'fa-fire',           'primary', 'Rutin memesan: dorong agar naik menjadi loyal.'],
    'tidak_aktif' => ['Tidak aktif', 'fa-moon',           'warning', 'Lama tidak memesan: ajak kembali lewat WhatsApp.'],
    'belum_pesan' => ['Belum pesan', 'fa-user-clock',     'secondary','Sudah daftar tapi belum memesan: kirim sapaan atau promo pelanggan baru.'],
];

$pilih = clean_input($_GET['segmen'] ?? 'loyal');
if (!isset($segmen[$pilih])) {
    $pilih = 'loyal';
}
$daftar = $segmen[$pilih];
usort($daftar, fn($a, $b) => (float) $b['belanja'] <=> (float) $a['belanja']);
$daftar = array_slice($daftar, 0, 25);

$top = $semua;
usort($top, fn($a, $b) => (float) $b['belanja'] <=> (float) $a['belanja']);
$top = array_values(array_filter(array_slice($top, 0, 5), fn($c) => (float) $c['belanja'] > 0));

$interaksi = $pdo->query(
    'SELECT n.note_type, n.channel, n.note, n.created_at, cu.id AS customer_id, cu.name AS customer_name, u.name AS penulis
       FROM customer_notes n
       JOIN customers cu ON cu.id = n.customer_id
       LEFT JOIN users u ON u.id = n.created_by
      ORDER BY n.created_at DESC, n.id DESC LIMIT 8'
)->fetchAll();

$pageTitle = 'CRM';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h1 class="h4 mb-0">CRM &amp; Segmentasi Pelanggan</h1>
    <a href="<?= e(url('admin/customers/index.php')) ?>" class="btn btn-sm btn-outline-secondary">
        <i class="fa-solid fa-users me-1"></i> Semua pelanggan</a>
</div>

<div class="row g-3 mb-4">
    <?php foreach ($infoSegmen as $kunci => [$label, $ikon, $warna, $saran]): ?>
        <div class="col-6 col-lg-3">
            <a href="<?= e(admin_url_with($self, ['segmen' => $kunci])) ?>" class="text-decoration-none">
                <div class="card stat-card h-100<?= $pilih === $kunci ? ' border border-2 border-' . $warna : '' ?>">
                    <div class="card-body">
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <span class="stat-icon"><i class="fa-solid <?= e($ikon) ?>"></i></span>
                            <span class="text-muted"><?= e($label) ?></span>
                        </div>
                        <div class="stat-value text-dark"><?= count($segmen[$kunci]) ?></div>
                    </div>
                </div>
            </a>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <h2 class="h6 mb-1">Segmen: <?= e($infoSegmen[$pilih][0]) ?></h2>
                <p class="small text-muted"><?= e($infoSegmen[$pilih][3]) ?></p>

                <?php if ($daftar): ?>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr><th>Pelanggan</th><th class="text-center">Pesanan selesai</th><th class="text-end">Total belanja</th>
                                    <th>Terakhir pesan</th><th class="text-end">Aksi</th></tr>
                            </thead>
                            <tbody>
                            <?php foreach ($daftar as $c): ?>
                                <?php $wa = whatsapp_url($c['phone']); ?>
                                <tr>
                                    <td><a href="<?= e(url('admin/customers/detail.php?id=' . (int) $c['id'])) ?>"><?= e($c['name']) ?></a></td>
                                    <td class="text-center"><?= (int) $c['selesai'] ?></td>
                                    <td class="text-end"><?= e(format_rupiah($c['belanja'])) ?></td>
                                    <td class="small"><?= e(format_tanggal($c['terakhir'], false)) ?></td>
                                    <td class="text-end">
                                        <?php if ($wa): ?>
                                            <a href="<?= e($wa) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-success"
                                               title="Hubungi via WhatsApp"><i class="fa-brands fa-whatsapp"></i></a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php if (count($segmen[$pilih]) > 25): ?>
                        <p class="small text-muted mt-2 mb-0">Menampilkan 25 teratas dari <?= count($segmen[$pilih]) ?> pelanggan.</p>
                    <?php endif; ?>
                <?php else: ?>
                    <p class="text-muted text-center py-4 mb-0">Belum ada pelanggan pada segmen ini.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <h2 class="h6 mb-3">Pelanggan teratas</h2>
                <?php if ($top): ?>
                    <ol class="mb-0 ps-3">
                        <?php foreach ($top as $c): ?>
                            <li class="mb-1">
                                <a href="<?= e(url('admin/customers/detail.php?id=' . (int) $c['id'])) ?>"><?= e($c['name']) ?></a>
                                <div class="small text-muted"><?= e(format_rupiah($c['belanja'])) ?> &middot; <?= (int) $c['selesai'] ?> pesanan</div>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php else: ?>
                    <p class="small text-muted mb-0">Belum ada pesanan selesai.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h2 class="h6 mb-3">Interaksi terbaru</h2>
                <?php if ($interaksi): ?>
                    <?php foreach ($interaksi as $n): ?>
                        <div class="border-bottom py-2 small">
                            <a href="<?= e(url('admin/customers/detail.php?id=' . (int) $n['customer_id'])) ?>" class="fw-semibold"><?= e($n['customer_name']) ?></a>
                            <span class="text-muted">&middot; <?= e($n['channel'] ?: $n['note_type']) ?> &middot; <?= e(format_tanggal($n['created_at'], false)) ?></span>
                            <div><?= e(ringkas_teks($n['note'], 90)) ?></div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="small text-muted mb-0">Belum ada catatan. Tambahkan dari halaman profil pelanggan.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
