<?php
/**
 * =====================================================================
 * KUMPULAN FUNGSI BANTU (HELPER)
 * =====================================================================
 */

/** Escape output HTML (mencegah XSS) */
function e($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

/** Format angka menjadi Rupiah */
function rupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

/** Pindah halaman */
function redirect($url) {
    header('Location: ' . $url);
    exit;
}

/** Apakah user sudah login */
function is_login() {
    return isset($_SESSION['user_id']);
}

/** Apakah user yang login adalah admin */
function is_admin() {
    return is_login() && isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

/** Ambil data user yang sedang login (dari session) */
function current_user() {
    if (!is_login()) return null;
    return [
        'id_user' => $_SESSION['user_id'],
        'nama'    => $_SESSION['nama']  ?? '',
        'email'   => $_SESSION['email'] ?? '',
        'role'    => $_SESSION['role']  ?? '',
    ];
}

/** Wajib login, jika belum arahkan ke halaman login */
function require_login() {
    if (!is_login()) {
        set_flash('warning', 'Silakan login terlebih dahulu.');
        redirect(BASE_URL . 'auth/login.php');
    }
}

/** Wajib admin */
function require_admin() {
    require_login();
    if (!is_admin()) {
        set_flash('danger', 'Akses ditolak. Halaman khusus admin.');
        redirect(BASE_URL . 'index.php');
    }
}

/** Simpan pesan flash */
function set_flash($tipe, $pesan) {
    $_SESSION['flash'] = ['tipe' => $tipe, 'pesan' => $pesan];
}

/** Ambil & hapus pesan flash */
function get_flash() {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

/** URL gambar produk */
function gambar_url($gambar) {
    if (empty($gambar)) {
        return 'https://coresg-normal.trae.ai/api/ide/v1/text_to_image?prompt=badminton%20sport%20equipment%20on%20white%20background%20product%20photo&image_size=square';
    }
    if (preg_match('/^https?:\/\//i', $gambar)) {
        return $gambar;
    }
    return BASE_URL . 'assets/img/' . $gambar;
}

/** Jumlah total item di keranjang user */
function jumlah_keranjang($koneksi) {
    if (!is_login()) return 0;
    $id = (int)$_SESSION['user_id'];
    $q  = mysqli_query($koneksi, "SELECT COALESCE(SUM(jumlah),0) AS total FROM keranjang WHERE id_user = $id");
    if (!$q) return 0;
    $r = mysqli_fetch_assoc($q);
    return (int)$r['total'];
}

/** Buat kode pesanan unik, contoh: INV-20261214-1A2B */
function buat_kode_pesanan() {
    return 'INV-' . date('Ymd') . '-' . strtoupper(substr(md5(uniqid('', true)), 0, 4));
}

/** Label badge warna untuk status pesanan */
function badge_status($status) {
    $map = [
        'menunggu'   => 'warning',
        'diproses'   => 'info',
        'dikirim'    => 'primary',
        'selesai'    => 'success',
        'dibatalkan' => 'danger',
    ];
    return $map[$status] ?? 'secondary';
}
