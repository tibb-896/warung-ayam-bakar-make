-- =====================================================
-- File 2 dari 2: DATA AWAL (jalankan SETELAH schema.sql)
--
-- AKUN LOGIN
--   Admin     : admin@ayambakarmake.test     | Admin#12345      (login di /admin/login.php)
--   Pelanggan : pelanggan@contoh.test        | Pelanggan#123    (akun demo untuk uji pesan)
--   >> GANTI password admin setelah login pertama. <<
--
-- CATATAN KEJUJURAN DATA
--   * Menu, harga, stok, dan resep di bawah adalah CONTOH (price_is_dummy = 1)
--     sampai pemilik warung memberi data asli. Ubah lewat Admin > Produk.
--   * Data identitas warung (alamat, WhatsApp, rekening, jam buka) sengaja
--     diawali tanda [ ] agar tampil "(belum diisi admin)". Isi lewat Admin > Pengaturan.
--   * Testimoni bertanda is_demo = 1 tampil dengan label DATA DEMO.
-- =====================================================
USE db_ayam_bakar_make;
SET NAMES utf8mb4;

-- ---------- Akun ----------
INSERT INTO users (id, name, email, password, role) VALUES
 (1, 'Administrator',  'admin@ayambakarmake.test', '$2y$10$R7JwPwz.tLB1kL2soa5WKOsqjH9qvpgLsi4oV8T62b8iGbltAh5EO', 'admin'),
 (2, 'Pelanggan Demo', 'pelanggan@contoh.test',    '$2y$10$EKRJcWRPjf0z.ur48unvxei45bhTexFvJoqOJ5e9krRW9X6kF0H4K', 'customer');

INSERT INTO customers (id, user_id, name, email, notify_order) VALUES
 (1, 2, 'Pelanggan Demo', 'pelanggan@contoh.test', 1);

-- ---------- Pengaturan website & aturan bisnis ----------
INSERT INTO settings (setting_key, setting_value, description) VALUES
 ('site_name',                'Warung Ayam Bakar Mak''e Cilandak', 'Nama website / warung'),
 ('site_tagline',             'Pesan ayam bakar favorit Anda secara online', 'Slogan singkat di beranda'),
 ('contact_phone',            '[ISI NOMOR WHATSAPP]', 'Nomor telepon / WhatsApp warung (contoh: 081234567890)'),
 ('contact_email',            '[ISI EMAIL WARUNG]',   'Email resmi warung'),
 ('contact_address',          '[ISI ALAMAT WARUNG]',  'Alamat lengkap warung'),
 ('opening_hours',            '[ISI JAM OPERASIONAL]','Jam buka, contoh: Setiap hari 10.00 - 21.00 WIB'),
 ('maps_embed_url',           '', 'Alamat embed Google Maps (src dari iframe Bagikan > Sematkan peta)'),
 ('bank_name',                '[ISI NAMA BANK]',      'Nama bank untuk pembayaran transfer'),
 ('bank_account_number',      '[ISI NOMOR REKENING]', 'Nomor rekening'),
 ('bank_account_holder',      '[ISI ATAS NAMA]',      'Nama pemilik rekening'),
 ('qris_image',               '', 'File gambar QRIS (diunggah lewat Pengaturan)'),
 ('favicon',                  '', 'File ikon website (diunggah lewat Pengaturan)'),
 ('delivery_min_portions',    '20',    'Minimal jumlah porsi agar pesanan bisa diantar (Delivery)'),
 ('delivery_fee_base',        '10000', 'Biaya dasar pengiriman (Rp) - NILAI CONTOH'),
 ('delivery_fee_per_portion', '500',   'Biaya tambahan per porsi (Rp) - NILAI CONTOH'),
 ('return_window_hours',      '24',    'Batas waktu pengajuan komplain setelah pesanan selesai (jam)'),
 ('vision_draft',             '[DRAFT] Menjadi warung ayam bakar pilihan warga Cilandak dengan rasa yang konsisten dan pelayanan yang ramah.', 'Visi (draft rancangan, ganti dengan visi resmi)'),
 ('mission_draft',            '[DRAFT] Menyajikan ayam bakar dengan bahan segar.\nMemudahkan pelanggan memesan lewat website.\nMenjaga kebersihan dan kepuasan pelanggan.', 'Misi (draft rancangan, satu baris per poin)');

