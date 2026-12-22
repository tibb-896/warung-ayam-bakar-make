<?php
// =====================================================
// pages/about.php
// Profil UMKM (dari hasil observasi), visi, dan misi.
// Visi/misi diambil dari settings. Selama masih berupa DRAFT
// rancangan mahasiswa, ditandai jelas dan bukan visi/misi resmi UMKM.
// =====================================================
require_once __DIR__ . '/../includes/auth.php';

$namaSitus = get_setting('site_name', APP_NAME);
$visi      = get_setting('vision_draft');
$misi      = get_setting('mission_draft');

// Tampilkan visi/misi; beri penanda bila masih draft/placeholder
$tampilVisiMisi = function (string $teks): string {
    if ($teks === '') {
        return '<p class="text-muted fst-italic mb-0">Belum diisi admin.</p>';
    }
    $html = '<p class="mb-0">' . nl2br(e($teks)) . '</p>';
    if (str_starts_with($teks, '[')) {
        $html .= '<span class="badge bg-warning text-dark mt-2">Draft, belum resmi dari pemilik warung</span>';
    }
    return $html;
};

$pageTitle       = 'Tentang Kami';
$metaDescription = 'Profil ' . $namaSitus . ', warung ayam bakar di Cilandak sejak 2014.';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section-alt py-4">
    <div class="container">
        <h1 class="h3 mb-1">Tentang Kami</h1>
        <p class="text-muted mb-0"><?= e($namaSitus) ?></p>
    </div>
</section>

<div class="container py-4" style="max-width: 900px;">

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <h2 class="h5">Profil Warung</h2>
            <p>
                <?= e($namaSitus) ?> berdiri sejak <strong>2014</strong> dan dikelola oleh
                <strong>Sumini</strong>. Warung ini melayani pekerja kantoran, anak sekolah, warga sekitar,
                dan masyarakat lainnya.
            </p>
            <p class="mb-0">
                Ciri khas kami ada pada <strong>bumbu bakaran yang meresap sampai ke dalam</strong>
                dan <strong>sambal dengan cita rasa pedas manis</strong>.
            </p>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h5"><i class="fa-solid fa-utensils me-2 brand-text"></i>Menu Kami</h2>
                    <p class="small mb-2">Beberapa menu yang tersedia:</p>
                    <ul class="small mb-2 ps-3">
                        <li>Ayam bakar, ayam goreng, ayam geprek, dan chicken crispy</li>
                        <li>Nila dan lele (bakar atau goreng)</li>
                        <li>Tahu dan tempe (bakar atau goreng)</li>
                        <li>Minuman: Aqua</li>
                    </ul>
                    <a href="<?= e(url('pages/products.php')) ?>" class="btn btn-outline-danger btn-sm">Lihat menu lengkap</a>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h5"><i class="fa-solid fa-bag-shopping me-2 brand-text"></i>Cara Memesan</h2>
                    <ul class="small mb-2 ps-3">
                        <li>Pesan lewat website ini, lewat WhatsApp, atau datang langsung ke warung.</li>
                        <li>Pembayaran: Cash, Transfer, atau QRIS.</li>
                        <li>Ambil di warung, atau delivery untuk pesanan dalam jumlah tertentu.</li>
                    </ul>
                    <a href="<?= e(url('pages/contact.php')) ?>" class="btn btn-outline-danger btn-sm">Hubungi kami</a>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h5"><i class="fa-solid fa-eye me-2 brand-text"></i>Visi</h2>
                    <?= $tampilVisiMisi($visi) ?>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h5"><i class="fa-solid fa-bullseye me-2 brand-text"></i>Misi</h2>
                    <?= $tampilVisiMisi($misi) ?>
                </div>
            </div>
        </div>
    </div>

    <p class="small text-muted mb-0">
        Website ini dikembangkan sebagai proyek mahasiswa Sistem Informasi (mata kuliah Rekayasa E-Bisnis)
        untuk membantu pemesanan, pencatatan transaksi, dan pengelolaan stok warung.
    </p>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>