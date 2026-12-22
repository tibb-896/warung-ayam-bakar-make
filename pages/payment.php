<?php
// =====================================================
// pages/payment.php
// Pembayaran satu pesanan: petunjuk bayar dan unggah bukti (Transfer/QRIS).
// Dibuka lewat: payment.php?code=ORD-20260930-0427
//
// Simulasi status pembayaran (tanpa payment gateway):
//   Belum Dibayar -> (pelanggan unggah bukti) -> Menunggu Verifikasi
//   -> (admin memeriksa) -> Lunas  atau  Gagal (boleh unggah ulang)
// =====================================================
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/order_functions.php';

require_customer();

$customerId = current_customer_id();
$kode       = clean_input($_GET['code'] ?? '');
$data       = $kode !== '' ? order_fetch_by_code($kode, $customerId) : null;
if (!$data || !$data['payment']) {
    render_order_not_found();
}

$order    = $data['order'];
$payment  = $data['payment'];
$delivery = $data['delivery'];
$metode   = $payment['method'];

$halamanIni = 'pages/payment.php?code=' . urlencode($order['order_code']);

// Bukti hanya bisa diunggah untuk Transfer/QRIS yang belum lunas
$dapatUnggah = in_array($metode, ['Transfer', 'QRIS'], true)
    && in_array($payment['payment_status'], ['Belum Dibayar', 'Gagal'], true)
    && $order['order_status'] !== 'Dibatalkan';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!csrf_verify()) {
        $errors[] = 'Sesi form tidak valid. Muat ulang halaman lalu coba lagi.';
    } elseif (!$dapatUnggah) {
        $errors[] = 'Bukti pembayaran tidak dapat diunggah untuk pesanan ini.';
    } elseif (!isset($_FILES['proof'])) {
        $errors[] = 'Pilih file bukti pembayaran.';
    } else {
        // Validasi file: ukuran, tipe asli, dan benar-benar gambar (lihat upload_image)
        $upload = upload_image($_FILES['proof'], 'payments');

        if (!$upload['success']) {
            $errors[] = $upload['error'];
        } else {
            $pdo = db();
            try {
                $pdo->beginTransaction();

                $stmt = $pdo->prepare(
                    "UPDATE payments
                        SET proof_image = ?, payment_status = 'Menunggu Verifikasi'
                      WHERE order_id = ? AND payment_status IN ('Belum Dibayar', 'Gagal')"
                );
                $stmt->execute([$upload['filename'], $order['id']]);
                if ($stmt->rowCount() === 0) {
                    throw new OrderException('Status pembayaran sudah berubah. Muat ulang halaman.');
                }

                $pdo->prepare(
                    "INSERT INTO notifications (user_id, title, message, link)
                     SELECT id, ?, ?, ? FROM users WHERE role = 'admin' AND is_active = 1"
                )->execute([
                    'Bukti pembayaran baru',
                    'Pesanan ' . $order['order_code'] . ' menunggu verifikasi pembayaran (' . $metode . ').',
                    'admin/payments/detail.php?id=' . $payment['id'],
                ]);

                $pdo->commit();

                // Hapus bukti lama (jika ini unggah ulang setelah "Gagal")
                if (!empty($payment['proof_image'])) {
                    $fileLama = UPLOAD_DIR . 'payments/' . basename($payment['proof_image']);
                    if (is_file($fileLama)) {
                        @unlink($fileLama);
                    }
                }

                set_flash('success', 'Bukti pembayaran terkirim. Admin akan memeriksanya.');
                redirect($halamanIni);

            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                // Transaksi gagal -> file yang baru diunggah ikut dibuang
                $fileBaru = UPLOAD_DIR . 'payments/' . $upload['filename'];
                if (is_file($fileBaru)) {
                    @unlink($fileBaru);
                }
                if ($ex instanceof OrderException) {
                    $errors[] = $ex->getMessage();
                } else {
                    error_log('Gagal menyimpan bukti bayar: ' . $ex->getMessage());
                    $errors[] = 'Terjadi kesalahan pada server. Silakan coba lagi.';
                }
            }
        }
    }
}

// Data rekening/QRIS dari pengaturan admin
$namaBank   = get_setting('bank_name');
$noRekening = get_setting('bank_account_number');
$atasNama   = get_setting('bank_account_holder');
$gambarQris = get_setting('qris_image');
$belumDiisi = '<span class="text-muted fst-italic">(belum diisi admin)</span>';
$tampil     = fn(string $nilai): string => is_placeholder($nilai) ? $belumDiisi : e($nilai);

