<?php
// =====================================================
// admin/customers/detail.php
// Profil satu pelanggan: statistik, riwayat pesanan, dan catatan CRM.
// Dibuka lewat: detail.php?id=1
// =====================================================
require_once __DIR__ . '/../includes/admin_functions.php';

$pdo  = db();
$id   = (int) ($_GET['id'] ?? 0);
$self = 'admin/customers/detail.php?id=' . $id;

$kanal = ['WhatsApp', 'Telepon', 'Langsung', 'Website'];

// ---------- Aksi catatan CRM (POST) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post_csrf($self);
    $aksi = clean_input($_POST['action'] ?? '');

    $ada = $pdo->prepare('SELECT COUNT(*) FROM customers WHERE id = ?');
    $ada->execute([$id]);
    if ((int) $ada->fetchColumn() === 0) {
        set_flash('danger', 'Pelanggan tidak ditemukan.');
        redirect('admin/customers/index.php');
    }

    if ($aksi === 'add_note') {
        $jenis  = clean_input($_POST['note_type'] ?? '');
        $saluran = clean_input($_POST['channel'] ?? '');
        $isi    = trim((string) ($_POST['note'] ?? ''));

        if (!in_array($jenis, ['Catatan', 'Interaksi'], true)) {
            set_flash('danger', 'Jenis catatan tidak valid.');
        } elseif ($jenis === 'Interaksi' && !in_array($saluran, $kanal, true)) {
            set_flash('danger', 'Pilih kanal untuk catatan interaksi.');
        } elseif (mb_strlen($isi) < 3 || mb_strlen($isi) > 1000) {
            set_flash('danger', 'Isi catatan harus 3 sampai 1000 karakter.');
        } else {
            $pdo->prepare(
                'INSERT INTO customer_notes (customer_id, note_type, channel, note, created_by) VALUES (?, ?, ?, ?, ?)'
            )->execute([$id, $jenis, $jenis === 'Interaksi' ? $saluran : null, $isi, (int) $_SESSION['user_id']]);
            set_flash('success', 'Catatan ditambahkan.');
        }
    } elseif ($aksi === 'delete_note') {
        $pdo->prepare('DELETE FROM customer_notes WHERE id = ? AND customer_id = ?')
            ->execute([(int) ($_POST['note_id'] ?? 0), $id]);
        set_flash('success', 'Catatan dihapus.');
    }
    redirect($self);
}

// ---------- Data ----------
$stmt = $pdo->prepare(
    'SELECT cu.*, u.is_active AS akun_aktif, u.created_at AS akun_dibuat
       FROM customers cu LEFT JOIN users u ON u.id = cu.user_id
      WHERE cu.id = ? LIMIT 1'
);
$stmt->execute([$id]);
$cu = $stmt->fetch();
if (!$cu) {
    set_flash('danger', 'Pelanggan tidak ditemukan.');
    redirect('admin/customers/index.php');
}

$stmt = $pdo->prepare(
    "SELECT COUNT(*) AS total_pesanan,
            SUM(order_status = 'Selesai')    AS selesai,
            SUM(order_status = 'Dibatalkan') AS batal,
            COALESCE(SUM(CASE WHEN order_status = 'Selesai' THEN total_amount END), 0) AS belanja,
            MIN(created_at) AS pertama, MAX(created_at) AS terakhir
       FROM orders WHERE customer_id = ?"
);
$stmt->execute([$id]);
$st = $stmt->fetch();
$rata = (int) $st['selesai'] > 0 ? (float) $st['belanja'] / (int) $st['selesai'] : 0.0;

$stmt = $pdo->prepare(
    'SELECT o.id, o.order_code, o.order_status, o.total_amount, o.created_at, p.payment_status
       FROM orders o LEFT JOIN payments p ON p.order_id = o.id
      WHERE o.customer_id = ? ORDER BY o.created_at DESC, o.id DESC LIMIT 15'
);
$stmt->execute([$id]);
$pesanan = $stmt->fetchAll();

$stmt = $pdo->prepare(
    'SELECT n.id, n.note_type, n.channel, n.note, n.created_at, u.name AS penulis
       FROM customer_notes n LEFT JOIN users u ON u.id = n.created_by
      WHERE n.customer_id = ? ORDER BY n.created_at DESC, n.id DESC'
);
$stmt->execute([$id]);
$catatan = $stmt->fetchAll();

$wa = whatsapp_url($cu['phone']);

$pageTitle = 'Profil Pelanggan';
require_once __DIR__ . '/../includes/header.php';
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb small">
        <li class="breadcrumb-item"><a href="<?= e(url('admin/customers/index.php')) ?>">Pelanggan</a></li>
        <li class="breadcrumb-item active" aria-current="page"><?= e($cu['name']) ?></li>
    </ol>
