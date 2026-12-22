-- Pemulihan akun admin untuk db_ayam_bakar_make
-- Jalankan di phpMyAdmin > database db_ayam_bakar_make > tab SQL.
-- Perintah ini hanya membuat/memperbarui akun admin demo, tidak menghapus tabel/data lain.

INSERT INTO users (name, email, password, role, is_active)
VALUES (
  'Administrator',
  'admin@ayambakarmake.test',
  '$2y$10$R7JwPwz.tLB1kL2soa5WKOsqjH9qvpgLsi4oV8T62b8iGbltAh5EO',
  'admin',
  1
)
ON DUPLICATE KEY UPDATE
  name = VALUES(name),
  password = VALUES(password),
  role = 'admin',
  is_active = 1;

-- Setelah berhasil, login di /admin/login.php dengan:
-- Email    : admin@ayambakarmake.test
-- Password : Admin#12345
