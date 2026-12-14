<?php
/**
 * =====================================================================
 * ENDPOINT: /api/kategori.php
 * ---------------------------------------------------------------------
 * GET /api/kategori.php        -> daftar semua kategori (+ jumlah produk)
 * GET /api/kategori.php?id=1   -> detail satu kategori
 * =====================================================================
 */

require_once __DIR__ . '/_helpers.php';

api_headers();
require_method('GET');

$koneksi = api_db();

/**
 * Ubah satu baris hasil query menjadi struktur JSON kategori.
 */
function format_kategori(array $r)
{
    return [
        'id_kategori'   => (int) $r['id_kategori'],
        'nama_kategori' => $r['nama_kategori'],
        'deskripsi'     => $r['deskripsi'],
        'jumlah_produk' => isset($r['jumlah_produk']) ? (int) $r['jumlah_produk'] : null,
    ];
}

// ---------- DETAIL SATU KATEGORI (?id=) ----------
if (isset($_GET['id'])) {
    $id = $_GET['id'];
    if (!ctype_digit((string) $id) || (int) $id <= 0) {
        json_error(400, 'Parameter "id" harus berupa angka positif.');
    }
    $id = (int) $id;

    $stmt = mysqli_prepare($koneksi,
        "SELECT k.id_kategori, k.nama_kategori, k.deskripsi,
                COUNT(p.id_produk) AS jumlah_produk
         FROM kategori k
         LEFT JOIN produk p ON p.id_kategori = k.id_kategori
         WHERE k.id_kategori = ?
         GROUP BY k.id_kategori, k.nama_kategori, k.deskripsi
         LIMIT 1");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$row) {
        json_error(404, 'Kategori dengan id ' . $id . ' tidak ditemukan.');
    }

    json_response([
        'success' => true,
        'data'    => format_kategori($row),
    ]);
}

// ---------- DAFTAR KATEGORI ----------
$hasil = mysqli_query($koneksi,
    "SELECT k.id_kategori, k.nama_kategori, k.deskripsi,
            COUNT(p.id_produk) AS jumlah_produk
     FROM kategori k
     LEFT JOIN produk p ON p.id_kategori = k.id_kategori
     GROUP BY k.id_kategori, k.nama_kategori, k.deskripsi
     ORDER BY k.nama_kategori");

if (!$hasil) {
    json_error(500, 'Gagal mengambil data kategori.');
}

$data = [];
while ($row = mysqli_fetch_assoc($hasil)) {
    $data[] = format_kategori($row);
}

json_response([
    'success' => true,
    'total'   => count($data),
    'data'    => $data,
]);
