<?php
// =====================================================
// includes/header.php
// Bagian atas semua halaman customer: <head>, CDN, navbar, pesan flash.
// Cara pakai di halaman:
//   require_once __DIR__ . '/includes/auth.php';
//   $pageTitle = 'Judul Halaman';        // opsional
//   require_once __DIR__ . '/includes/header.php';
//   ... isi halaman ...
//   require_once __DIR__ . '/includes/footer.php';
// =====================================================
require_once __DIR__ . '/auth.php';

$pageTitle       = $pageTitle ?? 'Beranda';
$metaDescription = $metaDescription ?? 'Pesan ayam bakar dan menu lainnya secara online dari ' . APP_NAME . '.';
$siteName        = get_setting('site_name', APP_NAME);
$favicon         = get_setting('favicon');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= e($metaDescription) ?>">
    <title><?= e($pageTitle) ?> | <?= e($siteName) ?></title>

    <meta name="theme-color" content="#b8321f">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="<?= e($siteName) ?>">
    <meta property="og:title" content="<?= e($pageTitle) ?> | <?= e($siteName) ?>">
    <meta property="og:description" content="<?= e($metaDescription) ?>">
    <meta property="og:image" content="<?= e(url('assets/img/logo.svg')) ?>">

    <?php if ($favicon !== ''): ?>
        <link rel="icon" href="<?= e(UPLOAD_URL . 'settings/' . rawurlencode($favicon)) ?>">
    <?php else: ?>
        <link rel="icon" type="image/svg+xml" href="<?= e(url('assets/img/logo.svg')) ?>">
    <?php endif; ?>

    <!-- Font: Poppins (teks) dan Playfair Display (judul) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 & Font Awesome (CDN) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- CSS kustom -->
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body class="d-flex flex-column min-vh-100">

<?php require __DIR__ . '/navbar.php'; ?>

<main class="flex-grow-1">
    <?php if (!empty($_SESSION['flash'])): ?>
        <div class="container mt-3">
            <?php show_flash(); ?>
        </div>
    <?php endif; ?>