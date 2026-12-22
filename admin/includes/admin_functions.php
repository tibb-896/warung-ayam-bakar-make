<?php
// =====================================================
// admin/includes/admin_functions.php
// Fungsi bantu khusus modul admin. Otomatis ikut memuat admin_auth.php
// (proteksi login admin), jadi modul cukup memanggil file ini:
//   require_once __DIR__ . '/../includes/admin_functions.php';
// =====================================================
require_once __DIR__ . '/admin_auth.php';

/** Mengubah teks menjadi slug URL: "Ayam Bakar Spesial" -> "ayam-bakar-spesial" */
function make_slug(string $teks): string
{
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $teks), '-'));
    $slug = trim(substr($slug, 0, 90), '-');
    return $slug !== '' ? $slug : 'item';
}

/**
 * Slug yang belum dipakai di tabel tersebut. Jika sudah ada, ditambah angka (-2, -3, ...).
 * $abaikanId dipakai saat edit agar data itu sendiri tidak dianggap bentrok.
 */
function unique_slug(string $tabel, string $teks, ?int $abaikanId = null): string
{
    if (!in_array($tabel, ['products', 'categories', 'blogs'], true)) {
        throw new InvalidArgumentException('Tabel tidak valid.');
    }

    $dasar = make_slug($teks);
    $slug  = $dasar;
    $no    = 2;

    $sql  = "SELECT COUNT(*) FROM $tabel WHERE slug = ?" . ($abaikanId !== null ? ' AND id <> ?' : '');
    $stmt = db()->prepare($sql);

    while (true) {
        $stmt->execute($abaikanId !== null ? [$slug, $abaikanId] : [$slug]);
        if ((int) $stmt->fetchColumn() === 0) {
            return $slug;
        }
        $slug = $dasar . '-' . $no++;
    }
}

/** Menghapus file upload dari folder assets/uploads/<folder>/ (aman dari path traversal) */
function delete_upload(string $folder, ?string $nama): void
{
    if ($nama === null || $nama === '' || !preg_match('/^[a-z]+$/', $folder)) {
        return;
    }
    $path = UPLOAD_DIR . $folder . '/' . basename($nama);
    if (is_file($path)) {
        @unlink($path);
    }
}


// ---------------------- Fungsi bantu tambahan (Tahap 2) ----------------------

/**
 * Pengaman untuk halaman yang hanya menerima POST: bila bukan POST atau token CSRF salah,
 * pengguna dikembalikan ke $kembali dengan pesan.
 */
function require_post_csrf(string $kembali): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect($kembali);
    }
    if (!csrf_verify()) {
        set_flash('danger', 'Sesi form tidak valid. Muat ulang halaman lalu coba lagi.');
        redirect($kembali);
    }
}

/** Apakah teks berformat tanggal Y-m-d yang valid? */
function valid_date_ymd(string $tgl): bool
{
    return (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl)
        && checkdate((int) substr($tgl, 5, 2), (int) substr($tgl, 8, 2), (int) substr($tgl, 0, 4));
}

/** Alamat halaman admin dengan query string; parameter kosong dibuang. */
function admin_url_with(string $path, array $params): string
{
    $p = array_filter($params, fn($v) => $v !== '' && $v !== null);
    return url($path) . ($p ? '?' . http_build_query($p) : '');
}

/**
 * Navigasi halaman (pagination Bootstrap).
 * $buatUrl adalah fungsi: nomor halaman -> alamat.
 */
function admin_pagination(int $page, int $totalPages, callable $buatUrl): string
{
    if ($totalPages <= 1) {
        return '';
    }
    $awal  = max(1, $page - 2);
    $akhir = min($totalPages, $page + 2);

    $html  = '<nav aria-label="Navigasi halaman"><ul class="pagination justify-content-center flex-wrap mb-0">';
    $html .= '<li class="page-item' . ($page <= 1 ? ' disabled' : '') . '">'
           . '<a class="page-link" href="' . e($buatUrl(max(1, $page - 1))) . '">&laquo;</a></li>';
    for ($i = $awal; $i <= $akhir; $i++) {
        $html .= '<li class="page-item' . ($i === $page ? ' active' : '') . '">'
               . '<a class="page-link" href="' . e($buatUrl($i)) . '">' . $i . '</a></li>';
    }
    $html .= '<li class="page-item' . ($page >= $totalPages ? ' disabled' : '') . '">'
           . '<a class="page-link" href="' . e($buatUrl(min($totalPages, $page + 1))) . '">&raquo;</a></li>';
    $html .= '</ul></nav>';
    return $html;
}

/** Tautan WhatsApp dari nomor Indonesia (08xx -> 628xx). Null bila nomor tidak layak. */
function whatsapp_url(?string $nomor): ?string
{
    $angka = preg_replace('/\D+/', '', (string) $nomor);
    if ($angka === '' || strlen($angka) < 8) {
        return null;
    }
    if (str_starts_with($angka, '0')) {
        $angka = '62' . substr($angka, 1);
    }
    return 'https://wa.me/' . $angka;
}

/** Potong teks panjang untuk ringkasan tabel. */
function ringkas_teks(?string $teks, int $maks = 80): string
{
    $teks = trim(preg_replace('/\s+/', ' ', (string) $teks));
    return mb_strlen($teks) > $maks ? mb_substr($teks, 0, $maks - 1) . '…' : $teks;
}
