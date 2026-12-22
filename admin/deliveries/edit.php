<?php
// =====================================================
// admin/deliveries/edit.php
// Kelola pengiriman satu pesanan: jenis kurir, data penerima, alamat, catatan.
// Biaya dan status tidak diubah di sini (biaya sudah masuk total pesanan,
// status mengikuti status pesanan). Data tidak dapat diubah setelah pesanan
// Selesai atau Dibatalkan. Dibuka lewat: edit.php?id=4  (id = id pengiriman)
// =====================================================
require_once __DIR__ . '/../includes/admin_functions.php';
require_once __DIR__ . '/../../includes/order_functions.php';

$pdo = db();
$id  = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    'SELECT d.*, o.id AS order_id, o.order_code, o.order_status
       FROM deliveries d
       JOIN orders o ON o.id = d.order_id
      WHERE d.id = ? LIMIT 1'
);
$stmt->execute([$id]);
$kirim = $stmt->fetch();

if (!$kirim) {
    set_flash('danger', 'Data pengiriman tidak ditemukan.');
    redirect('admin/deliveries/index.php');
}

$terkunci = in_array($kirim['order_status'], ['Selesai', 'Dibatalkan'], true);
$adaAlamat = $kirim['delivery_method'] === 'Delivery';

$form = [
    'courier_type'   => (string) $kirim['courier_type'],
    'recipient_name' => $kirim['recipient_name'],
    'phone'          => $kirim['phone'],
    'address'        => (string) $kirim['address'],
    'note'           => (string) $kirim['note'],
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$terkunci) {
    if (!csrf_verify()) {
        $errors[] = 'Sesi form tidak valid. Muat ulang halaman lalu coba lagi.';
    } else {
        foreach ($form as $kunci => $nilai) {
            $form[$kunci] = clean_input($_POST[$kunci] ?? '');
        }

        if ($form['courier_type'] !== '' && !in_array($form['courier_type'], ['Sendiri', 'Pihak Ketiga'], true)) {
            $errors[] = 'Jenis kurir tidak valid.';
        }
        if (mb_strlen($form['recipient_name']) < 3 || mb_strlen($form['recipient_name']) > 100) {
            $errors[] = 'Nama penerima harus 3 sampai 100 karakter.';
        }
        if (!preg_match('/^[0-9+]{8,15}$/', $form['phone'])) {
            $errors[] = 'Nomor telepon harus angka (8-15 digit).';
        }
        if ($adaAlamat && (mb_strlen($form['address']) < 10 || mb_strlen($form['address']) > 500)) {
            $errors[] = 'Alamat wajib diisi (10 sampai 500 karakter).';
        }
        if (mb_strlen($form['note']) > 255) {
            $errors[] = 'Catatan maksimal 255 karakter.';
        }

        if (!$errors) {
            $pdo->prepare(
                'UPDATE deliveries
                    SET courier_type = ?, recipient_name = ?, phone = ?, address = ?, note = ?
                  WHERE id = ?'
            )->execute([
                $form['courier_type'] !== '' ? $form['courier_type'] : null,
                $form['recipient_name'],
                $form['phone'],
                $adaAlamat ? $form['address'] : null,
                $form['note'] !== '' ? $form['note'] : null,
                $id,
            ]);
            set_flash('success', 'Data pengiriman pesanan ' . $kirim['order_code'] . ' diperbarui.');
            redirect('admin/deliveries/edit.php?id=' . $id);
        }
    }
}

$pageTitle = 'Pengiriman ' . $kirim['order_code'];
require_once __DIR__ . '/../includes/header.php';
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= e(url('admin/deliveries/index.php')) ?>">Pengiriman</a></li>
        <li class="breadcrumb-item active" aria-current="page"><?= e($kirim['order_code']) ?></li>
    </ol>