-- ---------- Kategori ----------
INSERT INTO categories (id, name, slug, description) VALUES
 (1, 'Ayam Bakar',        'ayam-bakar',        'Ayam bakar dengan bumbu khas, disajikan bersama sambal dan lalapan'),
 (2, 'Ayam Goreng',       'ayam-goreng',       'Ayam goreng gurih, renyah di luar'),
 (3, 'Paket Nasi',        'paket-nasi',        'Paket hemat lengkap dengan nasi'),
 (4, 'Lauk Pendamping',   'lauk-pendamping',   'Tempe, tahu, nasi putih, dan sambal tambahan'),
 (5, 'Minuman',           'minuman',           'Minuman segar pelengkap makan');

-- ---------- Bahan baku (stok contoh) ----------
INSERT INTO stocks (id, name, unit, quantity, min_quantity, notes) VALUES
 (1, 'Ayam potong',   'potong', 150, 20,  'Stok contoh'),
 (2, 'Beras',         'kg',      30,  5,  'Stok contoh; 1 porsi nasi dihitung 0,15 kg'),
 (3, 'Tempe',         'potong', 120, 20,  'Stok contoh'),
 (4, 'Tahu',          'potong', 120, 20,  'Stok contoh'),
 (5, 'Lalapan',       'porsi',  150, 20,  'Stok contoh (timun, kemangi, kol)'),
 (6, 'Sambal',        'porsi',  200, 30,  'Stok contoh'),
 (7, 'Teh celup',     'pcs',    200, 30,  'Stok contoh'),
 (8, 'Gula',          'kg',      15,  3,  'Stok contoh'),
 (9, 'Jeruk',         'buah',    80, 15,  'Stok contoh'),
 (10,'Air mineral',   'botol',   72, 12,  'Stok contoh');

-- ---------- Menu (HARGA CONTOH: price_is_dummy = 1) ----------
INSERT INTO products (id, category_id, name, slug, description, price, price_is_dummy, is_available) VALUES
 (1,  1, 'Ayam Bakar Paha',        'ayam-bakar-paha',        'Ayam bakar bagian paha, bumbu meresap, disajikan dengan sambal dan lalapan.', 22000, 1, 1),
 (2,  1, 'Ayam Bakar Dada',        'ayam-bakar-dada',        'Ayam bakar bagian dada, dagingnya empuk, disajikan dengan sambal dan lalapan.', 21000, 1, 1),
 (3,  2, 'Ayam Goreng Paha',       'ayam-goreng-paha',       'Ayam goreng bagian paha dengan sambal dan lalapan.', 20000, 1, 1),
 (4,  2, 'Ayam Goreng Dada',       'ayam-goreng-dada',       'Ayam goreng bagian dada dengan sambal dan lalapan.', 19000, 1, 1),
 (5,  3, 'Paket Nasi Ayam Bakar',  'paket-nasi-ayam-bakar',  'Nasi putih, ayam bakar, sambal, dan lalapan.', 27000, 1, 1),
 (6,  3, 'Paket Nasi Ayam Goreng', 'paket-nasi-ayam-goreng', 'Nasi putih, ayam goreng, sambal, dan lalapan.', 25000, 1, 1),
 (7,  4, 'Nasi Putih',             'nasi-putih',             'Seporsi nasi putih hangat.', 5000, 1, 1),
 (8,  4, 'Tempe Goreng',           'tempe-goreng',           'Tempe goreng, 2 potong.', 4000, 1, 1),
 (9,  4, 'Tahu Goreng',            'tahu-goreng',            'Tahu goreng, 2 potong.', 4000, 1, 1),
 (10, 4, 'Sambal Tambahan',        'sambal-tambahan',        'Sambal tambahan satu porsi.', 2000, 1, 1),
 (11, 5, 'Es Teh Manis',           'es-teh-manis',           'Teh manis dingin.', 5000, 1, 1),
 (12, 5, 'Es Jeruk',               'es-jeruk',               'Jeruk peras dingin.', 7000, 1, 1),
 (13, 5, 'Air Mineral',            'air-mineral',            'Air mineral botol.', 4000, 1, 1);

