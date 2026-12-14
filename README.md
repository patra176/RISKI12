# Bultang Store — Marketplace Alat-Alat Bulu Tangkis

Aplikasi web marketplace sederhana untuk toko alat bulu tangkis. Dibuat dengan **PHP Native**, **MySQLi**, dan **Bootstrap 5**.

- **Penjual/Admin** → mengelola produk, kategori, dan pesanan.
- **Pembeli** → melihat produk, menambah ke keranjang, dan melakukan pemesanan.

---

## Fitur

| Fitur | Keterangan |
|-------|------------|
| Menampilkan daftar produk | Grid produk + pencarian & filter kategori |
| Menampilkan detail produk | Gambar, harga, deskripsi, stok, produk terkait |
| CRUD produk | Tambah, lihat, ubah, hapus (admin), termasuk upload gambar |
| CRUD kategori | Kelola kategori produk (admin) |
| Keranjang belanja | Tambah item, ubah jumlah, hapus item |
| Transaksi pemesanan | Checkout → simpan `pesanan` + `detail_pesanan` (atomic transaction), kurangi stok, kosongkan keranjang |
| Riwayat pesanan | Pembeli melihat "Pesanan Saya"; admin mengubah status pesanan |
| Autentikasi | Register, login, logout; hak akses admin & pembeli |

---

## Struktur Folder

```
markeples/
├── index.php                 # Daftar produk (halaman utama)
├── produk_detail.php         # Detail produk
├── keranjang.php             # Keranjang belanja
├── keranjang_add.php         # Proses tambah ke keranjang
├── checkout.php              # Form & proses pemesanan
├── pesanan_saya.php          # Riwayat pesanan pembeli
├── pesanan_detail.php        # Detail pesanan + ubah status (admin)
├── config/
│   ├── database.php          # Koneksi MySQLi + BASE_URL
│   └── .htaccess
├── includes/
│   ├── functions.php         # Helper (rupiah, auth, flash, dll)
│   ├── header.php  footer.php
│   └── admin_nav.php
├── auth/
│   ├── login.php  register.php  logout.php
├── admin/
│   ├── index.php             # Dashboard
│   ├── produk.php  produk_form.php  produk_hapus.php
│   ├── kategori.php
│   └── pesanan.php  pesanan_status.php
├── assets/
│   ├── css/style.css
│   └── img/uploads/          # Gambar produk hasil upload
├── api/                      # REST API / Web Service (respons JSON)
│   ├── _helpers.php          # Helper bersama (JSON, CORS, status code)
│   ├── produk.php            # GET daftar/detail produk
│   ├── kategori.php          # GET daftar/detail kategori
│   └── pesanan.php           # POST buat pesanan
├── database.sql              # Skema + data awal (LOKAL)
├── deploy/
│   ├── database_hosting.sql  # Skema + data awal (HOSTING, tanpa CREATE DATABASE)
│   └── PANDUAN_DEPLOY.md     # Panduan upload ke InfinityFree
└── docs/
    ├── perancangan.md        # Dokumen analisis & perancangan (ERD, alur, mockup)
    └── mockups/              # Gambar mockup UI
```

---

## Menjalankan di Lokal (XAMPP)

1. **Copy folder** `markeples` ke `C:\xampp\htdocs\`.
2. Nyalakan **Apache** dan **MySQL** dari XAMPP Control Panel.
3. Buka **phpMyAdmin** → `http://localhost/phpmyadmin`.
4. Import database: menu **Import** → pilih file `database.sql` → **Go**.
   (File ini otomatis membuat database `db_marketplace_bultang`, tabel, dan data contoh.)
5. Cek `config/database.php`. Untuk XAMPP nilai default sudah benar:
   ```php
   define('DB_HOST', '127.0.0.1');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   define('DB_NAME', 'db_marketplace_bultang');
   ```
6. Buka browser: `http://localhost/markeples/`.

### Akun Demo

