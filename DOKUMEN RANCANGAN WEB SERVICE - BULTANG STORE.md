**DOKUMEN RANCANGAN WEB SERVICE / REST API MARKETPLACE**

**Mata Kuliah / Tugas**: Pengembangan Web Service / REST API Marketplace (Soal 12)  
**Sistem**: Marketplace Bultang Store — Toko Alat-Alat Bulu Tangkis  
**Arsitektur**: RESTful Web Service  
**Teknologi**: PHP Native (8.2), MySQLi (Prepared Statements), MariaDB/MySQL (XAMPP)  
**Format Pertukaran Data**: JSON (*JavaScript Object Notation*)  
**Penulis / Pengembang**: [Nama Mahasiswa]

---

## 1. PENDAHULUAN & TUJUAN ARSITEKTUR

### 1.1 Latar Belakang

Sistem Marketplace Bultang Store yang sebelumnya berbasis web monolitik PHP Native dikembangkan lebih lanjut dengan menambahkan lapisan Web Service berupa REST API. Pengembangan ini bertujuan agar fungsi-fungsi inti marketplace (katalog produk, kategori, dan transaksi pemesanan) dapat diakses secara interoperabel oleh berbagai platform client (seperti aplikasi mobile Android/iOS, frontend SPA modern, maupun integrasi sistem pihak ketiga).

Dengan adanya REST API ini, data produk bulu tangkis yang sebelumnya hanya dapat dilihat melalui halaman web HTML kini juga dapat dikonsumsi dalam format JSON oleh aplikasi apa pun. Fitur lama (antarmuka web, keranjang, dan checkout) tetap dipertahankan; lapisan API hanya menjadi jembatan tambahan di atas basis data `db_marketplace_bultang` yang sudah ada.

### 1.2 Prinsip Desain REST API

1. **Stateless**: Setiap permintaan HTTP dari client membawa seluruh informasi yang diperlukan server untuk memprosesnya. Server tidak menyimpan status sesi antar-permintaan pada endpoint API.

2. **Client-Server Separation**: Pemisahan tegas antara logika data/backend (PHP + MySQLi) dengan antarmuka pengguna (halaman web maupun client lain).

3. **Uniform Interface**: Penggunaan method standar HTTP (GET, POST, OPTIONS), URI sumber daya (*nouns*, bukan *verbs*) seperti `/api/produk.php`, serta kode status HTTP standar (200, 201, 400, 404, 405, 409, 500).

4. **Keamanan & Validasi**: Seluruh query menggunakan *Prepared Statements* MySQLi guna mencegah SQL Injection, validasi skema data JSON, pengambilan harga produk dari database (bukan dari client), serta transaksi ACID untuk integritas data stok.

5. **CORS Support**: Dilengkapi header CORS agar dapat diuji lintas origin maupun diintegrasikan dengan frontend web modern.

---

## 2. SPESIFIKASI UMUM API

- **Base URL Lokal**: `http://localhost/markeples/api/`
- **Default Content-Type (Request & Response)**: `application/json; charset=utf-8`
- **Metode yang Didukung**: `GET`, `POST`, dan `OPTIONS` (untuk preflight CORS)

**Standard HTTP Headers**

```
Content-Type: application/json; charset=utf-8
Access-Control-Allow-Origin: *
Access-Control-Allow-Methods: GET, POST, OPTIONS
Access-Control-Allow-Headers: Content-Type, Authorization
```

**Struktur Standar Respons JSON**

Setiap endpoint mengembalikan format respons JSON yang seragam.

**Respons Sukses:**

```json
{
  "success": true,
  "total": 10,
  "data": [ ]
}
```

**Respons Error:**

```json
{
  "success": false,
  "message": "Deskripsi kesalahan"
}
```

Seluruh endpoint juga menangani *preflight* `OPTIONS` dengan membalas **204 No Content**, dan error fatal PHP tetap dibalas sebagai JSON (bukan halaman HTML) melalui `register_shutdown_function`.

---

## 3. RANCANGAN SKEMA BASIS DATA

Basis data yang digunakan adalah `db_marketplace_bultang` dengan 6 tabel utama:

