<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (is_login()) {
    redirect(BASE_URL . 'index.php');
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    if ($email === '' || $pass === '') {
        $error = 'Email dan password wajib diisi.';
    } else {
        $stmt = mysqli_prepare($koneksi, "SELECT id_user, nama, email, password, role FROM users WHERE email = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);
        $hasil = mysqli_stmt_get_result($stmt);
        $u = mysqli_fetch_assoc($hasil);
        mysqli_stmt_close($stmt);

        if ($u && password_verify($pass, $u['password'])) {
            $_SESSION['user_id'] = $u['id_user'];
            $_SESSION['nama']    = $u['nama'];
            $_SESSION['email']   = $u['email'];
            $_SESSION['role']    = $u['role'];
            set_flash('success', 'Selamat datang, ' . $u['nama'] . '!');
            redirect(BASE_URL . ($u['role'] === 'admin' ? 'admin/index.php' : 'index.php'));
        } else {
            $error = 'Email atau password salah.';
        }
    }
}

$judul_halaman = 'Login';
include __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <h4 class="mb-3 text-center"><i class="bi bi-box-arrow-in-right"></i> Login</h4>

                <?php if ($error): ?>
                <div class="alert alert-danger py-2"><?= e($error) ?></div>
                <?php endif; ?>

                <form method="post" action="">
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" value="<?= e($email) ?>" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Masuk</button>
                </form>

                <hr>
                <p class="text-center mb-1">Belum punya akun? <a href="<?= BASE_URL ?>auth/register.php">Daftar di sini</a></p>
                <div class="alert alert-light border small mb-0 mt-3">
                    <strong>Akun demo:</strong><br>
                    Admin &nbsp;: admin@bultang.com / admin123<br>
                    Pembeli : pembeli@bultang.com / pembeli123
                </div>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
