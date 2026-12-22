<?php
// =====================================================
// admin/analytics/index.php
// Analitik visual (grafik Chart.js): tren pendapatan, jam ramai, status pesanan,
// menu terlaris, metode pembayaran/pengiriman, dan perbandingan bulan ini vs bulan lalu.
// Definisi pendapatan sama dengan dashboard: Selesai + Lunas, tanggal = tanggal selesai.
// =====================================================
require_once __DIR__ . '/../includes/admin_functions.php';

$pdo = db();

$tgl = 'DATE(COALESCE(o.completed_at, o.created_at))';
$sah = "o.order_status = 'Selesai' AND p.payment_status = 'Lunas'";

// ---------- 1. Pendapatan 30 hari terakhir (hari kosong = 0) ----------
$mulai30 = date('Y-m-d', strtotime('-29 days'));
$stmt = $pdo->prepare(
    "SELECT $tgl AS tgl, SUM(o.total_amount) AS total
       FROM orders o JOIN payments p ON p.order_id = o.id
      WHERE $sah AND $tgl >= ? GROUP BY tgl"
);
$stmt->execute([$mulai30]);
$perHari = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

$labelHari = [];
$nilaiHari = [];
for ($i = 29; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $labelHari[] = date('d/m', strtotime($d));
    $nilaiHari[] = (float) ($perHari[$d] ?? 0);
}

// ---------- 2. Pesanan per jam (90 hari terakhir, tanpa yang dibatalkan) ----------
$perJam = $pdo->query(
    "SELECT HOUR(created_at) AS jam, COUNT(*) AS n FROM orders
      WHERE order_status <> 'Dibatalkan' AND created_at >= DATE_SUB(NOW(), INTERVAL 90 DAY)
      GROUP BY jam"
)->fetchAll(PDO::FETCH_KEY_PAIR);
$labelJam = [];
$nilaiJam = [];
for ($j = 0; $j < 24; $j++) {
    $labelJam[] = sprintf('%02d', $j);
    $nilaiJam[] = (int) ($perJam[$j] ?? 0);
}

// ---------- 3. Status pesanan ----------
$perStatus = $pdo->query('SELECT order_status, COUNT(*) AS n FROM orders GROUP BY order_status')->fetchAll(PDO::FETCH_KEY_PAIR);

// ---------- 4. Menu terlaris (semua waktu, pesanan Selesai + Lunas) ----------
$terlaris = $pdo->query(
    "SELECT od.product_name, SUM(od.quantity) AS porsi
       FROM order_details od JOIN orders o ON o.id = od.order_id JOIN payments p ON p.order_id = o.id
      WHERE $sah GROUP BY od.product_id, od.product_name ORDER BY porsi DESC LIMIT 8"
)->fetchAll();

// ---------- 5. Metode pembayaran & pengiriman ----------
$perBayar = $pdo->query(
    "SELECT p.method, COUNT(*) AS n FROM payments p JOIN orders o ON o.id = p.order_id
      WHERE o.order_status <> 'Dibatalkan' GROUP BY p.method"
)->fetchAll(PDO::FETCH_KEY_PAIR);
$perKirim = $pdo->query(
    "SELECT d.delivery_method, COUNT(*) AS n FROM deliveries d JOIN orders o ON o.id = d.order_id
      WHERE o.order_status <> 'Dibatalkan' GROUP BY d.delivery_method"
)->fetchAll(PDO::FETCH_KEY_PAIR);

// ---------- 6. Bulan ini vs bulan lalu ----------
$bandingkan = function (string $awal, string $akhir) use ($pdo, $tgl, $sah): array {
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) AS n, COALESCE(SUM(o.total_amount), 0) AS total
           FROM orders o JOIN payments p ON p.order_id = o.id
          WHERE $sah AND $tgl BETWEEN ? AND ?"
    );
    $stmt->execute([$awal, $akhir]);
    return $stmt->fetch();
};
$bulanIni  = $bandingkan(date('Y-m-01'), date('Y-m-d'));
$bulanLalu = $bandingkan(date('Y-m-01', strtotime('first day of last month')), date('Y-m-t', strtotime('first day of last month')));

$perubahan = function (float $baru, float $lama): ?float {
    return $lama > 0 ? (($baru - $lama) / $lama) * 100 : null;
};
$ubahPendapatan = $perubahan((float) $bulanIni['total'], (float) $bulanLalu['total']);
$ubahPesanan    = $perubahan((float) $bulanIni['n'], (float) $bulanLalu['n']);
$teksUbah = function (?float $v): string {
    if ($v === null) {
        return '<span class="text-muted">tidak ada pembanding</span>';
    }
    $kelas = $v >= 0 ? 'text-success' : 'text-danger';
    $panah = $v >= 0 ? '▲' : '▼';
    return '<span class="' . $kelas . '">' . $panah . ' ' . number_format(abs($v), 1, ',', '.') . '%</span>';
};

$aman = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE;
$data = [
    'labelHari'  => $labelHari,
    'nilaiHari'  => $nilaiHari,
    'labelJam'   => $labelJam,
    'nilaiJam'   => $nilaiJam,
    'statusL'    => array_keys($perStatus),
    'statusN'    => array_map('intval', array_values($perStatus)),
    'menuL'      => array_column($terlaris, 'product_name'),
    'menuN'      => array_map('intval', array_column($terlaris, 'porsi')),
    'bayarL'     => array_keys($perBayar),
    'bayarN'     => array_map('intval', array_values($perBayar)),
    'kirimL'     => array_keys($perKirim),
    'kirimN'     => array_map('intval', array_values($perKirim)),
];

