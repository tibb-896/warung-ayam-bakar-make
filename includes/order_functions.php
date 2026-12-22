<?php
// =====================================================
// includes/order_functions.php
// Logika bisnis pesanan: hitung ongkir, promo, dan membuat pesanan
// dalam SATU TRANSAKSI database.
// =====================================================
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/cart_functions.php';

const PAYMENT_METHODS  = ['Cash', 'Transfer', 'QRIS'];
const DELIVERY_METHODS = ['Pickup', 'Delivery'];

/** Kesalahan bisnis yang pesannya boleh ditampilkan ke pelanggan */
class OrderException extends RuntimeException
{
}

/** Minimal porsi agar bisa delivery (setting, default 20 dari hasil observasi) */
function delivery_min_portions(): int
{
    return max(1, (int) get_setting('delivery_min_portions', '20'));
}

/** Biaya delivery = biaya dasar + (biaya per porsi x jumlah porsi). Nilai dari settings. */
function calculate_delivery_fee(int $portions): float
{
    $dasar     = (float) get_setting('delivery_fee_base', '0');
    $perPorsi  = (float) get_setting('delivery_fee_per_portion', '0');
    return max(0.0, $dasar + $perPorsi * $portions);
}

/**
 * Memeriksa kode promo terhadap subtotal.
 * Hasil: ['success' => bool, 'promo' => array|null, 'discount' => float, 'message' => string]
 * Kode kosong dianggap tidak memakai promo (success = true, discount = 0).
 */
function apply_promo(string $code, float $subtotal): array
{
    $code = strtoupper(trim($code));
    if ($code === '') {
        return ['success' => true, 'promo' => null, 'discount' => 0.0, 'message' => ''];
    }

    $stmt = db()->prepare(
        'SELECT id, code, title, discount_type, discount_value, min_order
           FROM promos
          WHERE code = ? AND is_active = 1 AND CURDATE() BETWEEN start_date AND end_date
          LIMIT 1'
    );
    $stmt->execute([$code]);
    $promo = $stmt->fetch();

    if (!$promo) {
        return ['success' => false, 'promo' => null, 'discount' => 0.0,
                'message' => 'Kode promo tidak valid atau sudah berakhir.'];
    }
    if ($subtotal < (float) $promo['min_order']) {
        return ['success' => false, 'promo' => null, 'discount' => 0.0,
                'message' => 'Promo ini berlaku untuk belanja minimal ' . format_rupiah($promo['min_order']) . '.'];
    }

    $potongan = $promo['discount_type'] === 'persen'
        ? round($subtotal * (float) $promo['discount_value'] / 100)
        : (float) $promo['discount_value'];
    $potongan = min($potongan, $subtotal);   // potongan tidak boleh melebihi subtotal

    return ['success' => true, 'promo' => $promo, 'discount' => $potongan,
            'message' => 'Promo "' . $promo['title'] . '" diterapkan.'];
}

/** Nomor pesanan, mis. ORD-20260930-0427 */
function generate_order_code(): string
{
    return 'ORD-' . date('Ymd') . '-' . str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
}

/**
 * MEMBUAT PESANAN (inti integrasi ERP).
 *
 * $cart  : [id_produk => jumlah]
 * $data  : recipient_name, phone, delivery_method, address, delivery_note,
 *          customer_note, payment_method, promo_code
 *
 * Langkah dalam satu transaksi:
 *  1. Ambil data produk terbaru dari database (harga TIDAK diambil dari session)
 *  2. Hitung subtotal, ongkir, diskon, total
 *  3. Kunci baris stok (FOR UPDATE) dan validasi stok cukup
 *  4. INSERT orders, order_details, payments, deliveries
 *  5. Kurangi stok + catat stock_movements
 *  6. Kirim notifikasi ke admin
 *  7. COMMIT (atau ROLLBACK bila ada yang gagal)
 *
 * Hasil: ['success' => true, 'order_id' => int, 'order_code' => string]
 *     atau ['success' => false, 'message' => string]
 */
