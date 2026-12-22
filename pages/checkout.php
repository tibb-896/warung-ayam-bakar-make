<?php
// =====================================================
// pages/checkout.php
// Satu halaman checkout: data penerima, alamat, metode pengiriman,
// metode pembayaran, ringkasan pesanan, dan tombol Buat Pesanan.
// Wajib login sebagai customer.
// =====================================================
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/cart_functions.php';
require_once __DIR__ . '/../includes/order_functions.php';

require_customer();   // belum login -> diarahkan ke login, lalu kembali ke sini

$pdo        = db();
$customerId = current_customer_id();
if (!$customerId) {
    set_flash('danger', 'Profil pelanggan tidak ditemukan. Silakan login ulang.');
    redirect('logout.php');
}

// ---------- Keranjang harus ada dan valid ----------
$items = cart_items();
if (!$items) {
    set_flash('warning', 'Keranjang Anda masih kosong.');
    redirect('pages/cart.php');
}
$kurang     = cart_check_stock(cart_all());
$bermasalah = array_filter($items, fn($item) => $item['problem'] !== null);
if ($kurang || $bermasalah) {
    set_flash('danger', 'Periksa keranjang Anda terlebih dahulu sebelum checkout.');
    redirect('pages/cart.php');
}

$subtotal     = cart_subtotal($items);
$porsi        = cart_portions($items);
$minDelivery  = delivery_min_portions();
$bolehKirim   = $porsi >= $minDelivery;
$ongkir       = calculate_delivery_fee($porsi);

// ---------- Nilai awal form (dari profil pelanggan) ----------
$stmt = $pdo->prepare('SELECT name, phone, address FROM customers WHERE id = ? LIMIT 1');
$stmt->execute([$customerId]);
$profil = $stmt->fetch() ?: [];

$form = [
    'recipient_name'  => $profil['name'] ?? '',
    'phone'           => $profil['phone'] ?? '',
    'delivery_method' => 'Pickup',
    'address'         => $profil['address'] ?? '',
    'delivery_note'   => '',
    'customer_note'   => '',
    'payment_method'  => 'Cash',
    'promo_code'      => '',
];

$errors       = [];
$promoMessage = '';
$promoHasil   = ['success' => true, 'promo' => null, 'discount' => 0.0, 'message' => ''];

// ---------- Proses form ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!csrf_verify()) {
        $errors[] = 'Sesi form tidak valid. Muat ulang halaman lalu coba lagi.';
    } else {
        foreach ($form as $kunci => $nilai) {
            $form[$kunci] = clean_input($_POST[$kunci] ?? '');
        }
        $form['promo_code'] = strtoupper($form['promo_code']);

        // Tombol "Terapkan" promo: hanya cek promo, pesanan belum dibuat
        if (isset($_POST['apply_promo'])) {
            $promoHasil = apply_promo($form['promo_code'], $subtotal);
            if ($promoHasil['success']) {
                $promoMessage = $promoHasil['message'] !== '' ? $promoHasil['message'] : 'Tidak ada kode promo yang dimasukkan.';
            } else {
                $errors[] = $promoHasil['message'];
            }

        } else {
            // ---------- Validasi input ----------
            if (mb_strlen($form['recipient_name']) < 3 || mb_strlen($form['recipient_name']) > 100) {
                $errors[] = 'Nama penerima harus 3 sampai 100 karakter.';
            }
            if (!preg_match('/^[0-9+]{8,15}$/', $form['phone'])) {
                $errors[] = 'Nomor telepon/WhatsApp wajib diisi (angka, 8-15 digit).';
            }
            if (!in_array($form['delivery_method'], DELIVERY_METHODS, true)) {
                $errors[] = 'Pilih metode pengiriman.';
            } elseif ($form['delivery_method'] === 'Delivery') {
                if (!$bolehKirim) {
                    $errors[] = "Delivery tersedia untuk pesanan mulai $minDelivery porsi.";
                }
                if (mb_strlen($form['address']) < 10 || mb_strlen($form['address']) > 500) {
                    $errors[] = 'Alamat pengiriman wajib diisi (10 sampai 500 karakter).';
                }
            }
            if (!in_array($form['payment_method'], PAYMENT_METHODS, true)) {
                $errors[] = 'Pilih metode pembayaran.';
            }
            if (mb_strlen($form['delivery_note']) > 255 || mb_strlen($form['customer_note']) > 500) {
                $errors[] = 'Catatan terlalu panjang.';
            }

            $promoHasil = apply_promo($form['promo_code'], $subtotal);
            if (!$promoHasil['success']) {
                $errors[] = $promoHasil['message'];
            }

            // ---------- Buat pesanan ----------
            if (!$errors) {
                $hasil = create_order($customerId, cart_all(), $form);

                if ($hasil['success']) {
                    cart_clear();
                    set_flash('success', 'Pesanan berhasil dibuat.');
                    redirect('pages/order-success.php?code=' . urlencode($hasil['order_code']));
                }
                $errors[] = $hasil['message'];
            }
        }
    }
}

