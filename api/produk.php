<?php
/**
 * =====================================================================
 * ENDPOINT: /api/produk.php
 * ---------------------------------------------------------------------
 * GET /api/produk.php             -> daftar semua produk
 * GET /api/produk.php?id=1        -> detail satu produk
 *
 * Parameter opsional (untuk daftar):
 *   ?kategori=1   -> filter berdasarkan id kategori
 *   ?cari=raket   -> pencarian nama/deskripsi produk (bisa juga pakai ?q=)
 * =====================================================================
 */

require_once __DIR__ . '/_helpers.php';

api_headers();
require_method('GET');

$koneksi = api_db();
require_once __DIR__ . '/../includes/functions.php';

/**
 * Ubah satu baris hasil query menjadi struktur JSON produk.
 */
function format_produk(array $r)
{
    return [
        'id_produk'    => (int) $r['id_produk'],
        'id_kategori'  => (int) $r['id_kategori'],
        'nama_kategori' => $r['nama_kategori'] ?? null,
        'nama_produk'  => $r['nama_produk'],
        'deskripsi'    => $r['deskripsi'],
        'harga'        => (float) $r['harga'],
        'harga_format' => rupiah($r['harga']),
        'stok'         => (int) $r['stok'],
        'gambar'       => $r['gambar'],
        'gambar_url'   => gambar_url($r['gambar']),
        'created_at'   => $r['created_at'] ?? null,
    ];
}

// ---------- DETAIL SATU PRODUK (?id=) ----------
if (isset($_GET['id'])) {
    $id = $_GET['id'];
    if (!ctype_digit((string) $id) || (int) $id <= 0) {
        json_error(400, 'Parameter "id" harus berupa angka positif.');
    }
    $id = (int) $id;

    $stmt = mysqli_prepare($koneksi,
        "SELECT p.*, k.nama_kategori
         FROM produk p
         JOIN kategori k ON k.id_kategori = p.id_kategori
         WHERE p.id_produk = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $hasil = mysqli_stmt_get_result($stmt);
    $row   = mysqli_fetch_assoc($hasil);
    mysqli_stmt_close($stmt);

    if (!$row) {
        json_error(404, 'Produk dengan id ' . $id . ' tidak ditemukan.');
    }

    json_response([
        'success' => true,
        'data'    => format_produk($row),
    ]);
}

// ---------- DAFTAR PRODUK ----------
$id_kategori = 0;
if (isset($_GET['kategori']) && $_GET['kategori'] !== '') {
    if (!ctype_digit((string) $_GET['kategori'])) {
        json_error(400, 'Parameter "kategori" harus berupa angka.');
    }
    $id_kategori = (int) $_GET['kategori'];
}

$cari = trim((string) ($_GET['cari'] ?? $_GET['q'] ?? ''));

$sql    = "SELECT p.*, k.nama_kategori
           FROM produk p
           JOIN kategori k ON k.id_kategori = p.id_kategori
           WHERE 1=1";
$params = [];
$types  = '';

if ($id_kategori > 0) {
    $sql .= " AND p.id_kategori = ?";
    $params[] = $id_kategori;
    $types   .= 'i';
}
if ($cari !== '') {
    $sql .= " AND (p.nama_produk LIKE ? OR p.deskripsi LIKE ?)";
    $like = '%' . $cari . '%';
    $params[] = $like;
    $params[] = $like;
    $types   .= 'ss';
}
$sql .= " ORDER BY p.nama_produk";

$stmt = mysqli_prepare($koneksi, $sql);
if ($params) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$hasil = mysqli_stmt_get_result($stmt);

$data = [];
while ($row = mysqli_fetch_assoc($hasil)) {
    $data[] = format_produk($row);
}
mysqli_stmt_close($stmt);

json_response([
    'success' => true,
    'total'   => count($data),
    'filter'  => [
        'id_kategori' => $id_kategori ?: null,
        'cari'        => $cari !== '' ? $cari : null,
    ],
    'data'    => $data,
]);