</nav>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <h1 class="h5 mb-3"><?= e($cu['name']) ?></h1>
                <p class="mb-1"><i class="fa-solid fa-phone me-2"></i><?= e((string) ($cu['phone'] ?? '-')) ?></p>
                <p class="mb-1"><i class="fa-regular fa-envelope me-2"></i><?= e((string) ($cu['email'] ?? '-')) ?></p>
                <p class="mb-2"><i class="fa-solid fa-location-dot me-2"></i><?= e((string) ($cu['address'] ?: '-')) ?></p>
                <div class="small text-muted mb-3">
                    Bergabung <?= e(format_tanggal($cu['created_at'], false)) ?> &middot;
                    <?php if ($cu['user_id']): ?>
                        akun <?= $cu['akun_aktif'] ? '<span class="badge bg-success">aktif</span>' : '<span class="badge bg-secondary">nonaktif</span>' ?>
                    <?php else: ?>pelanggan offline<?php endif; ?>
                </div>
                <?php if ($wa): ?>
                    <a href="<?= e($wa) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-success">
                        <i class="fa-brands fa-whatsapp me-1"></i> Hubungi via WhatsApp</a>
                <?php endif; ?>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h2 class="h6 mb-3">Ringkasan</h2>
                <div class="d-flex justify-content-between small mb-1"><span>Total pesanan</span><span><?= (int) $st['total_pesanan'] ?></span></div>
                <div class="d-flex justify-content-between small mb-1"><span>Selesai</span><span><?= (int) $st['selesai'] ?></span></div>
                <div class="d-flex justify-content-between small mb-1"><span>Dibatalkan</span><span><?= (int) $st['batal'] ?></span></div>
                <div class="d-flex justify-content-between small mb-1"><span>Total belanja</span><span class="fw-semibold"><?= e(format_rupiah($st['belanja'])) ?></span></div>
                <div class="d-flex justify-content-between small mb-1"><span>Rata-rata per pesanan</span><span><?= e(format_rupiah($rata)) ?></span></div>
                <div class="d-flex justify-content-between small mb-1"><span>Pesanan pertama</span><span><?= e(format_tanggal($st['pertama'], false)) ?></span></div>
                <div class="d-flex justify-content-between small"><span>Pesanan terakhir</span><span><?= e(format_tanggal($st['terakhir'], false)) ?></span></div>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <h2 class="h6 mb-3">Riwayat pesanan <span class="text-muted fw-normal">(15 terakhir)</span></h2>
                <?php if ($pesanan): ?>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light"><tr><th>Nomor</th><th>Tanggal</th><th>Status</th><th>Bayar</th><th class="text-end">Total</th></tr></thead>
                            <tbody>
                            <?php foreach ($pesanan as $o): ?>
                                <tr>
                                    <td><a href="<?= e(url('admin/orders/detail.php?id=' . (int) $o['id'])) ?>"><?= e($o['order_code']) ?></a></td>
                                    <td class="small"><?= e(format_tanggal($o['created_at'])) ?></td>
                                    <td><?= status_badge($o['order_status']) ?></td>
                                    <td><?= $o['payment_status'] ? status_badge($o['payment_status']) : '-' ?></td>
                                    <td class="text-end"><?= e(format_rupiah($o['total_amount'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="small text-muted mb-0">Pelanggan ini belum pernah memesan.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h2 class="h6 mb-3">Catatan &amp; interaksi (CRM)</h2>

                <form method="post" action="<?= e(url('admin/customers/detail.php?id=' . $id)) ?>" class="row g-2 mb-4">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add_note">
                    <div class="col-sm-4">
                        <label for="note_type" class="form-label small mb-1">Jenis</label>
                        <select class="form-select" id="note_type" name="note_type">
                            <option value="Catatan">Catatan</option>
                            <option value="Interaksi">Interaksi</option>
                        </select>
                    </div>
                    <div class="col-sm-4">
                        <label for="channel" class="form-label small mb-1">Kanal (untuk interaksi)</label>
                        <select class="form-select" id="channel" name="channel">
                            <option value="">-</option>
                            <?php foreach ($kanal as $k): ?><option value="<?= e($k) ?>"><?= e($k) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label for="note" class="form-label small mb-1">Isi catatan</label>
                        <textarea class="form-control" id="note" name="note" rows="2" maxlength="1000" required
                                  placeholder="Mis. suka sambal ekstra, minta diantar sebelum jam 12"></textarea>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-sm btn-brand"><i class="fa-solid fa-plus me-1"></i> Tambah catatan</button>
                    </div>
                </form>

                <?php if ($catatan): ?>
                    <?php foreach ($catatan as $n): ?>
                        <div class="border-top py-2">
                            <div class="d-flex justify-content-between gap-2">
                                <div class="small text-muted">
                                    <span class="badge bg-<?= $n['note_type'] === 'Interaksi' ? 'info text-dark' : 'secondary' ?>"><?= e($n['note_type']) ?></span>
                                    <?= $n['channel'] ? '&middot; ' . e($n['channel']) : '' ?>
                                    &middot; <?= e(format_tanggal($n['created_at'])) ?> &middot; <?= e((string) ($n['penulis'] ?? 'sistem')) ?>
                                </div>
                                <form method="post" action="<?= e(url('admin/customers/detail.php?id=' . $id)) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete_note">
                                    <input type="hidden" name="note_id" value="<?= (int) $n['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-link text-danger p-0" title="Hapus catatan"
                                            data-confirm="Hapus catatan ini?"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </div>
                            <div><?= nl2br(e($n['note'])) ?></div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="small text-muted mb-0">Belum ada catatan untuk pelanggan ini.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