$diskon    = $promoHasil['discount'];
$ongkirTampil = $form['delivery_method'] === 'Delivery' ? $ongkir : 0.0;
$total     = $subtotal - $diskon + $ongkirTampil;

$pageTitle = 'Checkout';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <h1 class="h3 mb-3"><i class="fa-solid fa-credit-card me-2 brand-text"></i>Checkout</h1>

    <?php if ($errors): ?>
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0 ps-3">
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    <?php if ($promoMessage !== ''): ?>
        <div class="alert alert-success py-2"><?= e($promoMessage) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('pages/checkout.php')) ?>" id="checkoutForm">
        <?= csrf_field() ?>

        <div class="row g-4">
            <!-- ================= Kolom kiri: form ================= -->
            <div class="col-lg-7">

                <!-- 1. Data penerima -->
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-body">
                        <h2 class="h5 mb-3">1. Data Penerima</h2>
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
                        </div>
                    </div>
                </div>

                <!-- 2. Pengiriman -->
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-body">
                        <h2 class="h5 mb-3">2. Metode Pengiriman</h2>

                        <div class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="delivery_method" id="dm_pickup"
                                   value="Pickup" <?= $form['delivery_method'] === 'Pickup' ? 'checked' : '' ?>>
                            <label class="form-check-label" for="dm_pickup">
                                <strong>Ambil di warung</strong>
                                <span class="d-block small text-muted">Gratis. Ambil setelah status pesanan "Siap".</span>
                            </label>
                        </div>

                        <div class="form-check mb-3">
                            <input class="form-check-input" type="radio" name="delivery_method" id="dm_delivery"
                                   value="Delivery" <?= $form['delivery_method'] === 'Delivery' ? 'checked' : '' ?>
                                   <?= $bolehKirim ? '' : 'disabled' ?>>
                            <label class="form-check-label" for="dm_delivery">
                                <strong>Delivery (diantar)</strong>
                                <span class="d-block small text-muted">
                                    Biaya <?= e(format_rupiah($ongkir)) ?> untuk <?= $porsi ?> porsi.
                                    <?php if (!$bolehKirim): ?>
                                        <span class="text-danger">Tersedia mulai <?= $minDelivery ?> porsi
                                        (kurang <?= $minDelivery - $porsi ?> porsi).</span>
                                    <?php endif; ?>
                                </span>
                            </label>
                        </div>

                        <div id="addressBox" class="<?= $form['delivery_method'] === 'Delivery' ? '' : 'd-none' ?>">
                            <div class="mb-3">
                                <label for="address" class="form-label">Alamat pengiriman</label>
                                <textarea class="form-control" id="address" name="address" rows="3"
                                          maxlength="500" placeholder="Nama jalan, nomor, RT/RW, patokan"><?= e($form['address']) ?></textarea>
                            </div>
                            <div class="mb-1">
                                <label for="delivery_note" class="form-label">Catatan pengiriman <span class="text-muted">(opsional)</span></label>
                                <input type="text" class="form-control" id="delivery_note" name="delivery_note"
                                       value="<?= e($form['delivery_note']) ?>" maxlength="255">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 3. Pembayaran -->
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-body">
                        <h2 class="h5 mb-3">3. Metode Pembayaran</h2>

                        <?php
                        $opsiBayar = [
                            'Cash'     => ['ikon' => 'fa-money-bill-wave', 'info' => 'Bayar tunai saat pesanan diambil atau diantar.'],
                            'Transfer' => ['ikon' => 'fa-building-columns', 'info' => 'Transfer bank. Rekening tampil setelah pesanan dibuat.'],
                            'QRIS'     => ['ikon' => 'fa-qrcode',           'info' => 'Bayar lewat QRIS. Kode tampil setelah pesanan dibuat.'],
                        ];
                        foreach ($opsiBayar as $nama => $opsi): ?>
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="payment_method"
                                       id="pm_<?= e($nama) ?>" value="<?= e($nama) ?>"
                                       <?= $form['payment_method'] === $nama ? 'checked' : '' ?>>
                                <label class="form-check-label" for="pm_<?= e($nama) ?>">
                                    <i class="fa-solid <?= e($opsi['ikon']) ?> me-1 brand-text"></i>
                                    <strong><?= e($nama) ?></strong>
                                    <span class="d-block small text-muted"><?= e($opsi['info']) ?></span>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- 4. Catatan -->
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <h2 class="h5 mb-3">4. Catatan Pesanan <span class="fs-6 text-muted">(opsional)</span></h2>
                        <textarea class="form-control" name="customer_note" rows="2" maxlength="500"
                                  placeholder="Contoh: sambal dipisah"><?= e($form['customer_note']) ?></textarea>
                    </div>
                </div>
            </div>

            <!-- ================= Kolom kanan: ringkasan ================= -->
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm" style="position: sticky; top: 80px;">
                    <div class="card-body">
                        <h2 class="h5 mb-3">Ringkasan Pesanan</h2>

                        <?php foreach ($items as $item): ?>
                            <div class="d-flex justify-content-between small mb-1">
                                <span><?= (int) $item['quantity'] ?> &times; <?= e($item['name']) ?></span>
                                <span><?= e(format_rupiah($item['subtotal'])) ?></span>
                            </div>
                        <?php endforeach; ?>
                        <hr>

                        <!-- Kode promo -->
                        <label for="promo_code" class="form-label small mb-1">Kode promo <span class="text-muted">(opsional)</span></label>
                        <div class="input-group mb-3">
                            <input type="text" class="form-control text-uppercase" id="promo_code" name="promo_code"
                                   value="<?= e($form['promo_code']) ?>" maxlength="30">
                            <button type="submit" name="apply_promo" value="1" class="btn btn-outline-secondary"
                                    formnovalidate>Terapkan</button>
                        </div>

                        <div class="d-flex justify-content-between mb-1">
                            <span>Subtotal (<?= $porsi ?> porsi)</span><span><?= e(format_rupiah($subtotal)) ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-1 text-success <?= $diskon > 0 ? '' : 'd-none' ?>">
                            <span>Diskon</span><span>&minus;<?= e(format_rupiah($diskon)) ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Biaya pengiriman</span><span id="feeText"><?= e(format_rupiah($ongkirTampil)) ?></span>
                        </div>
                        <div class="d-flex justify-content-between fs-5 fw-bold border-top pt-2 mb-3">
                            <span>Total</span><span class="price-text" id="totalText"><?= e(format_rupiah($total)) ?></span>
                        </div>

                        <button type="submit" name="place_order" value="1" class="btn btn-brand w-100 btn-lg" id="placeOrderBtn">
                            <i class="fa-solid fa-check me-1"></i> Buat Pesanan
                        </button>
                        <a href="<?= e(url('pages/cart.php')) ?>" class="btn btn-link w-100 mt-1">Kembali ke keranjang</a>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
