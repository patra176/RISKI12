<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

require_login();
$id_user = (int)$_SESSION['user_id'];

$stmt = mysqli_prepare($koneksi,
    "SELECT * FROM pesanan WHERE id_user = ? ORDER BY tanggal_pesanan DESC");
mysqli_stmt_bind_param($stmt, 'i', $id_user);
mysqli_stmt_execute($stmt);
$pesanan = mysqli_stmt_get_result($stmt);

$judul_halaman = 'Pesanan Saya';
include __DIR__ . '/includes/header.php';
?>

<h3 class="mb-4"><i class="bi bi-receipt"></i> Pesanan Saya</h3>

<?php if (mysqli_num_rows($pesanan) === 0): ?>
<div class="alert alert-info">
    Belum ada pesanan. <a href="<?= BASE_URL ?>index.php">Mulai belanja</a>.
</div>
<?php else: ?>
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Kode Pesanan</th>
                    <th>Tanggal</th>
                    <th class="text-end">Total</th>
                    <th class="text-center">Status</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($p = mysqli_fetch_assoc($pesanan)): ?>
                <tr>
                    <td class="fw-semibold"><?= e($p['kode_pesanan']) ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($p['tanggal_pesanan'])) ?></td>
                    <td class="text-end"><?= rupiah($p['total_harga']) ?></td>
                    <td class="text-center">
                        <span class="badge bg-<?= badge_status($p['status']) ?>"><?= e(ucfirst($p['status'])) ?></span>
                    </td>
                    <td class="text-center">
                        <a href="<?= BASE_URL ?>pesanan_detail.php?id=<?= (int)$p['id_pesanan'] ?>" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-eye"></i> Detail
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
