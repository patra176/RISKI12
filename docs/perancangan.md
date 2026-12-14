# Perancangan Sistem — Aplikasi Web Marketplace "Toko Alat-Alat Bulu Tangkis"

> Mata kuliah / Studi Kasus: Perancangan & Pembangunan Aplikasi Web Marketplace
> Teknologi: **PHP Native, MySQLi, Bootstrap 5**

---

## A. Analisis dan Perancangan Sistem

### a. Identifikasi Entitas

Aplikasi ini melibatkan minimal **6 entitas** utama:

| No | Entitas | Deskripsi |
|----|----------------------------|-----------|
| 1 | **Users** (Pengguna) | Menyimpan data pengguna aplikasi, baik **admin/penjual** (mengelola produk) maupun **pembeli** (melakukan pemesanan). |
| 2 | **Kategori** | Mengelompokkan produk (mis. Raket, Shuttlecock, Sepatu, Aksesoris, Tas & Perlengkapan). |
| 3 | **Produk** | Barang yang ditawarkan penjual: nama, deskripsi, harga, stok, gambar, dan kategori. |
| 4 | **Keranjang** | Menyimpan produk yang dipilih pembeli sebelum melakukan checkout. |
| 5 | **Pesanan** | Data header transaksi pemesanan: kode pesanan, tanggal, total, status, dan data pengiriman. |
| 6 | **Detail Pesanan** | Rincian item (produk) pada setiap pesanan beserta harga saat transaksi dan jumlahnya. |

### b. Rancangan Database Relasional

Nama database: **`db_marketplace_bultang`**

#### 1) Tabel `users`
| Atribut | Tipe | Keterangan |
|--------------|-----------------------|---------------------|
| id_user | INT (PK, AI) | Primary Key |
| nama | VARCHAR(100) | Nama pengguna |
| email | VARCHAR(100) UNIQUE | Login identifier |
| password | VARCHAR(255) | Hash bcrypt |
| role | ENUM('admin','pembeli')| Hak akses |
| no_hp | VARCHAR(20) | Nomor HP |
| alamat | TEXT | Alamat |
| created_at | TIMESTAMP | Waktu dibuat |

#### 2) Tabel `kategori`
| Atribut | Tipe | Keterangan |
|---------------|--------------|-----------------|
| id_kategori | INT (PK, AI) | Primary Key |
| nama_kategori | VARCHAR(100) | Nama kategori |
| deskripsi | TEXT | Keterangan |

#### 3) Tabel `produk`
| Atribut | Tipe | Keterangan |
|-------------|----------------|--------------------|
| id_produk | INT (PK, AI) | Primary Key |
| **id_kategori** | INT (**FK**) | → `kategori.id_kategori` |
| nama_produk | VARCHAR(150) | Nama produk |
| deskripsi | TEXT | Deskripsi |
| harga | DECIMAL(12,2) | Harga satuan |
| stok | INT | Jumlah stok |
| gambar | VARCHAR(255) | Nama file / URL gambar |
| created_at | TIMESTAMP | Waktu dibuat |

#### 4) Tabel `keranjang`
| Atribut | Tipe | Keterangan |
|----------------|-------------|----------------------|
| id_keranjang | INT (PK, AI) | Primary Key |
| **id_user** | INT (**FK**) | → `users.id_user` |
| **id_produk** | INT (**FK**) | → `produk.id_produk` |
| jumlah | INT | Kuantitas |
| created_at | TIMESTAMP | Waktu ditambahkan |

> Constraint unik `(id_user, id_produk)` mencegah produk yang sama masuk dua kali (akan di-update jumlahnya).

#### 5) Tabel `pesanan`
| Atribut | Tipe | Keterangan |
|-------------------|-----------------------------------------------|-------------------|
| id_pesanan | INT (PK, AI) | Primary Key |
| **id_user** | INT (**FK**) | → `users.id_user` |
| kode_pesanan | VARCHAR(30) UNIQUE | Nomor invoice |
| tanggal_pesanan | DATETIME | Waktu transaksi |
| total_harga | DECIMAL(12,2) | Total pembayaran |
| status | ENUM('menunggu','diproses','dikirim','selesai','dibatalkan') | Status |
| nama_penerima | VARCHAR(100) | Nama penerima |
| no_hp | VARCHAR(20) | HP penerima |
| alamat_kirim | TEXT | Alamat kirim |
| catatan | TEXT | Catatan (opsional) |

#### 6) Tabel `detail_pesanan`
| Atribut | Tipe | Keterangan |
|----------------|----------------|--------------------|
| id_detail | INT (PK, AI) | Primary Key |
| **id_pesanan** | INT (**FK**) | → `pesanan.id_pesanan` |
| **id_produk** | INT (**FK**) | → `produk.id_produk` |
| nama_produk | VARCHAR(150) | Snapshot nama produk |
| harga_satuan | DECIMAL(12,2) | Harga saat transaksi |
| jumlah | INT | Kuantitas |
| subtotal | DECIMAL(12,2) | harga × jumlah |