// Menampilkan kolom alamat dan memperbarui biaya kirim/total saat metode pengiriman diganti.
// Angka akhir tetap dihitung ulang oleh server saat pesanan dibuat.
(() => {
    const dasarTotal = <?= json_encode($subtotal - $diskon) ?>;   // subtotal - diskon
    const biayaKirim = <?= json_encode($ongkir) ?>;
    const rupiah = angka => 'Rp' + Math.round(angka).toLocaleString('id-ID');

    const kotakAlamat = document.getElementById('addressBox');
    const inputAlamat = document.getElementById('address');
    const teksOngkir  = document.getElementById('feeText');
    const teksTotal   = document.getElementById('totalText');

    function perbarui() {
        const kirim = document.getElementById('dm_delivery').checked;
        kotakAlamat.classList.toggle('d-none', !kirim);
        inputAlamat.required = kirim;
        const ongkir = kirim ? biayaKirim : 0;
        teksOngkir.textContent = rupiah(ongkir);
        teksTotal.textContent  = rupiah(dasarTotal + ongkir);
    }

    document.querySelectorAll('input[name="delivery_method"]').forEach(radio => {
        radio.addEventListener('change', perbarui);
    });
    perbarui();

    // Cegah klik ganda pada tombol Buat Pesanan
    document.getElementById('checkoutForm').addEventListener('submit', event => {
        const tombol = event.submitter;
        if (tombol && tombol.id === 'placeOrderBtn') {
            tombol.disabled = true;
            tombol.textContent = 'Memproses...';
        }
    });
})();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>