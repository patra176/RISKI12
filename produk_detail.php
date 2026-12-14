<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = mysqli_prepare($koneksi,
    "SELECT p.*, k.nama_kategori
     FROM produk p JOIN kategori k ON k.id_kategori = p.id_kategori
     WHERE p.id_produk = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$produk = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$produk) {
    set_flash('danger', 'Produk tidak ditemukan.');
    redirect(BASE_URL . 'index.php');
}

// Produk terkait (kategori sama, selain produk ini)
$stmt = mysqli_prepare($koneksi,
    "SELECT id_produk, nama_produk, harga, gambar FROM produk
     WHERE id_kategori = ? AND id_produk <> ? LIMIT 4");
mysqli_stmt_bind_param($stmt, 'ii', $produk['id_kategori'], $id);
mysqli_stmt_execute($stmt);
$terkait = mysqli_stmt_get_result($stmt);

$judul_halaman = $produk['nama_produk'];
include __DIR__ . '/includes/header.php';
?>

<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>index.php">Produk</a></li>
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>index.php?kategori=<?= (int)$produk['id_kategori'] ?>"><?= e($produk['nama_kategori']) ?></a></li>
        <li class="breadcrumb-item active"><?= e($produk['nama_produk']) ?></li>
    </ol>
</nav>

<div class="card border-0 shadow-sm">
    <div class="card-body p-4">
        <div class="row g-4">
            <div class="col-md-5">
                <img src="<?= e(gambar_url($produk['gambar'])) ?>" class="detail-img" alt="<?= e($produk['nama_produk']) ?>">
            </div>
            <div class="col-md-7">
                <span class="badge bg-secondary mb-2"><?= e($produk['nama_kategori']) ?></span>
                <h3><?= e($produk['nama_produk']) ?></h3>
                <h2 class="text-danger mb-3"><?= rupiah($produk['harga']) ?></h2>

                <p class="text-muted"><?= nl2br(e($produk['deskripsi'])) ?></p>

                <ul class="list-unstyled small mb-3">
                    <li><i class="bi bi-box-seam"></i> Stok tersedia: <strong><?= (int)$produk['stok'] ?></strong></li>
                    <li><i class="bi bi-tag"></i> Kode produk: PRD-<?= str_pad((int)$produk['id_produk'], 4, '0', STR_PAD_LEFT) ?></li>
                </ul>

                <?php if ((int)$produk['stok'] > 0): ?>
                <form action="<?= BASE_URL ?>keranjang_add.php" method="post" class="row g-2 align-items-end">
                    <input type="hidden" name="id_produk" value="<?= (int)$produk['id_produk'] ?>">
                    <div class="col-auto">
                        <label class="form-label small mb-1">Jumlah</label>
                        <input type="number" name="jumlah" class="form-control" value="1" min="1" max="<?= (int)$produk['stok'] ?>" style="width:110px">
                    </div>
                    <div class="col-auto">
                        <button type="submit" class="btn btn-warning"><i class="bi bi-cart-plus"></i> Tambah ke Keranjang</button>
                    </div>
                    <div class="col-auto">
                        <a href="<?= BASE_URL ?>index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Lanjut Belanja</a>
                    </div>
                </form>
                <?php else: ?>
                <div class="alert alert-warning mb-0">Stok habis. Produk sedang tidak tersedia.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if (mysqli_num_rows($terkait) > 0): ?>
<h5 class="mt-5 mb-3">Produk Terkait</h5>
<div class="row g-4">
    <?php while ($t = mysqli_fetch_assoc($terkait)): ?>
    <div class="col-6 col-md-3">
        <div class="card produk-card">
            <a href="<?= BASE_URL ?>produk_detail.php?id=<?= (int)$t['id_produk'] ?>">
                <img src="<?= e(gambar_url($t['gambar'])) ?>" class="card-img-top produk-img" alt="<?= e($t['nama_produk']) ?>">
            </a>
            <div class="card-body">
                <h6 class="card-title mb-1">
                    <a href="<?= BASE_URL ?>produk_detail.php?id=<?= (int)$t['id_produk'] ?>" class="text-decoration-none text-dark">
                        <?= e($t['nama_produk']) ?>
                    </a>
                </h6>
                <div class="harga"><?= rupiah($t['harga']) ?></div>
            </div>
        </div>
    </div>
    <?php endwhile; ?>
</div>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
