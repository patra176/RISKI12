<?php
/**
 * =====================================================================
 * ENDPOINT: /api/pesanan.php
 * ---------------------------------------------------------------------
 * POST /api/pesanan.php   -> membuat pesanan baru (transaksi pemesanan)
 *
 * Body (JSON):
 * {
 *   "id_user": 2,
 *   "nama_penerima": "Budi Pembeli",
 *   "no_hp": "089876543210",
 *   "alamat_kirim": "Jl. Merdeka No. 10, Bandung",
 *   "catatan": "opsional",
 *   "items": [
 *      { "id_produk": 1, "jumlah": 2 },
 *      { "id_produk": 3, "jumlah": 1 }
 *   ]
 * }
 *
 * Harga diambil dari database (bukan dari client) agar aman, stok
 * dikurangi, dan seluruh proses dibungkus dalam satu transaksi.
 * =====================================================================
 */

require_once __DIR__ . '/_helpers.php';

api_headers();
require_method('POST');

$koneksi = api_db();
require_once __DIR__ . '/../includes/functions.php';

$body = read_json_body();

// ---------- 1. Validasi field wajib ----------
$id_user       = $body['id_user']       ?? null;
$nama_penerima = trim((string) ($body['nama_penerima'] ?? ''));
$no_hp         = trim((string) ($body['no_hp']         ?? ''));
$alamat_kirim  = trim((string) ($body['alamat_kirim']  ?? ''));
$catatan       = trim((string) ($body['catatan']       ?? ''));
$items         = $body['items'] ?? null;

$errors = [];
if (!ctype_digit((string) $id_user) || (int) $id_user <= 0) {
    $errors[] = 'Field "id_user" wajib diisi dan berupa angka.';
}
if ($nama_penerima === '') $errors[] = 'Field "nama_penerima" wajib diisi.';
if ($no_hp === '')         $errors[] = 'Field "no_hp" wajib diisi.';
if ($alamat_kirim === '')  $errors[] = 'Field "alamat_kirim" wajib diisi.';
if (!is_array($items) || count($items) === 0) {
    $errors[] = 'Field "items" wajib diisi (array minimal 1 produk).';
}
if ($errors) {
    json_error(400, 'Data tidak lengkap atau tidak valid.', ['errors' => $errors]);
}
$id_user = (int) $id_user;

// ---------- 2. Normalisasi & gabung item ----------
$diminta = []; // id_produk => jumlah
foreach ($items as $it) {
    if (!is_array($it)) {
        json_error(400, 'Setiap item harus berupa objek { "id_produk": .., "jumlah": .. }.');
    }
    $pid = $it['id_produk'] ?? null;
    $qty = $it['jumlah']    ?? null;

    if (!ctype_digit((string) $pid) || (int) $pid <= 0) {
        json_error(400, 'Field "id_produk" pada item tidak valid.');
    }
    if (!ctype_digit((string) $qty) || (int) $qty <= 0) {
        json_error(400, 'Field "jumlah" pada item harus angka positif.');
    }
    $pid = (int) $pid;
    $diminta[$pid] = ($diminta[$pid] ?? 0) + (int) $qty;
}

// ---------- 3. Pastikan user ada ----------
$stmt = mysqli_prepare($koneksi, "SELECT id_user, nama FROM users WHERE id_user = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, 'i', $id_user);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$user) {
    json_error(404, 'User dengan id ' . $id_user . ' tidak ditemukan.');
}

// ---------- 4. Ambil data produk dari database ----------
$ids          = array_keys($diminta);
$placeholders = implode(',', array_fill(0, count($ids), '?'));
$types        = str_repeat('i', count($ids));

