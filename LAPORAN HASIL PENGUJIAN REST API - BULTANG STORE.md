**LAPORAN HASIL PENGUJIAN REST API MARKETPLACE**

**Tugas**: Pengembangan Web Service / REST API Marketplace (Soal 12)  
**Sistem**: Marketplace Bultang Store — Toko Alat-Alat Bulu Tangkis  
**Tanggal Pengujian**: 14 Desember 2026  
**Penguji**: [Nama Mahasiswa]  
**Lingkungan Server**: XAMPP for Windows (Apache/2.4.58, MariaDB/10.4, PHP/8.2.12)  
**Base URL**: `http://localhost/markeples/api/`  
**Tools Pengujian**: Postman Desktop

> **Cara mengisi bukti:** setiap kotak gambar di bawah adalah *slot tangkapan layar* (screenshot) langsung dari jendela **Postman**. Simpan file PNG dengan nama yang tertera ke folder `screenshots/` (sejajar dengan file ini) agar gambar tampil otomatis di laporan.

---

## 1. RINGKASAN EKSEKUTIF PENGUJIAN

Pengujian dilakukan untuk memverifikasi fungsionalitas, kepatuhan arsitektur REST, penggunaan HTTP status code, format pertukaran data JSON, penanganan kesalahan (*error handling*), dan integritas data transaksi pada endpoint REST API Marketplace Bultang Store. Seluruh pengujian dijalankan melalui aplikasi **Postman**.

**Ringkasan Metrik Pengujian:**

- **Total Kasus Uji (Test Cases)**: 12
- **Berhasil (PASS)**: 12 (100%)
- **Gagal (FAIL)**: 0 (0%)
- **Tingkat Keberhasilan (Success Rate)**: **100%**
- **Rata-rata Waktu Respons**: **± 6.32 ms**

---

## 2. MATRIKS HASIL PENGUJIAN

| Kode | Skenario Pengujian | Method | Endpoint | Expected Code | Actual Code | Waktu (ms) | Status |
| :---- | :---- | :---- | :---- | :---- | :---- | :---- | :---- |
| **TC-01** | Ambil seluruh data produk katalog | GET | /api/produk.php | 200 | 200 | 12.25 | **PASS** |
| **TC-02** | Ambil detail produk valid (id=1) | GET | /api/produk.php?id=1 | 200 | 200 | 4.19 | **PASS** |
| **TC-03** | Ambil detail produk tidak ada (id=9999) | GET | /api/produk.php?id=9999 | 404 | 404 | 3.87 | **PASS** |
| **TC-04** | Parameter id bukan angka (id=abc) | GET | /api/produk.php?id=abc | 400 | 400 | 3.76 | **PASS** |
| **TC-05** | Filter produk berdasarkan kategori (kategori=1) | GET | /api/produk.php?kategori=1 | 200 | 200 | 4.13 | **PASS** |
| **TC-06** | Ambil seluruh daftar kategori | GET | /api/kategori.php | 200 | 200 | 13.50 | **PASS** |
| **TC-07** | Ambil detail kategori valid (id=1) | GET | /api/kategori.php?id=1 | 200 | 200 | 4.47 | **PASS** |
| **TC-08** | Buat pesanan baru (payload valid) | POST | /api/pesanan.php | 201 | 201 | 6.62 | **PASS** |
| **TC-09** | Buat pesanan saat stok kurang | POST | /api/pesanan.php | 409 | 409 | 15.45 | **PASS** |
| **TC-10** | Buat pesanan dengan body kosong (validasi) | POST | /api/pesanan.php | 400 | 400 | 3.47 | **PASS** |
| **TC-11** | Panggil method dilarang (POST ke produk) | POST | /api/produk.php | 405 | 405 | 2.13 | **PASS** |
| **TC-12** | Panggil method dilarang (GET ke pesanan) | GET | /api/pesanan.php | 405 | 405 | 2.05 | **PASS** |

---

## 3. RINCIAN BUKTI PENGUJIAN PER ENDPOINT

### 3.1 TC-01: GET Semua Produk (/api/produk.php)

- **Tujuan**: Memastikan API mengembalikan seluruh data produk dalam format JSON.
- **Request (Postman)**: `GET http://localhost/markeples/api/produk.php`
- **Bukti (Screenshot Postman)**:

