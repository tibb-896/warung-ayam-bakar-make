<?php
// =====================================================
// admin/returns/_helpers.php
// Logika bersama modul komplain/penukaran.
// =====================================================
require_once __DIR__ . '/../includes/admin_functions.php';

const RETURN_STATUSES = ['Diajukan', 'Diproses', 'Disetujui', 'Ditolak', 'Selesai'];

/** Perpindahan status yang diizinkan: status sekarang => status tujuan */
function return_transitions(): array
{
    return [
        'Diajukan'  => ['Diproses', 'Disetujui', 'Ditolak'],
        'Diproses'  => ['Disetujui', 'Ditolak'],
        'Disetujui' => ['Selesai'],
        'Ditolak'   => [],
        'Selesai'   => [],
    ];
}

/** Badge berwarna (sama dengan yang dilihat pelanggan) */
function return_badge(string $status): string
{
    $warna = ['Diajukan' => 'secondary', 'Diproses' => 'info', 'Disetujui' => 'primary',
              'Ditolak' => 'danger', 'Selesai' => 'success'];
    return '<span class="badge bg-' . ($warna[$status] ?? 'secondary') . '">' . e($status) . '</span>';
}

/**
 * Memperbarui status dan tanggapan admin (satu transaksi).
 * Status boleh tetap sama (hanya mengubah tanggapan) selama belum final.
 * Hasil: ['success' => bool, 'message' => string]
 */
function update_return(int $returnId, string $statusBaru, string $tanggapan): array
{
    $pdo       = db();
    $tanggapan = trim($tanggapan);

    if (!in_array($statusBaru, RETURN_STATUSES, true)) {
        return ['success' => false, 'message' => 'Status tidak valid.'];
    }
    if (mb_strlen($tanggapan) > 1000) {
        return ['success' => false, 'message' => 'Tanggapan maksimal 1000 karakter.'];
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare('SELECT id, status FROM returns WHERE id = ? FOR UPDATE');
        $stmt->execute([$returnId]);
        $ret = $stmt->fetch();
        if (!$ret) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Pengajuan tidak ditemukan.'];
        }

        $sekarang = $ret['status'];
        $boleh    = return_transitions()[$sekarang] ?? [];
        if ($sekarang !== $statusBaru && !in_array($statusBaru, $boleh, true)) {
            $pdo->rollBack();
            return ['success' => false,
                    'message' => 'Status tidak dapat diubah dari "' . $sekarang . '" menjadi "' . $statusBaru . '".'];
        }
        if ($boleh === [] && $sekarang === $statusBaru) {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Pengajuan berstatus "' . $sekarang . '" sudah final dan tidak dapat diubah.'];
        }
        if (in_array($statusBaru, ['Ditolak', 'Disetujui'], true) && $tanggapan === '') {
            $pdo->rollBack();
            return ['success' => false, 'message' => 'Tanggapan wajib diisi saat menyetujui atau menolak pengajuan.'];
        }

        $pdo->prepare(
            "UPDATE returns
                SET status = ?, admin_response = ?,
                    resolved_at = IF(? IN ('Ditolak', 'Selesai'), NOW(), resolved_at)
              WHERE id = ?"
        )->execute([$statusBaru, $tanggapan !== '' ? $tanggapan : null, $statusBaru, $returnId]);

        $pdo->commit();
        return ['success' => true, 'message' => 'Pengajuan diperbarui: ' . $statusBaru . '.'];

    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Gagal memperbarui pengajuan: ' . $ex->getMessage());
        return ['success' => false, 'message' => 'Terjadi kesalahan pada server. Silakan coba lagi.'];
    }
}
