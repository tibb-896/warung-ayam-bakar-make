<?php
// =====================================================
// pages/terms.php
// Syarat dan Ketentuan. Angka aturan (minimal delivery, batas komplain)
// dibaca dari settings agar selalu sama dengan aturan di sistem.
// =====================================================
require_once __DIR__ . '/../includes/auth.php';

$minPorsi   = delivery_min_portions_for_pages ?? null;   // diganti di bawah
$minPorsi   = max(1, (int) get_setting('delivery_min_portions', '20'));
$jamKomplain = max(1, (int) get_setting('return_window_hours', '24'));
$namaSitus  = get_setting('site_name', APP_NAME);

$pageTitle = 'Syarat & Ketentuan';
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section-alt py-4">
    <div class="container">
        <h1 class="h3 mb-1">Syarat &amp; Ketentuan</h1>
        <p class="text-muted mb-0">Ketentuan penggunaan website dan pemesanan di <?= e($namaSitus) ?>.</p>
    </div>
</section>

<div class="container py-4" style="max-width: 860px;">
    <div class="alert alert-warning small">
        <i class="fa-solid fa-circle-info me-1"></i>
        Ini adalah <strong>rancangan</strong> untuk proyek mahasiswa, disusun dari alur sistem dan hasil observasi.
        Isinya perlu ditinjau dan disetujui pemilik warung sebelum dipakai secara resmi.
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <h2 class="h5">1. Pemesanan</h2>
            <p>Pesanan dibuat lewat website setelah pelanggan masuk ke akunnya. Ketersediaan menu bergantung pada stok bahan
               pada saat pesanan dibuat. Menu yang stoknya habis tidak dapat dipesan.</p>

            <h2 class="h5">2. Harga</h2>
            <p>Harga ditampilkan dalam Rupiah. Harga dapat berubah menyesuaikan kondisi harga bahan baku.
               Harga yang berlaku adalah harga yang tampil pada halaman checkout saat pesanan dibuat.</p>

            <h2 class="h5">3. Pembayaran</h2>
            <ul>
                <li><strong>Cash:</strong> dibayar saat pesanan diambil atau diantar.</li>
                <li><strong>Transfer dan QRIS:</strong> pelanggan mengunggah bukti pembayaran, lalu admin memeriksanya.
                    Status "Lunas" ditetapkan admin setelah pembayaran diverifikasi.</li>
            </ul>

            <h2 class="h5">4. Pengiriman</h2>
            <ul>
                <li>Pesanan dapat diambil langsung di warung setelah berstatus "Siap".</li>
                <li>Delivery tersedia untuk pesanan mulai <strong><?= $minPorsi ?> porsi</strong>.
                    Biaya dihitung dari jumlah porsi dan tampil saat checkout.</li>
                <li>Pengantaran dilakukan warung sendiri atau lewat pihak ketiga.</li>
                <li>Estimasi pengerjaan sekitar 20&ndash;30 menit per pesanan dan dapat lebih lama saat warung ramai.</li>
            </ul>

            <h2 class="h5">5. Pembatalan</h2>
            <p>Pelanggan dapat membatalkan sendiri pesanan yang masih berstatus "Pending" dan belum dibayar
               atau belum menunggu verifikasi pembayaran. Untuk kondisi lain, silakan menghubungi warung.</p>

            <h2 class="h5">6. Komplain dan Penukaran</h2>
            <p>Karena produk berupa makanan, pesanan tidak dapat dikembalikan seperti barang biasa.
               Pelanggan dapat mengajukan komplain untuk pesanan yang sudah selesai dalam
               <strong><?= $jamKomplain ?> jam</strong>. Penyelesaiannya berupa penukaran (diganti) atau
               pengembalian dana yang diproses manual oleh admin.</p>

            <h2 class="h5">7. Akun Pelanggan</h2>
            <p>Pelanggan bertanggung jawab menjaga kerahasiaan password dan data akunnya.</p>

            <h2 class="h5">8. Perubahan Ketentuan</h2>
            <p class="mb-0">Ketentuan ini dapat diperbarui sewaktu-waktu. Perubahan berlaku sejak ditampilkan di halaman ini.</p>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>