| No | Tabel | Primary Key | Foreign Key | Fungsi |
| :-- | :---- | :---- | :---- | :---- |
| 1 | `users` | id_user | — | Menyimpan data pengguna (admin & pembeli) beserta role |
| 2 | `kategori` | id_kategori | — | Kategori produk (Raket, Shuttlecock, Sepatu, Aksesoris, Tas & Perlengkapan) |
| 3 | `produk` | id_produk | id_kategori → `kategori` | Katalog produk bulu tangkis (nama, harga, stok, gambar) |
| 4 | `keranjang` | id_keranjang | id_user → `users`, id_produk → `produk` | Item keranjang belanja tiap pengguna |
| 5 | `pesanan` | id_pesanan | id_user → `users` | Header transaksi pemesanan (kode, total, status, alamat kirim) |
| 6 | `detail_pesanan` | id_detail | id_pesanan → `pesanan`, id_produk → `produk` | Rincian item pada setiap pesanan |

**Detail struktur tabel utama:**

**a. Tabel `produk`**

| Kolom | Tipe | Keterangan |
| :---- | :---- | :---- |
| id_produk | INT(11) AUTO_INCREMENT | PK |
| id_kategori | INT(11) | FK → `kategori.id_kategori` |
| nama_produk | VARCHAR(150) | Nama produk |
| deskripsi | TEXT | Deskripsi produk |
| harga | DECIMAL(12,2) | Harga satuan (Rupiah) |
| stok | INT(11) | Jumlah stok tersedia |
| gambar | VARCHAR(255) | URL / nama file gambar |
| created_at | TIMESTAMP | Waktu dibuat |

**b. Tabel `pesanan`** — `status` bertipe ENUM (`menunggu`, `diproses`, `dikirim`, `selesai`, `dibatalkan`) dengan nilai *default* `menunggu`.

**c. Tabel `detail_pesanan`** — menyimpan snapshot `nama_produk`, `harga_satuan`, `jumlah`, dan `subtotal` saat transaksi agar riwayat tidak berubah bila harga produk berubah di kemudian hari.

---

## 4. SPESIFIKASI RANCANGAN ENDPOINT API

### 4.1 Endpoint: GET /api/produk.php

Mengambil daftar seluruh produk bulu tangkis yang tersedia.

- **Method**: GET
- **URI**: `/api/produk.php`
- **Query Parameters**:

| Parameter | Tipe | Status | Deskripsi |
| :---- | :---- | :---- | :---- |
| kategori | Integer | Opsional | Memfilter produk berdasarkan id kategori tertentu |
| cari / q | String | Opsional | Mencari produk berdasarkan kata kunci nama/deskripsi |

- **Headers Request**: `Accept: application/json`
- **HTTP Status Code**:
  - 200 OK: Data berhasil diambil.
  - 400 Bad Request: Parameter `kategori` bukan angka.
  - 405 Method Not Allowed: Jika menggunakan method selain GET.

- **Contoh Request**:

```
GET http://localhost/markeples/api/produk.php?kategori=1
```

- **Contoh Respons (200 OK)**:

```json
{
  "success": true,
  "total": 2,
  "filter": { "id_kategori": 1, "cari": null },
  "data": [
    {
      "id_produk": 2,
      "id_kategori": 1,
      "nama_kategori": "Raket",
      "nama_produk": "Raket Victor Thruster K Falcon",
      "deskripsi": "Raket seimbang dengan shaft stiff, cocok untuk smash tajam dan kontrol presisi.",
      "harga": 1250000,
      "harga_format": "Rp 1.250.000",
      "stok": 8,
      "gambar": "https://.../text_to_image?...",
      "gambar_url": "https://.../text_to_image?...",
      "created_at": "2026-12-14 21:34:07"
    },
    {
      "id_produk": 1,
      "id_kategori": 1,
      "nama_kategori": "Raket",
      "nama_produk": "Raket Yonex Astrox 88D Pro",
      "harga": 1850000,
      "harga_format": "Rp 1.850.000",
      "stok": 10,
      "created_at": "2026-12-14 21:34:07"
    }
  ]
}
```

### 4.2 Endpoint: GET /api/produk.php?id={id}

Mengambil informasi lengkap satu produk berdasarkan ID uniknya.

- **Method**: GET
- **URI**: `/api/produk.php`
- **Query Parameters**:

| Parameter | Tipe | Status | Deskripsi |
| :---- | :---- | :---- | :---- |
| id | Integer | Wajib | ID produk yang ingin ditampilkan |

- **HTTP Status Code**:
  - 200 OK: Produk ditemukan.
  - 400 Bad Request: Parameter id tidak valid / bukan bilangan bulat positif.
  - 404 Not Found: Produk dengan id tersebut tidak ada di database.
  - 405 Method Not Allowed: Jika menggunakan method selain GET.

