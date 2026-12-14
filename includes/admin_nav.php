<?php
if (!defined('BASE_URL')) {
    require_once __DIR__ . '/../config/database.php';
}
$halaman_aktif = $halaman_aktif ?? '';
?>
<ul class="nav nav-pills mb-4 flex-wrap gap-2">
    <li class="nav-item">
        <a class="nav-link <?= $halaman_aktif === 'dashboard' ? 'active' : 'bg-white border' ?>" href="<?= BASE_URL ?>admin/index.php">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $halaman_aktif === 'produk' ? 'active' : 'bg-white border' ?>" href="<?= BASE_URL ?>admin/produk.php">
            <i class="bi bi-box-seam"></i> Produk
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $halaman_aktif === 'kategori' ? 'active' : 'bg-white border' ?>" href="<?= BASE_URL ?>admin/kategori.php">
            <i class="bi bi-tags"></i> Kategori
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $halaman_aktif === 'pesanan' ? 'active' : 'bg-white border' ?>" href="<?= BASE_URL ?>admin/pesanan.php">
            <i class="bi bi-receipt"></i> Pesanan
        </a>
    </li>
</ul>