function create_order(int $customerId, array $cart, array $data): array
{
    $pdo = db();

    try {
        // ---------- Validasi awal ----------
        if (!$cart) {
            throw new OrderException('Keranjang masih kosong.');
        }
        if (!in_array($data['delivery_method'], DELIVERY_METHODS, true)) {
            throw new OrderException('Metode pengiriman tidak valid.');
        }
        if (!in_array($data['payment_method'], PAYMENT_METHODS, true)) {
            throw new OrderException('Metode pembayaran tidak valid.');
        }

        $pdo->beginTransaction();

        $ids          = array_keys($cart);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        // ---------- 1. Data produk terbaru ----------
        $stmt = $pdo->prepare(
            "SELECT p.id, p.name, p.price
               FROM products p
               JOIN categories c ON c.id = p.category_id
              WHERE p.id IN ($placeholders) AND p.is_available = 1 AND c.is_active = 1"
        );
        $stmt->execute($ids);

        $produk = [];
        foreach ($stmt->fetchAll() as $baris) {
            $produk[(int) $baris['id']] = $baris;
        }
        if (count($produk) !== count($ids)) {
            throw new OrderException('Ada menu di keranjang yang sudah tidak tersedia. Periksa keranjang Anda.');
        }

        // ---------- 2. Hitung total ----------
        $baris    = [];
        $subtotal = 0.0;
        $porsi    = 0;
        foreach ($cart as $productId => $jumlah) {
            $harga      = (float) $produk[$productId]['price'];
            $subtotalItem = $harga * $jumlah;
            $baris[] = [
                'product_id' => $productId,
                'name'       => $produk[$productId]['name'],
                'price'      => $harga,
                'quantity'   => $jumlah,
                'subtotal'   => $subtotalItem,
            ];
            $subtotal += $subtotalItem;
            $porsi    += $jumlah;
        }

        if ($data['delivery_method'] === 'Delivery' && $porsi < delivery_min_portions()) {
            throw new OrderException('Delivery tersedia untuk pesanan mulai ' . delivery_min_portions() . ' porsi.');
        }
        $ongkir = $data['delivery_method'] === 'Delivery' ? calculate_delivery_fee($porsi) : 0.0;

        $promo = apply_promo((string) ($data['promo_code'] ?? ''), $subtotal);
        if (!$promo['success']) {
            throw new OrderException($promo['message']);
        }
        $diskon = $promo['discount'];
        $total  = $subtotal - $diskon + $ongkir;

        // ---------- 3. Kunci stok dan validasi ----------
        $stmt = $pdo->prepare(
            "SELECT product_id, stock_id, qty_used FROM product_stocks WHERE product_id IN ($placeholders)"
        );
        $stmt->execute($ids);

        $kebutuhan = [];   // [id_stok => jumlah bahan yang dibutuhkan]
        foreach ($stmt->fetchAll() as $resep) {
            $stokId = (int) $resep['stock_id'];
            $kebutuhan[$stokId] = ($kebutuhan[$stokId] ?? 0.0)
                + $cart[(int) $resep['product_id']] * (float) $resep['qty_used'];
        }
        ksort($kebutuhan);   // urutan tetap agar tidak terjadi deadlock

        $stok = [];
        if ($kebutuhan) {
            $stokIds = array_keys($kebutuhan);
            $ph2     = implode(',', array_fill(0, count($stokIds), '?'));
            // FOR UPDATE: baris stok dikunci sampai transaksi selesai, sehingga
            // dua pesanan yang bersamaan tidak bisa sama-sama mengambil stok terakhir.
            $stmt = $pdo->prepare(
                "SELECT id, name, unit, quantity FROM stocks WHERE id IN ($ph2) ORDER BY id FOR UPDATE"
            );
            $stmt->execute($stokIds);
            foreach ($stmt->fetchAll() as $s) {
                $stok[(int) $s['id']] = $s;
            }

            foreach ($kebutuhan as $stokId => $butuh) {
                $tersedia = (float) $stok[$stokId]['quantity'];
                if ($butuh > $tersedia + 0.00001) {
                    throw new OrderException(cart_shortage_text([
                        'name'      => $stok[$stokId]['name'],
                        'unit'      => $stok[$stokId]['unit'],
                        'needed'    => $butuh,
                        'available' => $tersedia,
                    ]));
                }
            }
        }

        // ---------- 4. Simpan pesanan ----------
        do {
            $kode = generate_order_code();
            $cek  = $pdo->prepare('SELECT 1 FROM orders WHERE order_code = ?');
            $cek->execute([$kode]);
        } while ($cek->fetchColumn());

        $stmt = $pdo->prepare(
            "INSERT INTO orders
                (order_code, customer_id, promo_id, order_status, subtotal, discount_amount,
                 delivery_fee, total_amount, customer_note)
             VALUES (?, ?, ?, 'Pending', ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $kode,
            $customerId,
            $promo['promo']['id'] ?? null,
            $subtotal,
            $diskon,
            $ongkir,
            $total,
            $data['customer_note'] !== '' ? $data['customer_note'] : null,
        ]);
        $orderId = (int) $pdo->lastInsertId();

        // Detail pesanan (nama dan harga disalin agar riwayat tidak berubah bila menu diubah)
        $stmt = $pdo->prepare(
            'INSERT INTO order_details (order_id, product_id, product_name, unit_price, quantity, subtotal)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        foreach ($baris as $item) {
            $stmt->execute([$orderId, $item['product_id'], $item['name'], $item['price'],
                            $item['quantity'], $item['subtotal']]);
        }

        // Pembayaran: status awal "Belum Dibayar" (simulasi, tanpa payment gateway)
        $stmt = $pdo->prepare(
            "INSERT INTO payments (order_id, method, amount, payment_status) VALUES (?, ?, ?, 'Belum Dibayar')"
        );
        $stmt->execute([$orderId, $data['payment_method'], $total]);

        // Pengiriman / pickup
        $stmt = $pdo->prepare(
            "INSERT INTO deliveries
                (order_id, delivery_method, recipient_name, phone, address, note, delivery_fee, delivery_status)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'Menunggu')"
        );
        $stmt->execute([
            $orderId,
            $data['delivery_method'],
            $data['recipient_name'],
            $data['phone'],
            $data['delivery_method'] === 'Delivery' ? $data['address'] : null,
            $data['delivery_note'] !== '' ? $data['delivery_note'] : null,
            $ongkir,
        ]);

        // ---------- 5. Kurangi stok + catat pergerakan ----------
        $kurangi = $pdo->prepare('UPDATE stocks SET quantity = quantity - ? WHERE id = ?');
        $catat   = $pdo->prepare(
            "INSERT INTO stock_movements
                (stock_id, order_id, movement_type, quantity_change, stock_after, note, created_by)
             VALUES (?, ?, 'keluar_pesanan', ?, ?, ?, NULL)"
        );
        foreach ($kebutuhan as $stokId => $butuh) {
            $sisa = (float) $stok[$stokId]['quantity'] - $butuh;
            $kurangi->execute([$butuh, $stokId]);
            $catat->execute([$stokId, $orderId, -$butuh, $sisa, 'Pesanan ' . $kode]);
        }

        // ---------- 6. Notifikasi untuk semua admin aktif ----------
        $pdo->prepare(
            "INSERT INTO notifications (user_id, title, message, link)
             SELECT id, ?, ?, ? FROM users WHERE role = 'admin' AND is_active = 1"
        )->execute([
            'Pesanan baru',
            'Pesanan ' . $kode . ' dari ' . $data['recipient_name'] . ' senilai ' . format_rupiah($total) . '.',
            'admin/orders/detail.php?id=' . $orderId,
        ]);

        // Simpan telepon/alamat ke profil pelanggan bila masih kosong (data CRM)
        $pdo->prepare(
            "UPDATE customers
                SET phone   = COALESCE(NULLIF(phone, ''), ?),
                    address = COALESCE(NULLIF(address, ''), ?)
              WHERE id = ?"
        )->execute([
            $data['phone'],
            $data['delivery_method'] === 'Delivery' ? $data['address'] : null,
            $customerId,
        ]);

        // ---------- 7. Selesai ----------
        $pdo->commit();
        return ['success' => true, 'order_id' => $orderId, 'order_code' => $kode];

    } catch (OrderException $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['success' => false, 'message' => $ex->getMessage()];

    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();   // batalkan semua perubahan
        }
        error_log('Gagal membuat pesanan: ' . $ex->getMessage());
        return ['success' => false, 'message' => 'Terjadi kesalahan pada server saat membuat pesanan. Silakan coba lagi.'];
    }
}

