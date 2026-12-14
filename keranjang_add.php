<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . 'index.php');
}

$id_produk = isset($_POST['id_produk']) ? (int)$_POST['id_produk'] : 0;
$jumlah    = isset($_POST['jumlah']) ? (int)$_POST['jumlah'] : 1;
$id_user   = (int)$_SESSION['user_id'];

if ($jumlah < 1) $jumlah = 1;

// Validasi produk & stok
$stmt = mysqli_prepare($koneksi, "SELECT id_produk, nama_produk, stok FROM produk WHERE id_produk = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, 'i', $id_produk);
mysqli_stmt_execute($stmt);
$produk = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$produk) {
    set_flash('danger', 'Produk tidak ditemukan.');
    redirect(BASE_URL . 'index.php');
}
if ((int)$produk['stok'] <= 0) {
    set_flash('warning', 'Stok produk habis.');
    redirect(BASE_URL . 'produk_detail.php?id=' . $id_produk);
}

// Jumlah yang sudah ada di keranjang
$stmt = mysqli_prepare($koneksi, "SELECT id_keranjang, jumlah FROM keranjang WHERE id_user = ? AND id_produk = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, 'ii', $id_user, $id_produk);
mysqli_stmt_execute($stmt);
$ada = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

$stok = (int)$produk['stok'];

if ($ada) {
    $jumlah_baru = $ada['jumlah'] + $jumlah;
    if ($jumlah_baru > $stok) $jumlah_baru = $stok;

    $stmt = mysqli_prepare($koneksi, "UPDATE keranjang SET jumlah = ? WHERE id_keranjang = ?");
    mysqli_stmt_bind_param($stmt, 'ii', $jumlah_baru, $ada['id_keranjang']);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
} else {
    if ($jumlah > $stok) $jumlah = $stok;

    $stmt = mysqli_prepare($koneksi, "INSERT INTO keranjang (id_user, id_produk, jumlah) VALUES (?, ?, ?)");
    mysqli_stmt_bind_param($stmt, 'iii', $id_user, $id_produk, $jumlah);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

set_flash('success', $produk['nama_produk'] . ' ditambahkan ke keranjang.');
redirect(BASE_URL . 'keranjang.php');
