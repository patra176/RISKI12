<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

require_admin();

$cari = trim($_GET['cari'] ?? '');

$sql = "SELECT p.*, k.nama_kategori
        FROM produk p JOIN kategori k ON k.id_kategori = p.id_kategori";
$params = [];
$types  = '';
if ($cari !== '') {
    $sql .= " WHERE p.nama_produk LIKE ?";
    $params[] = '%' . $cari . '%';
    $types .= 's';
}
$sql .= " ORDER BY p.created_at DESC";

$stmt = mysqli_prepare($koneksi, $sql);
if ($params) mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$produk = mysqli_stmt_get_result($stmt);

$halaman_aktif = 'produk';
$judul_halaman = 'Kelola Produk';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/admin_nav.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h3 class="mb-0"><i class="bi bi-box-seam"></i> Kelola Produk</h3>
    <a href="<?= BASE_URL ?>admin/produk_form.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah Produk</a>
</div>

<form class="row g-2 mb-3" method="get" action="">
    <div class="col-md-5">
        <input type="text" name="cari" class="form-control" placeholder="Cari produk..." value="<?= e($cari) ?>">
    </div>
    <div class="col-auto"><button class="btn btn-outline-primary"><i class="bi bi-search"></i> Cari</button></div>
</form>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th style="width:70px">Gambar</th>
                    <th>Nama Produk</th>
                    <th>Kategori</th>
                    <th class="text-end">Harga</th>
                    <th class="text-center">Stok</th>
                    <th class="text-center" style="width:150px">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($produk) === 0): ?>
                <tr><td colspan="6" class="text-center text-muted">Belum ada produk.</td></tr>
                <?php else: while ($p = mysqli_fetch_assoc($produk)): ?>
                <tr>
                    <td><img src="<?= e(gambar_url($p['gambar'])) ?>" class="thumb-admin" alt=""></td>
                    <td>
                        <div class="fw-semibold"><?= e($p['nama_produk']) ?></div>
                        <div class="small text-muted">PRD-<?= str_pad((int)$p['id_produk'], 4, '0', STR_PAD_LEFT) ?></div>
                    </td>
                    <td><?= e($p['nama_kategori']) ?></td>
                    <td class="text-end"><?= rupiah($p['harga']) ?></td>
                    <td class="text-center">
                        <span class="badge bg-<?= (int)$p['stok'] > 0 ? 'success' : 'danger' ?>"><?= (int)$p['stok'] ?></span>
                    </td>
                    <td class="text-center">
                        <a href="<?= BASE_URL ?>admin/produk_form.php?id=<?= (int)$p['id_produk'] ?>" class="btn btn-sm btn-outline-warning">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <form method="post" action="<?= BASE_URL ?>admin/produk_hapus.php" class="d-inline"
                              onsubmit="return confirm('Hapus produk ini?');">
                            <input type="hidden" name="id_produk" value="<?= (int)$p['id_produk'] ?>">
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
                <?php endwhile; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
