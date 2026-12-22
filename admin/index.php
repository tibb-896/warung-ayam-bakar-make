<?php
// =====================================================
// admin/index.php
// Dashboard admin. Semua angka dari database (0 bila masih kosong).
//
// Definisi yang dipakai di seluruh laporan:
//   Pendapatan  = total pesanan berstatus "Selesai" yang pembayarannya "Lunas"
//                 (tanggal pendapatan = tanggal selesai)
//   Pengeluaran = jumlah data di tabel expenses
//   Laba        = pendapatan - pengeluaran (laba sederhana)
// =====================================================
require_once __DIR__ . '/includes/admin_auth.php';

$pdo = db();

// ---------- Kartu statistik ----------
$stat = $pdo->query(
    "SELECT
        (SELECT COUNT(*) FROM products)                                  AS total_produk,
        (SELECT COUNT(*) FROM customers)                                 AS total_pelanggan,
        (SELECT COUNT(*) FROM orders WHERE order_status = 'Pending')     AS pending,
        (SELECT COUNT(*) FROM orders WHERE order_status = 'Diproses')    AS diproses,
        (SELECT COUNT(*) FROM orders WHERE order_status = 'Selesai')     AS selesai,
        (SELECT COALESCE(SUM(o.total_amount), 0)
           FROM orders o JOIN payments p ON p.order_id = o.id
          WHERE o.order_status = 'Selesai' AND p.payment_status = 'Lunas') AS pendapatan"
)->fetch();

// ---------- Ringkasan transaksi per periode ----------
function ringkasan_periode(PDO $pdo, ?string $mulai): array
{
    $param = $mulai !== null ? [$mulai] : [];

    // Jumlah pesanan (tidak termasuk yang dibatalkan)
    $sql = "SELECT COUNT(*) FROM orders WHERE order_status <> 'Dibatalkan'"
         . ($mulai !== null ? ' AND DATE(created_at) >= ?' : '');
    $stmt = $pdo->prepare($sql);
    $stmt->execute($param);
    $pesanan = (int) $stmt->fetchColumn();

    // Pendapatan
    $sql = "SELECT COALESCE(SUM(o.total_amount), 0)
              FROM orders o JOIN payments p ON p.order_id = o.id
             WHERE o.order_status = 'Selesai' AND p.payment_status = 'Lunas'"
         . ($mulai !== null ? ' AND DATE(COALESCE(o.completed_at, o.created_at)) >= ?' : '');
    $stmt = $pdo->prepare($sql);
    $stmt->execute($param);
    $pendapatan = (float) $stmt->fetchColumn();

    // Pengeluaran
    $sql = 'SELECT COALESCE(SUM(amount), 0) FROM expenses WHERE 1 = 1'
         . ($mulai !== null ? ' AND expense_date >= ?' : '');
    $stmt = $pdo->prepare($sql);
    $stmt->execute($param);
    $pengeluaran = (float) $stmt->fetchColumn();

    return [
        'pesanan'     => $pesanan,
        'pendapatan'  => $pendapatan,
        'pengeluaran' => $pengeluaran,
        'laba'        => $pendapatan - $pengeluaran,
    ];
}

$periode = [
    'Hari ini'        => date('Y-m-d'),
    '7 hari terakhir' => date('Y-m-d', strtotime('-6 days')),
    'Bulan ini'       => date('Y-m-01'),
    'Semua waktu'     => null,
];
$ringkasan = [];
foreach ($periode as $nama => $mulai) {
    $ringkasan[$nama] = ringkasan_periode($pdo, $mulai);
}
$pendapatanBulanIni = $ringkasan['Bulan ini']['pendapatan'];

// ---------- Pesanan terbaru ----------
$pesananTerbaru = $pdo->query(
    'SELECT o.id, o.order_code, o.order_status, o.total_amount, o.created_at,
            cu.name AS customer_name, p.payment_status
       FROM orders o
       JOIN customers cu ON cu.id = o.customer_id
       LEFT JOIN payments p ON p.order_id = o.id
      ORDER BY o.created_at DESC, o.id DESC
      LIMIT 8'
)->fetchAll();

