<?php
// =====================================================
// pages/promo.php
// Daftar promo yang sedang berlaku (dari tabel promos).
// Kode promo dimasukkan saat checkout.
// =====================================================
require_once __DIR__ . '/../includes/auth.php';

$promos = db()->query(
    'SELECT code, title, description, discount_type, discount_value, min_order, end_date
       FROM promos
      WHERE is_active = 1 AND CURDATE() BETWEEN start_date AND end_date
      ORDER BY end_date ASC, id ASC'
)->fetchAll();

// Teks potongan, mis. "10%" atau "Rp5.000"
$teksPotongan = fn(array $p): string => $p['discount_type'] === 'persen'
    ? rtrim(rtrim(number_format((float) $p['discount_value'], 2, ',', '.'), '0'), ',') . '%'
    : format_rupiah($p['discount_value']);

$pageTitle = 'Promo';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section-alt py-4">
    <div class="container">
        <h1 class="h3 mb-1"><i class="fa-solid fa-tags me-2 brand-text"></i>Promo</h1>
        <p class="text-muted mb-0">Salin kode promo, lalu masukkan saat checkout.</p>
    </div>
</section>

<div class="container py-4">
    <?php if ($promos): ?>
        <div class="row g-3">
            <?php foreach ($promos as $promo): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body d-flex flex-column">
                            <span class="badge bg-danger align-self-start mb-2">Potongan <?= e($teksPotongan($promo)) ?></span>
                            <h2 class="h5"><?= e($promo['title']) ?></h2>
                            <?php if (!empty($promo['description'])): ?>
                                <p class="small text-muted"><?= nl2br(e($promo['description'])) ?></p>
                            <?php endif; ?>
                            <ul class="small mb-3 ps-3">
                                <?php if ((float) $promo['min_order'] > 0): ?>
                                    <li>Minimal belanja <?= e(format_rupiah($promo['min_order'])) ?></li>
                                <?php endif; ?>
                                <li>Berlaku sampai <?= e(format_tanggal($promo['end_date'], false)) ?></li>
                            </ul>
                            <div class="mt-auto d-flex align-items-center justify-content-between border rounded p-2">
                                <code class="fs-6 text-dark"><?= e($promo['code']) ?></code>
                                <button type="button" class="btn btn-sm btn-outline-danger"
                                        data-copy="<?= e($promo['code']) ?>">
                                    <i class="fa-regular fa-copy me-1"></i> Salin
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="text-center py-5">
            <i class="fa-solid fa-tags fa-3x text-muted mb-3"></i>
            <p class="mb-3">Belum ada promo yang berlaku saat ini.</p>
            <a href="<?= e(url('pages/products.php')) ?>" class="btn btn-brand">Lihat Menu</a>
        </div>
    <?php endif; ?>
</div>

<script>
// Tombol salin kode promo
document.querySelectorAll('[data-copy]').forEach(tombol => {
    tombol.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(tombol.dataset.copy);
            const asli = tombol.innerHTML;
            tombol.innerHTML = '<i class="fa-solid fa-check me-1"></i> Tersalin';
            setTimeout(() => { tombol.innerHTML = asli; }, 1500);
        } catch (err) {
            window.prompt('Salin kode promo:', tombol.dataset.copy);
        }
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>