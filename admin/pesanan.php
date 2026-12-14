<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

require_admin();

$status = $_GET['status'] ?? '';
$semua_status = ['menunggu', 'diproses', 'dikirim', 'selesai', 'dibatalkan'];

$sql = "SELECT p.*, u.nama AS nama_pembeli,
               (SELECT COUNT(*) FROM detail_pesanan d WHERE d.id_pesanan = p.id_pesanan) AS jml_item
        FROM pesanan p JOIN users u ON u.id_user = p.id_user";
$params = [];
$types  = '';
if (in_array($status, $semua_status, true)) {
    $sql .= " WHERE p.status = ?";
    $params[] = $status;
    $types .= 's';
}
$sql .= " ORDER BY p.tanggal_pesanan DESC";

$stmt = mysqli_prepare($koneksi, $sql);
if ($params) mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$pesanan = mysqli_stmt_get_result($stmt);

$halaman_aktif = 'pesanan';
$judul_halaman = 'Kelola Pesanan';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/admin_nav.php';
?>

<h3 class="mb-4"><i class="bi bi-receipt"></i> Kelola Pesanan</h3>

<ul class="nav nav-pills mb-3 gap-2">
    <li class="nav-item"><a class="nav-link <?= $status === '' ? 'active' : 'bg-white border' ?>" href="?">Semua</a></li>
    <?php foreach ($semua_status as $s): ?>
    <li class="nav-item">
        <a class="nav-link <?= $status === $s ? 'active' : 'bg-white border' ?>" href="?status=<?= $s ?>"><?= ucfirst($s) ?></a>
    </li>
    <?php endforeach; ?>
</ul>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Kode Pesanan</th><th>Pembeli</th><th>Tanggal</th>
                    <th class="text-center">Item</th><th class="text-end">Total</th>
                    <th class="text-center">Status</th><th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($pesanan) === 0): ?>
                <tr><td colspan="7" class="text-center text-muted">Tidak ada pesanan.</td></tr>
                <?php else: while ($p = mysqli_fetch_assoc($pesanan)): ?>
                <tr>
                    <td class="fw-semibold"><?= e($p['kode_pesanan']) ?></td>
                    <td><?= e($p['nama_pembeli']) ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($p['tanggal_pesanan'])) ?></td>
                    <td class="text-center"><?= (int)$p['jml_item'] ?></td>
                    <td class="text-end"><?= rupiah($p['total_harga']) ?></td>
                    <td class="text-center"><span class="badge bg-<?= badge_status($p['status']) ?>"><?= e(ucfirst($p['status'])) ?></span></td>
                    <td class="text-center">
                        <a href="<?= BASE_URL ?>pesanan_detail.php?id=<?= (int)$p['id_pesanan'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i> Detail</a>
                    </td>
                </tr>
                <?php endwhile; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
