<?php
// =====================================================
// admin/includes/sidebar.php
// Menu samping admin. Dipanggil oleh header.php (memakai variabel $badges).
// Menu yang sedang dibuka ditandai otomatis dari nama folder halaman:
//   admin/products/index.php -> folder "products"
// =====================================================
$folder = basename(dirname($_SERVER['SCRIPT_NAME']));
$aktif  = $folder === 'admin' ? 'dashboard' : $folder;

// Kelompok menu: [kunci_folder, label, ikon, path, angka lencana]
$menuAdmin = [
    'Utama' => [
        ['dashboard',  'Dashboard',  'fa-gauge',                'admin/index.php',               0],
    ],
    'Penjualan' => [
        ['orders',     'Pesanan',    'fa-receipt',              'admin/orders/index.php',        $badges['pending_orders']],
        ['payments',   'Pembayaran', 'fa-wallet',               'admin/payments/index.php',      $badges['pending_payments']],
        ['deliveries', 'Pengiriman', 'fa-truck',                'admin/deliveries/index.php',    0],
        ['returns',    'Komplain',   'fa-rotate-left',          'admin/returns/index.php',       $badges['pending_returns']],
    ],
    'Katalog & Stok' => [
        ['products',   'Produk',     'fa-burger',               'admin/products/index.php',      0],
        ['categories', 'Kategori',   'fa-tags',                 'admin/categories/index.php',    0],
        ['stocks',     'Stok Bahan', 'fa-boxes-stacked',        'admin/stocks/index.php',        $badges['low_stock']],
        ['expenses',   'Pengeluaran','fa-money-bill-trend-up',  'admin/expenses/index.php',      0],
    ],
    'Pelanggan' => [
        ['customers',  'Pelanggan',  'fa-users',                'admin/customers/index.php',     0],
        ['crm',        'CRM',        'fa-address-book',         'admin/crm/index.php',           0],
    ],
    'Laporan' => [
        ['reports',    'Laporan',    'fa-chart-line',           'admin/reports/sales.php',       0],
        ['analytics',  'Analitik',   'fa-chart-pie',            'admin/analytics/index.php',     0],
    ],
    'Sistem' => [
        ['content',    'Konten Website', 'fa-newspaper',        'admin/content/contacts.php',    $badges['unread_contacts']],
        ['users',      'Pengguna',   'fa-user-shield',          'admin/users/index.php',         0],
        ['settings',   'Pengaturan', 'fa-gear',                 'admin/settings/index.php',      0],
    ],
];
?>
<div class="offcanvas-lg offcanvas-start admin-sidebar" tabindex="-1" id="adminSidebar"
     aria-labelledby="adminSidebarLabel">

    <div class="offcanvas-header d-lg-none">
        <div class="d-flex align-items-center gap-2"><img src="<?= e(url('assets/img/logo.svg')) ?>" alt="" width="32" height="32"><div><h5 class="offcanvas-title text-white mb-0" id="adminSidebarLabel">Menu Admin</h5><small class="text-white-50"><?= e($siteName) ?></small></div></div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"
                data-bs-target="#adminSidebar" aria-label="Tutup"></button>
    </div>

    <div class="offcanvas-body d-block p-0">
        <a href="<?= e(url('admin/index.php')) ?>" class="admin-brand d-none d-lg-flex align-items-center gap-2">
            <img src="<?= e(url('assets/img/logo.svg')) ?>" alt="" width="34" height="34">
            <span>
                <strong class="d-block lh-sm"><?= e($siteName) ?></strong>
                <small class="opacity-75">Panel Admin</small>
            </span>
        </a>

        <nav class="py-2">
            <?php foreach ($menuAdmin as $judul => $daftar): ?>
                <div class="admin-menu-title"><?= e($judul) ?></div>
                <?php foreach ($daftar as [$kunci, $label, $ikon, $path, $angka]): ?>
                    <a href="<?= e(url($path)) ?>" class="admin-link<?= $aktif === $kunci ? ' active' : '' ?>">
                        <i class="fa-solid <?= e($ikon) ?> fa-fw"></i>
                        <span class="flex-grow-1"><?= e($label) ?></span>
                        <?php if ((int) $angka > 0): ?>
                            <span class="badge rounded-pill bg-danger"><?= (int) $angka ?></span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </nav>
    </div>
</div>