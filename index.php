<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$cari   = trim($_GET['cari'] ?? '');
$id_kat = isset($_GET['kategori']) ? (int)$_GET['kategori'] : 0;

// Ambil daftar kategori
$kategori = mysqli_query($koneksi, "SELECT * FROM kategori ORDER BY nama_kategori");

// Bangun query produk + filter
$sql = "SELECT p.*, k.nama_kategori
        FROM produk p
        JOIN kategori k ON k.id_kategori = p.id_kategori
        WHERE 1=1";
$params = [];
$types  = '';

if ($cari !== '') {
    $sql .= " AND p.nama_produk LIKE ?";
    $params[] = '%' . $cari . '%';
    $types .= 's';
}
if ($id_kat > 0) {
    $sql .= " AND p.id_kategori = ?";
    $params[] = $id_kat;
    $types .= 'i';
}
$sql .= " ORDER BY p.created_at DESC";

$stmt = mysqli_prepare($koneksi, $sql);
if ($params) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$produk = mysqli_stmt_get_result($stmt);

$judul_halaman = 'Daftar Produk';
include __DIR__ . '/includes/header.php';
?>

<div class="hero p-4 p-md-5 mb-4">
    <div class="row align-items-center">
        <div class="col-md-8">
            <h1 class="fw-bold"><i class="bi bi-feather"></i> Selamat Datang di <?= e(NAMA_TOKO) ?></h1>
            <p class="lead mb-0">Pusat perlengkapan bulu tangkis: raket, shuttlecock, sepatu, dan aksesoris lainnya.</p>
        </div>
    </div>
</div>

<form class="row g-2 mb-4" method="get" action="">
    <div class="col-md-5">
        <input type="text" name="cari" class="form-control" placeholder="Cari nama produk..." value="<?= e($cari) ?>">
    </div>
    <div class="col-md-4">
        <select name="kategori" class="form-select">
            <option value="0">Semua Kategori</option>
            <?php while ($k = mysqli_fetch_assoc($kategori)): ?>
            <option value="<?= (int)$k['id_kategori'] ?>" <?= $id_kat === (int)$k['id_kategori'] ? 'selected' : '' ?>>
                <?= e($k['nama_kategori']) ?>
            </option>
            <?php endwhile; ?>
        </select>
    </div>
    <div class="col-md-3 d-grid">
        <button class="btn btn-primary" type="submit"><i class="bi bi-search"></i> Cari</button>
    </div>
</form>

<h5 class="mb-3">Daftar Produk</h5>
<div class="row g-4">
    <?php $ada = false; while ($p = mysqli_fetch_assoc($produk)): $ada = true; ?>
    <div class="col-6 col-md-4 col-lg-3">
        <div class="card produk-card">
            <a href="<?= BASE_URL ?>produk_detail.php?id=<?= (int)$p['id_produk'] ?>">
                <img src="<?= e(gambar_url($p['gambar'])) ?>" class="card-img-top produk-img" alt="<?= e($p['nama_produk']) ?>">
            </a>
            <div class="card-body d-flex flex-column">
                <span class="badge bg-secondary align-self-start mb-2"><?= e($p['nama_kategori']) ?></span>
                <h6 class="card-title">
                    <a href="<?= BASE_URL ?>produk_detail.php?id=<?= (int)$p['id_produk'] ?>" class="text-decoration-none text-dark">
                        <?= e($p['nama_produk']) ?>
                    </a>
                </h6>
                <div class="harga mb-2"><?= rupiah($p['harga']) ?></div>
                <div class="small text-muted mb-3">Stok: <?= (int)$p['stok'] ?></div>
                <div class="mt-auto d-grid gap-2">
                    <a href="<?= BASE_URL ?>produk_detail.php?id=<?= (int)$p['id_produk'] ?>" class="btn btn-outline-primary btn-sm">Lihat Detail</a>
                </div>
            </div>
        </div>
    </div>
    <?php endwhile; ?>

    <?php if (!$ada): ?>
    <div class="col-12">
        <div class="alert alert-info">Produk tidak ditemukan.</div>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
