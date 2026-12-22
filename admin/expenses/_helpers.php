<?php
// =====================================================
// admin/expenses/_helpers.php
// Validasi dan penyimpanan data pengeluaran.
// =====================================================
require_once __DIR__ . '/../includes/admin_functions.php';

const EXPENSE_CATEGORIES = ['Bahan Baku', 'Operasional', 'Lainnya'];

/** Membaca dan memvalidasi form pengeluaran. Hasil: [$form, $errors] */
function read_expense_form(): array
{
    $errors = [];
    $form   = [
        'expense_date' => clean_input($_POST['expense_date'] ?? ''),
        'category'     => clean_input($_POST['category'] ?? ''),
        'description'  => clean_input($_POST['description'] ?? ''),
        'amount'       => clean_input($_POST['amount'] ?? ''),
    ];

    $tgl = $form['expense_date'];
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl)
        || !checkdate((int) substr($tgl, 5, 2), (int) substr($tgl, 8, 2), (int) substr($tgl, 0, 4))) {
        $errors[] = 'Tanggal tidak valid.';
    } elseif ($tgl > date('Y-m-d')) {
        $errors[] = 'Tanggal pengeluaran tidak boleh di masa depan.';
    }

    if (!in_array($form['category'], EXPENSE_CATEGORIES, true)) {
        $errors[] = 'Pilih kategori pengeluaran.';
    }
    if (mb_strlen($form['description']) < 3 || mb_strlen($form['description']) > 255) {
        $errors[] = 'Keterangan harus 3 sampai 255 karakter.';
    }

    $jumlah = filter_var($form['amount'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000000000]]);
    if ($jumlah === false) {
        $errors[] = 'Jumlah harus angka bulat Rupiah antara 1 dan 1.000.000.000.';
    } else {
        $form['amount'] = $jumlah;
    }

    return [$form, $errors];
}

/** Menyimpan pengeluaran (tambah jika $id null). Hasil: ['success' => bool, 'message' => string] */
function save_expense(?int $id, array $form, int $adminId): array
{
    try {
        if ($id === null) {
            db()->prepare(
                'INSERT INTO expenses (expense_date, category, description, amount, created_by) VALUES (?, ?, ?, ?, ?)'
            )->execute([$form['expense_date'], $form['category'], $form['description'], $form['amount'], $adminId]);
            return ['success' => true, 'message' => 'Pengeluaran ditambahkan.'];
        }

        db()->prepare(
            'UPDATE expenses SET expense_date = ?, category = ?, description = ?, amount = ? WHERE id = ?'
        )->execute([$form['expense_date'], $form['category'], $form['description'], $form['amount'], $id]);
        return ['success' => true, 'message' => 'Pengeluaran diperbarui.'];

    } catch (PDOException $ex) {
        error_log('Gagal menyimpan pengeluaran: ' . $ex->getMessage());
        return ['success' => false, 'message' => 'Terjadi kesalahan pada server. Silakan coba lagi.'];
    }
}