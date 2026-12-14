<?php
/**
 * =====================================================================
 * KONFIGURASI APLIKASI & KONEKSI DATABASE (MySQLi)
 * Marketplace Toko Alat-Alat Bulu Tangkis
 * =====================================================================
 * Ubah nilai konstanta di bawah sesuai lingkungan:
 *  - Lokal (XAMPP)    : host=localhost, user=root, pass='', db=db_marketplace_bultang
 *  - InfinityFree     : host=sqlXXX.infinityfree.com, user=if0_XXXXXXX,
 *                       pass=<password akun>, db=if0_XXXXXXX_bultang
 * =====================================================================
 */

// Tampilkan error saat pengembangan (matikan saat produksi)
error_reporting(E_ALL);
ini_set('display_errors', '1');

date_default_timezone_set('Asia/Jakarta');

// ---- Konfigurasi Database ----
define('DB_HOST', '127.0.0.1');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'db_marketplace_bultang');

// ---- Nama Toko ----
define('NAMA_TOKO', 'Bultang Store');

// ---- Deteksi otomatis BASE_URL (agar link tetap benar di lokal maupun hosting) ----
if (!defined('BASE_URL')) {
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'])) : '';
    $appRoot = str_replace('\\', '/', realpath(dirname(__DIR__)));
    $base = '';
    if ($docRoot !== '' && strpos($appRoot, $docRoot) === 0) {
        $base = substr($appRoot, strlen($docRoot));
    }
    define('BASE_URL', rtrim($base, '/') . '/');
}

// ---- Mulai Session ----
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ---- Koneksi Database (MySQLi) ----
$koneksi = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if (!$koneksi) {
    die('Koneksi database gagal: ' . mysqli_connect_error());
}
mysqli_set_charset($koneksi, 'utf8mb4');
