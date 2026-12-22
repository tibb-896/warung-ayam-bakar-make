<?php
// =====================================================
// admin/reports/sales.php
// Laporan penjualan per periode, dengan ekspor CSV dan tombol cetak.
//
// Definisi (sama dengan dashboard admin):
//   Pendapatan  = total pesanan berstatus "Selesai" yang pembayarannya "Lunas"
//                 (tanggal pendapatan = tanggal selesai)
//   Pengeluaran = jumlah data di tabel expenses pada rentang tanggal
//   Laba        = pendapatan - pengeluaran (laba sederhana)
// =====================================================
require_once __DIR__ . '/../includes/admin_functions.php';

$pdo  = db();
$self = 'admin/reports/sales.php';

// ---------- Parameter ----------
$dari   = clean_input($_GET['from'] ?? '');
$sampai = clean_input($_GET['to'] ?? '');
$modeGrup = clean_input($_GET['group'] ?? 'day');

if (!valid_date_ymd($dari))   { $dari   = date('Y-m-01'); }
if (!valid_date_ymd($sampai)) { $sampai = date('Y-m-d'); }
if ($dari > $sampai) {
    [$dari, $sampai] = [$sampai, $dari];
}
if ((strtotime($sampai) - strtotime($dari)) > 366 * 86400) {
    $dari = date('Y-m-d', strtotime($sampai . ' -366 days'));
}
if (!in_array($modeGrup, ['day', 'month'], true)) {
    $modeGrup = 'day';
}

$tglEkspresi = 'DATE(COALESCE(o.completed_at, o.created_at))';
$periodeSql  = $modeGrup === 'month'
    ? "DATE_FORMAT(COALESCE(o.completed_at, o.created_at), '%Y-%m')"
    : $tglEkspresi;                                    // dari daftar tetap, bukan input pengguna

$dasar  = 'FROM orders o JOIN payments p ON p.order_id = o.id';
$syarat = "o.order_status = 'Selesai' AND p.payment_status = 'Lunas' AND $tglEkspresi BETWEEN ? AND ?";
$rentang = [$dari, $sampai];

// ---------- Ringkasan ----------
$stmt = $pdo->prepare(
    "SELECT COUNT(*) AS pesanan, COALESCE(SUM(o.subtotal), 0) AS kotor, COALESCE(SUM(o.discount_amount), 0) AS diskon,
            COALESCE(SUM(o.delivery_fee), 0) AS ongkir, COALESCE(SUM(o.total_amount), 0) AS pendapatan
       $dasar WHERE $syarat"
);
$stmt->execute($rentang);
$ring = $stmt->fetch();

$stmt = $pdo->prepare('SELECT COALESCE(SUM(amount), 0) FROM expenses WHERE expense_date BETWEEN ? AND ?');
$stmt->execute($rentang);
$pengeluaran = (float) $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE order_status = 'Dibatalkan' AND DATE(created_at) BETWEEN ? AND ?");
$stmt->execute($rentang);
$dibatalkan = (int) $stmt->fetchColumn();

$pendapatan = (float) $ring['pendapatan'];
$laba       = $pendapatan - $pengeluaran;
$rata       = (int) $ring['pesanan'] > 0 ? $pendapatan / (int) $ring['pesanan'] : 0.0;

// ---------- Per periode ----------
$stmt = $pdo->prepare(
    "SELECT $periodeSql AS periode, COUNT(*) AS pesanan, SUM(o.subtotal) AS kotor, SUM(o.discount_amount) AS diskon,
            SUM(o.delivery_fee) AS ongkir, SUM(o.total_amount) AS pendapatan
       $dasar WHERE $syarat GROUP BY periode ORDER BY periode ASC"
);
$stmt->execute($rentang);
$perPeriode = $stmt->fetchAll();

