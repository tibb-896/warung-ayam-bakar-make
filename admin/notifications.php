<?php
// =====================================================
// admin/notifications.php
// Daftar notifikasi admin (pesanan baru, bukti bayar, komplain, pesan kontak).
//   ?go=ID           -> tandai dibaca lalu buka halaman tujuannya
//   POST mark_all    -> tandai semua dibaca
// =====================================================
require_once __DIR__ . '/includes/admin_auth.php';

$pdo    = db();
$userId = (int) $_SESSION['user_id'];

// ---------- Klik satu notifikasi ----------
if (isset($_GET['go'])) {
    $stmt = $pdo->prepare('SELECT id, link FROM notifications WHERE id = ? AND user_id = ? LIMIT 1');
    $stmt->execute([(int) $_GET['go'], $userId]);
    $notif = $stmt->fetch();

    if ($notif) {
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE id = ?')->execute([$notif['id']]);

        // Hanya halaman admin yang boleh dituju
        $link = (string) $notif['link'];
        if (preg_match('#^admin/[a-z0-9_\-/]+\.php(\?[A-Za-z0-9=&_.\-]*)?$#', $link)) {
            redirect($link);
        }
    }
    redirect('admin/notifications.php');
}

// ---------- Tandai semua dibaca ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        set_flash('danger', 'Sesi form tidak valid. Muat ulang halaman lalu coba lagi.');
    } elseif (clean_input($_POST['action'] ?? '') === 'mark_all') {
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')->execute([$userId]);
        set_flash('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
    redirect('admin/notifications.php');
}

// ---------- Daftar notifikasi ----------
$stmt = $pdo->prepare(
    'SELECT id, title, message, is_read, created_at
       FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 50'
);
$stmt->execute([$userId]);
$daftar = $stmt->fetchAll();

$pageTitle = 'Notifikasi';
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h1 class="h4 mb-0">Notifikasi</h1>
    <?php if ((int) $badges['unread_notif'] > 0): ?>
        <form method="post" action="<?= e(url('admin/notifications.php')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="mark_all">
            <button type="submit" class="btn btn-sm btn-outline-secondary">
                <i class="fa-solid fa-check-double me-1"></i> Tandai semua dibaca
            </button>
        </form>
    <?php endif; ?>
</div>

<?php if ($daftar): ?>
    <div class="list-group shadow-sm">
        <?php foreach ($daftar as $notif): ?>
            <a href="<?= e(url('admin/notifications.php?go=' . (int) $notif['id'])) ?>"
               class="list-group-item list-group-item-action <?= $notif['is_read'] ? '' : 'fw-semibold bg-light' ?>">
                <div class="d-flex justify-content-between flex-wrap">
                    <span>
                        <?php if (!$notif['is_read']): ?><span class="badge bg-danger me-1">Baru</span><?php endif; ?>
                        <?= e($notif['title']) ?>
                    </span>
                    <small class="text-muted fw-normal"><?= e(format_tanggal($notif['created_at'])) ?></small>
                </div>
                <div class="small text-muted fw-normal"><?= e($notif['message']) ?></div>
            </a>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="text-center py-5 text-muted">
        <i class="fa-regular fa-bell fa-3x mb-3"></i>
        <p class="mb-0">Belum ada notifikasi.</p>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>