$pageTitle = 'Pembayaran ' . $order['order_code'];
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-4" style="max-width: 760px;">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= e(url('pages/orders.php')) ?>">Pesanan</a></li>
            <li class="breadcrumb-item">
                <a href="<?= e(url('pages/order-detail.php?code=' . urlencode($order['order_code']))) ?>">
                    <?= e($order['order_code']) ?></a>
            </li>
            <li class="breadcrumb-item active" aria-current="page">Pembayaran</li>
        </ol>
    </nav>

    <h1 class="h3 mb-3"><i class="fa-solid fa-wallet me-2 brand-text"></i>Pembayaran</h1>

    <?php if ($errors): ?>
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0 ps-3">
                <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <div class="d-flex justify-content-between flex-wrap gap-2">
                <div>
                    <div class="text-muted small">Nomor pesanan</div>
                    <div class="fw-bold"><?= e($order['order_code']) ?></div>
                </div>
                <div>
                    <div class="text-muted small">Total yang harus dibayar</div>
                    <div class="fw-bold price-text fs-5"><?= e(format_rupiah($payment['amount'])) ?></div>
                </div>
                <div>
                    <div class="text-muted small">Metode / Status</div>
                    <div><?= e($metode) ?> &middot; <?= status_badge($payment['payment_status']) ?></div>
                </div>
            </div>
        </div>
    </div>

    <?php if ($order['order_status'] === 'Dibatalkan'): ?>
        <div class="alert alert-danger">Pesanan ini dibatalkan, jadi tidak perlu dibayar.</div>

    <?php elseif ($payment['payment_status'] === 'Lunas'): ?>
        <div class="alert alert-success">
            <i class="fa-solid fa-circle-check me-1"></i>
            Pembayaran sudah diterima<?= $payment['paid_at'] ? ' pada ' . e(format_tanggal($payment['paid_at'])) : '' ?>. Terima kasih!
        </div>

    <?php elseif ($metode === 'Cash'): ?>
        <div class="alert alert-info">
            <i class="fa-solid fa-money-bill-wave me-1"></i>
            Bayar tunai <strong><?= e(format_rupiah($payment['amount'])) ?></strong> saat pesanan
            <?= ($delivery['delivery_method'] ?? '') === 'Delivery' ? 'diantar' : 'diambil' ?>.
            Tidak perlu mengunggah bukti.
        </div>

    <?php else: ?>
        <!-- Petunjuk Transfer / QRIS -->
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <?php if ($metode === 'Transfer'): ?>
                    <h2 class="h5">Transfer Bank</h2>
                    <ul class="list-unstyled mb-0">
                        <li>Bank: <?= $tampil($namaBank) ?></li>
                        <li>No. rekening: <?= $tampil($noRekening) ?></li>
                        <li>Atas nama: <?= $tampil($atasNama) ?></li>
                        <li>Nominal: <strong><?= e(format_rupiah($payment['amount'])) ?></strong></li>
                    </ul>
                <?php else: ?>
                    <h2 class="h5">QRIS</h2>
                    <p class="small">Pindai kode di bawah, lalu bayar sebesar
                        <strong><?= e(format_rupiah($payment['amount'])) ?></strong>.</p>
                    <?php if ($gambarQris !== ''): ?>
                        <img src="<?= e(UPLOAD_URL . 'settings/' . rawurlencode($gambarQris)) ?>" alt="Kode QRIS"
                             class="img-fluid rounded border" style="max-width: 260px;">
                    <?php else: ?>
                        <p class="mb-0"><?= $belumDiisi ?> (gambar QRIS belum diunggah admin)</p>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Status bukti -->
        <?php if ($payment['payment_status'] === 'Menunggu Verifikasi'): ?>
            <div class="alert alert-warning">
                <i class="fa-solid fa-hourglass-half me-1"></i>
                Bukti pembayaran sudah dikirim dan sedang menunggu verifikasi admin.
            </div>
        <?php elseif ($payment['payment_status'] === 'Gagal'): ?>
            <div class="alert alert-danger">
                <i class="fa-solid fa-triangle-exclamation me-1"></i>
                Pembayaran belum dapat diverifikasi.
                <?= !empty($payment['notes']) ? 'Catatan admin: ' . e($payment['notes']) . '.' : '' ?>
                Silakan unggah ulang bukti yang benar.
            </div>
        <?php endif; ?>

        <?php if (!empty($payment['proof_image'])): ?>
            <p class="small mb-1">Bukti yang terkirim:</p>
            <img src="<?= e(UPLOAD_URL . 'payments/' . rawurlencode($payment['proof_image'])) ?>"
                 alt="Bukti pembayaran" class="img-thumbnail mb-3" style="max-height: 260px;">
        <?php endif; ?>

        <!-- Form unggah -->
        <?php if ($dapatUnggah): ?>
            <form method="post" action="<?= e(url($halamanIni)) ?>" enctype="multipart/form-data"
                  class="card border-0 shadow-sm">
                <div class="card-body">
                    <?= csrf_field() ?>
                    <label for="proof" class="form-label fw-semibold">Unggah bukti pembayaran</label>
                    <input type="file" class="form-control mb-1" id="proof" name="proof"
                           accept="image/jpeg,image/png,image/webp" required>
                    <div class="form-text mb-3">Format JPG, PNG, atau WEBP. Maksimal 2 MB.</div>
                    <button type="submit" class="btn btn-brand">
                        <i class="fa-solid fa-upload me-1"></i> Kirim bukti
                    </button>
                </div>
            </form>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>