/**
 * Mengambil satu pesanan lengkap berdasarkan nomor pesanan.
 * Jika $customerId diisi, hanya pesanan milik pelanggan itu yang dikembalikan
 * (mencegah pelanggan melihat pesanan orang lain).
 * Hasil: ['order' => .., 'items' => .., 'payment' => .., 'delivery' => ..] atau null.
 */
function order_fetch_by_code(string $code, ?int $customerId = null): ?array
{
    $pdo    = db();
    $sql    = 'SELECT o.*, cu.name AS customer_name
                 FROM orders o
                 JOIN customers cu ON cu.id = o.customer_id
                WHERE o.order_code = ?';
    $params = [$code];
    if ($customerId !== null) {
        $sql     .= ' AND o.customer_id = ?';
        $params[] = $customerId;
    }
    $stmt = $pdo->prepare($sql . ' LIMIT 1');
    $stmt->execute($params);
    $order = $stmt->fetch();
    if (!$order) {
        return null;
    }

    $stmt = $pdo->prepare('SELECT * FROM order_details WHERE order_id = ? ORDER BY id');
    $stmt->execute([$order['id']]);
    $items = $stmt->fetchAll();

    $stmt = $pdo->prepare('SELECT * FROM payments WHERE order_id = ? LIMIT 1');
    $stmt->execute([$order['id']]);
    $payment = $stmt->fetch() ?: null;

    $stmt = $pdo->prepare('SELECT * FROM deliveries WHERE order_id = ? LIMIT 1');
    $stmt->execute([$order['id']]);
    $delivery = $stmt->fetch() ?: null;

    return ['order' => $order, 'items' => $items, 'payment' => $payment, 'delivery' => $delivery];
}