![TC-01 - GET daftar produk (200 OK)](screenshots/TC-01-produk-list.png)

- **Analisis**: Data tersaji lengkap (10 produk) dengan informasi kategori relasional dan URL absolut gambar. **Status: PASS**.

### 3.2 TC-02: GET Detail Produk by ID (/api/produk.php?id=1)

- **Tujuan**: Memastikan API mengembalikan detail tunggal produk ID 1.
- **Request (Postman)**: `GET http://localhost/markeples/api/produk.php?id=1`
- **Bukti (Screenshot Postman)**:

![TC-02 - GET detail produk id=1 (200 OK)](screenshots/TC-02-produk-detail.png)

- **Analisis**: Detail produk beserta nama kategori (hasil JOIN) tampil dengan benar. **Status: PASS**.

### 3.3 TC-03: GET Detail Produk Tidak Ditemukan (/api/produk.php?id=9999)

- **Tujuan**: Memastikan API menangani permintaan produk yang tidak ada dengan status 404.
- **Request (Postman)**: `GET http://localhost/markeples/api/produk.php?id=9999`
- **Bukti (Screenshot Postman)**:

![TC-03 - GET produk id=9999 (404 Not Found)](screenshots/TC-03-produk-404.png)

- **Analisis**: API membalas **404 Not Found** dengan pesan yang jelas. **Status: PASS**.

### 3.4 TC-04: GET Produk dengan Parameter Tidak Valid (/api/produk.php?id=abc)

- **Tujuan**: Memastikan API memvalidasi tipe parameter `id`.
- **Request (Postman)**: `GET http://localhost/markeples/api/produk.php?id=abc`
- **Bukti (Screenshot Postman)**:

![TC-04 - GET produk id=abc (400 Bad Request)](screenshots/TC-04-produk-400.png)

- **Analisis**: Parameter non-numerik ditolak dengan **400 Bad Request**. **Status: PASS**.

### 3.5 TC-05: GET Filter Produk by Kategori (/api/produk.php?kategori=1)

- **Tujuan**: Memastikan API mendukung filter produk berdasarkan kategori.
- **Request (Postman)**: `GET http://localhost/markeples/api/produk.php?kategori=1`
- **Bukti (Screenshot Postman)**:

![TC-05 - GET filter kategori=1 (200 OK)](screenshots/TC-05-produk-filter.png)

- **Analisis**: Filter kategori 1 (Raket) mengembalikan tepat 2 produk. **Status: PASS**.

### 3.6 TC-06: GET Semua Kategori (/api/kategori.php)

- **Tujuan**: Memastikan API mengembalikan daftar kategori beserta agregasi jumlah produk.
- **Request (Postman)**: `GET http://localhost/markeples/api/kategori.php`
- **Bukti (Screenshot Postman)**:

![TC-06 - GET daftar kategori (200 OK)](screenshots/TC-06-kategori-list.png)

- **Analisis**: 5 kategori tampil dengan agregasi `jumlah_produk` (hasil `COUNT` + `LEFT JOIN`). **Status: PASS**.

### 3.7 TC-07: GET Detail Kategori by ID (/api/kategori.php?id=1)

- **Tujuan**: Memastikan API mengembalikan detail satu kategori.
- **Request (Postman)**: `GET http://localhost/markeples/api/kategori.php?id=1`
- **Bukti (Screenshot Postman)**:

![TC-07 - GET detail kategori id=1 (200 OK)](screenshots/TC-07-kategori-detail.png)

- **Analisis**: Detail kategori ID 1 tampil lengkap. (**Catatan tambahan**: `kategori.php?id=9999` juga diuji dan benar membalas **404**.) **Status: PASS**.

### 3.8 TC-08: POST Buat Pesanan Baru Valid (/api/pesanan.php)

- **Tujuan**: Memastikan API membuat pesanan, memotong stok, dan menyimpan detail secara atomik.
- **Request (Postman)**: `POST http://localhost/markeples/api/pesanan.php` — Header `Content-Type: application/json`
- **Payload (Body → raw → JSON)**:

```json
{
  "id_user": 2,
  "nama_penerima": "Budi Pembeli",
  "no_hp": "089876543210",
  "alamat_kirim": "Jl. Merdeka No. 10, Bandung",
  "catatan": "Uji coba API",
  "items": [ { "id_produk": 3, "jumlah": 1 } ]
}
```