// ---------- Ekspor CSV (dikirim sebelum HTML apa pun) ----------
if (($_GET['export'] ?? '') === 'csv') {
    $tulis = function ($out, array $baris): void {
        fputcsv($out, $baris, ',', '"', '\\');
    };
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="laporan-penjualan-' . $dari . '_sd_' . $sampai . '.csv"');
    echo "\xEF\xBB\xBF";                                 // BOM agar Excel membaca UTF-8
    $out = fopen('php://output', 'w');
    $tulis($out, ['Laporan Penjualan', $dari, 'sampai', $sampai]);
    $tulis($out, []);
    $tulis($out, [$modeGrup === 'month' ? 'Bulan' : 'Tanggal', 'Jumlah pesanan', 'Subtotal', 'Diskon', 'Ongkir', 'Pendapatan']);
    foreach ($perPeriode as $b) {
        $tulis($out, [$b['periode'], (int) $b['pesanan'], (float) $b['kotor'], (float) $b['diskon'],
                      (float) $b['ongkir'], (float) $b['pendapatan']]);
    }
    $tulis($out, []);
    $tulis($out, ['TOTAL PENDAPATAN', '', '', '', '', $pendapatan]);
    $tulis($out, ['Pengeluaran', '', '', '', '', $pengeluaran]);
    $tulis($out, ['LABA', '', '', '', '', $laba]);
    fclose($out);
    exit;
}

// ---------- Menu terlaris & metode bayar ----------
$stmt = $pdo->prepare(
    "SELECT od.product_name, SUM(od.quantity) AS porsi, SUM(od.subtotal) AS nilai
       FROM order_details od JOIN orders o ON o.id = od.order_id JOIN payments p ON p.order_id = o.id
      WHERE $syarat
      GROUP BY od.product_id, od.product_name
      ORDER BY porsi DESC, nilai DESC LIMIT 10"
);
$stmt->execute($rentang);
$terlaris = $stmt->fetchAll();

$stmt = $pdo->prepare(
    "SELECT p.method, COUNT(*) AS jumlah, SUM(o.total_amount) AS nilai $dasar WHERE $syarat GROUP BY p.method ORDER BY nilai DESC"
);
$stmt->execute($rentang);
$perMetode = $stmt->fetchAll();

$urlCsv = admin_url_with($self, ['from' => $dari, 'to' => $sampai, 'group' => $modeGrup, 'export' => 'csv']);

$pageTitle = 'Laporan Penjualan';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h1 class="h4 mb-0">Laporan Penjualan</h1>
    <div class="d-flex gap-2">
        <a href="<?= e($urlCsv) ?>" class="btn btn-sm btn-outline-success"><i class="fa-solid fa-file-csv me-1"></i> Unduh CSV</a>
        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.print()">
            <i class="fa-solid fa-print me-1"></i> Cetak</button>
    </div>
</div>

<form method="get" class="card border-0 shadow-sm mb-3 no-print">
    <div class="card-body row g-2 align-items-end">
        <div class="col-md-3">
            <label for="from" class="form-label small mb-1">Dari tanggal</label>
            <input type="date" class="form-control" id="from" name="from" value="<?= e($dari) ?>">
        </div>
        <div class="col-md-3">
            <label for="to" class="form-label small mb-1">Sampai tanggal</label>
            <input type="date" class="form-control" id="to" name="to" value="<?= e($sampai) ?>">
        </div>
        <div class="col-md-3">
            <label for="group" class="form-label small mb-1">Kelompokkan per</label>
            <select class="form-select" id="group" name="group">
                <option value="day"<?= $modeGrup === 'day' ? ' selected' : '' ?>>Hari</option>
                <option value="month"<?= $modeGrup === 'month' ? ' selected' : '' ?>>Bulan</option>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button class="btn btn-brand" type="submit">Tampilkan</button>
            <a class="btn btn-outline-secondary" href="<?= e(url($self)) ?>">Reset</a>
        </div>
        <div class="col-12 d-flex flex-wrap gap-2 small">
            <span class="text-muted">Pintasan:</span>
            <a href="<?= e(admin_url_with($self, ['from' => date('Y-m-d'), 'to' => date('Y-m-d')])) ?>">Hari ini</a>
            <a href="<?= e(admin_url_with($self, ['from' => date('Y-m-d', strtotime('-6 days')), 'to' => date('Y-m-d')])) ?>">7 hari</a>
            <a href="<?= e(admin_url_with($self, ['from' => date('Y-m-01'), 'to' => date('Y-m-d')])) ?>">Bulan ini</a>
            <a href="<?= e(admin_url_with($self, ['from' => date('Y-m-01', strtotime('first day of last month')), 'to' => date('Y-m-t', strtotime('first day of last month'))])) ?>">Bulan lalu</a>
            <a href="<?= e(admin_url_with($self, ['from' => date('Y-01-01'), 'to' => date('Y-m-d'), 'group' => 'month'])) ?>">Tahun ini</a>
        </div>
    </div>
</form>