#### Hubungan Antar-Tabel (Kardinalitas)
| Relasi | Kardinalitas | Keterangan |
|--------|--------------|------------|
| `kategori` → `produk` | 1 : N | Satu kategori punya banyak produk |
| `users` → `produk` (via admin) | 1 : N | Admin mengelola banyak produk |
| `users` → `keranjang` | 1 : N | Satu pembeli punya banyak item keranjang |
| `produk` → `keranjang` | 1 : N | Satu produk dapat ada di banyak keranjang |
| `users` → `pesanan` | 1 : N | Satu pembeli punya banyak pesanan |
| `pesanan` → `detail_pesanan` | 1 : N | Satu pesanan punya banyak rincian item |
| `produk` → `detail_pesanan` | 1 : N | Satu produk dapat muncul di banyak detail pesanan |

### c. ERD (Entity Relationship Diagram)

```mermaid
erDiagram
    USERS ||--o{ KERANJANG : "owns"
    USERS ||--o{ PESANAN : "makes"
    KATEGORI ||--o{ PRODUK : "has"
    PRODUK ||--o{ KERANJANG : "added_to"
    PESANAN ||--o{ DETAIL_PESANAN : "contains"
    PRODUK ||--o{ DETAIL_PESANAN : "listed_in"

    USERS {
        int id_user PK
        varchar nama
        varchar email UK
        varchar password
        enum role
        varchar no_hp
        text alamat
        timestamp created_at
    }
    KATEGORI {
        int id_kategori PK
        varchar nama_kategori
        text deskripsi
    }
    PRODUK {
        int id_produk PK
        int id_kategori FK
        varchar nama_produk
        text deskripsi
        decimal harga
        int stok
        varchar gambar
        timestamp created_at
    }
    KERANJANG {
        int id_keranjang PK
        int id_user FK
        int id_produk FK
        int jumlah
        timestamp created_at
    }
    PESANAN {
        int id_pesanan PK
        int id_user FK
        varchar kode_pesanan UK
        datetime tanggal_pesanan
        decimal total_harga
        enum status
        varchar nama_penerima
        varchar no_hp
        text alamat_kirim
        text catatan
    }
    DETAIL_PESANAN {
        int id_detail PK
        int id_pesanan FK
        int id_produk FK
        varchar nama_produk
        decimal harga_satuan
        int jumlah
        decimal subtotal
    }
```

### d. Alur Proses Transaksi

Alur dari pembeli memilih produk hingga pesanan tersimpan ke database:

```mermaid
flowchart TD
    A[Pembeli membuka halaman Daftar Produk] --> B[Klik / pilih produk]
    B --> C[Halaman Detail Produk]
    C --> D{Sudah login?}
    D -- Belum --> E[Login / Registrasi]
    E --> C
    D -- Sudah --> F[Isi jumlah & klik Tambah ke Keranjang]
    F --> G[Sistem simpan/update baris di tabel keranjang]
    G --> H[Halaman Keranjang Belanja]
    H --> I[Ubah jumlah / hapus item]
    I --> J[Klik Checkout]
    J --> K[Isi data pengiriman]
    K --> L[Klik Buat Pesanan]
    L --> M[Mulai TRANSACTION]
    M --> N[INSERT pesanan + kode invoice]
    N --> O[INSERT detail_pesanan tiap item]
    O --> P[UPDATE stok produk = stok - jumlah]
    P --> Q[DELETE keranjang milik user]
    Q --> R{Berhasil?}
    R -- Ya --> S[COMMIT -> Halaman Detail Pesanan]
    R -- Tidak --> T[ROLLBACK -> tampil pesan error]
```

**Penjelasan singkat:**
1. Pembeli membuka daftar produk dan memilih satu produk → halaman detail.
2. Untuk menambahkan ke keranjang, pembeli **harus login** terlebih dahulu.
3. Data item disimpan pada tabel `keranjang` (jika produk sudah ada, cukup menambah jumlah).
4. Di halaman keranjang, pembeli dapat mengubah jumlah atau menghapus item.
5. Saat **Checkout**, pembeli mengisi data pengiriman (nama, no. HP, alamat, catatan).
6. Sistem menyimpan transaksi secara **atomic** menggunakan `begin_transaction()`:
   menyimpan header `pesanan`, rincian `detail_pesanan`, mengurangi `stok`, dan mengosongkan `keranjang`. Bila ada kegagalan maka di-`rollback`.
7. Pembeli diarahkan ke halaman **Detail Pesanan** dengan kode invoice, dan dapat memantau status di menu **Pesanan Saya**.

### e. Rancangan Antarmuka (Mockup UI)

#### 1. Halaman Daftar Produk
![Mockup Daftar Produk](./mockups/daftar-produk.jpg)

Komponen: navbar (logo, pencarian, keranjang), banner hero, form filter (cari + kategori), dan grid kartu produk (gambar, kategori, nama, harga, tombol *Lihat Detail*).

#### 2. Halaman Detail Produk
![Mockup Detail Produk](./mockups/detail-produk.jpg)

Komponen: breadcrumb, gambar produk, kategori, nama, harga, deskripsi, info stok, input jumlah, tombol *Tambah ke Keranjang*, serta daftar produk terkait.

#### 3. Halaman Keranjang Belanja
![Mockup Keranjang Belanja](./mockups/keranjang.jpg)

Komponen: tabel item (gambar, nama, harga, input jumlah, subtotal, tombol hapus), baris **Total**, tombol *Perbarui Keranjang*, *Lanjut Belanja*, dan *Checkout*.