// ---------- Menu dengan porsi menipis (<= 5 porsi) ----------
$menuMenipis = $pdo->query(
    'SELECT p.name, x.porsi
       FROM products p
       JOIN (SELECT ps.product_id, MIN(FLOOR(s.quantity / ps.qty_used)) AS porsi
               FROM product_stocks ps
               JOIN stocks s ON s.id = ps.stock_id
              GROUP BY ps.product_id) x ON x.product_id = p.id
      WHERE p.is_available = 1 AND x.porsi <= 5
      ORDER BY x.porsi ASC, p.name ASC
      LIMIT 8'
)->fetchAll();

// ---------- Bahan dengan stok rendah/habis ----------
$bahanRendah = $pdo->query(
    'SELECT name, unit, quantity, min_quantity
       FROM stocks
      WHERE quantity <= min_quantity
      ORDER BY quantity ASC, name ASC
      LIMIT 8'
)->fetchAll();

$pageTitle = 'Dashboard';
require_once __DIR__ . '/includes/header.php';
?>

<section class="admin-page-heading">
    <div>
        <span class="admin-eyebrow">Ringkasan operasional</span>
        <h1>Dashboard</h1>
        <p>Pantau aktivitas, pesanan, dan performa Warung Ayam Bakar Mak'e hari ini.</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a class="btn btn-outline-secondary" href="<?= e(url('admin/reports/sales.php')) ?>"><i class="fa-solid fa-chart-line me-2"></i>Lihat laporan</a>
        <a class="btn btn-danger" href="<?= e(url('admin/orders/index.php')) ?>"><i class="fa-solid fa-receipt me-2"></i>Kelola pesanan</a>
    </div>
</section>