$stmt = mysqli_prepare($koneksi,
    "SELECT id_produk, nama_produk, harga, stok
     FROM produk WHERE id_produk IN ($placeholders)");
mysqli_stmt_bind_param($stmt, $types, ...$ids);
mysqli_stmt_execute($stmt);
$hasil = mysqli_stmt_get_result($stmt);

$produk = [];
while ($row = mysqli_fetch_assoc($hasil)) {
    $produk[(int) $row['id_produk']] = $row;
}
mysqli_stmt_close($stmt);

$tidak_ada = array_diff($ids, array_keys($produk));
if ($tidak_ada) {
    json_error(404, 'Produk tidak ditemukan: id ' . implode(', ', $tidak_ada) . '.', [
        'produk_tidak_ditemukan' => array_values($tidak_ada),
    ]);
}

// ---------- 5. Validasi stok ----------
$stok_kurang = [];
foreach ($diminta as $pid => $qty) {
    if ($qty > (int) $produk[$pid]['stok']) {
        $stok_kurang[] = [
            'id_produk'    => $pid,
            'nama_produk'  => $produk[$pid]['nama_produk'],
            'diminta'      => $qty,
            'stok_tersedia' => (int) $produk[$pid]['stok'],
        ];
    }
}
if ($stok_kurang) {
    json_error(409, 'Stok tidak mencukupi untuk beberapa produk.', ['stok_kurang' => $stok_kurang]);
}

// ---------- 6. Hitung total & susun detail ----------
$detail = [];
$total  = 0.0;
foreach ($diminta as $pid => $qty) {
    $harga    = (float) $produk[$pid]['harga'];
    $subtotal = $harga * $qty;
    $total   += $subtotal;
    $detail[] = [
        'id_produk'    => $pid,
        'nama_produk'  => $produk[$pid]['nama_produk'],
        'harga_satuan' => $harga,
        'jumlah'       => $qty,
        'subtotal'     => $subtotal,
    ];
}

// ---------- 7. Simpan pesanan (transaksi) ----------
mysqli_begin_transaction($koneksi);
try {
    $kode = buat_kode_pesanan();

    // 7a) Header pesanan
    $stmt = mysqli_prepare($koneksi,
        "INSERT INTO pesanan (id_user, kode_pesanan, total_harga, status, nama_penerima, no_hp, alamat_kirim, catatan)
         VALUES (?, ?, ?, 'menunggu', ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, 'isdssss',
        $id_user, $kode, $total, $nama_penerima, $no_hp, $alamat_kirim, $catatan);
    mysqli_stmt_execute($stmt);
    $id_pesanan = mysqli_insert_id($koneksi);
    mysqli_stmt_close($stmt);

    // 7b) Detail pesanan + kurangi stok
    foreach ($detail as $d) {
        $stmt = mysqli_prepare($koneksi,
            "INSERT INTO detail_pesanan (id_pesanan, id_produk, nama_produk, harga_satuan, jumlah, subtotal)
             VALUES (?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, 'iisdid',
            $id_pesanan, $d['id_produk'], $d['nama_produk'],
            $d['harga_satuan'], $d['jumlah'], $d['subtotal']);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        $stmt = mysqli_prepare($koneksi, "UPDATE produk SET stok = stok - ? WHERE id_produk = ?");
        mysqli_stmt_bind_param($stmt, 'ii', $d['jumlah'], $d['id_produk']);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    mysqli_commit($koneksi);
} catch (Throwable $ex) {
    mysqli_rollback($koneksi);
    json_error(500, 'Gagal menyimpan pesanan.');
}

// ---------- 8. Ambil data pesanan tersimpan ----------
$stmt = mysqli_prepare($koneksi,
    "SELECT id_pesanan, id_user, kode_pesanan, tanggal_pesanan, total_harga, status,
            nama_penerima, no_hp, alamat_kirim, catatan
     FROM pesanan WHERE id_pesanan = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, 'i', $id_pesanan);
mysqli_stmt_execute($stmt);
$pesanan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

json_response([
    'success' => true,
    'message' => 'Pesanan berhasil dibuat.',
    'data'    => [
        'id_pesanan'         => (int) $pesanan['id_pesanan'],
        'id_user'            => (int) $pesanan['id_user'],
        'kode_pesanan'       => $pesanan['kode_pesanan'],
        'tanggal_pesanan'    => $pesanan['tanggal_pesanan'],
        'status'             => $pesanan['status'],
        'total_harga'        => (float) $pesanan['total_harga'],
        'total_harga_format' => rupiah($pesanan['total_harga']),
        'nama_penerima'      => $pesanan['nama_penerima'],
        'no_hp'              => $pesanan['no_hp'],
        'alamat_kirim'       => $pesanan['alamat_kirim'],
        'catatan'            => $pesanan['catatan'],
        'detail'             => $detail,
    ],
], 201);
