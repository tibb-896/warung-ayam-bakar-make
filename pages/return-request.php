<?php
// =====================================================
// pages/return-request.php
// Komplain / penukaran / pengembalian dana (versi makanan).
//
// Karena makanan tidak bisa dikembalikan seperti barang retail:
//   - "Penukaran"          : warung mengganti menu/porsi yang bermasalah
//   - "Pengembalian Dana"  : refund manual oleh admin
//   - Stok TIDAK dikembalikan otomatis (makanan tidak dijual ulang)
//
// Tanpa parameter : daftar pengajuan milik pelanggan.
// Dengan ?code=   : form pengajuan untuk satu pesanan.
//
// [ASUMSI] Batas pengajuan 24 jam setelah pesanan selesai. Nilainya dapat diubah
// lewat setting "return_window_hours" (belum ada di data awal, default 24).
// =====================================================
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/order_functions.php';

require_customer();

$pdo        = db();
$customerId = current_customer_id();
$kode       = clean_input($_GET['code'] ?? '');

// Warna badge status pengajuan
$warnaStatus = [
    'Diajukan' => 'secondary', 'Diproses' => 'info', 'Disetujui' => 'primary',
    'Ditolak'  => 'danger',    'Selesai'  => 'success',
];
$badge = fn(string $status): string =>
    '<span class="badge bg-' . ($warnaStatus[$status] ?? 'secondary') . '">' . e($status) . '</span>';

$pageTitle = 'Komplain & Penukaran';

