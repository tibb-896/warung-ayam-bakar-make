<?php
// =====================================================
// pages/testimonials.php
// Daftar testimoni yang sudah disetujui admin, dan form testimoni
// untuk pelanggan yang punya pesanan SELESAI (satu testimoni per pesanan).
// Testimoni baru berstatus "menunggu persetujuan" sampai admin menyetujuinya.
// =====================================================
require_once __DIR__ . '/../includes/auth.php';

$pdo        = db();
$customerId = (is_logged_in() && !is_admin()) ? current_customer_id() : null;

// Bintang penilaian
$bintang = function (int $nilai): string {
    $html = '';
    for ($i = 1; $i <= 5; $i++) {
        $html .= '<i class="fa-' . ($i <= $nilai ? 'solid' : 'regular') . ' fa-star"></i>';
    }
    return $html;
};

// ---------- Pesanan selesai yang belum diulas ----------
$pesananBisaDiulas = [];
if ($customerId) {
    $stmt = $pdo->prepare(
        "SELECT o.id, o.order_code, o.created_at
           FROM orders o
          WHERE o.customer_id = ? AND o.order_status = 'Selesai'
            AND NOT EXISTS (SELECT 1 FROM reviews r WHERE r.order_id = o.id)
          ORDER BY o.id DESC"
    );
    $stmt->execute([$customerId]);
    $pesananBisaDiulas = $stmt->fetchAll();
}

$errors = [];
$form   = ['order_id' => '', 'rating' => '5', 'comment' => ''];

// ---------- Kirim testimoni ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!$customerId) {
        set_flash('warning', 'Silakan login sebagai pelanggan untuk menulis testimoni.');
        redirect('login.php');
    }

    if (!csrf_verify()) {
        $errors[] = 'Sesi form tidak valid. Muat ulang halaman lalu coba lagi.';
    } else {
        $form['order_id'] = clean_input($_POST['order_id'] ?? '');
        $form['rating']   = clean_input($_POST['rating'] ?? '');
        $form['comment']  = clean_input($_POST['comment'] ?? '');

        // Pesanan harus salah satu yang memang boleh diulas
        $idBoleh = array_column($pesananBisaDiulas, 'id');
        if (!in_array((int) $form['order_id'], array_map('intval', $idBoleh), true)) {
            $errors[] = 'Pilih pesanan yang sudah selesai dan belum diulas.';
        }
        if (!in_array($form['rating'], ['1', '2', '3', '4', '5'], true)) {
            $errors[] = 'Pilih nilai 1 sampai 5.';
        }
        if (mb_strlen($form['comment']) < 10 || mb_strlen($form['comment']) > 500) {
            $errors[] = 'Testimoni harus 10 sampai 500 karakter.';
        }

        if (!$errors) {
            // Nama yang ditampilkan: hanya nama depan (menjaga privasi)
            $namaDepan = explode(' ', trim((string) ($_SESSION['user_name'] ?? 'Pelanggan')))[0];

            $pdo->prepare(
                'INSERT INTO reviews (customer_id, order_id, display_name, rating, comment, is_demo, is_approved)
                 VALUES (?, ?, ?, ?, ?, 0, 0)'
            )->execute([$customerId, (int) $form['order_id'], $namaDepan, (int) $form['rating'], $form['comment']]);

            set_flash('success', 'Terima kasih! Testimoni Anda akan tampil setelah disetujui admin.');
            redirect('pages/testimonials.php');
        }
    }
}

// ---------- Testimoni yang tampil ----------
$reviews = $pdo->query(
    'SELECT r.display_name, r.rating, r.comment, r.is_demo, r.created_at, p.name AS product_name
       FROM reviews r
       LEFT JOIN products p ON p.id = r.product_id
      WHERE r.is_approved = 1
      ORDER BY r.created_at DESC, r.id DESC
      LIMIT 30'
)->fetchAll();

// Rata-rata hanya dari testimoni asli (bukan DATA DEMO)
$ringkas = $pdo->query(
    'SELECT COUNT(*) AS jumlah, AVG(rating) AS rata FROM reviews WHERE is_approved = 1 AND is_demo = 0'
)->fetch();

