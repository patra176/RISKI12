<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . 'admin/produk.php');
}

$id = (int)($_POST['id_produk'] ?? 0);

// Cek apakah produk sudah dipakai pada detail pesanan (FK RESTRICT)
$stmt = mysqli_prepare($koneksi, "SELECT COUNT(*) FROM detail_pesanan WHERE id_produk = ?");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $dipakai);
mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);

if ($dipakai > 0) {
    set_flash('warning', 'Produk tidak dapat dihapus karena sudah ada pada riwayat pesanan.');
    redirect(BASE_URL . 'admin/produk.php');
}

$stmt = mysqli_prepare($koneksi, "DELETE FROM produk WHERE id_produk = ?");
mysqli_stmt_bind_param($stmt, 'i', $id);
if (mysqli_stmt_execute($stmt)) {
    set_flash('success', 'Produk berhasil dihapus.');
} else {
    set_flash('danger', 'Gagal menghapus produk.');
}
mysqli_stmt_close($stmt);

redirect(BASE_URL . 'admin/produk.php');