// ---------------------- Tambahan Modul 4b ----------------------

/** Daftar status pesanan (sesuai ENUM di tabel orders) */
const ORDER_STATUSES = ['Pending', 'Diproses', 'Siap', 'Dikirim', 'Selesai', 'Dibatalkan'];

/** Menampilkan halaman "pesanan tidak ditemukan" lalu menghentikan script */
function render_order_not_found(): void
{
    http_response_code(404);
    $pageTitle = 'Pesanan tidak ditemukan';
    require_once __DIR__ . '/header.php';
    ?>
    <div class="container py-5 text-center">
        <i class="fa-regular fa-face-frown fa-3x text-muted mb-3"></i>
        <h1 class="h4">Pesanan tidak ditemukan</h1>
        <p class="text-muted">Nomor pesanan tidak ada atau bukan milik akun Anda.</p>
        <a href="<?= e(url('pages/orders.php')) ?>" class="btn btn-brand">Riwayat pesanan</a>
    </div>
    <?php
    require_once __DIR__ . '/footer.php';
    exit;
}

/**
 * Garis waktu status pesanan (HTML).
 * Pickup   : Diterima > Diproses > Siap diambil > Selesai
 * Delivery : Diterima > Diproses > Siap dikirim > Dalam pengiriman > Selesai
 */
function order_timeline_html(string $status, string $method): string
{
    if ($status === 'Dibatalkan') {
        return '<div class="alert alert-danger mb-0"><i class="fa-solid fa-ban me-1"></i> Pesanan ini dibatalkan.</div>';
    }

    $langkah = [
        'Pending'  => ['Pesanan diterima', 'fa-receipt'],
        'Diproses' => ['Sedang diproses', 'fa-fire-burner'],
        'Siap'     => [$method === 'Delivery' ? 'Siap dikirim' : 'Siap diambil', 'fa-bag-shopping'],
    ];
    if ($method === 'Delivery') {
        $langkah['Dikirim'] = ['Dalam pengiriman', 'fa-truck'];
    }
    $langkah['Selesai'] = ['Selesai', 'fa-circle-check'];

    $posisi = array_search($status, array_keys($langkah), true);
    if ($posisi === false) {
        $posisi = 0;
    }

    $html = '<div class="d-flex justify-content-between text-center gap-1">';
    $no   = 0;
    foreach ($langkah as [$label, $ikon]) {
        $warna = $no <= $posisi ? '#b8321f' : '#d9d2cd';
        $kelas = $no === $posisi ? 'fw-bold' : 'text-muted';
        $html .= '<div class="flex-fill">'
               . '<span style="width:44px;height:44px;border-radius:50%;background:' . $warna
               . ';color:#fff;display:inline-flex;align-items:center;justify-content:center;">'
               . '<i class="fa-solid ' . $ikon . '"></i></span>'
               . '<div class="small mt-1 ' . $kelas . '">' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</div>'
               . '</div>';
        $no++;
    }
    return $html . '</div>';
}

