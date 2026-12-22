-- =====================================================
-- DATABASE: Warung Ayam Bakar Mak'e Cilandak
-- Proyek Rekayasa E-Bisnis | PHP Native + MySQL
-- File 1 dari 2: STRUKTUR TABEL (jalankan sebelum seed.sql)
-- File ini aman di-import berulang: tabel lama dihapus dulu.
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
