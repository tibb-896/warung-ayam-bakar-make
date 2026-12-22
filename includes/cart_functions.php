<?php
// =====================================================
// includes/cart_functions.php
// Fungsi keranjang belanja berbasis SESSION.
//
// Struktur data:  $_SESSION['cart'] = [ id_produk => jumlah_porsi ]
// Contoh:         [ 1 => 2, 3 => 1 ]  (2 porsi produk id 1, 1 porsi produk id 3)
//
// Fungsi add/update mengembalikan array:
//   ['success' => true/false, 'message' => 'pesan untuk pengguna']
// =====================================================
require_once __DIR__ . '/functions.php';

// Batas jumlah per menu dalam satu keranjang
const CART_MAX_QTY = 99;

/**
 * Mengambil isi keranjang yang sudah dibersihkan
 * (memastikan semua id dan jumlah berupa bilangan bulat positif).
 */
function cart_all(): array
{
    $cart = $_SESSION['cart'] ?? [];
    if (!is_array($cart)) {
        $cart = [];
    }

    $bersih = [];
    foreach ($cart as $id => $jumlah) {
        $id     = (int) $id;
        $jumlah = (int) $jumlah;
        if ($id > 0 && $jumlah > 0) {
            $bersih[$id] = min($jumlah, CART_MAX_QTY);
        }
    }

    $_SESSION['cart'] = $bersih;
    return $bersih;
}

/** Total porsi di keranjang (angka pada ikon keranjang) */
function cart_count(): int
{
    return (int) array_sum(cart_all());
}

/** Format jumlah: 2.50 -> "2,5", 10.00 -> "10" */
function format_jumlah(float $angka): string
{
    return rtrim(rtrim(number_format($angka, 2, ',', '.'), '0'), ',');
}

/** Mencari produk yang masih dijual. Hasil null jika tidak ada. */
function cart_find_product(int $productId): ?array
{
    $stmt = db()->prepare(
        'SELECT p.id, p.name
           FROM products p
           JOIN categories c ON c.id = p.category_id
          WHERE p.id = ? AND p.is_available = 1 AND c.is_active = 1
          LIMIT 1'
    );
    $stmt->execute([$productId]);
    $produk = $stmt->fetch();
    return $produk ?: null;
}

/**
 * Memeriksa apakah stok bahan cukup untuk SELURUH isi keranjang.
 * Pemeriksaan dilakukan gabungan, karena beberapa menu bisa memakai bahan yang sama
 * (mis. Ayam Bakar dan Ayam Goreng sama-sama memakai ayam).
 *
 * Hasil: daftar bahan yang kurang, kosong jika semua cukup.
 * Setiap elemen: ['name', 'unit', 'needed', 'available']
 */
function cart_check_stock(array $cart): array
{
    if (!$cart) {
        return [];
    }

    $ids          = array_keys($cart);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    $stmt = db()->prepare(
        "SELECT ps.product_id, ps.qty_used, s.id AS stock_id, s.name, s.unit, s.quantity
           FROM product_stocks ps
           JOIN stocks s ON s.id = ps.stock_id
          WHERE ps.product_id IN ($placeholders)"
    );
    $stmt->execute($ids);

    // Jumlahkan kebutuhan tiap bahan dari semua menu di keranjang
    $kebutuhan = [];
    foreach ($stmt->fetchAll() as $baris) {
        $stokId = (int) $baris['stock_id'];
        if (!isset($kebutuhan[$stokId])) {
            $kebutuhan[$stokId] = [
                'name'      => $baris['name'],
                'unit'      => $baris['unit'],
                'needed'    => 0.0,
                'available' => (float) $baris['quantity'],
            ];
        }
        $jumlahMenu = (int) ($cart[(int) $baris['product_id']] ?? 0);
        $kebutuhan[$stokId]['needed'] += $jumlahMenu * (float) $baris['qty_used'];
    }

    $kurang = [];
    foreach ($kebutuhan as $bahan) {
        if ($bahan['needed'] > $bahan['available'] + 0.00001) {
            $kurang[] = $bahan;
        }
    }
    return $kurang;
}

/** Kalimat penjelasan untuk satu bahan yang kurang */
function cart_shortage_text(array $bahan): string
{
    return 'Stok ' . $bahan['name'] . ' tidak mencukupi (tersedia '
        . format_jumlah($bahan['available']) . ' ' . $bahan['unit']
        . ', dibutuhkan ' . format_jumlah($bahan['needed']) . ' ' . $bahan['unit'] . ').';
}