- **Contoh Respons Sukses (200 OK)**:

```json
{
  "success": true,
  "data": {
    "id_produk": 1,
    "id_kategori": 1,
    "nama_kategori": "Raket",
    "nama_produk": "Raket Yonex Astrox 88D Pro",
    "deskripsi": "Raket head-heavy untuk pemain offensive. Rangka graphite berteknologi Rotational Generator System.",
    "harga": 1850000,
    "harga_format": "Rp 1.850.000",
    "stok": 10,
    "gambar": "https://.../text_to_image?...",
    "gambar_url": "https://.../text_to_image?...",
    "created_at": "2026-12-14 21:34:07"
  }
}
```

- **Contoh Respons Tidak Ditemukan (404 Not Found)**:

```json
{
  "success": false,
  "message": "Produk dengan id 9999 tidak ditemukan."
}
```

- **Contoh Respons Parameter Tidak Valid (400 Bad Request)**:

```json
{
  "success": false,
  "message": "Parameter \"id\" harus berupa angka positif."
}
```

### 4.3 Endpoint: GET /api/kategori.php

Mengambil daftar kategori produk beserta agregasi jumlah produk pada tiap kategori.

- **Method**: GET
- **URI**: `/api/kategori.php`
- **Query Parameters**:

| Parameter | Tipe | Status | Deskripsi |
| :---- | :---- | :---- | :---- |
| id | Integer | Opsional | Mengambil detail 1 kategori tertentu |

- **HTTP Status Code**:
  - 200 OK: Kategori berhasil dimuat.
  - 400 Bad Request: Parameter id bukan angka.
  - 404 Not Found: Jika id kategori tidak ditemukan.
  - 405 Method Not Allowed: Jika menggunakan method selain GET.

- **Contoh Respons (200 OK)**:

```json
{
  "success": true,
  "total": 5,
  "data": [
    {
      "id_kategori": 4,
      "nama_kategori": "Aksesoris",
      "deskripsi": "Senar, grip, dan perlengkapan pendukung lainnya",
      "jumlah_produk": 2
    },
    {
      "id_kategori": 1,
      "nama_kategori": "Raket",
      "deskripsi": "Berbagai merek raket bulu tangkis untuk pemula hingga profesional",
      "jumlah_produk": 2
    },
    {
      "id_kategori": 3,
      "nama_kategori": "Sepatu",
      "deskripsi": "Sepatu badminton dengan bantalan dan grip terbaik",
      "jumlah_produk": 2
    }
  ]
}
```

### 4.4 Endpoint: POST /api/pesanan.php

Membuat transaksi pesanan baru (*Checkout / Order Creation*). Harga produk diambil langsung dari database (bukan dari client), stok dikurangi secara atomik, dan seluruh proses dibungkus dalam satu transaksi.

- **Method**: POST
- **URI**: `/api/pesanan.php`
- **Headers Request**:

```
Content-Type: application/json
Accept: application/json
```

- **Payload Request Body (JSON Schema)**:

```json
{
  "id_user": 2,
  "nama_penerima": "Budi Pembeli",
  "no_hp": "089876543210",
  "alamat_kirim": "Jl. Merdeka No. 10, Bandung",
  "catatan": "opsional",
  "items": [
    { "id_produk": 3, "jumlah": 1 },
    { "id_produk": 7, "jumlah": 2 }
  ]
}
```

- **Rincian Atribut Body**:

| Atribut | Tipe | Wajib? | Keterangan |
| :---- | :---- | :---- | :---- |
| id_user | Integer | Ya | ID pembeli di tabel `users` |
| nama_penerima | String | Ya | Nama penerima paket (minimal 1 karakter) |
| no_hp | String | Ya | Nomor HP/WhatsApp penerima |
| alamat_kirim | String | Ya | Alamat tujuan pengiriman |
| catatan | String | Tidak | Catatan tambahan untuk penjual |
| items | Array of Object | Ya | Array produk yang dipesan (minimal 1 item) |
| items[].id_produk | Integer | Ya | ID produk yang dibeli |
| items[].jumlah | Integer | Ya | Kuantitas (minimal 1) |

- **HTTP Status Code**:
  - **201 Created**: Pesanan berhasil dibuat, stok terpotong, data tersimpan.
  - **400 Bad Request**: Body JSON tidak valid / field wajib tidak lengkap / jumlah atau id_produk tidak valid.
  - **404 Not Found**: `id_user` atau `id_produk` tidak terdaftar di database.
  - **405 Method Not Allowed**: Jika memanggil endpoint dengan method selain POST.
  - **409 Conflict**: Stok produk tidak mencukupi.
  - **500 Internal Server Error**: Terjadi kesalahan tak terduga pada server/database.

