<?php
// =====================================================
// pages/contact.php
// Informasi kontak, peta lokasi, dan form kontak (disimpan ke tabel contacts).
// Data kontak dari settings; yang masih placeholder ditampilkan "(belum diisi)".
// =====================================================
require_once __DIR__ . '/../includes/auth.php';

$pdo = db();

$alamat = get_setting('contact_address');
$telp   = get_setting('contact_phone');
$email  = get_setting('contact_email');
$jam    = get_setting('opening_hours');
$peta   = get_setting('maps_embed_url');

$tampil = fn(string $nilai): string => is_placeholder($nilai)
    ? '<span class="text-muted fst-italic">(belum diisi admin)</span>'
    : e($nilai);

// Tautan WhatsApp hanya dibuat bila nomor sudah diisi (08xx -> 628xx)
$linkWa = '';
if (!is_placeholder($telp)) {
    $angka = preg_replace('/\D/', '', $telp);
    if ($angka !== '') {
        $angka  = str_starts_with($angka, '0') ? '62' . substr($angka, 1) : $angka;
        $linkWa = 'https://wa.me/' . $angka;
    }
}

// Peta hanya diterima jika berupa alamat embed Google Maps
$petaValid = str_starts_with($peta, 'https://www.google.com/maps/embed');

$errors = [];
$form   = [
    'name'    => is_logged_in() ? (string) ($_SESSION['user_name'] ?? '') : '',
    'email'   => '',
    'phone'   => '',
    'subject' => '',
    'message' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!csrf_verify()) {
        $errors[] = 'Sesi form tidak valid. Muat ulang halaman lalu coba lagi.';

    } elseif (clean_input($_POST['website'] ?? '') !== '') {
        // Kolom jebakan (honeypot) yang hanya diisi bot: pura-pura berhasil
        set_flash('success', 'Pesan Anda terkirim.');
        redirect('pages/contact.php');

    } else {
        // Batasi 5 pesan per jam per sesi
        $sekarang = time();
        $terkirim = array_values(array_filter(
            $_SESSION['contact_sent'] ?? [],
            fn($waktu) => $waktu > $sekarang - 3600
        ));

        foreach ($form as $kunci => $nilai) {
            $form[$kunci] = clean_input($_POST[$kunci] ?? '');
        }

        if (count($terkirim) >= 5) {
            $errors[] = 'Anda sudah mengirim beberapa pesan. Coba lagi nanti.';
        }
        if (mb_strlen($form['name']) < 3 || mb_strlen($form['name']) > 100) {
            $errors[] = 'Nama harus 3 sampai 100 karakter.';
        }
        if ($form['email'] !== '' && (!filter_var($form['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($form['email']) > 100)) {
            $errors[] = 'Format email tidak valid.';
        }
        if ($form['phone'] !== '' && !preg_match('/^[0-9+]{8,15}$/', $form['phone'])) {
            $errors[] = 'Nomor telepon hanya boleh angka (8-15 digit).';
        }
        if ($form['email'] === '' && $form['phone'] === '') {
            $errors[] = 'Isi email atau nomor telepon agar kami dapat membalas.';
        }
        if (mb_strlen($form['subject']) < 3 || mb_strlen($form['subject']) > 150) {
            $errors[] = 'Subjek harus 3 sampai 150 karakter.';
        }
        if (mb_strlen($form['message']) < 10 || mb_strlen($form['message']) > 2000) {
            $errors[] = 'Pesan harus 10 sampai 2000 karakter.';
        }

        if (!$errors) {
            try {
                $pdo->beginTransaction();

                $pdo->prepare(
                    'INSERT INTO contacts (name, email, phone, subject, message) VALUES (?, ?, ?, ?, ?)'
                )->execute([
                    $form['name'],
                    $form['email'] !== '' ? $form['email'] : null,
                    $form['phone'] !== '' ? $form['phone'] : null,
                    $form['subject'],
                    $form['message'],
                ]);

                $pdo->prepare(
                    "INSERT INTO notifications (user_id, title, message, link)
                     SELECT id, ?, ?, ? FROM users WHERE role = 'admin' AND is_active = 1"
                )->execute([
                    'Pesan kontak baru',
                    'Dari ' . $form['name'] . ': ' . mb_strimwidth($form['subject'], 0, 100, '...'),
                    'admin/content/contacts.php',
                ]);

                $pdo->commit();

                $terkirim[]              = $sekarang;
                $_SESSION['contact_sent'] = $terkirim;

                set_flash('success', 'Pesan Anda terkirim. Terima kasih!');
                redirect('pages/contact.php');

            } catch (PDOException $ex) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Gagal menyimpan pesan kontak: ' . $ex->getMessage());
                $errors[] = 'Terjadi kesalahan pada server. Coba lagi nanti.';
            }
        }
    }
}

$pageTitle = 'Kontak Kami';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section-alt py-4">
    <div class="container">
        <h1 class="h3 mb-1">Kontak Kami</h1>
        <p class="text-muted mb-0">Ada pertanyaan atau pesanan dalam jumlah besar? Hubungi kami.</p>
    </div>
</section>

<div class="container py-4">
    <div class="row g-4">

        <!-- Informasi dan peta -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body">
                    <h2 class="h5 mb-3">Informasi</h2>
                    <p class="mb-2"><i class="fa-solid fa-location-dot me-2 brand-text"></i><?= $tampil($alamat) ?></p>
                    <p class="mb-2"><i class="fa-brands fa-whatsapp me-2 brand-text"></i><?= $tampil($telp) ?></p>
                    <p class="mb-2"><i class="fa-regular fa-envelope me-2 brand-text"></i><?= $tampil($email) ?></p>
                    <p class="mb-0"><i class="fa-regular fa-clock me-2 brand-text"></i><?= $tampil($jam) ?></p>
                    <?php if ($linkWa !== ''): ?>
                        <a href="<?= e($linkWa) ?>" target="_blank" rel="noopener" class="btn btn-success btn-sm mt-3">
                            <i class="fa-brands fa-whatsapp me-1"></i> Chat WhatsApp
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h5 mb-3">Lokasi</h2>
                    <?php if ($petaValid): ?>
                        <div class="ratio ratio-4x3">
                            <iframe src="<?= e($peta) ?>" title="Peta lokasi warung" loading="lazy"
                                    referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
                        </div>
                    <?php else: ?>
                        <p class="text-muted fst-italic mb-0">Peta belum tersedia. Admin dapat menambahkannya lewat pengaturan website.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Form kontak -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h2 class="h5 mb-3">Kirim Pesan</h2>

                    <?php if ($errors): ?>
                        <div class="alert alert-danger"><ul class="mb-0 ps-3">
                            <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
                        </ul></div>
                    <?php endif; ?>

                    <form method="post" action="<?= e(url('pages/contact.php')) ?>" class="needs-validation" novalidate>
                        <?= csrf_field() ?>
                        <!-- Kolom jebakan bot: jangan diisi -->
                        <div style="position:absolute;left:-9999px;" aria-hidden="true">
                            <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="name" class="form-label">Nama</label>
                                <input type="text" class="form-control" id="name" name="name"
                                       value="<?= e($form['name']) ?>" minlength="3" maxlength="100" required>
                                <div class="invalid-feedback">Nama minimal 3 karakter.</div>
                            </div>
                            <div class="col-md-6">
                                <label for="phone" class="form-label">Telepon / WhatsApp</label>
                                <input type="tel" class="form-control" id="phone" name="phone"
                                       value="<?= e($form['phone']) ?>" pattern="[0-9+]{8,15}">
                                <div class="invalid-feedback">Gunakan angka saja (8-15 digit).</div>
                            </div>
                            <div class="col-12">
                                <label for="email" class="form-label">Email</label>
                                <input type="email" class="form-control" id="email" name="email"
                                       value="<?= e($form['email']) ?>" maxlength="100">
                                <div class="form-text">Isi email atau telepon (salah satunya) agar kami bisa membalas.</div>
                            </div>
                            <div class="col-12">
                                <label for="subject" class="form-label">Subjek</label>
                                <input type="text" class="form-control" id="subject" name="subject"
                                       value="<?= e($form['subject']) ?>" minlength="3" maxlength="150" required>
                                <div class="invalid-feedback">Subjek wajib diisi.</div>
                            </div>
                            <div class="col-12">
                                <label for="message" class="form-label">Pesan</label>
                                <textarea class="form-control" id="message" name="message" rows="5"
                                          minlength="10" maxlength="2000" required><?= e($form['message']) ?></textarea>
                                <div class="invalid-feedback">Pesan minimal 10 karakter.</div>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-brand mt-3">
                            <i class="fa-solid fa-paper-plane me-1"></i> Kirim pesan
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>