$adaData = array_sum($nilaiHari) > 0 || $perStatus;

$pageTitle = 'Analitik';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h1 class="h4 mb-0">Analitik</h1>
    <a href="<?= e(url('admin/reports/sales.php')) ?>" class="btn btn-sm btn-outline-secondary">
        <i class="fa-solid fa-table me-1"></i> Laporan rinci</a>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card stat-card h-100"><div class="card-body">
            <div class="small text-muted">Pendapatan bulan ini</div>
            <div class="stat-value"><?= e(format_rupiah($bulanIni['total'])) ?></div>
            <div class="small">vs bulan lalu (<?= e(format_rupiah($bulanLalu['total'])) ?>): <?= $teksUbah($ubahPendapatan) ?></div>
        </div></div>
    </div>
    <div class="col-md-6">
        <div class="card stat-card h-100"><div class="card-body">
            <div class="small text-muted">Pesanan selesai bulan ini</div>
            <div class="stat-value"><?= (int) $bulanIni['n'] ?></div>
            <div class="small">vs bulan lalu (<?= (int) $bulanLalu['n'] ?>): <?= $teksUbah($ubahPesanan) ?></div>
        </div></div>
    </div>
</div>

<?php if (!$adaData): ?>
    <div class="alert alert-info">Belum ada data pesanan, jadi grafik masih kosong. Grafik terisi otomatis setelah ada pesanan.</div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-12">
        <div class="card border-0 shadow-sm"><div class="card-body">
            <h2 class="h6 mb-3">Pendapatan 30 hari terakhir</h2>
            <div style="height: 280px;"><canvas id="grafikHari" aria-label="Grafik pendapatan 30 hari" role="img"></canvas></div>
        </div></div>
    </div>
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm"><div class="card-body">
            <h2 class="h6 mb-3">Jam ramai pesanan <span class="text-muted fw-normal">(90 hari terakhir)</span></h2>
            <div style="height: 260px;"><canvas id="grafikJam" aria-label="Grafik pesanan per jam" role="img"></canvas></div>
        </div></div>
    </div>
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm"><div class="card-body">
            <h2 class="h6 mb-3">Menu terlaris <span class="text-muted fw-normal">(porsi)</span></h2>
            <div style="height: 260px;"><canvas id="grafikMenu" aria-label="Grafik menu terlaris" role="img"></canvas></div>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm"><div class="card-body">
            <h2 class="h6 mb-3">Status pesanan</h2>
            <div style="height: 230px;"><canvas id="grafikStatus" aria-label="Grafik status pesanan" role="img"></canvas></div>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm"><div class="card-body">
            <h2 class="h6 mb-3">Metode pembayaran</h2>
            <div style="height: 230px;"><canvas id="grafikBayar" aria-label="Grafik metode pembayaran" role="img"></canvas></div>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm"><div class="card-body">
            <h2 class="h6 mb-3">Pickup vs Delivery</h2>
            <div style="height: 230px;"><canvas id="grafikKirim" aria-label="Grafik pickup dan delivery" role="img"></canvas></div>
        </div></div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
    if (typeof Chart === 'undefined') { return; }
    const d = <?= json_encode($data, $aman) ?>;
    const palet = ['#b8321f', '#e6892b', '#3c7a57', '#2f6f9f', '#7a5a9e', '#8c6a4f', '#c9a227', '#5e6b73'];
    const rupiah = v => 'Rp' + Number(v).toLocaleString('id-ID');
    Chart.defaults.font.family = 'inherit';
    Chart.defaults.maintainAspectRatio = false;

    const buat = (id, config) => { const el = document.getElementById(id); if (el) { new Chart(el, config); } };

    buat('grafikHari', {
        type: 'line',
        data: { labels: d.labelHari, datasets: [{ label: 'Pendapatan', data: d.nilaiHari, borderColor: '#b8321f',
                backgroundColor: 'rgba(184,50,31,.12)', fill: true, tension: .3, pointRadius: 2 }] },
        options: { plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => rupiah(c.parsed.y) } } },
                   scales: { y: { beginAtZero: true, ticks: { callback: rupiah } } } }
    });
    buat('grafikJam', {
        type: 'bar',
        data: { labels: d.labelJam, datasets: [{ label: 'Pesanan', data: d.nilaiJam, backgroundColor: '#e6892b' }] },
        options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
    });
    buat('grafikMenu', {
        type: 'bar',
        data: { labels: d.menuL, datasets: [{ label: 'Porsi', data: d.menuN, backgroundColor: '#3c7a57' }] },
        options: { indexAxis: 'y', plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true, ticks: { precision: 0 } } } }
    });
    const donat = (id, labels, nilai) => buat(id, {
        type: 'doughnut',
        data: { labels: labels, datasets: [{ data: nilai, backgroundColor: palet }] },
        options: { plugins: { legend: { position: 'bottom' } } }
    });
    donat('grafikStatus', d.statusL, d.statusN);
    donat('grafikBayar', d.bayarL, d.bayarN);
    donat('grafikKirim', d.kirimL, d.kirimN);
})();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
