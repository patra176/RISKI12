-- =====================================================================
-- DATABASE (VERSI HOSTING INFINITYFREE)
-- Aplikasi : Marketplace Toko Alat-Alat Bulu Tangkis
-- ---------------------------------------------------------------------
-- Catatan: Pada InfinityFree database TIDAK dapat dibuat lewat file SQL.
-- Buat dulu database melalui menu "MySQL Databases", lalu pilih database
-- tersebut di phpMyAdmin, dan import file ini. (Tidak ada CREATE DATABASE
-- / USE agar import berhasil di hosting.)
-- =====================================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+07:00";

-- ---------------------------------------------------------------------
-- 1. TABEL USERS (pengguna: admin & pembeli)
-- ---------------------------------------------------------------------
CREATE TABLE `users` (
  `id_user`   INT(11)      NOT NULL AUTO_INCREMENT,
  `nama`      VARCHAR(100) NOT NULL,
  `email`     VARCHAR(100) NOT NULL,
  `password`  VARCHAR(255) NOT NULL,
  `role`      ENUM('admin','pembeli') NOT NULL DEFAULT 'pembeli',
  `no_hp`     VARCHAR(20)  DEFAULT NULL,
  `alamat`    TEXT         DEFAULT NULL,
  `created_at` TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_user`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 2. TABEL KATEGORI
-- ---------------------------------------------------------------------
CREATE TABLE `kategori` (
  `id_kategori`  INT(11)      NOT NULL AUTO_INCREMENT,
  `nama_kategori` VARCHAR(100) NOT NULL,
  `deskripsi`    TEXT         DEFAULT NULL,
  PRIMARY KEY (`id_kategori`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 3. TABEL PRODUK
-- ---------------------------------------------------------------------
CREATE TABLE `produk` (
  `id_produk`   INT(11)       NOT NULL AUTO_INCREMENT,
  `id_kategori` INT(11)       NOT NULL,
  `nama_produk` VARCHAR(150)  NOT NULL,
  `deskripsi`   TEXT          DEFAULT NULL,
  `harga`       DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `stok`        INT(11)       NOT NULL DEFAULT 0,
  `gambar`      VARCHAR(255)  DEFAULT NULL,
  `created_at`  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_produk`),
  KEY `fk_produk_kategori` (`id_kategori`),
  CONSTRAINT `fk_produk_kategori` FOREIGN KEY (`id_kategori`)
    REFERENCES `kategori` (`id_kategori`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 4. TABEL KERANJANG (cart item milik user)
-- ---------------------------------------------------------------------
CREATE TABLE `keranjang` (
  `id_keranjang` INT(11)   NOT NULL AUTO_INCREMENT,
  `id_user`      INT(11)   NOT NULL,
  `id_produk`    INT(11)   NOT NULL,
  `jumlah`       INT(11)   NOT NULL DEFAULT 1,
  `created_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_keranjang`),
  UNIQUE KEY `uq_keranjang_user_produk` (`id_user`,`id_produk`),
  KEY `fk_keranjang_user` (`id_user`),
  KEY `fk_keranjang_produk` (`id_produk`),
  CONSTRAINT `fk_keranjang_user` FOREIGN KEY (`id_user`)
    REFERENCES `users` (`id_user`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_keranjang_produk` FOREIGN KEY (`id_produk`)
    REFERENCES `produk` (`id_produk`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 5. TABEL PESANAN (header transaksi)
-- ---------------------------------------------------------------------
CREATE TABLE `pesanan` (
  `id_pesanan`      INT(11)       NOT NULL AUTO_INCREMENT,
  `id_user`         INT(11)       NOT NULL,
  `kode_pesanan`    VARCHAR(30)   NOT NULL,
  `tanggal_pesanan` DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `total_harga`     DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `status`          ENUM('menunggu','diproses','dikirim','selesai','dibatalkan')
                    NOT NULL DEFAULT 'menunggu',
  `nama_penerima`   VARCHAR(100)  NOT NULL,
  `no_hp`           VARCHAR(20)   NOT NULL,
  `alamat_kirim`    TEXT          NOT NULL,
  `catatan`         TEXT          DEFAULT NULL,
  PRIMARY KEY (`id_pesanan`),
  UNIQUE KEY `uq_pesanan_kode` (`kode_pesanan`),
  KEY `fk_pesanan_user` (`id_user`),
  CONSTRAINT `fk_pesanan_user` FOREIGN KEY (`id_user`)
    REFERENCES `users` (`id_user`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- 6. TABEL DETAIL_PESANAN (item transaksi)
-- ---------------------------------------------------------------------
CREATE TABLE `detail_pesanan` (
  `id_detail`    INT(11)       NOT NULL AUTO_INCREMENT,
  `id_pesanan`   INT(11)       NOT NULL,
  `id_produk`    INT(11)       NOT NULL,
  `nama_produk`  VARCHAR(150)  NOT NULL,
  `harga_satuan` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `jumlah`       INT(11)       NOT NULL DEFAULT 1,
  `subtotal`     DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id_detail`),
  KEY `fk_detail_pesanan` (`id_pesanan`),
  KEY `fk_detail_produk` (`id_produk`),
  CONSTRAINT `fk_detail_pesanan` FOREIGN KEY (`id_pesanan`)
    REFERENCES `pesanan` (`id_pesanan`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_detail_produk` FOREIGN KEY (`id_produk`)
    REFERENCES `produk` (`id_produk`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================================
-- DATA AWAL (SEED)
-- =====================================================================

-- Users  (admin  -> admin123 | pembeli -> pembeli123)
INSERT INTO `users` (`nama`,`email`,`password`,`role`,`no_hp`,`alamat`) VALUES
('Admin Toko','admin@bultang.com','$2y$10$F7TWApRdUckdY87.cLPLN.HUs.WQ3JuJkAMHvroBNT.hf4LkkiwC2','admin','081234567890','Jl. Olahraga No. 1, Jakarta'),
('Budi Pembeli','pembeli@bultang.com','$2y$10$O2Reb9pJqx0zEqU1Yu.DNedkvrtbKo1McpwU.0wm73DES4mZPIvNC','pembeli','089876543210','Jl. Merdeka No. 10, Bandung');

-- Kategori
INSERT INTO `kategori` (`id_kategori`,`nama_kategori`,`deskripsi`) VALUES
(1,'Raket','Berbagai merek raket bulu tangkis untuk pemula hingga profesional'),
(2,'Shuttlecock','Kok bulu tangkis kualitas turnamen'),
(3,'Sepatu','Sepatu badminton dengan bantalan dan grip terbaik'),
(4,'Aksesoris','Senar, grip, dan perlengkapan pendukung lainnya'),
(5,'Tas & Perlengkapan','Tas raket, net, dan perlengkapan lapangan');

-- Produk (gambar memakai URL generator gambar)
INSERT INTO `produk` (`id_kategori`,`nama_produk`,`deskripsi`,`harga`,`stok`,`gambar`) VALUES
(1,'Raket Yonex Astrox 88D Pro','Raket head-heavy untuk pemain offensive. Rangka graphite berteknologi Rotational Generator System.',1850000.00,12,'https://coresg-normal.trae.ai/api/ide/v1/text_to_image?prompt=professional%20badminton%20racket%20dark%20blue%20and%20red%20product%20photo%20on%20clean%20white%20background%20studio%20lighting&image_size=square'),
(1,'Raket Victor Thruster K Falcon','Raket seimbang dengan shaft stiff, cocok untuk smash tajam dan kontrol presisi.',1250000.00,8,'https://coresg-normal.trae.ai/api/ide/v1/text_to_image?prompt=badminton%20racket%20black%20and%20gold%20product%20photo%20on%20white%20background%20studio%20lighting&image_size=square'),
(2,'Shuttlecock Yonex Aerosensa 30','Kok bulu angsa kelas turnamen, 12 pcs per tube, jalur terbang stabil.',285000.00,40,'https://coresg-normal.trae.ai/api/ide/v1/text_to_image?prompt=tube%20of%20white%20feather%20shuttlecocks%20product%20photo%20on%20white%20background%20studio%20lighting&image_size=square'),
(2,'Shuttlecock Li-Ning A+60','Kok latihan tahan lama dengan bulu berkualitas, 12 pcs per tube.',195000.00,55,'https://coresg-normal.trae.ai/api/ide/v1/text_to_image?prompt=tube%20of%20shuttlecocks%20white%20feather%20product%20photo%20on%20white%20background%20studio%20lighting&image_size=square'),
(3,'Sepatu Yonex Power Cushion 65Z3','Sepatu badminton dengan Power Cushion+, ringan dan responsif untuk permainan cepat.',1150000.00,15,'https://coresg-normal.trae.ai/api/ide/v1/text_to_image?prompt=court%20badminton%20shoes%20white%20and%20blue%20product%20photo%20on%20white%20background%20studio%20lighting&image_size=square'),
(3,'Sepatu Li-Ning Saga Lite','Sepatu badminton ringan dengan sol karet anti-slip, nyaman untuk pemula.',850000.00,10,'https://coresg-normal.trae.ai/api/ide/v1/text_to_image?prompt=court%20sports%20shoes%20black%20and%20red%20product%20photo%20on%20white%20background%20studio%20lighting&image_size=square'),
(4,'Grip Yonex Super Grap','Grip raket bertekstur lembut, daya serap keringat tinggi, isi 3 pcs.',45000.00,120,'https://coresg-normal.trae.ai/api/ide/v1/text_to_image?prompt=roll%20of%20badminton%20racket%20grip%20tape%20product%20photo%20on%20white%20background%20studio%20lighting&image_size=square'),
(4,'Senar Yonex BG65','Senar raket multifilament 0.70mm, daya tahan tinggi, isi 1 set.',55000.00,90,'https://coresg-normal.trae.ai/api/ide/v1/text_to_image?prompt=coil%20of%20badminton%20string%20product%20photo%20on%20white%20background%20studio%20lighting&image_size=square'),
(5,'Tas Raket Yonex Tournament','Tas raket kapasitas 6 raket dengan kompartemen sepatu.',650000.00,7,'https://coresg-normal.trae.ai/api/ide/v1/text_to_image?prompt=badminton%20racket%20bag%20black%20product%20photo%20on%20white%20background%20studio%20lighting&image_size=square'),
(5,'Net Bulu Tangkis Standar','Net bulu tangkis nylon dengan jaring kuat, panjang 6,1 meter.',320000.00,20,'https://coresg-normal.trae.ai/api/ide/v1/text_to_image?prompt=badminton%20net%20with%20posts%20product%20photo%20on%20white%20background%20studio%20lighting&image_size=square');
