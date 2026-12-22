<?php
// =====================================================
// admin/settings/index.php
// Pengaturan website: identitas, kontak, pembayaran, aturan bisnis, visi-misi.
// Semua nilai disimpan di tabel settings dan dibaca website lewat get_setting().
// =====================================================
require_once __DIR__ . '/../includes/admin_functions.php';

$pdo = db();

// ---------- Definisi kolom pengaturan ----------
// rule: none | phone | email | maps | account | int | money
$kelompok = [
    'Identitas Warung' => [
        ['key' => 'site_name',    'label' => 'Nama website / warung', 'type' => 'text', 'max' => 100, 'required' => true,  'rule' => 'none',
         'help' => 'Tampil di judul tab, navbar, dan footer.'],
        ['key' => 'site_tagline', 'label' => 'Slogan singkat',        'type' => 'text', 'max' => 150, 'required' => false, 'rule' => 'none',
         'help' => 'Tampil di bagian atas beranda.'],
    ],
    'Kontak & Lokasi' => [
        ['key' => 'contact_phone',   'label' => 'Nomor WhatsApp / telepon', 'type' => 'text', 'max' => 20,  'required' => false, 'rule' => 'phone',
         'help' => 'Contoh: 081234567890. Dipakai untuk tombol WhatsApp.'],
        ['key' => 'contact_email',   'label' => 'Email warung',             'type' => 'text', 'max' => 100, 'required' => false, 'rule' => 'email', 'help' => ''],
        ['key' => 'contact_address', 'label' => 'Alamat warung',            'type' => 'textarea', 'max' => 255, 'required' => false, 'rule' => 'none', 'help' => ''],
        ['key' => 'opening_hours',   'label' => 'Jam operasional',          'type' => 'text', 'max' => 150, 'required' => false, 'rule' => 'none',
         'help' => 'Contoh: Setiap hari 10.00 - 21.00 WIB.'],
        ['key' => 'maps_embed_url',  'label' => 'Peta Google Maps (embed)', 'type' => 'textarea', 'max' => 800, 'required' => false, 'rule' => 'maps',
         'help' => 'Di Google Maps: Bagikan &gt; Sematkan peta &gt; salin HTML. Tempel seluruh kode &lt;iframe&gt; di sini, alamatnya diambil otomatis.'],
    ],
    'Pembayaran' => [
        ['key' => 'bank_name',           'label' => 'Nama bank',           'type' => 'text', 'max' => 60,  'required' => false, 'rule' => 'none', 'help' => ''],
        ['key' => 'bank_account_number', 'label' => 'Nomor rekening',      'type' => 'text', 'max' => 30,  'required' => false, 'rule' => 'account', 'help' => ''],
        ['key' => 'bank_account_holder', 'label' => 'Atas nama rekening', 'type' => 'text', 'max' => 100, 'required' => false, 'rule' => 'none', 'help' => ''],
    ],
    'Aturan Bisnis' => [
        ['key' => 'delivery_min_portions',    'label' => 'Minimal porsi untuk Delivery', 'type' => 'number', 'required' => true, 'rule' => 'int',
         'min' => 1, 'maxv' => 1000, 'help' => 'Pesanan di bawah jumlah ini hanya bisa Pickup.'],
        ['key' => 'delivery_fee_base',        'label' => 'Biaya dasar pengiriman (Rp)', 'type' => 'number', 'required' => true, 'rule' => 'money',
         'min' => 0, 'maxv' => 1000000, 'help' => 'Biaya kirim = biaya dasar + (biaya per porsi x jumlah porsi).'],
        ['key' => 'delivery_fee_per_portion', 'label' => 'Biaya tambahan per porsi (Rp)', 'type' => 'number', 'required' => true, 'rule' => 'money',
         'min' => 0, 'maxv' => 100000, 'help' => ''],
        ['key' => 'return_window_hours',      'label' => 'Batas waktu komplain (jam)', 'type' => 'number', 'required' => true, 'rule' => 'int',
         'min' => 1, 'maxv' => 720, 'help' => 'Pelanggan bisa mengajukan komplain selama jam ini setelah pesanan selesai.'],
    ],
    'Tentang Kami' => [
        ['key' => 'vision_draft',  'label' => 'Visi',  'type' => 'textarea', 'max' => 600,  'required' => false, 'rule' => 'none',
         'help' => 'Jika teks diawali tanda [ ], website menampilkan label "Draft". Hapus tanda itu bila sudah resmi.'],
        ['key' => 'mission_draft', 'label' => 'Misi', 'type' => 'textarea', 'max' => 1000, 'required' => false, 'rule' => 'none',
         'help' => 'Satu poin per baris.'],
    ],
];