/**
 * MEMBATALKAN PESANAN dan mengembalikan stok (satu transaksi).
 *
 * $customerId : diisi bila pelanggan yang membatalkan (aturan lebih ketat)
 *               null bila admin yang membatalkan
 * $userId     : id user pelaku, dicatat di stock_movements
 *
 * Stok dikembalikan sebesar yang dulu dikurangi (dibaca dari stock_movements),
 * sehingga tetap benar walau resep produk sudah diubah.
 */
function cancel_order(int $orderId, ?int $customerId = null, ?int $userId = null, bool $restoreStock = true): array{
    $pdo = db();

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare('SELECT id, order_code, customer_id, order_status FROM orders WHERE id = ? FOR UPDATE');
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();

        if (!$order || ($customerId !== null && (int) $order['customer_id'] !== $customerId)) {
            throw new OrderException('Pesanan tidak ditemukan.');
        }
        if ($order['order_status'] === 'Dibatalkan') {
            throw new OrderException('Pesanan ini sudah dibatalkan.');
        }

        if ($customerId !== null) {
            // Aturan pembatalan oleh pelanggan
            if ($order['order_status'] !== 'Pending') {
                throw new OrderException('Pesanan yang sudah diproses tidak dapat dibatalkan sendiri. Silakan hubungi warung.');
            }
            $stmt = $pdo->prepare('SELECT payment_status FROM payments WHERE order_id = ? LIMIT 1');
            $stmt->execute([$orderId]);
            if (in_array($stmt->fetchColumn(), ['Menunggu Verifikasi', 'Lunas'], true)) {
                throw new OrderException('Pembayaran pesanan ini sudah masuk. Silakan hubungi warung untuk pembatalan.');
            }
        } elseif ($order['order_status'] === 'Selesai') {
            throw new OrderException('Pesanan yang sudah selesai tidak dapat dibatalkan.');
        }

        // Ubah status
        $pdo->prepare("UPDATE orders SET order_status = 'Dibatalkan' WHERE id = ?")->execute([$orderId]);

        // Kembalikan stok sesuai catatan pengurangan sebelumnya
        $stmt = $pdo->prepare(
            "SELECT stock_id, SUM(-quantity_change) AS qty
               FROM stock_movements
              WHERE order_id = ? AND movement_type = 'keluar_pesanan'
              GROUP BY stock_id
              ORDER BY stock_id"
        );
        $stmt->execute([$orderId]);
        $kembali = $restoreStock ? $stmt->fetchAll() : [];
        $kunci  = $pdo->prepare('SELECT quantity FROM stocks WHERE id = ? FOR UPDATE');
        $tambah = $pdo->prepare('UPDATE stocks SET quantity = quantity + ? WHERE id = ?');
        $catat  = $pdo->prepare(
            "INSERT INTO stock_movements
                (stock_id, order_id, movement_type, quantity_change, stock_after, note, created_by)
             VALUES (?, ?, 'pembatalan_pesanan', ?, ?, ?, ?)"
        );
        foreach ($kembali as $baris) {
            $kunci->execute([$baris['stock_id']]);
            $stokSekarang = (float) $kunci->fetchColumn();
            $qty          = (float) $baris['qty'];

            $tambah->execute([$qty, $baris['stock_id']]);
            $catat->execute([$baris['stock_id'], $orderId, $qty, $stokSekarang + $qty,
                             'Pembatalan pesanan ' . $order['order_code'], $userId]);
        }

        // Pemberitahuan ke admin bila pelanggan yang membatalkan
        if ($customerId !== null) {
            $pdo->prepare(
                "INSERT INTO notifications (user_id, title, message, link)
                 SELECT id, ?, ?, ? FROM users WHERE role = 'admin' AND is_active = 1"
            )->execute([
                'Pesanan dibatalkan',
                'Pesanan ' . $order['order_code'] . ' dibatalkan oleh pelanggan.',
                'admin/orders/detail.php?id=' . $orderId,
            ]);
        }

        $pdo->commit();
        return ['success' => true, 'message' => 'Pesanan ' . $order['order_code'] . ' dibatalkan dan stok dikembalikan.'];

    } catch (OrderException $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['success' => false, 'message' => $ex->getMessage()];

    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Gagal membatalkan pesanan: ' . $ex->getMessage());
        return ['success' => false, 'message' => 'Terjadi kesalahan pada server. Silakan coba lagi.'];
    }
}
// ---------------------- Tambahan Tahap 6 (admin) ----------------------