/** Menambah menu ke keranjang (jumlah ditambahkan ke yang sudah ada) */
function cart_add(int $productId, int $quantity): array
{
    if ($quantity < 1 || $quantity > CART_MAX_QTY) {
        return ['success' => false, 'message' => 'Jumlah harus antara 1 sampai ' . CART_MAX_QTY . ' porsi.'];
    }

    $produk = cart_find_product($productId);
    if (!$produk) {
        return ['success' => false, 'message' => 'Menu tidak ditemukan atau sedang tidak dijual.'];
    }

    $cart       = cart_all();
    $jumlahBaru = ($cart[$productId] ?? 0) + $quantity;
    if ($jumlahBaru > CART_MAX_QTY) {
        return ['success' => false, 'message' => 'Maksimal ' . CART_MAX_QTY . ' porsi per menu.'];
    }

    $cart[$productId] = $jumlahBaru;

    // Validasi stok terhadap keranjang yang baru
    $kurang = cart_check_stock($cart);
    if ($kurang) {
        return ['success' => false, 'message' => cart_shortage_text($kurang[0])];
    }

    $_SESSION['cart'] = $cart;
    return ['success' => true, 'message' => $produk['name'] . ' ditambahkan ke keranjang.'];
}

/** Mengubah jumlah satu menu di keranjang menjadi $quantity */
function cart_update(int $productId, int $quantity): array
{
    if ($quantity < 1 || $quantity > CART_MAX_QTY) {
        return ['success' => false, 'message' => 'Jumlah harus antara 1 sampai ' . CART_MAX_QTY
            . ' porsi. Gunakan tombol hapus untuk mengeluarkan menu.'];
    }

    $cart = cart_all();
    if (!isset($cart[$productId])) {
        return ['success' => false, 'message' => 'Menu tidak ada di keranjang.'];
    }

    $naik = $quantity > $cart[$productId];
    $cart[$productId] = $quantity;

    // Stok hanya diperiksa saat jumlah dinaikkan; menurunkan jumlah selalu boleh
    if ($naik) {
        $kurang = cart_check_stock($cart);
        if ($kurang) {
            return ['success' => false, 'message' => cart_shortage_text($kurang[0])];
        }
    }

    $_SESSION['cart'] = $cart;
    return ['success' => true, 'message' => 'Jumlah diperbarui.'];
}

/** Menghapus satu menu dari keranjang */
function cart_remove(int $productId): void
{
    $cart = cart_all();
    unset($cart[$productId]);
    $_SESSION['cart'] = $cart;
}

/** Mengosongkan keranjang */
function cart_clear(): void
{
    $_SESSION['cart'] = [];
}

/**
 * Mengambil isi keranjang lengkap dengan data produk dari database.
 * Setiap item berisi: id, name, slug, price, price_is_dummy, image,
 * quantity, subtotal, available_portions, problem (teks masalah atau null).
 */
function cart_items(): array
{
    $cart = cart_all();
    if (!$cart) {
        return [];
    }

    $ids          = array_keys($cart);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    $stmt = db()->prepare(
        "SELECT p.id, p.name, p.slug, p.price, p.price_is_dummy, p.image, p.is_available,
                c.is_active AS category_active,
                (SELECT MIN(FLOOR(s.quantity / ps.qty_used))
                   FROM product_stocks ps
                   JOIN stocks s ON s.id = ps.stock_id
                  WHERE ps.product_id = p.id) AS available_portions
           FROM products p
           JOIN categories c ON c.id = p.category_id
          WHERE p.id IN ($placeholders)"
    );
    $stmt->execute($ids);

    $perId = [];
    foreach ($stmt->fetchAll() as $baris) {
        $perId[(int) $baris['id']] = $baris;
    }

    $items = [];
    foreach ($cart as $id => $jumlah) {
        if (!isset($perId[$id])) {
            // Produk sudah dihapus dari database -> keluarkan dari keranjang
            unset($_SESSION['cart'][$id]);
            continue;
        }

        $item             = $perId[$id];
        $item['quantity'] = $jumlah;
        $item['subtotal'] = (float) $item['price'] * $jumlah;
        $item['problem']  = null;

        if (!$item['is_available'] || !$item['category_active']) {
            $item['problem'] = 'Menu ini sedang tidak dijual. Hapus dari keranjang.';
        } elseif ($item['available_portions'] !== null && $jumlah > (int) $item['available_portions']) {
            $item['problem'] = 'Stok tidak mencukupi. Tersedia ' . (int) $item['available_portions'] . ' porsi.';
        }

        $items[] = $item;
    }

    return $items;
}

/** Jumlah harga semua item */
function cart_subtotal(array $items): float
{
    return (float) array_sum(array_column($items, 'subtotal'));
}

/** Jumlah seluruh porsi */
function cart_portions(array $items): int
{
    return (int) array_sum(array_column($items, 'quantity'));
}