<p class="small text-muted">Periode <strong><?= e(format_tanggal($dari, false)) ?></strong> s/d <strong><?= e(format_tanggal($sampai, false)) ?></strong>.
    Pendapatan dihitung dari pesanan <em>Selesai</em> yang pembayarannya <em>Lunas</em>.</p>

<div class="row g-3 mb-4">
    <?php foreach ([
        ['Pendapatan',        format_rupiah($pendapatan),      'fa-sack-dollar',  ''],
        ['Pesanan selesai',   (string) (int) $ring['pesanan'], 'fa-circle-check', $dibatalkan > 0 ? $dibatalkan . ' dibatalkan' : ''],
        ['Rata-rata/pesanan', format_rupiah($rata),            'fa-receipt',      ''],
        ['Pengeluaran',       format_rupiah($pengeluaran),     'fa-money-bill-trend-up', ''],
        ['Laba sederhana',    format_rupiah($laba),            'fa-chart-line',   $laba < 0 ? 'rugi pada periode ini' : ''],
    ] as [$label, $nilai, $ikon, $catatan]): ?>
        <div class="col-6 col-lg">
            <div class="card stat-card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <span class="stat-icon"><i class="fa-solid <?= e($ikon) ?>"></i></span>
                        <span class="small text-muted"><?= e($label) ?></span>
                    </div>
                    <div class="stat-value <?= ($label === 'Laba sederhana' && $laba < 0) ? 'text-danger' : '' ?>"><?= e($nilai) ?></div>
                    <?php if ($catatan !== ''): ?><div class="small text-muted"><?= e($catatan) ?></div><?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <h2 class="h6 mb-3">Rincian per <?= $modeGrup === 'month' ? 'bulan' : 'hari' ?></h2>
                <?php if ($perPeriode): ?>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr><th><?= $modeGrup === 'month' ? 'Bulan' : 'Tanggal' ?></th><th class="text-center">Pesanan</th>
                                    <th class="text-end">Subtotal</th><th class="text-end">Diskon</th><th class="text-end">Ongkir</th>
                                    <th class="text-end">Pendapatan</th></tr>
                            </thead>
                            <tbody>
                            <?php foreach ($perPeriode as $b): ?>
                                <tr>
                                    <td><?= e($modeGrup === 'month' ? $b['periode'] : format_tanggal($b['periode'], false)) ?></td>
                                    <td class="text-center"><?= (int) $b['pesanan'] ?></td>
                                    <td class="text-end"><?= e(format_rupiah($b['kotor'])) ?></td>
                                    <td class="text-end"><?= e(format_rupiah($b['diskon'])) ?></td>
                                    <td class="text-end"><?= e(format_rupiah($b['ongkir'])) ?></td>
                                    <td class="text-end fw-semibold"><?= e(format_rupiah($b['pendapatan'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr class="fw-semibold table-light">
                                    <td>Total</td><td class="text-center"><?= (int) $ring['pesanan'] ?></td>
                                    <td class="text-end"><?= e(format_rupiah($ring['kotor'])) ?></td>
                                    <td class="text-end"><?= e(format_rupiah($ring['diskon'])) ?></td>
                                    <td class="text-end"><?= e(format_rupiah($ring['ongkir'])) ?></td>
                                    <td class="text-end"><?= e(format_rupiah($pendapatan)) ?></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-muted text-center py-4 mb-0">Belum ada penjualan selesai pada periode ini.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <h2 class="h6 mb-3">Menu terlaris</h2>
                <?php if ($terlaris): ?>
                    <ol class="mb-0 ps-3">
                        <?php foreach ($terlaris as $t): ?>
                            <li class="mb-1"><?= e($t['product_name']) ?>
                                <div class="small text-muted"><?= (int) $t['porsi'] ?> porsi &middot; <?= e(format_rupiah($t['nilai'])) ?></div></li>
                        <?php endforeach; ?>
                    </ol>
                <?php else: ?><p class="small text-muted mb-0">Belum ada data.</p><?php endif; ?>
            </div>
        </div>
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h2 class="h6 mb-3">Metode pembayaran</h2>
                <?php if ($perMetode): ?>
                    <?php foreach ($perMetode as $m): ?>
                        <div class="d-flex justify-content-between small border-bottom py-1">
                            <span><?= e($m['method']) ?> (<?= (int) $m['jumlah'] ?>)</span>
                            <span><?= e(format_rupiah($m['nilai'])) ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?><p class="small text-muted mb-0">Belum ada data.</p><?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