$semuaField = [];
foreach ($kelompok as $daftar) {
    foreach ($daftar as $f) {
        $semuaField[$f['key']] = $f;
    }
}
$kolomGambar = ['qris_image' => 'Gambar QRIS', 'favicon' => 'Ikon website (favicon)'];

/** Memeriksa satu nilai. Hasil: [nilaiBersih, pesanError|null] */
function validate_setting_value(array $f, string $nilai): array
{
    $label = $f['label'];

    // Nilai placeholder "[ISI ...]" dibiarkan: website menampilkannya sebagai "(belum diisi)"
    $placeholder = $nilai !== '' && $nilai[0] === '[' && in_array($f['rule'], ['phone', 'email', 'account', 'none'], true)
                   && !$f['required'];
    if ($placeholder) {
        return [mb_substr($nilai, 0, $f['max'] ?? 255), null];
    }

    if ($f['required'] && $nilai === '') {
        return ['', $label . ' wajib diisi.'];
    }
    if (isset($f['max']) && mb_strlen($nilai) > $f['max']) {
        return ['', $label . ' maksimal ' . $f['max'] . ' karakter.'];
    }
    if ($nilai === '') {
        return ['', null];
    }

    switch ($f['rule']) {
        case 'phone':
            if (!preg_match('/^[0-9+\-\s()]{8,20}$/', $nilai) || strlen(preg_replace('/\D/', '', $nilai)) < 8) {
                return ['', $label . ' tidak valid (gunakan angka, minimal 8 digit).'];
            }
            break;
        case 'email':
            if (!filter_var($nilai, FILTER_VALIDATE_EMAIL)) {
                return ['', $label . ' tidak valid.'];
            }
            break;
        case 'account':
            if (!preg_match('/^[0-9\s.\-]{5,30}$/', $nilai)) {
                return ['', $label . ' hanya boleh berisi angka (5-30 karakter).'];
            }
            break;
        case 'maps':
            // Boleh menempel seluruh <iframe>; ambil nilai src-nya
            if (stripos($nilai, '<iframe') !== false) {
                if (!preg_match('/src\s*=\s*["\']([^"\']+)["\']/i', $nilai, $m)) {
                    return ['', 'Alamat peta tidak ditemukan pada kode iframe.'];
                }
                $nilai = html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
            }
            if (!preg_match('#^https://(www\.)?google\.com/maps/embed\?#i', $nilai)) {
                return ['', 'Peta harus berupa alamat embed Google Maps (https://www.google.com/maps/embed?...).'];
            }
            return [$nilai, null];
        case 'int':
        case 'money':
            if (!preg_match('/^\d+$/', $nilai)) {
                return ['', $label . ' harus berupa angka bulat.'];
            }
            if ((int) $nilai < $f['min'] || (int) $nilai > $f['maxv']) {
                return ['', $label . ' harus antara ' . $f['min'] . ' dan ' . $f['maxv'] . '.'];
            }
            return [(string) (int) $nilai, null];
    }
    return [$nilai, null];
}

// ---------- Nilai saat ini dari database ----------
$tersimpan = [];
foreach ($pdo->query('SELECT setting_key, setting_value FROM settings')->fetchAll() as $baris) {
    $tersimpan[$baris['setting_key']] = (string) $baris['setting_value'];
}
$form   = $tersimpan;
$errors = [];

