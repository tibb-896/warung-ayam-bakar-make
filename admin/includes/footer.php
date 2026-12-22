<?php
// =====================================================
// admin/includes/footer.php
// Bagian bawah halaman admin: penutup layout, modal konfirmasi, script.
// =====================================================
?>
        </main>

        <footer class="px-4 pb-3 small text-muted">
            &copy; <?= date('Y') ?> <?= e($siteName) ?> &middot; Panel admin
        </footer>
    </div><!-- /.admin-main -->
</div><!-- /.admin-wrapper -->

<!-- Modal konfirmasi umum (untuk elemen dengan atribut data-confirm, mis. tombol Hapus) -->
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