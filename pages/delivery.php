<?php
// =====================================================
// pages/delivery.php
// 1) Tanpa parameter : informasi metode dan ketentuan pengiriman.
// 2) Dengan ?code=   : status pengiriman satu pesanan, dan pelanggan
//                      dapat mengubah alamat selama pesanan masih "Pending".
// =====================================================
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/order_functions.php';

$kode = clean_input($_GET['code'] ?? '');
$data = null;

if ($kode !== '') {
    require_customer();
    $data = order_fetch_by_code($kode, current_customer_id());
    if (!$data || !$data['delivery']) {
        render_order_not_found();
    }
}

$errors = [];
$form   = [];

if ($data) {
    $order    = $data['order'];
    $delivery = $data['delivery'];

    $halamanIni  = 'pages/delivery.php?code=' . urlencode($order['order_code']);
    $dapatUbah   = $delivery['delivery_method'] === 'Delivery' && $order['order_status'] === 'Pending';

    $form = [
        'recipient_name' => $delivery['recipient_name'],
        'phone'          => $delivery['phone'],
        'address'        => (string) $delivery['address'],
        'note'           => (string) $delivery['note'],
    ];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrf_verify()) {
            $errors[] = 'Sesi form tidak valid. Muat ulang halaman lalu coba lagi.';
        } elseif (!$dapatUbah) {
            $errors[] = 'Alamat tidak dapat diubah karena pesanan sudah diproses.';
        } else {
            foreach ($form as $kunci => $nilai) {
                $form[$kunci] = clean_input($_POST[$kunci] ?? '');
            }

            if (mb_strlen($form['recipient_name']) < 3 || mb_strlen($form['recipient_name']) > 100) {
                $errors[] = 'Nama penerima harus 3 sampai 100 karakter.';
            }
            if (!preg_match('/^[0-9+]{8,15}$/', $form['phone'])) {
                $errors[] = 'Nomor telepon wajib diisi (angka, 8-15 digit).';
            }
            if (mb_strlen($form['address']) < 10 || mb_strlen($form['address']) > 500) {
                $errors[] = 'Alamat wajib diisi (10 sampai 500 karakter).';
            }
            if (mb_strlen($form['note']) > 255) {
                $errors[] = 'Catatan maksimal 255 karakter.';
            }

            if (!$errors) {
                // Syarat "Pending" diperiksa lagi di dalam UPDATE agar aman bila status baru berubah
                $stmt = db()->prepare(
                    "UPDATE deliveries d
                       JOIN orders o ON o.id = d.order_id
                        SET d.recipient_name = ?, d.phone = ?, d.address = ?, d.note = ?
                      WHERE d.order_id = ? AND o.customer_id = ? AND o.order_status = 'Pending'"
                );
                $stmt->execute([
                    $form['recipient_name'], $form['phone'], $form['address'],
                    $form['note'] !== '' ? $form['note'] : null,
                    $order['id'], current_customer_id(),
                ]);

                set_flash('success', 'Data pengiriman diperbarui.');
                redirect($halamanIni);
            }
        }
    }
}

