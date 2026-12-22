<?php
// =====================================================
// admin/stocks/adjust.php
// Ubah stok satu bahan: stok masuk (pembelian), bahan terbuang, atau penyesuaian
// hasil hitung fisik. Setiap perubahan tercatat di riwayat pergerakan stok.
// Dibuka lewat: adjust.php?id=2
// =====================================================
require_once __DIR__ . '/_helpers.php';

$pdo = db();
$id  = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT id, name, unit, quantity, min_quantity FROM stocks WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$bahan = $stmt->fetch();

if (!$bahan) {
    set_flash('danger', 'Bahan tidak ditemukan.');
    redirect('admin/stocks/index.php');
}

$form   = ['type' => 'masuk', 'quantity' => '', 'note' => '', 'cost' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'Sesi form tidak valid. Muat ulang halaman lalu coba lagi.';
    } else {
        $form['type']     = clean_input($_POST['type'] ?? '');
        $form['quantity'] = clean_input($_POST['quantity'] ?? '');
        $form['note']     = clean_input($_POST['note'] ?? '');
        $form['cost']     = clean_input($_POST['cost'] ?? '');

        if (!in_array($form['type'], ['masuk', 'terbuang', 'penyesuaian'], true)) {
            $errors[] = 'Pilih jenis perubahan stok.';
        }

        // Penyesuaian boleh 0 (stok dihitung habis); jenis lain minimal lebih dari 0
        $jumlah = read_decimal($form['quantity'], 0, 999999);
        if ($jumlah === false) {
            $errors[] = 'Jumlah harus angka 0 sampai 999999 (maksimal 2 desimal).';
        }

        $biaya = null;
        if ($form['type'] === 'masuk' && $form['cost'] !== '') {
            $biaya = filter_var($form['cost'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000000000]]);
            if ($biaya === false) {
                $errors[] = 'Biaya pembelian harus angka bulat Rupiah (kosongkan bila tidak dicatat).';
                $biaya = null;
            }
        }

        if (!$errors) {
            $hasil = adjust_stock($id, $form['type'], (float) $jumlah, $form['note'], (int) $_SESSION['user_id'], $biaya);
            if ($hasil['success']) {
                set_flash('success', $hasil['message']);
                redirect('admin/stocks/index.php');
            }
            $errors[] = $hasil['message'];
        }
    }
}

$pageTitle = 'Ubah Stok ' . $bahan['name'];
require_once __DIR__ . '/../includes/header.php';
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= e(url('admin/stocks/index.php')) ?>">Stok Bahan</a></li>
        <li class="breadcrumb-item active" aria-current="page"><?= e($bahan['name']) ?></li>
    </ol>
</nav>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h1 class="h5 mb-1"><?= e($bahan['name']) ?></h1>
                <p class="mb-3">Stok saat ini:
                    <strong><?= e(format_jumlah((float) $bahan['quantity'])) ?> <?= e($bahan['unit']) ?></strong>
                    <?= stock_badge((float) $bahan['quantity'], (float) $bahan['min_quantity']) ?></p>

                <?php if ($errors): ?>
                    <div class="alert alert-danger"><ul class="mb-0 ps-3">
                        <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
                    </ul></div>
                <?php endif; ?>

                <form method="post" action="<?= e(url('admin/stocks/adjust.php?id=' . $id)) ?>">
                    <?= csrf_field() ?>

                    <span class="form-label d-block">Jenis perubahan</span>
                    <?php
                    $jenis = [
                        'masuk'       => 'Stok masuk (pembelian/penambahan)',
                        'terbuang'    => 'Bahan terbuang (layu, basi, tumpah)',
                        'penyesuaian' => 'Penyesuaian (hasil hitung fisik)',
                    ];
                    foreach ($jenis as $nilai => $label): ?>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="type" id="t_<?= e($nilai) ?>"
                                   value="<?= e($nilai) ?>" <?= $form['type'] === $nilai ? 'checked' : '' ?>>
                            <label class="form-check-label" for="t_<?= e($nilai) ?>"><?= e($label) ?></label>
                        </div>
                    <?php endforeach; ?>

                    <div class="mt-3">
                        <label for="quantity" class="form-label" id="labelJumlah">Jumlah (<?= e($bahan['unit']) ?>)</label>
                        <input type="number" class="form-control" id="quantity" name="quantity"
                               value="<?= e($form['quantity']) ?>" min="0" max="999999" step="0.01" required>
                    </div>

                    <div class="mt-3" id="kotakBiaya">
                        <label for="cost" class="form-label">Biaya pembelian (Rp) <span class="text-muted">(opsional)</span></label>
                        <input type="number" class="form-control" id="cost" name="cost"
                               value="<?= e($form['cost']) ?>" min="1" max="1000000000" step="1">
                        <div class="form-text">Bila diisi, otomatis dicatat sebagai pengeluaran kategori Bahan Baku.</div>
                    </div>

                    <div class="mt-3">
                        <label for="note" class="form-label" id="labelCatatan">Catatan</label>
                        <input type="text" class="form-control" id="note" name="note"
                               value="<?= e($form['note']) ?>" maxlength="255">
                    </div>

                    <div class="d-flex gap-2 mt-4">
                        <button type="submit" class="btn btn-brand"><i class="fa-solid fa-floppy-disk me-1"></i> Simpan</button>
                        <a href="<?= e(url('admin/stocks/index.php')) ?>" class="btn btn-outline-secondary">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-body small">
                <h2 class="h6">Kapan memakai yang mana?</h2>
                <ul class="mb-0 ps-3">
                    <li><strong>Stok masuk:</strong> saat belanja bahan dari supplier. Isi biaya agar pengeluaran tercatat.</li>
                    <li><strong>Bahan terbuang:</strong> bahan yang tidak terpakai atau rusak (mis. kemangi). Alasan wajib diisi,
                        sehingga pemborosan bisa dipantau di riwayat.</li>
                    <li><strong>Penyesuaian:</strong> setelah warung tutup dan stok dihitung langsung. Isi jumlah hasil hitung,
                        sistem menghitung selisihnya sendiri.</li>
                </ul>
                <p class="mt-2 mb-0 text-muted">Pengurangan stok akibat pesanan pelanggan terjadi otomatis dan tidak perlu dicatat di sini.</p>
            </div>
        </div>
    </div>
</div>

<script>
// Menyesuaikan tampilan form dengan jenis perubahan yang dipilih
(() => {
    const satuan   = <?= json_encode($bahan['unit']) ?>;
    const radios   = document.querySelectorAll('input[name="type"]');
    const kotakBiaya  = document.getElementById('kotakBiaya');
    const labelJumlah = document.getElementById('labelJumlah');
    const labelCatatan = document.getElementById('labelCatatan');
    const inputCatatan = document.getElementById('note');
    const inputJumlah  = document.getElementById('quantity');

    function perbarui() {
        const jenis = document.querySelector('input[name="type"]:checked').value;
        kotakBiaya.classList.toggle('d-none', jenis !== 'masuk');
        labelJumlah.textContent = jenis === 'penyesuaian'
            ? 'Jumlah hasil hitung fisik (' + satuan + ')'
            : 'Jumlah (' + satuan + ')';
        labelCatatan.textContent = jenis === 'terbuang' ? 'Alasan (wajib)' : 'Catatan (opsional)';
        inputCatatan.required = (jenis === 'terbuang');
        inputJumlah.min = (jenis === 'penyesuaian') ? '0' : '0.01';
    }
    radios.forEach(r => r.addEventListener('change', perbarui));
    perbarui();
})();
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>