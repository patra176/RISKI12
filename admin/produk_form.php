<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

require_admin();

$id      = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$edit    = false;
$error   = '';
$data = [
    'nama_produk' => '',
    'id_kategori' => '',
    'harga'       => '',
    'stok'        => '',
    'deskripsi'   => '',
    'gambar'      => '',
];

// ---- Jika mode edit, ambil data lama ----
if ($id > 0) {
    $stmt = mysqli_prepare($koneksi, "SELECT * FROM produk WHERE id_produk = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
    if (!$row) {
        set_flash('danger', 'Produk tidak ditemukan.');
        redirect(BASE_URL . 'admin/produk.php');
    }
    $edit = true;
    $data = $row;
}

// ---- Proses simpan ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data['nama_produk'] = trim($_POST['nama_produk'] ?? '');
    $data['id_kategori'] = (int)($_POST['id_kategori'] ?? 0);
    $data['harga']       = $_POST['harga'] ?? '';
    $data['stok']        = $_POST['stok'] ?? '';
    $data['deskripsi']   = trim($_POST['deskripsi'] ?? '');
    $gambar_url          = trim($_POST['gambar_url'] ?? '');

    if ($data['nama_produk'] === '') {
        $error = 'Nama produk wajib diisi.';
    } elseif ($data['id_kategori'] <= 0) {
        $error = 'Kategori wajib dipilih.';
    } elseif (!is_numeric($data['harga']) || $data['harga'] < 0) {
        $error = 'Harga harus berupa angka >= 0.';
    } elseif (!is_numeric($data['stok']) || $data['stok'] < 0) {
        $error = 'Stok harus berupa angka >= 0.';
    }

    // ---- Proses upload gambar ----
    $nama_gambar = $edit ? $data['gambar'] : null;

    if ($error === '' && !empty($_FILES['gambar_file']['name'])) {
        $dir = __DIR__ . '/../assets/img/uploads/';
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }
        $ext = strtolower(pathinfo($_FILES['gambar_file']['name'], PATHINFO_EXTENSION));
        $izin = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

        if (!in_array($ext, $izin)) {
            $error = 'Format gambar harus JPG, PNG, WEBP, atau GIF.';
        } elseif ($_FILES['gambar_file']['size'] > 2 * 1024 * 1024) {
            $error = 'Ukuran gambar maksimal 2 MB.';
        } else {
            $file_baru = 'uploads/' . uniqid('produk_') . '.' . $ext;
            if (move_uploaded_file($_FILES['gambar_file']['tmp_name'], __DIR__ . '/../assets/img/' . $file_baru)) {
                $nama_gambar = $file_baru;
            } else {
                $error = 'Gagal mengunggah gambar.';
            }
        }
    } elseif ($error === '' && $gambar_url !== '') {
        // Gunakan URL gambar manual
        $nama_gambar = $gambar_url;
    }

    if ($error === '') {
        $id_kat = $data['id_kategori'];
        $harga  = (float)$data['harga'];
        $stok   = (int)$data['stok'];

        if ($edit) {
            $stmt = mysqli_prepare($koneksi,
                "UPDATE produk SET id_kategori=?, nama_produk=?, deskripsi=?, harga=?, stok=?, gambar=? WHERE id_produk=?");
            mysqli_stmt_bind_param($stmt, 'isssisi',
                $id_kat, $data['nama_produk'], $data['deskripsi'], $harga, $stok, $nama_gambar, $id);
        } else {
            $stmt = mysqli_prepare($koneksi,
                "INSERT INTO produk (id_kategori, nama_produk, deskripsi, harga, stok, gambar) VALUES (?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, 'issdis',
                $id_kat, $data['nama_produk'], $data['deskripsi'], $harga, $stok, $nama_gambar);
        }

        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            set_flash('success', $edit ? 'Produk berhasil diperbarui.' : 'Produk berhasil ditambahkan.');
            redirect(BASE_URL . 'admin/produk.php');
        } else {
            $error = 'Gagal menyimpan produk: ' . mysqli_error($koneksi);
        }
    }
}

// Daftar kategori untuk dropdown
$kategori = mysqli_query($koneksi, "SELECT * FROM kategori ORDER BY nama_kategori");

$halaman_aktif = 'produk';
$judul_halaman = $edit ? 'Edit Produk' : 'Tambah Produk';
include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/admin_nav.php';
?>

<h3 class="mb-4"><i class="bi bi-<?= $edit ? 'pencil' : 'plus-lg' ?>"></i> <?= $edit ? 'Edit' : 'Tambah' ?> Produk</h3>

<?php if ($error): ?>
<div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<form method="post" action="" enctype="multipart/form-data">
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Nama Produk</label>
                        <input type="text" name="nama_produk" class="form-control" value="<?= e($data['nama_produk']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kategori</label>
                        <select name="id_kategori" class="form-select" required>
                            <option value="">-- Pilih Kategori --</option>
                            <?php while ($k = mysqli_fetch_assoc($kategori)): ?>
                            <option value="<?= (int)$k['id_kategori'] ?>" <?= (int)$data['id_kategori'] === (int)$k['id_kategori'] ? 'selected' : '' ?>>
                                <?= e($k['nama_kategori']) ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Harga (Rp)</label>
                            <input type="number" name="harga" class="form-control" value="<?= e($data['harga']) ?>" min="0" step="1000" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Stok</label>
                            <input type="number" name="stok" class="form-control" value="<?= e($data['stok']) ?>" min="0" required>
                        </div>
                    </div>
                    <div class="mb-0">
                        <label class="form-label">Deskripsi</label>
                        <textarea name="deskripsi" class="form-control" rows="4"><?= e($data['deskripsi']) ?></textarea>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <label class="form-label">Gambar Produk</label>
                    <?php if (!empty($data['gambar'])): ?>
                    <div class="mb-2 text-center">
                        <img src="<?= e(gambar_url($data['gambar'])) ?>" class="img-fluid rounded" style="max-height:160px" alt="preview">
                    </div>
                    <?php endif; ?>
                    <input type="file" name="gambar_file" class="form-control mb-2" accept="image/*">
                    <div class="small text-muted mb-2">atau masukkan URL gambar:</div>
                    <input type="text" name="gambar_url" class="form-control" placeholder="https://..." value="<?= e(preg_match('/^https?:/i', (string)$data['gambar']) ? $data['gambar'] : '') ?>">
                    <div class="form-text">Kosongkan jika tidak ingin mengubah gambar. Maks 2 MB.</div>
                </div>
            </div>

            <div class="d-grid gap-2 mt-3">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
                <a href="<?= BASE_URL ?>admin/produk.php" class="btn btn-outline-secondary">Batal</a>
            </div>
        </div>
    </div>
</form>

<?php include __DIR__ . '/../includes/footer.php'; ?>