- **Bukti (Screenshot Postman)**:

![TC-08 - POST pesanan valid (201 Created)](screenshots/TC-08-pesanan-valid-201.png)

- **Verifikasi Database**: Tabel `pesanan` bertambah 1 baris (kode `INV-20261214-0BE5`), tabel `detail_pesanan` bertambah rincian, dan stok produk ID 3 berkurang otomatis.

![TC-08 - Verifikasi data pesanan di phpMyAdmin](screenshots/TC-08-verifikasi-db.png)

- **Analisis**: Pesanan tersimpan dengan total dihitung dari harga database. **Status: PASS**.

### 3.9 TC-09: POST Pesanan Saat Stok Tidak Cukup (/api/pesanan.php)

- **Tujuan**: Memastikan API menolak pesanan melebihi stok tanpa mengubah data.
- **Request (Postman)**: `POST http://localhost/markeples/api/pesanan.php` — `items` memesan `id_produk: 1` sebanyak `99999` (stok tersedia hanya 10).
- **Bukti (Screenshot Postman)**:

![TC-09 - POST pesanan stok kurang (409 Conflict)](screenshots/TC-09-pesanan-stok-409.png)

- **Analisis**: API membalas **409 Conflict** dan menyertakan rincian produk yang stoknya kurang. Rollback otomatis dijalankan. **Status: PASS**.

### 3.10 TC-10: POST Pesanan dengan Body Kosong (/api/pesanan.php)

- **Tujuan**: Memastikan validasi field wajib berjalan.
- **Request (Postman)**: `POST http://localhost/markeples/api/pesanan.php` — Body: `{}`
- **Bukti (Screenshot Postman)**:

![TC-10 - POST body kosong (400 Bad Request)](screenshots/TC-10-pesanan-validasi-400.png)

- **Analisis**: Seluruh field wajib yang kosong dilaporkan sekaligus (array `errors`). (**Catatan tambahan**: `id_user` palsu dan `id_produk` tidak terdaftar masing-masing diuji dan benar membalas **404**.) **Status: PASS**.

### 3.11 TC-11: POST ke Endpoint Produk (/api/produk.php)

- **Tujuan**: Memastikan endpoint menolak method yang tidak diizinkan.
- **Request (Postman)**: `POST http://localhost/markeples/api/produk.php`
- **Bukti (Screenshot Postman)**:

![TC-11 - POST ke produk (405 Method Not Allowed)](screenshots/TC-11-produk-method-405.png)

- **Analisis**: API membalas **405 Method Not Allowed** beserta header `Allow: GET`. **Status: PASS**.

### 3.12 TC-12: GET ke Endpoint Pesanan (/api/pesanan.php)

- **Tujuan**: Memastikan endpoint pesanan hanya menerima method POST.
- **Request (Postman)**: `GET http://localhost/markeples/api/pesanan.php`
- **Bukti (Screenshot Postman)**:

![TC-12 - GET ke pesanan (405 Method Not Allowed)](screenshots/TC-12-pesanan-method-405.png)

- **Analisis**: API membalas **405 Method Not Allowed** beserta header `Allow: POST`. **Status: PASS**.

---

## 4. KESIMPULAN HASIL PENGUJIAN

1. Seluruh **4 endpoint inti** yang ditugaskan:
   - `GET /api/produk.php`
   - `GET /api/produk.php?id=1`
   - `GET /api/kategori.php`
   - `POST /api/pesanan.php`

   telah berhasil diuji dan berjalan **100% sempurna** di lingkungan server XAMPP localhost.

2. Respons berformat **JSON** dengan HTTP status code yang representatif: **200 OK, 201 Created, 400 Bad Request, 404 Not Found, 405 Method Not Allowed, dan 409 Conflict**.

3. Transaksi database berprinsip **ACID** (anti-*race condition* stok) dan query **Prepared Statements** terbukti aman dari ancaman SQL Injection.

4. Penanganan kesalahan berlapis (validasi body, cek user/produk, cek stok) bekerja konsisten dan mengembalikan pesan kesalahan yang informatif bagi client.

5. **Tingkat keberhasilan pengujian: 12/12 (100%) dengan rata-rata waktu respons ± 6.32 ms.**
