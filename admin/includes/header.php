<?php
// =====================================================
// admin/includes/header.php
// Bagian atas halaman admin: <head>, sidebar, topbar, pesan flash.
// Cara pakai di halaman admin:
//   require_once __DIR__ . '/../includes/admin_auth.php';   // (admin/index.php: __DIR__ . '/includes/...')
//   $pageTitle = 'Judul Halaman';
//   require_once __DIR__ . '/../includes/header.php';
//   ... isi halaman ...
//   require_once __DIR__ . '/../includes/footer.php';
// =====================================================
require_once __DIR__ . '/admin_auth.php';

$pageTitle = $pageTitle ?? 'Dashboard';
$siteName  = get_setting('site_name', APP_NAME);
$userId    = (int) $_SESSION['user_id'];
$pdo       = db();

// ---------- Angka pada lencana sidebar ----------
$stmt = $pdo->prepare(
    "SELECT
        (SELECT COUNT(*) FROM orders   WHERE order_status = 'Pending')               AS pending_orders,
        (SELECT COUNT(*) FROM payments WHERE payment_status = 'Menunggu Verifikasi') AS pending_payments,
        (SELECT COUNT(*) FROM returns  WHERE status = 'Diajukan')                    AS pending_returns,
        (SELECT COUNT(*) FROM stocks   WHERE quantity <= min_quantity)               AS low_stock,
        (SELECT COUNT(*) FROM contacts WHERE is_read = 0)                            AS unread_contacts,
        (SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0)       AS unread_notif"
);
$stmt->execute([$userId]);
$badges = $stmt->fetch();

// ---------- 5 notifikasi terbaru untuk lonceng ----------
$stmt = $pdo->prepare(
    'SELECT id, title, message, is_read, created_at
       FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 5'
);
$stmt->execute([$userId]);
$notifTerbaru = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($pageTitle) ?> | Admin <?= e($siteName) ?></title>

    <link rel="icon" type="image/svg+xml" href="<?= e(url('assets/img/logo.svg')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('assets/css/admin.css?v=20261220-2')) ?>">
</head>
<body class="admin-body">

<div class="d-flex admin-wrapper">

    <?php require __DIR__ . '/sidebar.php'; ?>

    <div class="flex-grow-1 admin-main">

        <!-- Topbar -->
        <nav class="navbar bg-white border-bottom px-3 sticky-top">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-outline-secondary d-lg-none" type="button" data-bs-toggle="offcanvas"
                        data-bs-target="#adminSidebar" aria-controls="adminSidebar" aria-label="Buka menu">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <span class="fw-semibold"><?= e($pageTitle) ?></span>
            </div>

            <div class="d-flex align-items-center gap-2">
                <a href="<?= e(url('index.php')) ?>" target="_blank" rel="noopener"
                   class="btn btn-sm btn-outline-secondary d-none d-sm-inline-block">
                    <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> Lihat website
                </a>

                <!-- Notifikasi -->
                <div class="dropdown">
                    <button class="btn btn-sm btn-outline-secondary position-relative" data-bs-toggle="dropdown"
                            aria-expanded="false" aria-label="Notifikasi">
                        <i class="fa-regular fa-bell"></i>
                        <?php if ((int) $badges['unread_notif'] > 0): ?>
                            <span class="badge rounded-pill bg-danger cart-badge"><?= (int) $badges['unread_notif'] ?></span>
                        <?php endif; ?>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end p-0" style="width: 320px;">
                        <div class="px-3 py-2 border-bottom fw-semibold">Notifikasi</div>
                        <?php if ($notifTerbaru): ?>
                            <?php foreach ($notifTerbaru as $notif): ?>
                                <a class="dropdown-item py-2 text-wrap <?= $notif['is_read'] ? '' : 'bg-light fw-semibold' ?>"
                                   href="<?= e(url('admin/notifications.php?go=' . (int) $notif['id'])) ?>">
                                    <div class="small"><?= e($notif['title']) ?></div>
                                    <div class="small text-muted fw-normal"><?= e($notif['message']) ?></div>
                                    <div class="small text-muted fw-normal"><?= e(format_tanggal($notif['created_at'])) ?></div>
                                </a>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="px-3 py-3 small text-muted">Belum ada notifikasi.</div>
                        <?php endif; ?>
                        <a class="dropdown-item text-center small border-top py-2"
                           href="<?= e(url('admin/notifications.php')) ?>">Lihat semua</a>
                    </div>
                </div>

                <!-- Akun admin -->
                <div class="dropdown">
                    <button class="btn btn-sm btn-outline-danger dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fa-regular fa-circle-user me-1"></i><?= e($_SESSION['user_name'] ?? 'Admin') ?>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="<?= e(url('admin/profile.php')) ?>">
                            <i class="fa-regular fa-id-card me-2"></i>Profil saya</a></li>
                        <li><a class="dropdown-item" href="<?= e(url('admin/logout.php')) ?>">
                            <i class="fa-solid fa-right-from-bracket me-2"></i>Logout</a></li>
                    </ul>
                </div>
            </div>
        </nav>

        <main class="p-3 p-lg-4">
            <?php if (!empty($_SESSION['flash'])): ?>
                <?php show_flash(); ?>
            <?php endif; ?>