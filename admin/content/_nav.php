<?php
// =====================================================
// admin/content/_nav.php
// Tab navigasi untuk modul Konten Website. Dipanggil setelah includes/header.php.
// =====================================================
$tabAktif = basename($_SERVER['SCRIPT_NAME'], '.php');
$reviewMenunggu = (int) db()->query('SELECT COUNT(*) FROM reviews WHERE is_approved = 0')->fetchColumn();

$daftarTab = [
    'contacts' => ['Pesan Masuk', 'fa-envelope',   (int) ($badges['unread_contacts'] ?? 0)],
    'reviews'  => ['Testimoni',   'fa-star',       $reviewMenunggu],
    'faqs'     => ['FAQ',         'fa-circle-question', 0],
    'blogs'    => ['Blog',        'fa-newspaper',  0],
    'promos'   => ['Promo',       'fa-tags',       0],
];
?>
<ul class="nav nav-pills mb-3 flex-wrap gap-1">
    <?php foreach ($daftarTab as $kunci => [$label, $ikon, $jumlah]): ?>
        <li class="nav-item">
            <a class="nav-link<?= $tabAktif === $kunci ? ' active' : '' ?>"
               href="<?= e(url('admin/content/' . $kunci . '.php')) ?>">
                <i class="fa-solid <?= e($ikon) ?> me-1"></i><?= e($label) ?>
                <?php if ($jumlah > 0): ?>
                    <span class="badge rounded-pill bg-danger ms-1"><?= $jumlah ?></span>
                <?php endif; ?>
            </a>
        </li>
    <?php endforeach; ?>
</ul>