</nav>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h1 class="h5 mb-3">Kelola Pengiriman
                    <a href="<?= e(url('admin/orders/detail.php?id=' . (int) $kirim['order_id'])) ?>"><?= e($kirim['order_code']) ?></a></h1>

                <?php if ($errors): ?>
                    <div class="alert alert-danger"><ul class="mb-0 ps-3">
                        <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
                    </ul></div>
                <?php endif; ?>

                <?php if ($terkunci): ?>
                    <div class="alert alert-info small">Pesanan sudah <?= e($kirim['order_status']) ?>, jadi data pengiriman hanya dapat dilihat.</div>
                <?php endif; ?>

                <form method="post" action="<?= e(url('admin/deliveries/edit.php?id=' . $id)) ?>">
                    <?= csrf_field() ?>
                    <fieldset <?= $terkunci ? 'disabled' : '' ?>>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="recipient_name" class="form-label">Nama penerima</label>
                                <input type="text" class="form-control" id="recipient_name" name="recipient_name"
                                       value="<?= e($form['recipient_name']) ?>" minlength="3" maxlength="100" required>
                            </div>
                            <div class="col-md-6">
                                <label for="phone" class="form-label">Telepon</label>
                                <input type="tel" class="form-control" id="phone" name="phone"
                                       value="<?= e($form['phone']) ?>" pattern="[0-9+]{8,15}" required>
                            </div>

                            <?php if ($adaAlamat): ?>
                                <div class="col-12">
                                    <label for="address" class="form-label">Alamat pengiriman</label>
                                    <textarea class="form-control" id="address" name="address" rows="3"
                                              maxlength="500" required><?= e($form['address']) ?></textarea>
                                </div>
                                <div class="col-md-6">
                                    <label for="courier_type" class="form-label">Kurir</label>
                                    <select class="form-select" id="courier_type" name="courier_type">
                                        <option value="">Belum ditentukan</option>
                                        <option value="Sendiri" <?= $form['courier_type'] === 'Sendiri' ? 'selected' : '' ?>>Diantar sendiri oleh warung</option>
                                        <option value="Pihak Ketiga" <?= $form['courier_type'] === 'Pihak Ketiga' ? 'selected' : '' ?>>Pihak ketiga</option>
                                    </select>
                                </div>
                            <?php endif; ?>

                            <div class="col-12">
                                <label for="note" class="form-label">Catatan</label>
                                <input type="text" class="form-control" id="note" name="note"
                                       value="<?= e($form['note']) ?>" maxlength="255">
                            </div>
                        </div>
                    </fieldset>
                    <?php if (!$terkunci): ?>
                        <button type="submit" class="btn btn-brand mt-3"><i class="fa-solid fa-floppy-disk me-1"></i> Simpan</button>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h2 class="h6 mb-3">Ringkasan</h2>
                <dl class="row mb-0">
                    <dt class="col-sm-5">Metode</dt>
                    <dd class="col-sm-7"><?= $adaAlamat ? 'Delivery' : 'Ambil di warung' ?></dd>
                    <dt class="col-sm-5">Biaya</dt>
                    <dd class="col-sm-7"><?= e(format_rupiah($kirim['delivery_fee'])) ?></dd>
                    <dt class="col-sm-5">Status pengiriman</dt>
                    <dd class="col-sm-7"><?= status_badge($kirim['delivery_status']) ?></dd>
                    <dt class="col-sm-5">Status pesanan</dt>
                    <dd class="col-sm-7"><?= status_badge($kirim['order_status']) ?></dd>
                    <?php if ($kirim['shipped_at']): ?>
                        <dt class="col-sm-5">Dikirim</dt><dd class="col-sm-7"><?= e(format_tanggal($kirim['shipped_at'])) ?></dd>
                    <?php endif; ?>
                    <?php if ($kirim['delivered_at']): ?>
                        <dt class="col-sm-5"><?= $adaAlamat ? 'Tiba' : 'Diambil' ?></dt>
                        <dd class="col-sm-7"><?= e(format_tanggal($kirim['delivered_at'])) ?></dd>
                    <?php endif; ?>
                </dl>
                <p class="small text-muted mt-3 mb-0">Status pengiriman berubah otomatis saat status pesanan dimajukan di halaman detail pesanan.</p>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>