<?php
// =====================================================
// includes/functions.php
// Fungsi-fungsi umum yang dipakai di seluruh website.
// File ini juga memanggil config dan koneksi database,
// jadi cukup require file ini di setiap halaman.
// =====================================================
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

/**
 * Sanitasi output: mencegah XSS. Pakai setiap menampilkan data ke HTML.
 * Contoh: <?= e($produk['name']) ?>
 */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Membuat alamat lengkap dari path, mis. url('pages/cart.php') */
function url(string $path = ''): string
{
    return BASE_URL . ltrim($path, '/');
}

/** Pindah halaman lalu hentikan script */
function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

/** Format angka menjadi Rupiah, mis. 18000 -> Rp18.000 */
function format_rupiah($angka): string
{
    return 'Rp' . number_format((float) $angka, 0, ',', '.');
}

/** Format tanggal dari database, mis. 29/09/2026 14:30 */
function format_tanggal($tanggal, bool $denganJam = true): string
{
    if (empty($tanggal)) {
        return '-';
    }
    return date($denganJam ? 'd/m/Y H:i' : 'd/m/Y', strtotime($tanggal));
}

/** Membersihkan input teks: buang spasi di awal/akhir */
function clean_input($value): string
{
    return is_scalar($value) ? trim((string) $value) : '';
}

/** Mengisi ulang form dengan nilai POST sebelumnya (sudah di-escape) */
function old(string $key, string $default = ''): string
{
    $value = $_POST[$key] ?? $default;
    return is_string($value) ? e($value) : e($default);
}

// ---------------------- Pesan Flash ----------------------
// Pesan sekali tampil, dipakai setelah redirect.

/** $type: success | danger | warning | info */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function show_flash(): void
{
    if (empty($_SESSION['flash'])) {
        return;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    $tipeValid = ['success', 'danger', 'warning', 'info'];
    $type = in_array($flash['type'], $tipeValid, true) ? $flash['type'] : 'info';

    echo '<div class="alert alert-' . $type . ' alert-dismissible fade show" role="alert">'
       . e($flash['message'])
       . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>'
       . '</div>';
}

// ---------------------- CSRF ----------------------
// Token rahasia di setiap form agar tidak bisa dikirim dari situs lain.

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Letakkan di dalam <form>: <?= csrf_field() ?> */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Panggil saat memproses form POST */
function csrf_verify(): bool
{
    $token = $_POST['csrf_token'] ?? '';
    return is_string($token) && hash_equals(csrf_token(), $token);
}

// ---------------------- Upload Gambar ----------------------

/**
 * Upload gambar dengan validasi (dipakai di modul produk, kategori, dll).
 * $folder: nama subfolder di assets/uploads (mis. 'products')
 * Hasil: ['success' => bool, 'filename' => string|null, 'error' => string|null]
 */
function upload_image(array $file, string $folder, int $maxBytes = 2097152): array
{
    $gagal = fn(string $pesan) => ['success' => false, 'filename' => null, 'error' => $pesan];

    if (!isset($file['error']) || is_array($file['error'])) {
        return $gagal('Data upload tidak valid.');
    }
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return $gagal('Tidak ada file yang dipilih.');
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return $gagal('Upload gagal. Kode error: ' . $file['error']);
    }
    if ($file['size'] > $maxBytes) {
        return $gagal('Ukuran file maksimal ' . round($maxBytes / 1048576) . ' MB.');
    }
    if (!preg_match('/^[a-z]+$/', $folder)) {
        return $gagal('Folder tujuan tidak valid.');
    }

    // Cek tipe file yang sebenarnya (bukan dari nama file)
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    $tipeBoleh = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    if (!isset($tipeBoleh[$mime])) {
        return $gagal('Format file harus JPG, PNG, atau WEBP.');
    }
    // Pastikan benar-benar gambar
    if (@getimagesize($file['tmp_name']) === false) {
        return $gagal('File bukan gambar yang valid.');
    }

    $folderTujuan = UPLOAD_DIR . $folder . '/';
    if (!is_dir($folderTujuan) && !mkdir($folderTujuan, 0755, true)) {
        return $gagal('Folder upload tidak dapat dibuat.');
    }

    // Nama file diacak agar tidak bentrok dan tidak bisa ditebak
    $namaBaru = bin2hex(random_bytes(8)) . '.' . $tipeBoleh[$mime];

    if (!move_uploaded_file($file['tmp_name'], $folderTujuan . $namaBaru)) {
        return $gagal('File gagal disimpan.');
    }

    return ['success' => true, 'filename' => $namaBaru, 'error' => null];
}

// ---------------------- Badge Status ----------------------

/** Badge Bootstrap berwarna untuk status pesanan/pembayaran/pengiriman */
function status_badge(string $status): string
{
    $warna = [
        // status pesanan
        'Pending' => 'warning', 'Diproses' => 'info', 'Siap' => 'primary',
        'Dikirim' => 'dark', 'Selesai' => 'success', 'Dibatalkan' => 'danger',
        // status pembayaran
        'Belum Dibayar' => 'secondary', 'Menunggu Verifikasi' => 'warning',
        'Lunas' => 'success', 'Gagal' => 'danger', 'Dikembalikan' => 'dark',
    ];
    $kelas = $warna[$status] ?? 'secondary';
    return '<span class="badge bg-' . $kelas . '">' . e($status) . '</span>';
}

// ---------------------- Pengaturan Website ----------------------

/**
 * Mengambil nilai dari tabel settings (nama website, kontak, dll).
 * Data dibaca sekali per halaman lalu disimpan agar tidak query berulang.
 */
function get_setting(string $key, string $default = ''): string
{
    static $settings = null;

    if ($settings === null) {
        $settings = [];
        try {
            $rows = db()->query('SELECT setting_key, setting_value FROM settings')->fetchAll();
            foreach ($rows as $row) {
                $settings[$row['setting_key']] = (string) $row['setting_value'];
            }
        } catch (PDOException $ex) {
            error_log('Gagal membaca settings: ' . $ex->getMessage());
        }
    }

    $value = $settings[$key] ?? '';
    return $value !== '' ? $value : $default;
}

/**
 * Nilai setting yang masih kosong atau berupa placeholder seperti "[ISI ALAMAT]".
 * Dipakai agar data yang belum tersedia tidak tampil seolah-olah data asli.
 */
function is_placeholder(string $value): bool
{
    return $value === '' || str_starts_with($value, '[');
}