// =====================================================
// MODE 1: daftar pengajuan
// =====================================================
if ($kode === '') {
    $stmt = $pdo->prepare(
        'SELECT r.id, r.return_type, r.status, r.admin_response, r.created_at, o.order_code
           FROM returns r
           JOIN orders o ON o.id = r.order_id
          WHERE r.customer_id = ?
          ORDER BY r.id DESC
          LIMIT 50'
    );
    $stmt->execute([$customerId]);
    $daftar = $stmt->fetchAll();

    require_once __DIR__ . '/../includes/header.php';
    ?>
    <div class="container py-4">
        <h1 class="h3 mb-3"><i class="fa-solid fa-rotate-left me-2 brand-text"></i>Komplain &amp; Penukaran</h1>
        <p class="text-muted">Untuk mengajukan, buka pesanan yang sudah selesai lalu pilih
            <em>Ajukan komplain / penukaran</em>.</p>

        <?php if ($daftar): ?>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead class="table-light">
                        <tr><th>Pesanan</th><th>Jenis</th><th>Status</th><th>Tanggal</th><th>Tanggapan admin</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($daftar as $baris): ?>
                        <tr>
                            <td><a href="<?= e(url('pages/order-detail.php?code=' . urlencode($baris['order_code']))) ?>">
                                <?= e($baris['order_code']) ?></a></td>
                            <td><?= e($baris['return_type']) ?></td>
                            <td><?= $badge($baris['status']) ?></td>
                            <td class="small"><?= e(format_tanggal($baris['created_at'])) ?></td>
                            <td class="small"><?= $baris['admin_response'] ? e($baris['admin_response']) : '<span class="text-muted">-</span>' ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="fa-regular fa-face-smile fa-3x text-muted mb-3"></i>
                <p class="mb-3">Belum ada pengajuan komplain.</p>
                <a href="<?= e(url('pages/orders.php')) ?>" class="btn btn-brand">Riwayat pesanan</a>
            </div>
        <?php endif; ?>
    </div>
    <?php
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

// =====================================================
// MODE 2: form pengajuan untuk satu pesanan
// =====================================================
$data = order_fetch_by_code($kode, $customerId);
if (!$data) {
    render_order_not_found();
}
$order      = $data['order'];
$itemsPesan = [];
foreach ($data['items'] as $item) {
    $itemsPesan[(int) $item['id']] = $item;
}

// Pengajuan yang sudah ada untuk pesanan ini
$stmt = $pdo->prepare('SELECT id, return_type, status, admin_response, created_at
                         FROM returns WHERE order_id = ? ORDER BY id DESC');
$stmt->execute([$order['id']]);
$pengajuanAda = $stmt->fetchAll();

// ---------- Apakah pesanan ini boleh diajukan? ----------
$alasanTutup = '';
$batasJam    = max(1, (int) get_setting('return_window_hours', '24'));
$waktuSelesai = strtotime((string) ($order['completed_at'] ?: $order['updated_at']));

if ($order['order_status'] !== 'Selesai') {
    $alasanTutup = 'Komplain hanya dapat diajukan untuk pesanan yang sudah selesai.';
} elseif (time() > $waktuSelesai + $batasJam * 3600) {
    $alasanTutup = "Batas waktu pengajuan ($batasJam jam setelah pesanan selesai) sudah lewat. Silakan hubungi warung.";
} else {
    foreach ($pengajuanAda as $p) {
        if (in_array($p['status'], ['Diajukan', 'Diproses', 'Disetujui'], true)) {
            $alasanTutup = 'Sudah ada pengajuan yang sedang ditangani untuk pesanan ini.';
            break;
        }
    }
}

$jenisAlasan = [
    'Pesanan salah / tertukar', 'Jumlah kurang dari pesanan',
    'Rasa atau kualitas tidak sesuai', 'Makanan tidak layak dikonsumsi', 'Lainnya',
];
$form   = ['return_type' => 'Penukaran', 'reason_type' => $jenisAlasan[0], 'reason_detail' => ''];
$jumlah = [];   // [id_detail => jumlah yang dikomplain]
$errors = [];

// ---------- Proses form ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $alasanTutup === '') {

    if (!csrf_verify()) {
        $errors[] = 'Sesi form tidak valid. Muat ulang halaman lalu coba lagi.';
    } else {
        $form['return_type']   = clean_input($_POST['return_type'] ?? '');
        $form['reason_type']   = clean_input($_POST['reason_type'] ?? '');
        $form['reason_detail'] = clean_input($_POST['reason_detail'] ?? '');

        if (!in_array($form['return_type'], ['Penukaran', 'Pengembalian Dana'], true)) {
            $errors[] = 'Pilih jenis permintaan.';
        }
        if (!in_array($form['reason_type'], $jenisAlasan, true)) {
            $errors[] = 'Pilih alasan komplain.';
        }
        if (mb_strlen($form['reason_detail']) < 10 || mb_strlen($form['reason_detail']) > 1000) {
            $errors[] = 'Jelaskan masalahnya (10 sampai 1000 karakter).';
        }

        // Jumlah per item: 0 sampai jumlah yang dipesan
        $dipilih = [];
        foreach ($itemsPesan as $idDetail => $item) {
            $nilai = filter_var($_POST['items'][$idDetail] ?? 0, FILTER_VALIDATE_INT);
            if ($nilai === false || $nilai < 0 || $nilai > (int) $item['quantity']) {
                $errors[] = 'Jumlah untuk ' . $item['product_name'] . ' harus 0 sampai ' . (int) $item['quantity'] . '.';
                $nilai = 0;
            }
            $jumlah[$idDetail] = (int) $nilai;
            if ($nilai > 0) {
                $dipilih[$idDetail] = (int) $nilai;
            }
        }
        if (!$dipilih && !$errors) {
            $errors[] = 'Pilih minimal satu menu yang bermasalah (jumlah lebih dari 0).';
        }

        // Foto bukti (opsional)
        $namaFoto = null;
        if (!$errors && isset($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
            $upload = upload_image($_FILES['photo'], 'returns');
            if ($upload['success']) {
                $namaFoto = $upload['filename'];
            } else {
                $errors[] = $upload['error'];
            }
        }

        // ---------- Simpan ----------
        if (!$errors) {
            try {
                $pdo->beginTransaction();

                $pdo->prepare(
                    "INSERT INTO returns (order_id, customer_id, return_type, reason, photo, status)
                     VALUES (?, ?, ?, ?, ?, 'Diajukan')"
                )->execute([
                    $order['id'], $customerId, $form['return_type'],
                    $form['reason_type'] . ': ' . $form['reason_detail'], $namaFoto,
                ]);
                $returnId = (int) $pdo->lastInsertId();

                $stmtDetail = $pdo->prepare(
                    'INSERT INTO return_details (return_id, order_detail_id, quantity) VALUES (?, ?, ?)'
                );
                foreach ($dipilih as $idDetail => $qty) {
                    $stmtDetail->execute([$returnId, $idDetail, $qty]);
                }

                $pdo->prepare(
                    "INSERT INTO notifications (user_id, title, message, link)
                     SELECT id, ?, ?, ? FROM users WHERE role = 'admin' AND is_active = 1"
                )->execute([
                    'Komplain baru',
                    'Pesanan ' . $order['order_code'] . ': ' . $form['return_type'] . ' (' . $form['reason_type'] . ').',
                    'admin/returns/detail.php?id=' . $returnId,
                ]);

                $pdo->commit();
                set_flash('success', 'Pengajuan terkirim. Admin akan menindaklanjutinya.');
                redirect('pages/return-request.php');

            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ($namaFoto !== null && is_file(UPLOAD_DIR . 'returns/' . $namaFoto)) {
                    @unlink(UPLOAD_DIR . 'returns/' . $namaFoto);   // buang foto bila gagal simpan
                }
                error_log('Gagal menyimpan komplain: ' . $ex->getMessage());
                $errors[] = 'Terjadi kesalahan pada server. Silakan coba lagi.';
            }
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-4" style="max-width: 820px;">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= e(url('pages/orders.php')) ?>">Pesanan</a></li>
            <li class="breadcrumb-item">
                <a href="<?= e(url('pages/order-detail.php?code=' . urlencode($order['order_code']))) ?>"><?= e($order['order_code']) ?></a>
            </li>
            <li class="breadcrumb-item active" aria-current="page">Komplain</li>
        </ol>
    </nav>

    <h1 class="h3 mb-3"><i class="fa-solid fa-rotate-left me-2 brand-text"></i>Komplain &amp; Penukaran</h1>

    <?php if ($pengajuanAda): ?>
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <h2 class="h6">Pengajuan untuk pesanan ini</h2>
                <?php foreach ($pengajuanAda as $p): ?>
                    <div class="d-flex justify-content-between flex-wrap small border-top pt-2 mt-2">
                        <span><?= e($p['return_type']) ?> &middot; <?= e(format_tanggal($p['created_at'])) ?></span>
                        <span><?= $badge($p['status']) ?></span>
                        <?php if ($p['admin_response']): ?>
                            <span class="w-100 text-muted">Tanggapan admin: <?= e($p['admin_response']) ?></span>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($alasanTutup !== ''): ?>
        <div class="alert alert-info"><?= e($alasanTutup) ?></div>

    <?php else: ?>
        <div class="alert alert-light border small">
            <strong>Perlu diketahui:</strong> makanan tidak dapat dikembalikan seperti barang biasa.
            <em>Penukaran</em> berarti warung mengganti menu yang bermasalah, dan
            <em>Pengembalian dana</em> diproses manual oleh admin setelah pengajuan disetujui.
        </div>

        <?php if ($errors): ?>
            <div class="alert alert-danger"><ul class="mb-0 ps-3">
                <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
            </ul></div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data"
              action="<?= e(url('pages/return-request.php?code=' . urlencode($order['order_code']))) ?>"
              class="card border-0 shadow-sm">
            <div class="card-body">
                <?= csrf_field() ?>

                <h2 class="h6">1. Jenis permintaan</h2>
                <?php foreach (['Penukaran' => 'Penukaran (diganti)', 'Pengembalian Dana' => 'Pengembalian dana'] as $nilai => $label): ?>
                    <div class="form-check form-check-inline mb-3">
                        <input class="form-check-input" type="radio" name="return_type" id="rt_<?= e($nilai) ?>"
                               value="<?= e($nilai) ?>" <?= $form['return_type'] === $nilai ? 'checked' : '' ?>>
                        <label class="form-check-label" for="rt_<?= e($nilai) ?>"><?= e($label) ?></label>
                    </div>
                <?php endforeach; ?>

                <h2 class="h6">2. Menu yang bermasalah</h2>
                <div class="table-responsive mb-3">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr><th>Menu</th><th class="text-center">Dipesan</th><th style="width: 130px;">Bermasalah</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($itemsPesan as $idDetail => $item): ?>
                            <tr>
                                <td><?= e($item['product_name']) ?></td>
                                <td class="text-center"><?= (int) $item['quantity'] ?></td>
                                <td>
                                    <input type="number" class="form-control form-control-sm"
                                           name="items[<?= (int) $idDetail ?>]" min="0" max="<?= (int) $item['quantity'] ?>"
                                           value="<?= (int) ($jumlah[$idDetail] ?? 0) ?>"
                                           aria-label="Jumlah <?= e($item['product_name']) ?> yang bermasalah">
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <h2 class="h6">3. Alasan</h2>
                <select class="form-select mb-2" name="reason_type" aria-label="Alasan komplain">
                    <?php foreach ($jenisAlasan as $alasan): ?>
                        <option value="<?= e($alasan) ?>" <?= $form['reason_type'] === $alasan ? 'selected' : '' ?>>
                            <?= e($alasan) ?></option>
                    <?php endforeach; ?>
                </select>
                <textarea class="form-control mb-3" name="reason_detail" rows="3" maxlength="1000"
                          placeholder="Jelaskan masalahnya secara singkat" required><?= e($form['reason_detail']) ?></textarea>

                <h2 class="h6">4. Foto bukti <span class="fw-normal text-muted">(opsional)</span></h2>
                <input type="file" class="form-control mb-1" name="photo" accept="image/jpeg,image/png,image/webp">
                <div class="form-text mb-3">JPG, PNG, atau WEBP, maksimal 2 MB.</div>

                <button type="submit" class="btn btn-brand"><i class="fa-solid fa-paper-plane me-1"></i> Kirim pengajuan</button>
            </div>
        </form>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>