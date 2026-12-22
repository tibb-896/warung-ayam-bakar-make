<?php
// =====================================================
// includes/footer.php
// Bagian bawah semua halaman customer: footer, modal konfirmasi, script.
// =====================================================
$footerPhone   = get_setting('contact_phone');
$footerEmail   = get_setting('contact_email');
$footerAddress = get_setting('contact_address');

// Menampilkan data kontak, atau keterangan jika admin belum mengisinya
$tampilKontak = fn(string $nilai): string => is_placeholder($nilai)
    ? '<span class="fst-italic opacity-75">(belum diisi)</span>'
    : e($nilai);
?>
</main>

<footer class="site-footer mt-5 pt-5 pb-3">
    <div class="container">
        <div class="row g-4">
            <div class="col-md-5">
                <h5 class="text-white"><i class="fa-solid fa-drumstick-bite me-1"></i><?= e($siteName) ?></h5>
                <p class="small mb-2"><?= e(get_setting('site_tagline')) ?></p>
                <p class="small mb-0">Pembayaran: <span class="badge bg-light text-dark">Cash</span>
                    <span class="badge bg-light text-dark">Transfer</span>
                    <span class="badge bg-light text-dark">QRIS</span></p>
            </div>
            <div class="col-6 col-md-3">
                <h6 class="text-white">Tautan</h6>
                <ul class="list-unstyled small mb-0">
                    <li><a href="<?= e(url('pages/products.php')) ?>">Menu</a></li>
                    <li><a href="<?= e(url('pages/about.php')) ?>">Tentang Kami</a></li>
                    <li><a href="<?= e(url('pages/faq.php')) ?>">FAQ</a></li>
                    <li><a href="<?= e(url('pages/blog.php')) ?>">Blog</a></li>
                    <li><a href="<?= e(url('pages/terms.php')) ?>">Syarat &amp; Ketentuan</a></li>
                    <li><a href="<?= e(url('pages/privacy.php')) ?>">Kebijakan Privasi</a></li>
                </ul>
            </div>
            <div class="col-6 col-md-4">
                <h6 class="text-white">Kontak</h6>
                <ul class="list-unstyled small mb-0">
                    <li class="mb-1"><i class="fa-solid fa-location-dot me-2"></i><?= $tampilKontak($footerAddress) ?></li>
                    <li class="mb-1"><i class="fa-brands fa-whatsapp me-2"></i><?= $tampilKontak($footerPhone) ?></li>
                    <li><i class="fa-regular fa-envelope me-2"></i><?= $tampilKontak($footerEmail) ?></li>
                </ul>
            </div>
        </div>
        <hr class="border-secondary mt-4">
        <p class="text-center small mb-0">&copy; <?= date('Y') ?> <?= e($siteName) ?>. Proyek mahasiswa Rekayasa E-Bisnis.</p>
    </div>
</footer>

<!-- Modal konfirmasi umum (dipakai oleh elemen dengan atribut data-confirm) -->
<div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="confirmModalLabel">Konfirmasi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body" data-confirm-message>Apakah Anda yakin?</div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-danger" data-confirm-ok>Ya, lanjutkan</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(url('assets/js/main.js')) ?>"></script>
</body>
</html>