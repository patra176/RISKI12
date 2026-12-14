<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (is_login()) {
    redirect(BASE_URL . 'index.php');
}

$error = '';
$input = ['nama' => '', 'email' => '', 'no_hp' => '', 'alamat' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input['nama']   = trim($_POST['nama'] ?? '');
    $input['email']  = trim($_POST['email'] ?? '');
    $input['no_hp']  = trim($_POST['no_hp'] ?? '');
    $input['alamat'] = trim($_POST['alamat'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $pass2 = $_POST['password2'] ?? '';

    if ($input['nama'] === '' || $input['email'] === '' || $pass === '') {
        $error = 'Nama, email, dan password wajib diisi.';
    } elseif (!filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (strlen($pass) < 6) {
        $error = 'Password minimal 6 karakter.';
    } elseif ($pass !== $pass2) {
        $error = 'Konfirmasi password tidak cocok.';
    } else {
        // Cek email sudah dipakai
        $stmt = mysqli_prepare($koneksi, "SELECT id_user FROM users WHERE email = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, 's', $input['email']);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        if (mysqli_stmt_num_rows($stmt) > 0) {
            $error = 'Email sudah terdaftar. Gunakan email lain.';
        }
        mysqli_stmt_close($stmt);

        if ($error === '') {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($koneksi, "INSERT INTO users (nama, email, password, role, no_hp, alamat) VALUES (?, ?, ?, 'pembeli', ?, ?)");
            mysqli_stmt_bind_param($stmt, 'sssss', $input['nama'], $input['email'], $hash, $input['no_hp'], $input['alamat']);
            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                set_flash('success', 'Registrasi berhasil. Silakan login.');
                redirect(BASE_URL . 'auth/login.php');
            } else {
                $error = 'Registrasi gagal. Coba lagi.';
            }
        }
    }
}

$judul_halaman = 'Daftar Akun';
include __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <h4 class="mb-3 text-center"><i class="bi bi-person-plus"></i> Daftar Akun Pembeli</h4>

                <?php if ($error): ?>
                <div class="alert alert-danger py-2"><?= e($error) ?></div>
                <?php endif; ?>

                <form method="post" action="">
                    <div class="mb-3">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text" name="nama" class="form-control" value="<?= e($input['nama']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" value="<?= e($input['email']) ?>" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Konfirmasi Password</label>
                            <input type="password" name="password2" class="form-control" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">No. HP</label>
                        <input type="text" name="no_hp" class="form-control" value="<?= e($input['no_hp']) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Alamat</label>
                        <textarea name="alamat" class="form-control" rows="2"><?= e($input['alamat']) ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Daftar</button>
                </form>

                <hr>
                <p class="text-center mb-0">Sudah punya akun? <a href="<?= BASE_URL ?>auth/login.php">Login</a></p>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