$minPorsi  = delivery_min_portions();
$pageTitle = 'Pengiriman';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-4" style="max-width: 820px;">
    <h1 class="h3 mb-3"><i class="fa-solid fa-truck me-2 brand-text"></i>Pengiriman</h1>

    <?php if ($errors): ?>
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0 ps-3">
                <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if ($data): ?>
        <!-- ============ Status pengiriman satu pesanan ============ -->
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between flex-wrap gap-2 mb-3">
                    <div>
                        <div class="text-muted small">Nomor pesanan</div>
                        <a class="fw-bold" href="<?= e(url('pages/order-detail.php?code=' . urlencode($order['order_code']))) ?>">
                            <?= e($order['order_code']) ?></a>
                    </div>
                    <div>
                        <div class="text-muted small">Metode</div>
                        <div><?= $delivery['delivery_method'] === 'Pickup' ? 'Ambil di warung' : 'Delivery (diantar)' ?></div>
                    </div>
                    <div>
                        <div class="text-muted small">Status pengiriman</div>
                        <div><?= status_badge($delivery['delivery_status']) ?></div>
                    </div>
                </div>
                <?= order_timeline_html($order['order_status'], $delivery['delivery_method']) ?>
                <?php if (!empty($delivery['courier_type'])): ?>
                    <p class="small text-muted mt-3 mb-0">Kurir: <?= e($delivery['courier_type']) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($delivery['delivery_method'] === 'Delivery'): ?>
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body">
                    <h2 class="h5 mb-3">Alamat Pengiriman</h2>

                    <?php if ($dapatUbah): ?>
                        <form method="post" action="<?= e(url($halamanIni)) ?>">
                            <?= csrf_field() ?>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="recipient_name" class="form-label">Nama penerima</label>
                                    <input type="text" class="form-control" id="recipient_name" name="recipient_name"
                                           value="<?= e($form['recipient_name']) ?>" minlength="3" maxlength="100" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="phone" class="form-label">No. telepon / WhatsApp</label>
                                    <input type="tel" class="form-control" id="phone" name="phone"
                                           value="<?= e($form['phone']) ?>" pattern="[0-9+]{8,15}" required>
                                </div>
                                <div class="col-12">
                                    <label for="address" class="form-label">Alamat</label>
                                    <textarea class="form-control" id="address" name="address" rows="3"
                                              maxlength="500" required><?= e($form['address']) ?></textarea>
                                </div>
                                <div class="col-12">
                                    <label for="note" class="form-label">Catatan <span class="text-muted">(opsional)</span></label>
                                    <input type="text" class="form-control" id="note" name="note"
                                           value="<?= e($form['note']) ?>" maxlength="255">
                                </div>
                            </div>
                            <button type="submit" class="btn btn-brand mt-3">Simpan perubahan</button>
                        </form>
                    <?php else: ?>
                        <p class="mb-1"><?= e($delivery['recipient_name']) ?> (<?= e($delivery['phone']) ?>)</p>
                        <p class="mb-1"><?= nl2br(e((string) $delivery['address'])) ?></p>
                        <?php if (!empty($delivery['note'])): ?>
                            <p class="small text-muted mb-1">Catatan: <?= e($delivery['note']) ?></p>
                        <?php endif; ?>
                        <p class="small text-muted mb-0">Alamat hanya dapat diubah selama pesanan berstatus Pending.
                            Untuk perubahan lain, silakan hubungi warung.</p>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <!-- ============ Informasi umum pengiriman ============ -->
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <h2 class="h5 mb-3">Ketentuan Pengiriman</h2>
            <div class="row g-3">
                <div class="col-md-6">
                    <h3 class="h6"><i class="fa-solid fa-store me-1 brand-text"></i> Ambil di warung</h3>
                    <p class="small mb-0">Tersedia untuk semua pesanan tanpa biaya pengiriman.
                        Ambil pesanan setelah statusnya "Siap".</p>
                </div>
                <div class="col-md-6">
                    <h3 class="h6"><i class="fa-solid fa-truck me-1 brand-text"></i> Delivery</h3>
                    <ul class="small mb-0 ps-3">
                        <li>Tersedia untuk pesanan mulai <strong><?= $minPorsi ?> porsi</strong>.</li>
                        <li>Biaya dihitung dari jumlah porsi (rinciannya tampil saat checkout).</li>
                        <li>Tidak ada batas jarak khusus; ketentuannya berdasarkan jumlah porsi.</li>
                        <li>Pengantaran dilakukan warung sendiri atau lewat pihak ketiga.</li>
                        <li>Pelanggan dihubungi lewat telepon/WhatsApp saat pesanan sudah tiba di lokasi.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>