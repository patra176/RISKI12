<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

require_login();
$id_user = (int)$_SESSION['user_id'];
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = mysqli_prepare($koneksi,
    "SELECT p.*, u.nama AS nama_pembeli, u.email
     FROM pesanan p JOIN users u ON u.id_user = p.id_user
     WHERE p.id_pesanan = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$pesanan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$pesanan) {
    set_flash('danger', 'Pesanan tidak ditemukan.');
    redirect(BASE_URL . 'pesanan_saya.php');
}

// Hanya pemilik pesanan atau admin yang boleh melihat
if ((int)$pesanan['id_user'] !== $id_user && !is_admin()) {
    set_flash('danger', 'Anda tidak berhak melihat pesanan ini.');
    redirect(BASE_URL . 'pesanan_saya.php');
}

$stmt = mysqli_prepare($koneksi,
    "SELECT * FROM detail_pesanan WHERE id_pesanan = ? ORDER BY id_detail");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$detail = mysqli_stmt_get_result($stmt);

$judul_halaman = 'Detail Pesanan ' . $pesanan['kode_pesanan'];
include __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0"><i class="bi bi-receipt"></i> Detail Pesanan</h3>
    <a href="<?= is_admin() ? BASE_URL . 'admin/pesanan.php' : BASE_URL . 'pesanan_saya.php' ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left"></i> Kembali
    </a>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Informasi Pesanan</div>
            <ul class="list-group list-group-flush">
                <li class="list-group-item d-flex justify-content-between"><span>Kode</span><strong><?= e($pesanan['kode_pesanan']) ?></strong></li>
                <li class="list-group-item d-flex justify-content-between"><span>Tanggal</span><span><?= date('d/m/Y H:i', strtotime($pesanan['tanggal_pesanan'])) ?></span></li>
                <li class="list-group-item d-flex justify-content-between">
                    <span>Status</span>
                    <span class="badge bg-<?= badge_status($pesanan['status']) ?>"><?= e(ucfirst($pesanan['status'])) ?></span>
                </li>
                <li class="list-group-item"><span class="text-muted d-block">Pembeli</span><?= e($pesanan['nama_pembeli']) ?> (<?= e($pesanan['email']) ?>)</li>
                <li class="list-group-item"><span class="text-muted d-block">Penerima</span><?= e($pesanan['nama_penerima']) ?> &middot; <?= e($pesanan['no_hp']) ?></li>
                <li class="list-group-item"><span class="text-muted d-block">Alamat Kirim</span><?= nl2br(e($pesanan['alamat_kirim'])) ?></li>
                <?php if (!empty($pesanan['catatan'])): ?>
                <li class="list-group-item"><span class="text-muted d-block">Catatan</span><?= nl2br(e($pesanan['catatan'])) ?></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Item Pesanan</div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Produk</th>
                            <th class="text-end">Harga</th>
                            <th class="text-center">Qty</th>
                            <th class="text-end">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($d = mysqli_fetch_assoc($detail)): ?>
                        <tr>
                            <td><?= e($d['nama_produk']) ?></td>
                            <td class="text-end"><?= rupiah($d['harga_satuan']) ?></td>
                            <td class="text-center"><?= (int)$d['jumlah'] ?></td>
                            <td class="text-end"><?= rupiah($d['subtotal']) ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="3" class="text-end">Total</th>
                            <th class="text-end text-danger"><?= rupiah($pesanan['total_harga']) ?></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <?php if (is_admin()): ?>
        <div class="card border-0 shadow-sm mt-3">
            <div class="card-body">
                <form method="post" action="<?= BASE_URL ?>admin/pesanan_status.php" class="row g-2 align-items-end">
                    <input type="hidden" name="id_pesanan" value="<?= (int)$pesanan['id_pesanan'] ?>">
                    <div class="col-md-6">
                        <label class="form-label">Ubah Status Pesanan</label>
                        <select name="status" class="form-select">
                            <?php foreach (['menunggu','diproses','dikirim','selesai','dibatalkan'] as $s): ?>
                            <option value="<?= $s ?>" <?= $pesanan['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4 d-grid">
                        <button class="btn btn-primary"><i class="bi bi-save"></i> Simpan Status</button>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