/** Daftar status pembayaran (sesuai ENUM di tabel payments) */
const PAYMENT_STATUSES = ['Belum Dibayar', 'Menunggu Verifikasi', 'Lunas', 'Gagal', 'Dikembalikan'];

/** Urutan status pesanan: Pickup melewati 4 tahap, Delivery 5 tahap */
function order_flow(string $metodeKirim): array
{
    return $metodeKirim === 'Delivery'
        ? ['Pending', 'Diproses', 'Siap', 'Dikirim', 'Selesai']
        : ['Pending', 'Diproses', 'Siap', 'Selesai'];
}

/** Status berikutnya, atau null bila sudah di ujung alur (Selesai atau Dibatalkan) */
function order_next_status(string $status, string $metodeKirim): ?string
{
    $alur  = order_flow($metodeKirim);
    $posisi = array_search($status, $alur, true);
    if ($posisi === false || !isset($alur[$posisi + 1])) {
        return null;
    }
    return $alur[$posisi + 1];
}

/** Perpindahan status pembayaran yang diizinkan: status sekarang => status tujuan */
function payment_transitions(): array
{
    return [
        'Belum Dibayar'       => ['Lunas'],
        'Menunggu Verifikasi' => ['Lunas', 'Gagal'],
        'Gagal'               => ['Lunas'],
        'Lunas'               => ['Dikembalikan'],
        'Dikembalikan'        => [],
    ];
}

/**
 * MEMAJUKAN STATUS PESANAN satu langkah (satu transaksi).
 *   - Status pengiriman ikut diperbarui
 *   - Saat menjadi "Selesai": completed_at diisi, pembayaran harus Lunas.
 *     Khusus Cash, pembayaran otomatis dicatat Lunas (uang diterima saat serah terima).
 * Hasil: ['success' => bool, 'message' => string]
 */
