<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

require_login();
$id_user = (int)$_SESSION['user_id'];

// ---- Ambil isi keranjang ----
$stmt = mysqli_prepare($koneksi,
    "SELECT k.id_keranjang, k.jumlah, p.id_produk, p.nama_produk, p.harga, p.stok
     FROM keranjang k JOIN produk p ON p.id_produk = k.id_produk
     WHERE k.id_user = ?");
mysqli_stmt_bind_param($stmt, 'i', $id_user);
mysqli_stmt_execute($stmt);
$hasil = mysqli_stmt_get_result($stmt);

$baris = [];
$total = 0;
while ($r = mysqli_fetch_assoc($hasil)) {
    $baris[] = $r;
    $total  += $r['harga'] * $r['jumlah'];
}

if (empty($baris)) {
    set_flash('warning', 'Keranjang kosong, tidak bisa checkout.');
    redirect(BASE_URL . 'index.php');
}

$error = '';
// Nilai default form (prefill dari profil user)
$form = [
    'nama_penerima' => $_SESSION['nama'] ?? '',
    'no_hp'         => '',
    'alamat_kirim'  => '',
    'catatan'       => '',
];

// Ambil data profil untuk prefill
$stmt = mysqli_prepare($koneksi, "SELECT no_hp, alamat FROM users WHERE id_user = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, 'i', $id_user);
mysqli_stmt_execute($stmt);
if ($u = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))) {
    $form['no_hp']        = $u['no_hp'];
    $form['alamat_kirim'] = $u['alamat'];
}
mysqli_stmt_close($stmt);

// ---- Proses checkout ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['nama_penerima'] = trim($_POST['nama_penerima'] ?? '');
    $form['no_hp']         = trim($_POST['no_hp'] ?? '');
    $form['alamat_kirim']  = trim($_POST['alamat_kirim'] ?? '');
    $form['catatan']       = trim($_POST['catatan'] ?? '');

    if ($form['nama_penerima'] === '' || $form['no_hp'] === '' || $form['alamat_kirim'] === '') {
        $error = 'Nama penerima, no. HP, dan alamat wajib diisi.';
    } else {
        // Validasi ulang stok
        foreach ($baris as $r) {
            if ($r['jumlah'] > (int)$r['stok']) {
                $error = 'Stok produk "' . $r['nama_produk'] . '" tidak mencukupi.';
                break;
            }
        }

        if ($error === '') {
            mysqli_begin_transaction($koneksi);
            try {
                $kode = buat_kode_pesanan();

                // 1) Simpan header pesanan
                $stmt = mysqli_prepare($koneksi,
                    "INSERT INTO pesanan (id_user, kode_pesanan, total_harga, status, nama_penerima, no_hp, alamat_kirim, catatan)
                     VALUES (?, ?, ?, 'menunggu', ?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt, 'isdssss',
                    $id_user, $kode, $total,
                    $form['nama_penerima'], $form['no_hp'], $form['alamat_kirim'], $form['catatan']);
                mysqli_stmt_execute($stmt);
                $id_pesanan = mysqli_insert_id($koneksi);
                mysqli_stmt_close($stmt);

                // 2) Simpan detail + kurangi stok
                foreach ($baris as $r) {
                    $subtotal = $r['harga'] * $r['jumlah'];

                    $stmt = mysqli_prepare($koneksi,
                        "INSERT INTO detail_pesanan (id_pesanan, id_produk, nama_produk, harga_satuan, jumlah, subtotal)
                         VALUES (?, ?, ?, ?, ?, ?)");
                    mysqli_stmt_bind_param($stmt, 'iisdid',
                        $id_pesanan, $r['id_produk'], $r['nama_produk'],
                        $r['harga'], $r['jumlah'], $subtotal);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);

                    $stmt = mysqli_prepare($koneksi, "UPDATE produk SET stok = stok - ? WHERE id_produk = ?");
                    mysqli_stmt_bind_param($stmt, 'ii', $r['jumlah'], $r['id_produk']);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                }

                // 3) Kosongkan keranjang
                $stmt = mysqli_prepare($koneksi, "DELETE FROM keranjang WHERE id_user = ?");
                mysqli_stmt_bind_param($stmt, 'i', $id_user);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                mysqli_commit($koneksi);

                set_flash('success', 'Pesanan berhasil dibuat. Kode pesanan: ' . $kode);
                redirect(BASE_URL . 'pesanan_detail.php?id=' . $id_pesanan);
            } catch (Throwable $ex) {
                mysqli_rollback($koneksi);
                $error = 'Gagal menyimpan pesanan: ' . $ex->getMessage();
            }
        }
    }
}

$judul_halaman = 'Checkout';
include __DIR__ . '/includes/header.php';
?>

<h3 class="mb-4"><i class="bi bi-credit-card"></i> Checkout Pesanan</h3>

<?php if ($error): ?>
<div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<form method="post" action="">
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold">Data Pengiriman</div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Nama Penerima</label>
                        <input type="text" name="nama_penerima" class="form-control" value="<?= e($form['nama_penerima']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">No. HP</label>
                        <input type="text" name="no_hp" class="form-control" value="<?= e($form['no_hp']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Alamat Lengkap</label>
                        <textarea name="alamat_kirim" class="form-control" rows="3" required><?= e($form['alamat_kirim']) ?></textarea>
                    </div>
                    <div class="mb-0">
                        <label class="form-label">Catatan (opsional)</label>
                        <textarea name="catatan" class="form-control" rows="2" placeholder="Contoh: tolong dikemas rapi"><?= e($form['catatan']) ?></textarea>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold">Ringkasan Pesanan</div>
                <ul class="list-group list-group-flush">
                    <?php foreach ($baris as $r): ?>
                    <li class="list-group-item d-flex justify-content-between">
                        <span><?= e($r['nama_produk']) ?> <span class="text-muted">x<?= (int)$r['jumlah'] ?></span></span>
                        <span><?= rupiah($r['harga'] * $r['jumlah']) ?></span>
                    </li>
                    <?php endforeach; ?>
                    <li class="list-group-item d-flex justify-content-between fw-bold">
                        <span>Total</span>
                        <span class="text-danger"><?= rupiah($total) ?></span>
                    </li>
                </ul>
                <div class="card-body">
                    <button type="submit" class="btn btn-success w-100">
                        <i class="bi bi-check2-circle"></i> Buat Pesanan
                    </button>
                    <a href="<?= BASE_URL ?>keranjang.php" class="btn btn-outline-secondary w-100 mt-2">
                        <i class="bi bi-arrow-left"></i> Kembali ke Keranjang
                    </a>
                </div>
            </div>
        </div>
    </div>
</form>

<?php include __DIR__ . '/includes/footer.php'; ?>