$pageTitle = 'Testimoni';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section-alt py-4">
    <div class="container">
        <h1 class="h3 mb-1">Testimoni Pelanggan</h1>
        <?php if ((int) $ringkas['jumlah'] > 0): ?>
            <p class="mb-0"><span class="text-warning"><?= $bintang((int) round((float) $ringkas['rata'])) ?></span>
                <strong><?= e(number_format((float) $ringkas['rata'], 1, ',', '.')) ?></strong>
                dari <?= (int) $ringkas['jumlah'] ?> testimoni</p>
        <?php else: ?>
            <p class="text-muted mb-0">Cerita dan penilaian dari pelanggan kami.</p>
        <?php endif; ?>
    </div>
</section>

<div class="container py-4">
    <div class="row g-4">

        <div class="col-lg-7">
            <?php if ($reviews): ?>
                <?php foreach ($reviews as $ulasan): ?>
                    <div class="card border-0 shadow-sm mb-3">
                        <div class="card-body">
                            <div class="d-flex justify-content-between flex-wrap">
                                <strong><?= e($ulasan['display_name']) ?>
                                    <?php if ($ulasan['is_demo']): ?>
                                        <span class="badge bg-warning text-dark ms-1">DATA DEMO</span>
                                    <?php endif; ?>
                                </strong>
                                <span class="text-warning" aria-label="Nilai <?= (int) $ulasan['rating'] ?> dari 5">
                                    <?= $bintang((int) $ulasan['rating']) ?></span>
                            </div>
                            <p class="mb-1 mt-2"><?= nl2br(e($ulasan['comment'])) ?></p>
                            <small class="text-muted">
                                <?= e(format_tanggal($ulasan['created_at'], false)) ?>
                                <?= $ulasan['product_name'] ? ' &middot; ' . e($ulasan['product_name']) : '' ?>
                            </small>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="text-center py-5 text-muted">
                    <i class="fa-regular fa-comments fa-3x mb-3"></i>
                    <p class="mb-0">Belum ada testimoni. Jadilah yang pertama setelah pesanan Anda selesai.</p>
                </div>
            <?php endif; ?>
        </div>

        <div class="col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h5 mb-3">Tulis Testimoni</h2>

                    <?php if (!is_logged_in()): ?>
                        <p class="small mb-3">Masuk dulu untuk menulis testimoni.</p>
                        <a href="<?= e(url('login.php')) ?>" class="btn btn-brand btn-sm">Masuk</a>

                    <?php elseif (!$customerId): ?>
                        <p class="small text-muted mb-0">Testimoni hanya dapat ditulis oleh akun pelanggan.</p>

                    <?php elseif (!$pesananBisaDiulas): ?>
                        <p class="small text-muted mb-0">Testimoni dapat ditulis setelah ada pesanan Anda yang berstatus
                            <em>Selesai</em> (satu testimoni untuk setiap pesanan).</p>

                    <?php else: ?>
                        <?php if ($errors): ?>
                            <div class="alert alert-danger"><ul class="mb-0 ps-3">
                                <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
                            </ul></div>
                        <?php endif; ?>

                        <form method="post" action="<?= e(url('pages/testimonials.php')) ?>">
                            <?= csrf_field() ?>
                            <div class="mb-3">
                                <label for="order_id" class="form-label">Pesanan</label>
                                <select class="form-select" id="order_id" name="order_id" required>
                                    <option value="">Pilih pesanan...</option>
                                    <?php foreach ($pesananBisaDiulas as $po): ?>
                                        <option value="<?= (int) $po['id'] ?>"
                                            <?= (string) $po['id'] === $form['order_id'] ? 'selected' : '' ?>>
                                            <?= e($po['order_code']) ?> (<?= e(format_tanggal($po['created_at'], false)) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <span class="form-label d-block">Nilai</span>
                                <?php for ($n = 5; $n >= 1; $n--): ?>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="rating" id="rate<?= $n ?>"
                                               value="<?= $n ?>" <?= $form['rating'] === (string) $n ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="rate<?= $n ?>"><?= $n ?> &#9733;</label>
                                    </div>
                                <?php endfor; ?>
                            </div>
                            <div class="mb-3">
                                <label for="comment" class="form-label">Testimoni Anda</label>
                                <textarea class="form-control" id="comment" name="comment" rows="4"
                                          minlength="10" maxlength="500" required><?= e($form['comment']) ?></textarea>
                            </div>
                            <button type="submit" class="btn btn-brand">Kirim testimoni</button>
                            <p class="small text-muted mt-2 mb-0">Yang tampil hanya nama depan Anda, dan setelah disetujui admin.</p>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>