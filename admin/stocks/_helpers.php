<?php
// =====================================================
// admin/stocks/_helpers.php
// Logika bersama modul stok bahan:
//   - validasi form bahan
//   - menyimpan bahan (tambah/ubah)
//   - adjust_stock(): satu-satunya cara mengubah jumlah stok dari admin,
//     selalu dalam transaksi dan selalu meninggalkan catatan di stock_movements
// =====================================================
require_once __DIR__ . '/../includes/admin_functions.php';
require_once __DIR__ . '/../../includes/order_functions.php';   // memakai OrderException

const STOCK_UNITS = ['potong', 'porsi', 'ekor', 'kg', 'liter', 'ikat', 'botol', 'pcs'];

/** Lencana status stok: Habis / Rendah / Aman */
function stock_badge(float $jumlah, float $minimum): string
{
    if ($jumlah <= 0) {
        return '<span class="badge bg-secondary">Habis</span>';
    }
    if ($jumlah <= $minimum) {
        return '<span class="badge bg-warning text-dark">Rendah</span>';
    }
    return '<span class="badge bg-success">Aman</span>';
}

/**
 * Membaca angka desimal (koma atau titik) dengan batas dan maksimal 2 angka di belakang koma.
 * Hasil: float, atau false bila tidak valid.
 */
function read_decimal(string $mentah, float $min, float $max)
{
    $mentah = str_replace(',', '.', trim($mentah));
    if ($mentah === '') {
        return false;
    }
    $nilai = filter_var($mentah, FILTER_VALIDATE_FLOAT);
    if ($nilai === false || $nilai < $min || $nilai > $max) {
        return false;
    }
    if (abs($nilai * 100 - round($nilai * 100)) > 0.0001) {
        return false;
    }
    return round($nilai, 2);
}

/** Membaca dan memvalidasi form bahan. Hasil: [$form, $errors] */
function read_stock_form(bool $denganStokAwal): array
{
    $errors = [];
    $form   = [
        'name'             => clean_input($_POST['name'] ?? ''),
        'unit'             => clean_input($_POST['unit'] ?? ''),
        'min_quantity'     => clean_input($_POST['min_quantity'] ?? ''),
        'notes'            => clean_input($_POST['notes'] ?? ''),
        'initial_quantity' => clean_input($_POST['initial_quantity'] ?? '0'),
    ];

    if (mb_strlen($form['name']) < 2 || mb_strlen($form['name']) > 100) {
        $errors[] = 'Nama bahan harus 2 sampai 100 karakter.';
    }
    if (!preg_match('/^[A-Za-z0-9 .\/]{1,20}$/', $form['unit'])) {
        $errors[] = 'Satuan wajib diisi (maksimal 20 karakter, tanpa simbol khusus).';
    }
    if (mb_strlen($form['notes']) > 255) {
        $errors[] = 'Catatan maksimal 255 karakter.';
    }

    $minimum = read_decimal($form['min_quantity'], 0, 999999);
    if ($minimum === false) {
        $errors[] = 'Stok minimum harus angka 0 sampai 999999 (maksimal 2 desimal).';
    } else {
        $form['min_quantity'] = $minimum;
    }

    if ($denganStokAwal) {
        $awal = read_decimal($form['initial_quantity'] === '' ? '0' : $form['initial_quantity'], 0, 999999);
        if ($awal === false) {
            $errors[] = 'Stok awal harus angka 0 sampai 999999 (maksimal 2 desimal).';
        } else {
            $form['initial_quantity'] = $awal;
        }
    }

    return [$form, $errors];
}

/**
 * Menyimpan bahan (tambah jika $id null, ubah jika ada).
 * Jumlah stok TIDAK diubah di sini kecuali stok awal saat tambah, yang dicatat sebagai pergerakan "masuk".
 * Hasil: ['success' => bool, 'message' => string, 'id' => int|null]
 */
function save_stock(?int $id, array $form, bool $denganStokAwal, int $adminId): array
{
    $pdo = db();

    try {
        // Nama bahan tidak boleh kembar
        $sql    = 'SELECT COUNT(*) FROM stocks WHERE name = ?' . ($id !== null ? ' AND id <> ?' : '');
        $stmt   = $pdo->prepare($sql);
        $stmt->execute($id !== null ? [$form['name'], $id] : [$form['name']]);
        if ((int) $stmt->fetchColumn() > 0) {
            return ['success' => false, 'message' => 'Bahan dengan nama "' . $form['name'] . '" sudah ada.', 'id' => null];
        }

        $pdo->beginTransaction();
        $catatan = $form['notes'] !== '' ? $form['notes'] : null;

        if ($id === null) {
            $awal = $denganStokAwal ? (float) $form['initial_quantity'] : 0.0;

            $pdo->prepare('INSERT INTO stocks (name, unit, quantity, min_quantity, notes) VALUES (?, ?, ?, ?, ?)')
                ->execute([$form['name'], $form['unit'], $awal, $form['min_quantity'], $catatan]);
            $id = (int) $pdo->lastInsertId();

            if ($awal > 0) {
                $pdo->prepare(
                    "INSERT INTO stock_movements (stock_id, order_id, movement_type, quantity_change, stock_after, note, created_by)
                     VALUES (?, NULL, 'masuk', ?, ?, 'Stok awal', ?)"
                )->execute([$id, $awal, $awal, $adminId]);
            }
            $pesan = 'Bahan "' . $form['name'] . '" ditambahkan.';
        } else {
            $pdo->prepare('UPDATE stocks SET name = ?, unit = ?, min_quantity = ?, notes = ? WHERE id = ?')
                ->execute([$form['name'], $form['unit'], $form['min_quantity'], $catatan, $id]);
            $pesan = 'Bahan "' . $form['name'] . '" diperbarui.';
        }

        $pdo->commit();
        return ['success' => true, 'message' => $pesan, 'id' => $id];

    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Gagal menyimpan bahan: ' . $ex->getMessage());
        return ['success' => false, 'message' => 'Terjadi kesalahan pada server. Silakan coba lagi.', 'id' => null];
    }
}