-- ---------- Resep: bahan terpakai per 1 porsi ----------
INSERT INTO product_stocks (product_id, stock_id, qty_used) VALUES
 (1,1,1),(1,6,1),(1,5,1),
 (2,1,1),(2,6,1),(2,5,1),
 (3,1,1),(3,6,1),(3,5,1),
 (4,1,1),(4,6,1),(4,5,1),
 (5,1,1),(5,2,0.15),(5,6,1),(5,5,1),
 (6,1,1),(6,2,0.15),(6,6,1),(6,5,1),
 (7,2,0.15),
 (8,3,2),
 (9,4,2),
 (10,6,1),
 (11,7,1),(11,8,0.02),
 (12,9,1),(12,8,0.03),
 (13,10,1);

-- ---------- Promo contoh (berlaku 1 tahun sejak data di-import) ----------
INSERT INTO promos (code, title, description, discount_type, discount_value, min_order, start_date, end_date, is_active) VALUES
 ('SELAMATDATANG', 'Diskon Pelanggan Baru', 'Potongan 10% untuk pesanan minimal Rp50.000. Masukkan kode saat checkout.', 'persen', 10, 50000, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 365 DAY), 1),
 ('HEMAT5000',     'Potongan Rp5.000',      'Potongan langsung Rp5.000 untuk pesanan minimal Rp40.000.', 'nominal', 5000, 40000, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 365 DAY), 1);

-- ---------- FAQ (sesuai fitur website) ----------
INSERT INTO faqs (question, answer, sort_order, is_active) VALUES
 ('Bagaimana cara memesan?', 'Daftar atau login, pilih menu lalu tambahkan ke keranjang, buka keranjang, kemudian lanjutkan ke checkout. Pilih metode pengambilan dan pembayaran, lalu konfirmasi pesanan.', 1, 1),
 ('Metode pembayaran apa yang tersedia?', 'Tersedia pembayaran Tunai (Cash), Transfer bank, dan QRIS. Untuk Transfer dan QRIS, unggah bukti pembayaran pada halaman pembayaran agar admin dapat memverifikasi.', 2, 1),
 ('Apa bedanya Pickup dan Delivery?', 'Pickup berarti pesanan diambil sendiri di warung. Delivery berarti pesanan diantar ke alamat Anda dan dikenakan biaya pengiriman serta ketentuan minimal porsi, yang ditampilkan di halaman checkout.', 3, 1),
 ('Bagaimana cara melacak pesanan saya?', 'Buka menu Lacak Pesanan lalu masukkan nomor pesanan (contoh: ORD-20260930-0427). Anda juga dapat melihat status pesanan di halaman Pesanan Saya setelah login.', 4, 1),
 ('Pesanan saya tidak sesuai, apa yang harus dilakukan?', 'Ajukan komplain dari halaman detail pesanan selama masih dalam batas waktu yang berlaku setelah pesanan selesai. Admin akan menanggapi pengajuan Anda.', 5, 1),
 ('Bagaimana cara memakai kode promo?', 'Masukkan kode promo pada kolom promo di halaman checkout. Daftar promo yang sedang berlaku dapat dilihat di halaman Promo.', 6, 1);

-- ---------- Blog contoh ----------
INSERT INTO blogs (author_id, title, slug, content, is_published, published_at) VALUES
 (1, 'Selamat Datang di Website Pemesanan Online', 'selamat-datang-di-website-pemesanan-online',
  'Kini Anda dapat memesan menu favorit langsung dari website ini.\n\nPilih menu, masukkan ke keranjang, pilih metode pengambilan dan pembayaran, lalu pantau status pesanan Anda kapan saja.',
  1, NOW()),
 (1, 'Panduan Memesan Lewat Website', 'panduan-memesan-lewat-website',
  'Langkah singkat memesan:\n1. Daftar atau login.\n2. Pilih menu dan tambahkan ke keranjang.\n3. Checkout dan pilih Pickup atau Delivery.\n4. Bayar (Cash, Transfer, atau QRIS).\n5. Pantau status pesanan di halaman Pesanan Saya.',
  1, NOW());

-- ---------- Testimoni DEMO (tampil dengan label DATA DEMO) ----------
INSERT INTO reviews (display_name, rating, comment, is_demo, is_approved) VALUES
 ('Contoh A', 5, 'Contoh testimoni untuk keperluan demo tampilan website.', 1, 1),
 ('Contoh B', 4, 'Contoh testimoni kedua untuk keperluan demo tampilan website.', 1, 1);
