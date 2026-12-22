<?php
// =====================================================
// config/database.php
// Koneksi MySQL menggunakan PDO.
// Atur variabel environment DB_HOST, DB_NAME, DB_USER, dan DB_PASS.
// Jangan pernah memasukkan password hosting ke repository publik.
// =====================================================
require_once __DIR__ . '/config.php';

function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $host     = getenv('DB_HOST') ?: 'localhost';
        $dbName   = getenv('DB_NAME') ?: 'db_ayam_bakar_make';
        $username = getenv('DB_USER') ?: 'root';
        $password = getenv('DB_PASS') !== false ? (string) getenv('DB_PASS') : '';

        $dsn = "mysql:host=$host;dbname=$dbName;charset=utf8mb4";

        try {
            $pdo = new PDO($dsn, $username, $password, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $ex) {
            error_log('Koneksi database gagal: ' . $ex->getMessage());
            http_response_code(500);
            $pesan = 'Koneksi database gagal. Periksa konfigurasi MySQL dan pastikan database sudah di-import.';
            if (defined('APP_DEBUG') && APP_DEBUG) {
                $pesan .= ' Detail: ' . htmlspecialchars($ex->getMessage(), ENT_QUOTES, 'UTF-8');
            }
            die($pesan);
        }
    }

    return $pdo;
}
