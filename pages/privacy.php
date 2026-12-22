<?php
// =====================================================
// pages/privacy.php
// Kebijakan Privasi. Isinya menjelaskan data yang benar-benar dipakai sistem ini.
// =====================================================
require_once __DIR__ . '/../includes/auth.php';

$namaSitus = get_setting('site_name', APP_NAME);

$pageTitle = 'Kebijakan Privasi';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section-alt py-4">
    <div class="container">
        <h1 class="h3 mb-1">Kebijakan Privasi</h1>
        <p class="text-muted mb-0">Cara <?= e($namaSitus) ?> mengelola data pelanggan.</p>
    </div>
</section>

<div class="container py-4" style="max-width: 860px;">
    <div class="alert alert-warning small">
        <i class="fa-solid fa-circle-info me-1"></i>
        Ini adalah <strong>rancangan</strong> untuk proyek mahasiswa. Pemilik warung perlu meninjau dan
        menyetujuinya sebelum dipakai secara resmi.
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <h2 class="h5">1. Data yang kami kumpulkan</h2>
            <ul>
                <li>Data akun: nama, email, dan password (disimpan dalam bentuk terenkripsi/hash, bukan teks asli).</li>
                <li>Data pemesanan: nomor telepon, alamat pengiriman, isi pesanan, dan catatan pesanan.</li>
                <li>Bukti pembayaran dan foto komplain yang Anda unggah.</li>
                <li>Pesan yang Anda kirim lewat form kontak, serta testimoni yang Anda tulis.</li>
            </ul>

            <h2 class="h5">2. Tujuan penggunaan data</h2>
            <ul>
                <li>Memproses pesanan, pembayaran, dan pengiriman.</li>
                <li>Menghubungi pelanggan terkait pesanan atau pesan yang dikirim.</li>
                <li>Menyusun laporan penjualan dan riwayat pembelian pelanggan untuk keperluan pengelolaan warung.</li>
            </ul>

            <h2 class="h5">3. Keamanan</h2>
            <p>Website menggunakan sesi login, pembatasan hak akses (admin dan customer), dan penyimpanan password
               dengan hash. Meskipun begitu, tidak ada sistem yang sepenuhnya bebas risiko.</p>

            <h2 class="h5">4. Pembagian data</h2>
            <p>Data pelanggan hanya dapat dilihat oleh admin warung. Untuk pengiriman lewat pihak ketiga,
               nama, nomor telepon, dan alamat penerima dibagikan sebatas keperluan pengantaran.</p>

            <h2 class="h5">5. Hak pelanggan</h2>
            <p>Anda dapat mengubah nama, nomor telepon, alamat, dan password di halaman
               <a href="<?= e(url('pages/account.php')) ?>">Akun Saya</a>. Untuk meminta penghapusan akun,
               silakan <a href="<?= e(url('pages/contact.php')) ?>">hubungi kami</a>.</p>

            <h2 class="h5">6. Cookie</h2>
            <p>Website memakai cookie sesi agar Anda tetap masuk dan keranjang belanja tersimpan selama Anda berkunjung.</p>

            <h2 class="h5">7. Perubahan kebijakan</h2>
            <p class="mb-0">Kebijakan ini dapat diperbarui sewaktu-waktu dan berlaku sejak ditampilkan di halaman ini.</p>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>