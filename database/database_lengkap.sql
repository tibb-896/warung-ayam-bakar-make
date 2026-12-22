-- =====================================================
-- DATABASE: Warung Ayam Bakar Mak'e Cilandak
-- Proyek Rekayasa E-Bisnis | PHP Native + MySQL
-- Paket lengkap: STRUKTUR TABEL + DATA AWAL (cukup import file ini saja).
-- File ini aman di-import ulang untuk reset database; seluruh data lama dihapus.
-- =====================================================
CREATE DATABASE IF NOT EXISTS db_ayam_bakar_make
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_ayam_bakar_make;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS customer_notes, expenses, settings, notifications, blogs, faqs, contacts,
  reviews, wishlists, return_details, returns, stock_movements, deliveries, payments,
  order_details, orders, promos, product_stocks, stocks, products, categories, customers, users;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. USERS: akun login
CREATE TABLE users (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'PK user',
  name        VARCHAR(100) NOT NULL COMMENT 'Nama lengkap',
  email       VARCHAR(100) NOT NULL COMMENT 'Email untuk login (unik)',
  password    VARCHAR(255) NOT NULL COMMENT 'Hash dari password_hash(), bukan plain text',
  role        ENUM('admin','customer') NOT NULL DEFAULT 'customer' COMMENT 'Hak akses',
  is_active   TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1=aktif, 0=dinonaktifkan',
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

-- 2. CUSTOMERS: profil pelanggan
CREATE TABLE customers (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'PK pelanggan',
  user_id        INT UNSIGNED NULL COMMENT 'FK ke users; NULL = pelanggan offline',
  name           VARCHAR(100) NOT NULL COMMENT 'Nama pelanggan',
  phone          VARCHAR(20) NULL COMMENT 'Nomor telepon/WhatsApp',
  email          VARCHAR(100) NULL COMMENT 'Email (opsional)',
  address        TEXT NULL COMMENT 'Alamat utama',
  notify_order   TINYINT(1) NOT NULL DEFAULT 1 COMMENT 'Preferensi: notifikasi status pesanan',
  notify_promo   TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Preferensi: notifikasi promo',
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_customers_user (user_id),
  CONSTRAINT fk_customers_user FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 3. CATEGORIES
CREATE TABLE categories (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'PK kategori',
  name         VARCHAR(80) NOT NULL COMMENT 'Nama kategori',
  slug         VARCHAR(100) NOT NULL COMMENT 'Versi URL dari nama (unik)',
  description  VARCHAR(255) NULL COMMENT 'Deskripsi singkat',
  image        VARCHAR(255) NULL COMMENT 'Nama file gambar kategori',
  is_active    TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1=tampil di website',
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_categories_slug (slug)
) ENGINE=InnoDB;

-- 4. PRODUCTS
CREATE TABLE products (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'PK produk',
  category_id     INT UNSIGNED NOT NULL COMMENT 'FK ke categories',
  name            VARCHAR(120) NOT NULL COMMENT 'Nama menu',
  slug            VARCHAR(140) NOT NULL COMMENT 'Versi URL dari nama (unik)',
  description     TEXT NULL COMMENT 'Deskripsi menu',
  price           DECIMAL(12,2) NOT NULL COMMENT 'Harga per porsi (Rupiah)',
  price_is_dummy  TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1=harga contoh, belum dari observasi',
  image           VARCHAR(255) NULL COMMENT 'Nama file gambar di assets/uploads',
  is_available    TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1=dijual, 0=disembunyikan admin',
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_products_slug (slug),
  KEY idx_products_category (category_id),
  CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 5. STOCKS: stok bahan baku
CREATE TABLE stocks (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'PK item stok',
  name          VARCHAR(100) NOT NULL COMMENT 'Nama bahan (ayam, beras, kemangi, ...)',
  unit          VARCHAR(20) NOT NULL COMMENT 'Satuan: potong, kg, ikat, liter, porsi, ...',
  quantity      DECIMAL(12,2) NOT NULL DEFAULT 0 COMMENT 'Jumlah stok saat ini',
  min_quantity  DECIMAL(12,2) NOT NULL DEFAULT 0 COMMENT 'Batas stok minimum untuk peringatan',
  notes         VARCHAR(255) NULL COMMENT 'Catatan (mis. ukuran ayam dari supplier)',
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB;

-- 6. PRODUCT_STOCKS: produk memakai bahan apa dan berapa per porsi
CREATE TABLE product_stocks (
  product_id  INT UNSIGNED NOT NULL COMMENT 'FK ke products',
  stock_id    INT UNSIGNED NOT NULL COMMENT 'FK ke stocks',
  qty_used    DECIMAL(10,2) NOT NULL DEFAULT 1 COMMENT 'Bahan terpakai per 1 porsi produk',
  PRIMARY KEY (product_id, stock_id),
  CONSTRAINT fk_ps_product FOREIGN KEY (product_id) REFERENCES products(id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_ps_stock FOREIGN KEY (stock_id) REFERENCES stocks(id)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 7. PROMOS
CREATE TABLE promos (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'PK promo',
  code            VARCHAR(30) NOT NULL COMMENT 'Kode promo (unik)',
  title           VARCHAR(120) NOT NULL COMMENT 'Judul promo',
  description     TEXT NULL COMMENT 'Keterangan promo',
  discount_type   ENUM('persen','nominal') NOT NULL COMMENT 'Jenis potongan',
  discount_value  DECIMAL(12,2) NOT NULL COMMENT 'Nilai potongan (persen atau Rupiah)',
  min_order       DECIMAL(12,2) NOT NULL DEFAULT 0 COMMENT 'Minimal belanja agar promo berlaku',
  start_date      DATE NOT NULL COMMENT 'Mulai berlaku',
  end_date        DATE NOT NULL COMMENT 'Berakhir',
  is_active       TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_promos_code (code)
) ENGINE=InnoDB;

-- 8. ORDERS: header pesanan
CREATE TABLE orders (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'PK pesanan',
  order_code       VARCHAR(25) NOT NULL COMMENT 'Nomor pesanan, mis. ORD-20260929-0001',
  customer_id      INT UNSIGNED NOT NULL COMMENT 'FK ke customers',
  promo_id         INT UNSIGNED NULL COMMENT 'FK ke promos (jika memakai promo)',
  order_status     ENUM('Pending','Diproses','Siap','Dikirim','Selesai','Dibatalkan')
                   NOT NULL DEFAULT 'Pending' COMMENT 'Status alur pesanan',
  subtotal         DECIMAL(12,2) NOT NULL DEFAULT 0 COMMENT 'Jumlah harga semua item',
  discount_amount  DECIMAL(12,2) NOT NULL DEFAULT 0 COMMENT 'Potongan promo',
  delivery_fee     DECIMAL(12,2) NOT NULL DEFAULT 0 COMMENT 'Biaya pengiriman',
  total_amount     DECIMAL(12,2) NOT NULL DEFAULT 0 COMMENT 'subtotal - diskon + ongkir',
  customer_note    TEXT NULL COMMENT 'Catatan pelanggan',
  created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  completed_at     DATETIME NULL COMMENT 'Waktu status menjadi Selesai',
  PRIMARY KEY (id),
  UNIQUE KEY uq_orders_code (order_code),
  KEY idx_orders_customer (customer_id),
  KEY idx_orders_status_date (order_status, created_at),
  CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id) REFERENCES customers(id)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_orders_promo FOREIGN KEY (promo_id) REFERENCES promos(id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 9. ORDER_DETAILS: item pesanan
CREATE TABLE order_details (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'PK detail',
  order_id      INT UNSIGNED NOT NULL COMMENT 'FK ke orders',
  product_id    INT UNSIGNED NOT NULL COMMENT 'FK ke products',
  product_name  VARCHAR(120) NOT NULL COMMENT 'Salinan nama saat dipesan',
  unit_price    DECIMAL(12,2) NOT NULL COMMENT 'Salinan harga saat dipesan',
  quantity      INT UNSIGNED NOT NULL COMMENT 'Jumlah porsi',
  subtotal      DECIMAL(12,2) NOT NULL COMMENT 'unit_price x quantity',
  item_note     VARCHAR(255) NULL COMMENT 'Catatan item',
  PRIMARY KEY (id),
  KEY idx_od_order (order_id),
  KEY idx_od_product (product_id),
  CONSTRAINT fk_od_order FOREIGN KEY (order_id) REFERENCES orders(id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_od_product FOREIGN KEY (product_id) REFERENCES products(id)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 10. PAYMENTS: 1 pesanan = 1 pembayaran
CREATE TABLE payments (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'PK pembayaran',
  order_id        INT UNSIGNED NOT NULL COMMENT 'FK ke orders (unik)',
  method          ENUM('Cash','Transfer','QRIS') NOT NULL COMMENT 'Metode pembayaran',
  amount          DECIMAL(12,2) NOT NULL COMMENT 'Nominal yang harus dibayar',
  payment_status  ENUM('Belum Dibayar','Menunggu Verifikasi','Lunas','Gagal','Dikembalikan')
                  NOT NULL DEFAULT 'Belum Dibayar' COMMENT 'Status simulasi pembayaran',
  proof_image     VARCHAR(255) NULL COMMENT 'File bukti transfer/QRIS (opsional)',
  paid_at         DATETIME NULL COMMENT 'Waktu dinyatakan lunas',
  verified_by     INT UNSIGNED NULL COMMENT 'FK ke users (admin yang memverifikasi)',
  notes           VARCHAR(255) NULL,
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_payments_order (order_id),
  KEY idx_pay_status (payment_status),
  CONSTRAINT fk_pay_order FOREIGN KEY (order_id) REFERENCES orders(id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_pay_verifier FOREIGN KEY (verified_by) REFERENCES users(id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 11. DELIVERIES: 1 pesanan = 1 data pengiriman/pickup
CREATE TABLE deliveries (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'PK pengiriman',
  order_id         INT UNSIGNED NOT NULL COMMENT 'FK ke orders (unik)',
  delivery_method  ENUM('Pickup','Delivery') NOT NULL COMMENT 'Ambil di warung atau diantar',
  recipient_name   VARCHAR(100) NOT NULL COMMENT 'Nama penerima',
  phone            VARCHAR(20) NOT NULL COMMENT 'Nomor telepon penerima',
  address          TEXT NULL COMMENT 'Alamat (wajib bila Delivery)',
  note             VARCHAR(255) NULL COMMENT 'Catatan pengiriman',
  delivery_fee     DECIMAL(12,2) NOT NULL DEFAULT 0 COMMENT 'Biaya pengiriman',
  courier_type     ENUM('Sendiri','Pihak Ketiga') NULL COMMENT 'Diisi admin saat mengirim',
  delivery_status  ENUM('Menunggu','Disiapkan','Dikirim','Terkirim','Diambil')
                   NOT NULL DEFAULT 'Menunggu' COMMENT 'Status pengiriman',
  shipped_at       DATETIME NULL,
  delivered_at     DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_deliveries_order (order_id),
  CONSTRAINT fk_del_order FOREIGN KEY (order_id) REFERENCES orders(id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 12. STOCK_MOVEMENTS: riwayat pergerakan stok
CREATE TABLE stock_movements (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'PK pergerakan',
  stock_id         INT UNSIGNED NOT NULL COMMENT 'FK ke stocks',
  order_id         INT UNSIGNED NULL COMMENT 'FK ke orders bila akibat pesanan',
  movement_type    ENUM('masuk','keluar_pesanan','pembatalan_pesanan','terbuang','penyesuaian')
                   NOT NULL COMMENT 'Jenis pergerakan',
  quantity_change  DECIMAL(12,2) NOT NULL COMMENT 'Perubahan stok (+ masuk, - keluar)',
  stock_after      DECIMAL(12,2) NOT NULL COMMENT 'Stok setelah perubahan',
  note             VARCHAR(255) NULL COMMENT 'Keterangan (mis. supplier, bahan terbuang)',
  created_by       INT UNSIGNED NULL COMMENT 'FK ke users; NULL = otomatis oleh sistem',
  created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_sm_stock (stock_id),
  KEY idx_sm_order (order_id),
  CONSTRAINT fk_sm_stock FOREIGN KEY (stock_id) REFERENCES stocks(id)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_sm_order FOREIGN KEY (order_id) REFERENCES orders(id)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_sm_user FOREIGN KEY (created_by) REFERENCES users(id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 13. RETURNS: komplain/penukaran (versi makanan)
CREATE TABLE returns (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'PK pengajuan',
  order_id        INT UNSIGNED NOT NULL COMMENT 'FK ke orders',
  customer_id     INT UNSIGNED NOT NULL COMMENT 'FK ke customers',
  return_type     ENUM('Penukaran','Pengembalian Dana') NOT NULL COMMENT 'Jenis permintaan',
  reason          TEXT NOT NULL COMMENT 'Alasan (salah pesanan, kurang, tidak sesuai, dll)',
  photo           VARCHAR(255) NULL COMMENT 'Foto bukti (opsional)',
  status          ENUM('Diajukan','Diproses','Disetujui','Ditolak','Selesai')
                  NOT NULL DEFAULT 'Diajukan' COMMENT 'Status pengajuan',
  admin_response  TEXT NULL COMMENT 'Tanggapan admin',
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  resolved_at     DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_returns_order (order_id),
  KEY idx_returns_status (status),
  CONSTRAINT fk_ret_order FOREIGN KEY (order_id) REFERENCES orders(id)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_ret_customer FOREIGN KEY (customer_id) REFERENCES customers(id)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 14. RETURN_DETAILS
CREATE TABLE return_details (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'PK detail',
  return_id        INT UNSIGNED NOT NULL COMMENT 'FK ke returns',
  order_detail_id  INT UNSIGNED NOT NULL COMMENT 'FK ke order_details (item yang dikomplain)',
  quantity         INT UNSIGNED NOT NULL COMMENT 'Jumlah porsi yang dikomplain',
  note             VARCHAR(255) NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_rd_return FOREIGN KEY (return_id) REFERENCES returns(id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_rd_detail FOREIGN KEY (order_detail_id) REFERENCES order_details(id)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 15. WISHLISTS
CREATE TABLE wishlists (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  customer_id  INT UNSIGNED NOT NULL COMMENT 'FK ke customers',
  product_id   INT UNSIGNED NOT NULL COMMENT 'FK ke products',
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_wishlist (customer_id, product_id),
  CONSTRAINT fk_wl_customer FOREIGN KEY (customer_id) REFERENCES customers(id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_wl_product FOREIGN KEY (product_id) REFERENCES products(id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 16. REVIEWS: testimoni
CREATE TABLE reviews (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  customer_id   INT UNSIGNED NULL COMMENT 'FK ke customers (boleh NULL untuk data demo)',
  product_id    INT UNSIGNED NULL COMMENT 'FK ke products (opsional)',
  order_id      INT UNSIGNED NULL COMMENT 'FK ke orders (opsional)',
  display_name  VARCHAR(100) NOT NULL COMMENT 'Nama yang ditampilkan',
  rating        TINYINT UNSIGNED NOT NULL COMMENT 'Nilai 1-5',
  comment       TEXT NULL COMMENT 'Isi testimoni',
  is_demo       TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1=DATA DEMO, bukan pelanggan nyata',
  is_approved   TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1=disetujui admin untuk tampil',
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_rev_approved (is_approved, is_demo),
  CONSTRAINT fk_rev_customer FOREIGN KEY (customer_id) REFERENCES customers(id)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_rev_product FOREIGN KEY (product_id) REFERENCES products(id)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT fk_rev_order FOREIGN KEY (order_id) REFERENCES orders(id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 17. CONTACTS: pesan dari form kontak
CREATE TABLE contacts (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name        VARCHAR(100) NOT NULL,
  email       VARCHAR(100) NULL,
  phone       VARCHAR(20) NULL,
  subject     VARCHAR(150) NOT NULL,
  message     TEXT NOT NULL,
  is_read     TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1=sudah dibaca admin',
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_contacts_read (is_read)
) ENGINE=InnoDB;

-- 18. FAQS
CREATE TABLE faqs (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  question    VARCHAR(255) NOT NULL,
  answer      TEXT NOT NULL,
  sort_order  INT NOT NULL DEFAULT 0 COMMENT 'Urutan tampil',
  is_active   TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id)
) ENGINE=InnoDB;

-- 19. BLOGS
CREATE TABLE blogs (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  author_id     INT UNSIGNED NULL COMMENT 'FK ke users',
  title         VARCHAR(200) NOT NULL,
  slug          VARCHAR(220) NOT NULL,
  content       TEXT NOT NULL,
  image         VARCHAR(255) NULL,
  is_published  TINYINT(1) NOT NULL DEFAULT 0,
  published_at  DATETIME NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_blogs_slug (slug),
  CONSTRAINT fk_blog_author FOREIGN KEY (author_id) REFERENCES users(id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 20. NOTIFICATIONS
CREATE TABLE notifications (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id     INT UNSIGNED NOT NULL COMMENT 'FK ke users (penerima)',
  title       VARCHAR(150) NOT NULL,
  message     VARCHAR(255) NOT NULL,
  link        VARCHAR(255) NULL COMMENT 'Tujuan saat notifikasi diklik',
  is_read     TINYINT(1) NOT NULL DEFAULT 0,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_notif_user (user_id, is_read),
  CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 21. SETTINGS: pengaturan website dan aturan bisnis
CREATE TABLE settings (
  setting_key    VARCHAR(50) NOT NULL COMMENT 'PK: nama pengaturan',
  setting_value  TEXT NULL COMMENT 'Nilai pengaturan',
  description    VARCHAR(255) NULL COMMENT 'Keterangan untuk admin',
  PRIMARY KEY (setting_key)
) ENGINE=InnoDB;

-- 22. EXPENSES: pengeluaran
CREATE TABLE expenses (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  expense_date  DATE NOT NULL COMMENT 'Tanggal pengeluaran',
  category      ENUM('Bahan Baku','Operasional','Lainnya') NOT NULL DEFAULT 'Bahan Baku',
  description   VARCHAR(255) NOT NULL COMMENT 'Keterangan pengeluaran',
  amount        DECIMAL(12,2) NOT NULL COMMENT 'Nominal (Rupiah)',
  created_by    INT UNSIGNED NULL COMMENT 'FK ke users (pencatat)',
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_expenses_date (expense_date),
  CONSTRAINT fk_exp_user FOREIGN KEY (created_by) REFERENCES users(id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 23. CUSTOMER_NOTES: CRM
CREATE TABLE customer_notes (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  customer_id  INT UNSIGNED NOT NULL COMMENT 'FK ke customers',
  note_type    ENUM('Catatan','Interaksi') NOT NULL DEFAULT 'Catatan',
  channel      ENUM('WhatsApp','Telepon','Langsung','Website') NULL COMMENT 'Kanal interaksi',
  note         TEXT NOT NULL,
  created_by   INT UNSIGNED NULL COMMENT 'FK ke users (admin pencatat)',
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_cn_customer (customer_id),
  CONSTRAINT fk_cn_customer FOREIGN KEY (customer_id) REFERENCES customers(id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_cn_user FOREIGN KEY (created_by) REFERENCES users(id)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;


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