// ---------- Proses simpan ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Sesi form tidak valid. Muat ulang halaman lalu coba lagi.';
    } else {
        $baru = [];
        foreach ($semuaField as $kunci => $f) {
            $mentah = clean_input($_POST[$kunci] ?? '');
            $form[$kunci] = $mentah;
            [$bersih, $err] = validate_setting_value($f, $mentah);
            if ($err !== null) {
                $errors[] = $err;
            } else {
                $baru[$kunci] = $bersih;
                $form[$kunci] = $bersih;
            }
        }

        // Unggah gambar (QRIS, favicon)
        $unggahBaru = [];
        $hapusLama  = [];
        foreach ($kolomGambar as $kunci => $label) {
            $berkas = $_FILES[$kunci] ?? null;
            if ($berkas && ($berkas['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $hasil = upload_image($berkas, 'settings');
                if ($hasil['success']) {
                    $unggahBaru[$kunci] = $hasil['filename'];
                } else {
                    $errors[] = $label . ': ' . $hasil['error'];
                }
            } elseif (isset($_POST['remove_' . $kunci])) {
                $hapusLama[$kunci] = true;
            }
        }

        if ($errors) {
            foreach ($unggahBaru as $nama) {      // batalkan unggahan bila ada yang gagal
                delete_upload('settings', $nama);
            }
        } else {
            try {
                $simpan = $pdo->prepare(
                    'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
                     ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
                );
                $pdo->beginTransaction();
                foreach ($baru as $kunci => $nilai) {
                    $simpan->execute([$kunci, $nilai]);
                }
                $akanDihapus = [];
                foreach ($kolomGambar as $kunci => $label) {
                    if (isset($unggahBaru[$kunci])) {
                        $simpan->execute([$kunci, $unggahBaru[$kunci]]);
                        $akanDihapus[] = $tersimpan[$kunci] ?? '';
                    } elseif (isset($hapusLama[$kunci])) {
                        $simpan->execute([$kunci, '']);
                        $akanDihapus[] = $tersimpan[$kunci] ?? '';
                    }
                }
                $pdo->commit();

                foreach ($akanDihapus as $nama) {
                    delete_upload('settings', $nama);
                }
                set_flash('success', 'Pengaturan berhasil disimpan.');
                redirect('admin/settings/index.php');
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                foreach ($unggahBaru as $nama) {
                    delete_upload('settings', $nama);
                }
                error_log('Gagal menyimpan pengaturan: ' . $ex->getMessage());
                $errors[] = 'Terjadi kesalahan pada server. Silakan coba lagi.';
            }
        }
    }
}

// Jumlah isian identitas yang masih placeholder (untuk pengingat)
$belumDiisi = 0;
foreach (['contact_phone', 'contact_email', 'contact_address', 'opening_hours',
          'bank_name', 'bank_account_number', 'bank_account_holder'] as $k) {
    if (is_placeholder($tersimpan[$k] ?? '')) {
        $belumDiisi++;
    }
}

$pageTitle = 'Pengaturan';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h1 class="h4 mb-0">Pengaturan Website</h1>
</div>

<?php if ($belumDiisi > 0): ?>
    <div class="alert alert-warning">
        <i class="fa-solid fa-triangle-exclamation me-1"></i>
        Masih ada <strong><?= (int) $belumDiisi ?></strong> data identitas warung yang belum diisi
        (kontak, jam buka, rekening). Selama belum diisi, website menampilkan
        <em>(belum diisi admin)</em> pada bagian tersebut.
    </div>
<?php endif; ?>

<?php if ($errors): ?>
    <div class="alert alert-danger" role="alert">
        <ul class="mb-0 ps-3">
            <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" action="<?= e(url('admin/settings/index.php')) ?>" enctype="multipart/form-data" novalidate>
    <?= csrf_field() ?>

    <?php foreach ($kelompok as $judul => $daftar): ?>
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white fw-semibold"><?= e($judul) ?></div>
            <div class="card-body">
                <div class="row g-3">
                    <?php foreach ($daftar as $f): ?>
                        <?php
                        $k     = $f['key'];
                        $nilai = (string) ($form[$k] ?? '');
                        $lebar = $f['type'] === 'textarea' ? 'col-12' : 'col-md-6';
                        ?>
                        <div class="<?= $lebar ?>">
                            <label for="<?= e($k) ?>" class="form-label">
                                <?= e($f['label']) ?><?= !empty($f['required']) ? ' <span class="text-danger">*</span>' : '' ?>
                            </label>
                            <?php if ($f['type'] === 'textarea'): ?>
                                <textarea class="form-control" id="<?= e($k) ?>" name="<?= e($k) ?>" rows="3"
                                          maxlength="<?= (int) $f['max'] ?>"><?= e($nilai) ?></textarea>
                            <?php elseif ($f['type'] === 'number'): ?>
                                <input type="number" class="form-control" id="<?= e($k) ?>" name="<?= e($k) ?>"
                                       value="<?= e($nilai) ?>" min="<?= (int) $f['min'] ?>" max="<?= (int) $f['maxv'] ?>" step="1">
                            <?php else: ?>
                                <input type="text" class="form-control" id="<?= e($k) ?>" name="<?= e($k) ?>"
                                       value="<?= e($nilai) ?>" maxlength="<?= (int) $f['max'] ?>">
                            <?php endif; ?>
                            <?php if ($f['help'] !== ''): ?>
                                <div class="form-text"><?= $f['help'] /* teks tetap dari kode, bukan input pengguna */ ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>

                    <?php if ($judul === 'Pembayaran'): ?>
                        <div class="col-12">
                            <?php $kunci = 'qris_image'; $gambar = $tersimpan[$kunci] ?? ''; ?>
                            <span class="form-label d-block">Gambar QRIS</span>
                            <?php if ($gambar !== ''): ?>
                                <img src="<?= e(UPLOAD_URL . 'settings/' . rawurlencode($gambar)) ?>" alt="QRIS saat ini"
                                     class="rounded border mb-2" style="max-width: 180px;">
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="remove_qris_image" name="remove_qris_image">
                                    <label class="form-check-label" for="remove_qris_image">Hapus gambar QRIS ini</label>
                                </div>
                            <?php endif; ?>
                            <input type="file" class="form-control" name="qris_image"
                                   accept="image/jpeg,image/png,image/webp" aria-label="Gambar QRIS">
                            <div class="form-text">JPG, PNG, atau WEBP, maksimal 2 MB. Tampil di halaman pembayaran QRIS.</div>
                        </div>
                    <?php endif; ?>

                    <?php if ($judul === 'Identitas Warung'): ?>
                        <div class="col-12">
                            <?php $kunci = 'favicon'; $gambar = $tersimpan[$kunci] ?? ''; ?>
                            <span class="form-label d-block">Ikon website (favicon)</span>
                            <?php if ($gambar !== ''): ?>
                                <img src="<?= e(UPLOAD_URL . 'settings/' . rawurlencode($gambar)) ?>" alt="Favicon saat ini"
                                     class="rounded border mb-2" width="48" height="48" style="object-fit: contain;">
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" id="remove_favicon" name="remove_favicon">
                                    <label class="form-check-label" for="remove_favicon">Hapus ikon ini</label>
                                </div>
                            <?php endif; ?>
                            <input type="file" class="form-control" name="favicon"
                                   accept="image/jpeg,image/png,image/webp" aria-label="Favicon">
                            <div class="form-text">Gambar persegi (PNG disarankan), maksimal 2 MB.</div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>

    <div class="d-flex gap-2 mb-4">
        <button type="submit" class="btn btn-brand">
            <i class="fa-solid fa-floppy-disk me-1"></i> Simpan pengaturan
        </button>
        <a href="<?= e(url('admin/index.php')) ?>" class="btn btn-outline-secondary">Batal</a>
    </div>
</form>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
