<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

require_admin();

$error = '';
$edit_data = ['id_kategori' => 0, 'nama_kategori' => '', 'deskripsi' => ''];

// ---- Simpan (tambah / edit) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'simpan') {
    $id   = (int)($_POST['id_kategori'] ?? 0);
    $nama = trim($_POST['nama_kategori'] ?? '');
    $desk = trim($_POST['deskripsi'] ?? '');

    if ($nama === '') {
        $error = 'Nama kategori wajib diisi.';
        $edit_data = ['id_kategori' => $id, 'nama_kategori' => $nama, 'deskripsi' => $desk];
    } else {
        if ($id > 0) {
            $stmt = mysqli_prepare($koneksi, "UPDATE kategori SET nama_kategori = ?, deskripsi = ? WHERE id_kategori = ?");
            mysqli_stmt_bind_param($stmt, 'ssi', $nama, $desk, $id);
        } else {
            $stmt = mysqli_prepare($koneksi, "INSERT INTO kategori (nama_kategori, deskripsi) VALUES (?, ?)");
            mysqli_stmt_bind_param($stmt, 'ss', $nama, $desk);
        }
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        set_flash('success', $id > 0 ? 'Kategori diperbarui.' : 'Kategori ditambahkan.');
        redirect(BASE_URL . 'admin/kategori.php');
    }
}

// ---- Hapus ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'hapus') {
    $id = (int)($_POST['id_kategori'] ?? 0);

    $stmt = mysqli_prepare($koneksi, "SELECT COUNT(*) FROM produk WHERE id_kategori = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $jumlah_produk);
    mysqli_stmt_fetch($stmt);
    mysqli_stmt_close($stmt);

    if ($jumlah_produk > 0) {
        set_flash('warning', 'Kategori tidak dapat dihapus karena masih memiliki produk.');
    } else {
        $stmt = mysqli_prepare($koneksi, "DELETE FROM kategori WHERE id_kategori = ?");
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        set_flash('success', 'Kategori dihapus.');
    }
    redirect(BASE_URL . 'admin/kategori.php');
}

// ---- Mode edit ----
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = mysqli_prepare($koneksi, "SELECT * FROM kategori WHERE id_kategori = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if ($row) $edit_data = $row;
}

// ---- Daftar kategori + jumlah produk ----
$kategori = mysqli_query($koneksi,
    "SELECT k.*, (SELECT COUNT(*) FROM produk p WHERE p.id_kategori = k.id_kategori) AS jml_produk
     FROM kategori k ORDER BY k.nama_kategori");

$halaman_aktif = 'kategori';
$judul_halaman = 'Kelola Kategori';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/admin_nav.php';
?>

<h3 class="mb-4"><i class="bi bi-tags"></i> Kelola Kategori</h3>

<?php if ($error): ?>
<div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">
                <?= (int)$edit_data['id_kategori'] > 0 ? 'Edit Kategori' : 'Tambah Kategori' ?>
            </div>
            <div class="card-body">
                <form method="post" action="">
                    <input type="hidden" name="aksi" value="simpan">
                    <input type="hidden" name="id_kategori" value="<?= (int)$edit_data['id_kategori'] ?>">
                    <div class="mb-3">
                        <label class="form-label">Nama Kategori</label>
                        <input type="text" name="nama_kategori" class="form-control" value="<?= e($edit_data['nama_kategori']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Deskripsi</label>
                        <textarea name="deskripsi" class="form-control" rows="3"><?= e($edit_data['deskripsi']) ?></textarea>
                    </div>
                    <div class="d-grid gap-2">
                        <button class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
                        <?php if ((int)$edit_data['id_kategori'] > 0): ?>
                        <a href="<?= BASE_URL ?>admin/kategori.php" class="btn btn-outline-secondary">Batal Edit</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr><th>#</th><th>Nama Kategori</th><th>Deskripsi</th><th class="text-center">Produk</th><th class="text-center">Aksi</th></tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($kategori) === 0): ?>
                        <tr><td colspan="5" class="text-center text-muted">Belum ada kategori.</td></tr>
                        <?php else: $no = 1; while ($k = mysqli_fetch_assoc($kategori)): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td class="fw-semibold"><?= e($k['nama_kategori']) ?></td>
                            <td class="text-muted small"><?= e($k['deskripsi']) ?></td>
                            <td class="text-center"><span class="badge bg-secondary"><?= (int)$k['jml_produk'] ?></span></td>
                            <td class="text-center text-nowrap">
                                <a href="<?= BASE_URL ?>admin/kategori.php?edit=<?= (int)$k['id_kategori'] ?>" class="btn btn-sm btn-outline-warning"><i class="bi bi-pencil"></i></a>
                                <form method="post" action="" class="d-inline" onsubmit="return confirm('Hapus kategori ini?');">
                                    <input type="hidden" name="aksi" value="hapus">
                                    <input type="hidden" name="id_kategori" value="<?= (int)$k['id_kategori'] ?>">
                                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                        <?php endwhile; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