| Peran | Email | Password |
|-------|--------------------|-------------|
| Admin | admin@bultang.com | admin123 |
| Pembeli | pembeli@bultang.com | pembeli123 |

> **Ganti password admin** sebelum publikasi ke hosting.

---

## REST API (Web Service)

Selain antarmuka web, aplikasi ini menyediakan **REST API** (respons JSON)
yang memakai **database Marketplace yang sama**. API ditulis dengan
**PHP Native + MySQLi** dan letaknya di folder `api/`.

- **Base URL lokal** : `http://localhost/markeples/api/`
- **Format data**    : JSON (`Content-Type: application/json`)
- **Autentikasi**    : tidak diperlukan (terbuka untuk pengujian Postman).

### Ringkasan Endpoint

| No | Metode | Endpoint | Keterangan |
|----|--------|----------|------------|
| 1 | `GET`  | `/api/produk.php` | Daftar semua produk |
| 2 | `GET`  | `/api/produk.php?id=1` | Detail satu produk |
| 3 | `GET`  | `/api/kategori.php` | Daftar semua kategori |
| 4 | `POST` | `/api/pesanan.php` | Membuat pesanan baru |

> Parameter opsional daftar produk: `?kategori=1` (filter kategori) dan
> `?cari=raket` (pencarian nama/deskripsi).

### 1) GET `/api/produk.php`

```bash
curl http://localhost/markeples/api/produk.php
```

Respons `200 OK`:

```json
{
  "success": true,
  "total": 10,
  "data": [
    {
      "id_produk": 1,
      "id_kategori": 1,
      "nama_kategori": "Raket",
      "nama_produk": "Raket Yonex Astrox 88D Pro",
      "deskripsi": "Raket head-heavy untuk pemain offensive. ...",
      "harga": 1850000,
      "harga_format": "Rp 1.850.000",
      "stok": 12,
      "gambar": "https://...",
      "gambar_url": "https://..."
    }
  ]
}
```

### 2) GET `/api/produk.php?id=1`

```bash
curl "http://localhost/markeples/api/produk.php?id=1"
```

- **200 OK** → `{ "success": true, "data": { ... } }`
- **404 Not Found** → jika id tidak ada.
- **400 Bad Request** → jika `id` bukan angka.

### 3) GET `/api/kategori.php`

```bash
curl http://localhost/markeples/api/kategori.php
```

Respons `200 OK`:

```json
{
  "success": true,
  "total": 5,
  "data": [
    { "id_kategori": 1, "nama_kategori": "Raket", "deskripsi": "...", "jumlah_produk": 2 }
  ]
}
```

### 4) POST `/api/pesanan.php`

Membuat pesanan (header `pesanan` + `detail_pesanan`), **harga diambil dari
database**, stok dikurangi, dan seluruh proses dibungkus dalam satu
transaksi (`begin_transaction` / `commit` / `rollback`).

Body (JSON):

```json
{
  "id_user": 2,
  "nama_penerima": "Budi Pembeli",
  "no_hp": "089876543210",
  "alamat_kirim": "Jl. Merdeka No. 10, Bandung",
  "catatan": "opsional",
  "items": [
    { "id_produk": 1, "jumlah": 2 },
    { "id_produk": 3, "jumlah": 1 }
  ]
}
```

```bash
curl -X POST http://localhost/markeples/api/pesanan.php \
  -H "Content-Type: application/json" \
  -d '{ "id_user": 2, "nama_penerima": "Budi", "no_hp": "089876543210",
        "alamat_kirim": "Jl. Merdeka No. 10, Bandung",
        "items": [ { "id_produk": 1, "jumlah": 2 } ] }'
```

Respons `201 Created`:

```json
{
  "success": true,
  "message": "Pesanan berhasil dibuat.",
  "data": {
    "id_pesanan": 3,
    "kode_pesanan": "INV-20261214-228F",
    "status": "menunggu",
    "total_harga": 2420000,
    "total_harga_format": "Rp 2.420.000",
    "detail": [
      { "id_produk": 1, "nama_produk": "Raket Yonex Astrox 88D Pro",
        "harga_satuan": 1850000, "jumlah": 1, "subtotal": 1850000 }
    ]
  }
}
```

### Kode Status HTTP

| Kode | Arti | Contoh penyebab |
|------|------|-----------------|
| `200 OK` | Permintaan berhasil | Daftar/detail produk & kategori |
| `201 Created` | Data baru dibuat | Pesanan berhasil disimpan |
| `400 Bad Request` | Data tidak valid | Field wajib kosong / `id` bukan angka |
| `404 Not Found` | Data tidak ditemukan | Produk / user dengan id tidak ada |
| `405 Method Not Allowed` | Metode salah | `POST` ke `/produk.php` |
| `409 Conflict` | Stok tidak cukup | Jumlah pesanan melebihi stok |
| `500 Internal Server Error` | Kesalahan server/koneksi DB | Koneksi database gagal |

### Menguji dengan Postman

1. Jalankan **Apache + MySQL** di XAMPP, lalu pastikan database
   `db_marketplace_bultang` sudah di-import dari `database.sql`.
2. Buat request baru, pilih metode **GET**, lalu isi URL
   `http://localhost/markeples/api/produk.php` → **Send**.
3. Untuk detail: tambahkan Query Params `id` = `1`.
4. Untuk kategori: ubah URL menjadi `.../api/kategori.php`.
5. Untuk pesanan: pilih metode **POST** → tab **Body** → **raw** →
   pilih **JSON** → tempel contoh body di atas → **Send**.
   Kode `201` menandakan pesanan tersimpan (cek tabel `pesanan`).

---

## Deployment ke Hosting Gratis InfinityFree

Ringkasan (detail lengkap ada di [deploy/PANDUAN_DEPLOY.md](deploy/PANDUAN_DEPLOY.md)):

1. Daftar akun di **https://infinityfree.com**.
2. Buat **Hosting Account** → pilih subdomain gratis (mis. `bultangstore.rf.gd`).
3. Masuk **Control Panel (VistaPanel)** → **MySQL Databases** → **Create Database**.
   Catat: **MySQL Host**, **Database Name**, **Username**, **Password**.
4. Buka **phpMyAdmin** → pilih database tadi → **Import** → pilih
   `deploy/database_hosting.sql` → **Go**.
5. Edit `config/database.php` sesuai kredensial hosting:
   ```php
   define('DB_HOST', 'sqlXXX.infinityfree.com');
   define('DB_USER', 'if0_XXXXXXXX');
   define('DB_PASS', 'password_akun_anda');
   define('DB_NAME', 'if0_XXXXXXXX_bultang');
   ```
6. Upload **semua file** ke folder `htdocs` melalui **Online File Manager**
   atau **FTP (FileZilla)**. Pastikan `index.php` berada langsung di dalam `htdocs`.
7. Pastikan folder `assets/img/uploads` ada dan dapat ditulis (permission `755`).
8. Akses `http://namasubdomain-anda.rf.gd` (tunggu propagasi DNS beberapa menit).

---

## Catatan Teknis

- **Keamanan SQL**: seluruh query yang melibatkan input pengguna menggunakan
  *prepared statement* (MySQLi) untuk mencegah SQL Injection.
- **Keamanan output**: semua data ditampilkan melalui `htmlspecialchars()` (helper `e()`).
- **Password**: disimpan sebagai hash `password_hash()` (bcrypt), diverifikasi `password_verify()`.
- **Transaksi**: proses checkout memakai `begin_transaction()` / `commit()` / `rollback()`
  agar penyimpanan pesanan, detail, dan pengurangan stok konsisten.
- **BASE_URL** dideteksi otomatis sehingga link tetap benar baik di lokal
  (`/markeples/`) maupun di hosting (root domain).
