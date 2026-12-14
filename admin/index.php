<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

require_admin();

// ---- Statistik ----
function hitung($koneksi, $sql) {
    $q = mysqli_query($koneksi, $sql);
    $r = $q ? mysqli_fetch_row($q) : [0];
    return $r[0];
}

$total_produk   = hitung($koneksi, "SELECT COUNT(*) FROM produk");
$total_kategori = hitung($koneksi, "SELECT COUNT(*) FROM kategori");
$total_pesanan  = hitung($koneksi, "SELECT COUNT(*) FROM pesanan");
$total_pembeli  = hitung($koneksi, "SELECT COUNT(*) FROM users WHERE role = 'pembeli'");
$pendapatan     = hitung($koneksi, "SELECT COALESCE(SUM(total_harga),0) FROM pesanan WHERE status <> 'dibatalkan'");
$pesanan_baru   = hitung($koneksi, "SELECT COUNT(*) FROM pesanan WHERE status = 'menunggu'");

// ---- Pesanan terbaru ----
$recent = mysqli_query($koneksi,
    "SELECT p.*, u.nama AS nama_pembeli
     FROM pesanan p JOIN users u ON u.id_user = p.id_user
     ORDER BY p.tanggal_pesanan DESC LIMIT 5");

$halaman_aktif = 'dashboard';
$judul_halaman = 'Dashboard Admin';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/admin_nav.php';
?>

<h3 class="mb-4"><i class="bi bi-speedometer2"></i> Dashboard Admin</h3>

<div class="row g-3 mb-4">
    <div class="col-md-4 col-lg-2">
        <div class="card stat-card bg-primary p-3">
            <div class="d-flex justify-content-between">
                <div><div class="small">Produk</div><div class="stat-angka"><?= $total_produk ?></div></div>
                <div class="stat-ikon"><i class="bi bi-box-seam"></i></div>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-lg-2">
        <div class="card stat-card bg-secondary p-3">
            <div class="d-flex justify-content-between">
                <div><div class="small">Kategori</div><div class="stat-angka"><?= $total_kategori ?></div></div>
                <div class="stat-ikon"><i class="bi bi-tags"></i></div>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-lg-2">
        <div class="card stat-card bg-info p-3">
            <div class="d-flex justify-content-between">
                <div><div class="small">Pesanan</div><div class="stat-angka"><?= $total_pesanan ?></div></div>
                <div class="stat-ikon"><i class="bi bi-receipt"></i></div>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-lg-2">
        <div class="card stat-card bg-warning p-3">
            <div class="d-flex justify-content-between">
                <div><div class="small">Menunggu</div><div class="stat-angka"><?= $pesanan_baru ?></div></div>
                <div class="stat-ikon"><i class="bi bi-hourglass-split"></i></div>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-lg-2">
        <div class="card stat-card bg-success p-3">
            <div class="d-flex justify-content-between">
                <div><div class="small">Pembeli</div><div class="stat-angka"><?= $total_pembeli ?></div></div>
                <div class="stat-ikon"><i class="bi bi-people"></i></div>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-lg-2">
        <div class="card stat-card bg-dark p-3">
            <div class="d-flex justify-content-between">
                <div><div class="small">Pendapatan</div><div class="stat-angka" style="font-size:1.05rem"><?= rupiah($pendapatan) ?></div></div>
                <div class="stat-ikon"><i class="bi bi-cash-stack"></i></div>
            </div>
        </div>
    </div>
</div>

<div class="d-flex justify-content-between align-items-center">
    <h5 class="mb-3">Pesanan Terbaru</h5>
    <a href="<?= BASE_URL ?>admin/pesanan.php" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Kode</th><th>Pembeli</th><th>Tanggal</th>
                    <th class="text-end">Total</th><th class="text-center">Status</th><th></th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($recent) === 0): ?>
                <tr><td colspan="6" class="text-center text-muted">Belum ada pesanan.</td></tr>
                <?php else: while ($p = mysqli_fetch_assoc($recent)): ?>
                <tr>
                    <td class="fw-semibold"><?= e($p['kode_pesanan']) ?></td>
                    <td><?= e($p['nama_pembeli']) ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($p['tanggal_pesanan'])) ?></td>
                    <td class="text-end"><?= rupiah($p['total_harga']) ?></td>
                    <td class="text-center"><span class="badge bg-<?= badge_status($p['status']) ?>"><?= e(ucfirst($p['status'])) ?></span></td>
                    <td class="text-end"><a href="<?= BASE_URL ?>pesanan_detail.php?id=<?= (int)$p['id_pesanan'] ?>" class="btn btn-sm btn-outline-primary">Detail</a></td>
                </tr>
                <?php endwhile; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
