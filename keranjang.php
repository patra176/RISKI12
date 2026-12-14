<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

require_login();
$id_user = (int)$_SESSION['user_id'];

// ---- Proses update / hapus ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'hapus') {
        $id_keranjang = (int)($_POST['id_keranjang'] ?? 0);
        $stmt = mysqli_prepare($koneksi, "DELETE FROM keranjang WHERE id_keranjang = ? AND id_user = ?");
        mysqli_stmt_bind_param($stmt, 'ii', $id_keranjang, $id_user);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        set_flash('success', 'Item dihapus dari keranjang.');
        redirect(BASE_URL . 'keranjang.php');
    }

    if ($aksi === 'update') {
        $ids    = $_POST['id_keranjang'] ?? [];
        $jumlah = $_POST['jumlah'] ?? [];
        foreach ($ids as $idx => $idk) {
            $idk = (int)$idk;
            $jml = isset($jumlah[$idx]) ? (int)$jumlah[$idx] : 1;
            if ($jml < 1) $jml = 1;

            // Batasi sesuai stok
            $stmt = mysqli_prepare($koneksi, "SELECT p.stok FROM keranjang k JOIN produk p ON p.id_produk = k.id_produk WHERE k.id_keranjang = ? AND k.id_user = ? LIMIT 1");
            mysqli_stmt_bind_param($stmt, 'ii', $idk, $id_user);
            mysqli_stmt_execute($stmt);
            $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);
            if (!$row) continue;
            if ($jml > (int)$row['stok']) $jml = (int)$row['stok'];

            $stmt = mysqli_prepare($koneksi, "UPDATE keranjang SET jumlah = ? WHERE id_keranjang = ? AND id_user = ?");
            mysqli_stmt_bind_param($stmt, 'iii', $jml, $idk, $id_user);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
        set_flash('success', 'Keranjang diperbarui.');
        redirect(BASE_URL . 'keranjang.php');
    }
}

// ---- Ambil isi keranjang ----
$stmt = mysqli_prepare($koneksi,
    "SELECT k.id_keranjang, k.jumlah, p.id_produk, p.nama_produk, p.harga, p.stok, p.gambar
     FROM keranjang k JOIN produk p ON p.id_produk = k.id_produk
     WHERE k.id_user = ? ORDER BY k.created_at DESC");
mysqli_stmt_bind_param($stmt, 'i', $id_user);
mysqli_stmt_execute($stmt);
$items = mysqli_stmt_get_result($stmt);

$judul_halaman = 'Keranjang Belanja';
include __DIR__ . '/includes/header.php';
?>

<h3 class="mb-4"><i class="bi bi-cart3"></i> Keranjang Belanja</h3>

<?php
// Simpan baris dalam array agar bisa dipakai dua kali (tabel & total)
$baris = [];
$total = 0;
while ($r = mysqli_fetch_assoc($items)) {
    $sub        = $r['harga'] * $r['jumlah'];
    $total     += $sub;
    $r['subtotal'] = $sub;
    $baris[]    = $r;
}
?>

<?php if (empty($baris)): ?>
<div class="alert alert-info">
    Keranjang masih kosong. <a href="<?= BASE_URL ?>index.php">Mulai belanja</a>.
</div>
<?php else: ?>
<form method="post" action="">
    <input type="hidden" name="aksi" value="update">
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th class="text-end">Harga</th>
                        <th class="text-center" style="width:130px">Jumlah</th>
                        <th class="text-end">Subtotal</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($baris as $r): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <img src="<?= e(gambar_url($r['gambar'])) ?>" class="krj-img" alt="">
                                <div>
                                    <a href="<?= BASE_URL ?>produk_detail.php?id=<?= (int)$r['id_produk'] ?>" class="text-decoration-none fw-semibold">
                                        <?= e($r['nama_produk']) ?>
                                    </a>
                                    <div class="small text-muted">Stok: <?= (int)$r['stok'] ?></div>
                                </div>
                            </div>
                        </td>
                        <td class="text-end"><?= rupiah($r['harga']) ?></td>
                        <td class="text-center">
                            <input type="hidden" name="id_keranjang[]" value="<?= (int)$r['id_keranjang'] ?>">
                            <input type="number" name="jumlah[]" class="form-control form-control-sm text-center"
                                   value="<?= (int)$r['jumlah'] ?>" min="1" max="<?= (int)$r['stok'] ?>">
                        </td>
                        <td class="text-end fw-semibold"><?= rupiah($r['subtotal']) ?></td>
                        <td class="text-center">
                            <button type="submit" form="form-hapus-<?= (int)$r['id_keranjang'] ?>" class="btn btn-sm btn-outline-danger">
                                <i class="bi bi-trash"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="3" class="text-end">Total</th>
                        <th class="text-end text-danger"><?= rupiah($total) ?></th>
                        <th></th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <div class="d-flex justify-content-between mt-3">
        <button type="submit" class="btn btn-outline-secondary"><i class="bi bi-arrow-repeat"></i> Perbarui Keranjang</button>
        <div>
            <a href="<?= BASE_URL ?>index.php" class="btn btn-outline-primary"><i class="bi bi-arrow-left"></i> Lanjut Belanja</a>
            <a href="<?= BASE_URL ?>checkout.php" class="btn btn-success"><i class="bi bi-credit-card"></i> Checkout</a>
        </div>
    </div>
</form>

<!-- Form hapus terpisah (di luar form utama untuk menghindari nested form) -->
<?php foreach ($baris as $r): ?>
<form id="form-hapus-<?= (int)$r['id_keranjang'] ?>" method="post" action="" class="d-none">
    <input type="hidden" name="aksi" value="hapus">
    <input type="hidden" name="id_keranjang" value="<?= (int)$r['id_keranjang'] ?>">
</form>
<?php endforeach; ?>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