function advance_order(int $orderId, int $adminId): array
{
    $pdo = db();

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            'SELECT o.id, o.order_code, o.order_status, d.delivery_method
               FROM orders o
               JOIN deliveries d ON d.order_id = o.id
              WHERE o.id = ? FOR UPDATE'
        );
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();
        if (!$order) {
            throw new OrderException('Pesanan tidak ditemukan.');
        }

        $berikutnya = order_next_status($order['order_status'], $order['delivery_method']);
        if ($berikutnya === null) {
            throw new OrderException('Pesanan berstatus "' . $order['order_status'] . '" tidak dapat dimajukan lagi.');
        }

        $catatan = '';
        if ($berikutnya === 'Selesai') {
            $stmt = $pdo->prepare('SELECT id, method, payment_status FROM payments WHERE order_id = ? FOR UPDATE');
            $stmt->execute([$orderId]);
            $bayar = $stmt->fetch();

            if (!$bayar || $bayar['payment_status'] !== 'Lunas') {
                if ($bayar && $bayar['method'] === 'Cash') {
                    $pdo->prepare(
                        "UPDATE payments SET payment_status = 'Lunas', paid_at = NOW(), verified_by = ? WHERE id = ?"
                    )->execute([$adminId, $bayar['id']]);
                    $catatan = ' Pembayaran tunai dicatat lunas.';
                } else {
                    throw new OrderException('Pembayaran belum lunas. Verifikasi pembayaran terlebih dahulu.');
                }
            }
            $pdo->prepare('UPDATE orders SET order_status = ?, completed_at = NOW() WHERE id = ?')
                ->execute([$berikutnya, $orderId]);
        } else {
            $pdo->prepare('UPDATE orders SET order_status = ? WHERE id = ?')->execute([$berikutnya, $orderId]);
        }

        // Status pengiriman mengikuti status pesanan
        $statusKirim = [
            'Diproses' => 'Disiapkan',
            'Siap'     => 'Disiapkan',
            'Dikirim'  => 'Dikirim',
            'Selesai'  => $order['delivery_method'] === 'Delivery' ? 'Terkirim' : 'Diambil',
        ][$berikutnya];

        $pdo->prepare(
            "UPDATE deliveries
                SET delivery_status = ?,
                    shipped_at   = IF(? = 'Dikirim', NOW(), shipped_at),
                    delivered_at = IF(? IN ('Terkirim', 'Diambil'), NOW(), delivered_at)
              WHERE order_id = ?"
        )->execute([$statusKirim, $statusKirim, $statusKirim, $orderId]);

        $pdo->commit();
        return ['success' => true,
                'message' => 'Pesanan ' . $order['order_code'] . ' sekarang berstatus ' . $berikutnya . '.' . $catatan];

    } catch (OrderException $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['success' => false, 'message' => $ex->getMessage()];

    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Gagal memajukan pesanan: ' . $ex->getMessage());
        return ['success' => false, 'message' => 'Terjadi kesalahan pada server. Silakan coba lagi.'];
    }
}

/**
 * MENGUBAH STATUS PEMBAYARAN (verifikasi / tolak / refund), hanya perpindahan
 * yang diizinkan oleh payment_transitions().
 * Catatan wajib untuk "Gagal" dan "Dikembalikan" (pelanggan dapat melihat catatan "Gagal").
 */
function update_payment_status(int $paymentId, string $statusBaru, int $adminId, string $catatan = ''): array
{
    $pdo     = db();
    $catatan = trim($catatan);

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            'SELECT p.id, p.payment_status, o.order_status, o.order_code
               FROM payments p
               JOIN orders o ON o.id = p.order_id
              WHERE p.id = ? FOR UPDATE'
        );
        $stmt->execute([$paymentId]);
        $bayar = $stmt->fetch();
        if (!$bayar) {
            throw new OrderException('Data pembayaran tidak ditemukan.');
        }

        $boleh = payment_transitions()[$bayar['payment_status']] ?? [];
        if (!in_array($statusBaru, $boleh, true)) {
            throw new OrderException('Status pembayaran tidak dapat diubah dari "' . $bayar['payment_status']
                . '" menjadi "' . $statusBaru . '".');
        }
        if ($bayar['order_status'] === 'Dibatalkan' && $statusBaru !== 'Dikembalikan') {
            throw new OrderException('Pesanan sudah dibatalkan, pembayarannya tidak dapat diverifikasi.');
        }
        if (in_array($statusBaru, ['Gagal', 'Dikembalikan'], true) && $catatan === '') {
            throw new OrderException('Catatan wajib diisi untuk status "' . $statusBaru . '".');
        }
        if (mb_strlen($catatan) > 255) {
            throw new OrderException('Catatan maksimal 255 karakter.');
        }

        $pdo->prepare(
            "UPDATE payments
                SET payment_status = ?, verified_by = ?, notes = ?,
                    paid_at = IF(? = 'Lunas', NOW(), paid_at)
              WHERE id = ?"
        )->execute([$statusBaru, $adminId, $catatan !== '' ? $catatan : null, $statusBaru, $paymentId]);

        $pdo->commit();
        return ['success' => true,
                'message' => 'Pembayaran pesanan ' . $bayar['order_code'] . ' sekarang berstatus ' . $statusBaru . '.'];

    } catch (OrderException $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['success' => false, 'message' => $ex->getMessage()];

    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Gagal mengubah status pembayaran: ' . $ex->getMessage());
        return ['success' => false, 'message' => 'Terjadi kesalahan pada server. Silakan coba lagi.'];
    }
}