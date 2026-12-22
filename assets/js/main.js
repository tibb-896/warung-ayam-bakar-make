// =====================================================
// assets/js/main.js
// Script umum untuk seluruh website (dimuat oleh footer.php)
// =====================================================
document.addEventListener('DOMContentLoaded', () => {
    'use strict';

    // 1. Validasi form sisi klien (Bootstrap).
    //    Pakai class "needs-validation" dan atribut "novalidate" pada <form>.
    //    Validasi server di PHP tetap dilakukan.
    document.querySelectorAll('.needs-validation').forEach(form => {
        form.addEventListener('submit', event => {
            const pw = form.querySelector('#password');
            const cf = form.querySelector('#password_confirm');
            if (pw && cf) {
                cf.setCustomValidity(pw.value !== cf.value ? 'Konfirmasi tidak sama' : '');
            }
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });

    // 2. Pesan flash tertutup sendiri setelah 6 detik
    document.querySelectorAll('.alert-dismissible').forEach(alertEl => {
        setTimeout(() => {
            bootstrap.Alert.getOrCreateInstance(alertEl).close();
        }, 6000);
    });

    // 3. Modal konfirmasi.
    //    Contoh pemakaian:
    //    <a href="hapus.php?id=1" data-confirm="Hapus produk ini?">Hapus</a>
    //    <button type="submit" data-confirm="Batalkan pesanan?">Batalkan</button>
    const modalEl = document.getElementById('confirmModal');
    if (modalEl) {
        const modal     = new bootstrap.Modal(modalEl);
        const pesanEl   = modalEl.querySelector('[data-confirm-message]');
        const tombolOk  = modalEl.querySelector('[data-confirm-ok]');
        let elemenTunggu = null;

        document.querySelectorAll('[data-confirm]').forEach(el => {
            el.addEventListener('click', event => {
                event.preventDefault();
                pesanEl.textContent = el.dataset.confirm;
                elemenTunggu = el;
                modal.show();
            });
        });

        tombolOk.addEventListener('click', () => {
            if (!elemenTunggu) return;
            const el = elemenTunggu;
            elemenTunggu = null;
            modal.hide();

            if (el.tagName === 'A') {
                window.location.href = el.href;          // tautan: buka alamatnya
            } else if (el.form) {
                // requestSubmit(el) ikut mengirim name/value tombol yang diklik
                // (dibutuhkan bila satu form punya beberapa tombol aksi)
                if (el.form.requestSubmit) {
                    el.form.requestSubmit(el);
                } else {
                    el.form.submit();
                }
            }
        });
    }
});