- **Contoh Respons Sukses (201 Created)**:

```json
{
  "success": true,
  "message": "Pesanan berhasil dibuat.",
  "data": {
    "id_pesanan": 3,
    "id_user": 2,
    "kode_pesanan": "INV-20261214-0BE5",
    "tanggal_pesanan": "2026-12-14 23:39:49",
    "status": "menunggu",
    "total_harga": 285000,
    "total_harga_format": "Rp 285.000",
    "nama_penerima": "Budi Pembeli",
    "no_hp": "089876543210",
    "alamat_kirim": "Jl. Merdeka No. 10, Bandung",
    "catatan": "Uji coba API",
    "detail": [
      {
        "id_produk": 3,
        "nama_produk": "Shuttlecock Yonex Aerosensa 30",
        "harga_satuan": 285000,
        "jumlah": 1,
        "subtotal": 285000
      }
    ]
  }
}
```

- **Contoh Respons Validasi Gagal (400 Bad Request — Field Kosong)**:

```json
{
  "success": false,
  "message": "Data tidak lengkap atau tidak valid.",
  "errors": [
    "Field \"id_user\" wajib diisi dan berupa angka.",
    "Field \"nama_penerima\" wajib diisi.",
    "Field \"no_hp\" wajib diisi.",
    "Field \"alamat_kirim\" wajib diisi.",
    "Field \"items\" wajib diisi (array minimal 1 produk)."
  ]
}
```

- **Contoh Respons Stok Tidak Cukup (409 Conflict)**:

```json
{
  "success": false,
  "message": "Stok tidak mencukupi untuk beberapa produk.",
  "stok_kurang": [
    {
      "id_produk": 1,
      "nama_produk": "Raket Yonex Astrox 88D Pro",
      "diminta": 99999,
      "stok_tersedia": 10
    }
  ]
}
```

- **Contoh Respons User Tidak Ditemukan (404 Not Found)**:

```json
{
  "success": false,
  "message": "User dengan id 9999 tidak ditemukan."
}
```

---

## 5. RANCANGAN PENGENDALIAN TRANSAKSI & KEAMANAN

1. **ACID Transaction Protocol**:
   - `mysqli_begin_transaction($koneksi)` dijalankan sebelum penyimpanan pesanan.
   - Perhitungan total biaya dihitung dari **harga valid di database**, bukan mempercayai input client.
   - Validasi ketersediaan stok dilakukan sebelum transaksi; bila ada yang kurang, API membalas **409 Conflict** tanpa mengubah data.
   - Pengurangan stok dilakukan atomik: `UPDATE produk SET stok = stok - ? WHERE id_produk = ?`.
   - `mysqli_commit($koneksi)` dijalankan jika seluruh tahap sukses.
   - `mysqli_rollback($koneksi)` dijalankan bila terjadi satu saja kesalahan.

2. **Prepared Statements**:
   - Mencegah bahaya SQL Injection pada seluruh parameter input dinamis (`mysqli_prepare`, `bind_param`, `execute`).

3. **Validasi Input Berlapis (Defense in Depth)**:
   - Validasi tipe dan keberadaan field wajib pada body JSON (→ 400).
   - Validasi keberadaan `id_user` dan `id_produk` di database (→ 404).
   - Validasi ketersediaan stok (→ 409).
   - Menggabungkan item duplikat (produk yang sama) agar kuantitas terakumulasi dengan benar.

4. **Penanganan Error Terpusat**:
   - `error_reporting` aktif namun `display_errors` dimatikan agar output selalu JSON valid.
   - `register_shutdown_function` menangkap *fatal error* dan membalas JSON `500` sehingga client tidak menerima halaman HTML error.

5. **CORS & Preflight**:
   - Header `Access-Control-Allow-Origin: *` dan penanganan `OPTIONS` (204) memudahkan integrasi lintas origin.

6. **Konsistensi dengan Aplikasi Web**:
   - API menggunakan koneksi, helper (`rupiah()`, `gambar_url()`), dan fungsi (`buat_kode_pesanan()`) yang sama dengan aplikasi web sehingga format kode pesanan (mis. `INV-YYYYMMDD-XXXX`) dan format harga tetap konsisten.