/**
 * Mengubah stok satu bahan (satu transaksi, baris stok dikunci FOR UPDATE).
 *   $jenis 'masuk'       : tambah stok sebesar $jumlah (boleh sekaligus mencatat biaya pembelian)
 *   $jenis 'terbuang'    : kurangi stok sebesar $jumlah, alasan wajib
 *   $jenis 'penyesuaian' : $jumlah adalah HASIL HITUNG FISIK; stok disamakan dengan angka itu
 * Hasil: ['success' => bool, 'message' => string]
 */
function adjust_stock(int $stockId, string $jenis, float $jumlah, string $catatan, int $adminId, ?int $biaya = null): array
{
    $pdo     = db();
    $catatan = trim($catatan);

    try {
        if (!in_array($jenis, ['masuk', 'terbuang', 'penyesuaian'], true)) {
            throw new OrderException('Jenis perubahan stok tidak valid.');
        }
        if (mb_strlen($catatan) > 255) {
            throw new OrderException('Catatan maksimal 255 karakter.');
        }

        $pdo->beginTransaction();

        $stmt = $pdo->prepare('SELECT id, name, unit, quantity FROM stocks WHERE id = ? FOR UPDATE');
        $stmt->execute([$stockId]);
        $bahan = $stmt->fetch();
        if (!$bahan) {
            throw new OrderException('Bahan tidak ditemukan.');
        }
        $sekarang = (float) $bahan['quantity'];

        if ($jenis === 'masuk') {
            if ($jumlah <= 0) {
                throw new OrderException('Jumlah stok masuk harus lebih dari 0.');
            }
            $selisih = $jumlah;
            $catatan = $catatan !== '' ? $catatan : 'Stok masuk';

        } elseif ($jenis === 'terbuang') {
            if ($jumlah <= 0) {
                throw new OrderException('Jumlah bahan terbuang harus lebih dari 0.');
            }
            if ($jumlah > $sekarang + 0.00001) {
                throw new OrderException('Jumlah terbuang melebihi stok yang tersedia ('
                    . format_jumlah($sekarang) . ' ' . $bahan['unit'] . ').');
            }
            if ($catatan === '') {
                throw new OrderException('Alasan bahan terbuang wajib diisi (mis. layu, basi, tumpah).');
            }
            $selisih = -$jumlah;

        } else {   // penyesuaian
            $selisih = $jumlah - $sekarang;
            if (abs($selisih) < 0.005) {
                throw new OrderException('Hasil hitung sama dengan stok di sistem, tidak ada yang perlu disesuaikan.');
            }
            $catatan = $catatan !== '' ? $catatan : 'Penyesuaian hasil hitung fisik';
        }

        $setelah = round($sekarang + $selisih, 2);

        $pdo->prepare('UPDATE stocks SET quantity = ? WHERE id = ?')->execute([$setelah, $stockId]);

        $pdo->prepare(
            'INSERT INTO stock_movements (stock_id, order_id, movement_type, quantity_change, stock_after, note, created_by)
             VALUES (?, NULL, ?, ?, ?, ?, ?)'
        )->execute([$stockId, $jenis, $selisih, $setelah, $catatan, $adminId]);

        // Pembelian bahan sekaligus dicatat sebagai pengeluaran (integrasi ke laporan keuangan)
        $infoBiaya = '';
        if ($jenis === 'masuk' && $biaya !== null && $biaya > 0) {
            $pdo->prepare(
                "INSERT INTO expenses (expense_date, category, description, amount, created_by)
                 VALUES (CURDATE(), 'Bahan Baku', ?, ?, ?)"
            )->execute([
                mb_strimwidth('Pembelian ' . $bahan['name'] . ' ' . format_jumlah($jumlah) . ' ' . $bahan['unit'], 0, 255, '...'),
                $biaya,
                $adminId,
            ]);
            $infoBiaya = ' Pengeluaran ' . format_rupiah($biaya) . ' ikut dicatat.';
        }

        $pdo->commit();
        return ['success' => true,
                'message' => 'Stok ' . $bahan['name'] . ' sekarang ' . format_jumlah($setelah) . ' ' . $bahan['unit'] . '.' . $infoBiaya];

    } catch (OrderException $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['success' => false, 'message' => $ex->getMessage()];

    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Gagal mengubah stok: ' . $ex->getMessage());
        return ['success' => false, 'message' => 'Terjadi kesalahan pada server. Silakan coba lagi.'];
    }
}