<div class="row g-3 mb-4">
    <?php
    $kartu = [
        ['Total Produk', (int) $stat['total_produk'], 'fa-burger', 'admin/products/index.php', false, 'Menu yang tersedia di katalog'],
        ['Total Pelanggan', (int) $stat['total_pelanggan'], 'fa-users', 'admin/customers/index.php', false, 'Pelanggan terdaftar'],
        ['Pesanan Pending', (int) $stat['pending'], 'fa-hourglass-half', 'admin/orders/index.php?status=Pending', false, 'Menunggu konfirmasi'],
        ['Pesanan Diproses', (int) $stat['diproses'], 'fa-fire-burner', 'admin/orders/index.php?status=Diproses', false, 'Sedang disiapkan'],
        ['Pesanan Selesai', (int) $stat['selesai'], 'fa-circle-check', 'admin/orders/index.php?status=Selesai', false, 'Pesanan terselesaikan'],
        ['Pendapatan', (float) $stat['pendapatan'], 'fa-sack-dollar', 'admin/reports/sales.php', true, 'Bulan ini ' . format_rupiah($pendapatanBulanIni)],
    ];
    foreach ($kartu as [$label, $nilai, $ikon, $tautan, $rupiah, $catatan]): ?>
        <div class="col-6 col-md-4 col-xxl-2">
            <a href="<?= e(url($tautan)) ?>" class="text-decoration-none text-dark d-block h-100">
                <div class="card stat-card">
                    <div class="card-body">
                        <span class="stat-icon"><i class="fa-solid <?= e($ikon) ?>"></i></span>
                        <div class="min-w-0">
                            <div class="stat-label"><?= e($label) ?></div>
                            <div class="stat-value"><?= $rupiah ? e(format_rupiah($nilai)) : number_format((int) $nilai) ?></div>
                            <div class="stat-note"><?= e($catatan) ?></div>
                        </div>
                    </div>
                </div>
            </a>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-3 mb-4">
    <div class="col-xl-8">
        <section class="card h-100">
            <div class="card-body">
                <div class="admin-panel-title">
                    <div><h2>Pesanan terbaru</h2><p>Aktivitas pesanan yang baru masuk ke sistem.</p></div>
                    <a href="<?= e(url('admin/orders/index.php')) ?>" class="btn btn-sm btn-outline-danger">Semua pesanan <i class="fa-solid fa-arrow-right ms-1"></i></a>
                </div>
                <?php if ($pesananTerbaru): ?>
                    <div class="table-responsive">
                        <table class="table table-hover table-admin align-middle">
                            <thead><tr><th>Nomor pesanan</th><th>Pelanggan</th><th class="text-end">Total</th><th>Status</th><th>Pembayaran</th><th>Waktu</th></tr></thead>
                            <tbody>
                            <?php foreach ($pesananTerbaru as $po): ?>
                                <tr>
                                    <td><a href="<?= e(url('admin/orders/detail.php?id=' . (int) $po['id'])) ?>"><?= e($po['order_code']) ?></a></td>
                                    <td><?= e($po['customer_name']) ?></td>
                                    <td class="text-end fw-semibold"><?= e(format_rupiah($po['total_amount'])) ?></td>
                                    <td><?= status_badge($po['order_status']) ?></td>
                                    <td><?= status_badge((string) ($po['payment_status'] ?? 'Belum Dibayar')) ?></td>
                                    <td class="text-nowrap"><?= e(format_tanggal($po['created_at'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="admin-empty"><i class="fa-regular fa-clipboard"></i>Belum ada pesanan yang masuk.</div>
                <?php endif; ?>
            </div>
        </section>
    </div>
    <div class="col-xl-4">
        <section class="card mb-3">
            <div class="card-body">
                <div class="admin-panel-title"><div><h2>Menu porsi menipis</h2><p>Perkiraan sisa porsi berdasarkan bahan.</p></div><span class="admin-panel-icon"><i class="fa-solid fa-bowl-food"></i></span></div>
                <?php if ($menuMenipis): ?>
                    <?php foreach ($menuMenipis as $menu): ?>
                        <div class="admin-list-row"><span class="item-name"><?= e($menu['name']) ?></span>
                            <?php if ((int) $menu['porsi'] < 1): ?><span class="badge text-bg-secondary">Habis</span>
                            <?php else: ?><span class="badge text-bg-warning">Sisa <?= (int) $menu['porsi'] ?> porsi</span><?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?><div class="admin-empty"><i class="fa-solid fa-circle-check"></i>Tidak ada menu yang menipis.</div><?php endif; ?>
            </div>
        </section>
        <section class="card">
            <div class="card-body">
                <div class="admin-panel-title"><div><h2>Bahan stok rendah</h2><p>Bahan yang perlu segera diperiksa.</p></div><a href="<?= e(url('admin/stocks/index.php')) ?>" class="small fw-semibold">Kelola</a></div>
                <?php if ($bahanRendah): ?>
                    <?php foreach ($bahanRendah as $bahan): ?>
                        <div class="admin-list-row">
                            <div><div class="item-name"><?= e($bahan['name']) ?></div><div class="item-meta">Minimum <?= e(number_format((float) $bahan['min_quantity'], 2, ',', '.')) ?> <?= e($bahan['unit']) ?></div></div>
                            <span class="text-nowrap fw-bold <?= (float) $bahan['quantity'] <= 0 ? 'text-danger' : 'text-warning' ?>"><?= e(number_format((float) $bahan['quantity'], 2, ',', '.')) ?> <?= e($bahan['unit']) ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?><div class="admin-empty"><i class="fa-solid fa-box-open"></i>Semua bahan berada di atas stok minimum.</div><?php endif; ?>
            </div>
        </section>
    </div>
</div>

<section class="card mb-3">
    <div class="card-body">
        <div class="admin-panel-title"><div><h2>Ringkasan transaksi</h2><p>Perbandingan pesanan, pendapatan, dan pengeluaran berdasarkan periode.</p></div><span class="admin-panel-icon"><i class="fa-solid fa-chart-column"></i></span></div>
        <div class="table-responsive">
            <table class="table table-admin admin-summary-table align-middle">
                <thead><tr><th>Periode</th><th class="text-center">Pesanan</th><th class="text-end">Pendapatan</th><th class="text-end">Pengeluaran</th><th class="text-end">Laba sederhana</th></tr></thead>
                <tbody>
                <?php foreach ($ringkasan as $nama => $r): ?>
                    <tr><td><?= e($nama) ?></td><td class="text-center"><?= (int) $r['pesanan'] ?></td><td class="text-end"><?= e(format_rupiah($r['pendapatan'])) ?></td><td class="text-end"><?= e(format_rupiah($r['pengeluaran'])) ?></td><td class="text-end fw-bold <?= $r['laba'] < 0 ? 'text-danger' : 'text-success' ?>"><?= e(format_rupiah($r['laba'])) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="small text-muted mt-3 mb-0"><i class="fa-solid fa-circle-info me-1"></i>Pendapatan dihitung dari pesanan berstatus <em>Selesai</em> dengan pembayaran <em>Lunas</em>. Pengeluaran berasal dari transaksi yang dicatat pada menu Pengeluaran.</p>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
