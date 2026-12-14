<?php
/**
 * =====================================================================
 * HELPER BERSAMA REST API MARKETPLACE
 * =====================================================================
 * Kumpulan fungsi bantu untuk seluruh endpoint di folder /api.
 * Menyediakan: header JSON + CORS, format respons, validasi metode,
 * dan pembacaan body JSON. Berkas ini TIDAK diakses langsung.
 * =====================================================================
 */

// Error ditangani sendiri (jangan tampilkan ke output agar JSON tetap valid)
error_reporting(E_ALL);
ini_set('display_errors', '0');

/**
 * Kirim header umum API (JSON + CORS) dan tangani preflight OPTIONS.
 */
function api_headers()
{
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}

/**
 * Kirim respons sukses/gagal dalam format JSON lalu hentikan skrip.
 *
 * @param array $data      Isi respons
 * @param int   $http_code Kode status HTTP
 */
function json_response($data, $http_code = 200)
{
    http_response_code($http_code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Kirim respons error standar.
 *
 * @param int    $http_code Kode status HTTP (400, 404, 405, 409, 500, ...)
 * @param string $message   Pesan kesalahan
 * @param array  $extra     Data tambahan (opsional)
 */
function json_error($http_code, $message, $extra = [])
{
    json_response(array_merge([
        'success' => false,
        'message' => $message,
    ], $extra), $http_code);
}

/**
 * Pastikan metode HTTP sesuai. Jika tidak, balas 405 + header Allow.
 *
 * @param string|array $allowed Satu atau beberapa metode yang diizinkan
 */
function require_method($allowed)
{
    $allowed = (array) $allowed;
    $current = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    if (!in_array($current, $allowed, true)) {
        header('Allow: ' . implode(', ', $allowed));
        json_error(405, 'Metode HTTP tidak diizinkan. Gunakan: ' . implode(', ', $allowed) . '.');
    }
}

/**
 * Baca body request. Prioritas: JSON mentah, lalu form-urlencoded/multipart.
 *
 * @return array
 */
function read_json_body()
{
    $raw = file_get_contents('php://input');

    if ($raw !== '' && $raw !== false) {
        $data = json_decode($raw, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($data)) {
            return $data;
        }
        // Body ada tapi bukan JSON valid
        json_error(400, 'Body JSON tidak valid.');
    }

    if (!empty($_POST)) {
        return $_POST;
    }

    return [];
}

/**
 * Muat koneksi database dari konfigurasi aplikasi yang sudah ada.
 * Mengembalikan objek koneksi MySQLi ($koneksi) secara global.
 */
function api_db()
{
    if (!isset($GLOBALS['koneksi'])) {
        try {
            require_once __DIR__ . '/../config/database.php';
        } catch (Throwable $e) {
            json_error(500, 'Koneksi database gagal.');
        }
        // Include di dalam fungsi membuat $koneksi bersifat lokal,
        // jadi salin ke global agar konsisten dengan kode aplikasi lain.
        if (isset($koneksi) && $koneksi instanceof mysqli) {
            $GLOBALS['koneksi'] = $koneksi;
        }
    }

    // config/database.php menyalakan display_errors; matikan lagi untuk API
    ini_set('display_errors', '0');

    if (!isset($GLOBALS['koneksi']) || !($GLOBALS['koneksi'] instanceof mysqli)) {
        json_error(500, 'Koneksi database tidak tersedia.');
    }

    return $GLOBALS['koneksi'];
}

// Tangkap fatal error agar tetap dibalas sebagai JSON (bukan halaman HTML)
register_shutdown_function(function () {
    $err = error_get_last();
    if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code(500);
        }
        echo json_encode([
            'success' => false,
            'message' => 'Terjadi kesalahan pada server.',
        ], JSON_UNESCAPED_UNICODE);
    }
});
