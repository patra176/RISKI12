<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . 'admin/pesanan.php');
}

$id_pesanan = (int)($_POST['id_pesanan'] ?? 0);
$status     = $_POST['status'] ?? '';
$valid      = ['menunggu', 'diproses', 'dikirim', 'selesai', 'dibatalkan'];

if ($id_pesanan > 0 && in_array($status, $valid, true)) {
    $stmt = mysqli_prepare($koneksi, "UPDATE pesanan SET status = ? WHERE id_pesanan = ?");
    mysqli_stmt_bind_param($stmt, 'si', $status, $id_pesanan);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    set_flash('success', 'Status pesanan diperbarui menjadi "' . ucfirst($status) . '".');
} else {
    set_flash('danger', 'Data status tidak valid.');
}

redirect(BASE_URL . 'pesanan_detail.php?id=' . $id_pesanan);
