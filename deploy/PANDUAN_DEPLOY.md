# Panduan Deployment ke InfinityFree

Panduan langkah demi langkah mempublikasikan aplikasi **Bultang Store** ke hosting gratis
[InfinityFree](https://infinityfree.com).

---

## Prasyarat

- Aplikasi sudah berjalan normal di lokal (XAMPP).
- File SQL versi hosting: `deploy/database_hosting.sql` (sudah tanpa `CREATE DATABASE`).
- Akun email aktif untuk registrasi.

---

## Langkah 1 — Daftar & Buat Hosting Account

1. Buka **https://infinityfree.com** → **Sign Up** (gratis).
2. Verifikasi email, lalu login.
3. Klik **Create Account** → pilih paket **Free Hosting**.
4. Pilih **subdomain gratis**, contoh: `bultangstore` + domain `rf.gd`
   → alamat akhir: `http://bultangstore.rf.gd`.
5. Selesaikan pembuatan akun (proses ± beberapa menit).

## Langkah 2 — Buat Database

1. Dari dashboard, buka **Control Panel** (VistaPanel).
2. Masuk menu **MySQL Databases** → **Create New Database**.
3. Isi nama database, contoh: `bultang`. Sistem akan menambah prefix menjadi
   `if0_XXXXXXXX_bultang`.
4. **Catat kredensial berikut** (muncul setelah dibuat):

   | Info | Contoh Nilai |
   |------|--------------|
   | MySQL Host | `sql212.infinityfree.com` |
   | Database Name | `if0_12345678_bultang` |
   | Username | `if0_12345678` |
   | Password | *(password akun InfinityFree Anda)* |

## Langkah 3 — Import Struktur & Data

1. Di Control Panel, buka **phpMyAdmin**.
2. Pilih database `if0_XXXXXXXX_bultang` di kolom kiri.
3. Klik tab **Import** → **Choose File** → pilih `deploy/database_hosting.sql`.
4. Klik **Go / Import**. Pastikan muncul pesan sukses dan tabel
   `users, kategori, produk, keranjang, pesanan, detail_pesanan` terbentuk.

## Langkah 4 — Konfigurasi Koneksi

Edit file **`config/database.php`**, sesuaikan dengan kredensial Langkah 2:

```php
define('DB_HOST', 'sql212.infinityfree.com');   // MySQL Host
define('DB_USER', 'if0_12345678');              // Username
define('DB_PASS', 'password_akun_anda');        // Password
define('DB_NAME', 'if0_12345678_bultang');      // Database Name
```

> Jangan mengubah `BASE_URL` — nilainya dideteksi otomatis.

Kemudian **matikan tampilan error** untuk produksi (opsional, disarankan):
```php
error_reporting(0);
ini_set('display_errors', '0');
```

## Langkah 5 — Upload File ke `htdocs`

Gunakan **Online File Manager** (Control Panel → **File Manager**) atau **FTP** (mis. FileZilla):

- **FTP host**: `ftpupload.net`, **username** & **password** = akun InfinityFree.

Struktur tujuan yang benar (semua isi folder proyek masuk ke `htdocs`):

```
htdocs/
├── index.php
├── produk_detail.php
├── keranjang.php
├── checkout.php
├── config/           (berisi database.php yang sudah diedit)
├── includes/
├── auth/
├── admin/
├── assets/
│   └── img/uploads/  (folder kosong, pastikan ada & writable)
├── database.sql
└── deploy/
```

**Cara cepat:** kompres seluruh isi proyek menjadi `markeples.zip`, upload ke `htdocs`,
lalu **Extract** di File Manager. Pastikan tidak ada folder bersarang ganda
(jangan sampai menjadi `htdocs/markeples/index.php`).

## Langkah 6 — Atur Permission Folder Upload

Gambar produk yang di-upload admin disimpan di `assets/img/uploads`.
Lewat File Manager, klik kanan folder `uploads` → **Permissions** → set `755`
(bila upload gagal, gunakan `777`).

## Langkah 7 — Uji Aplikasi

Buka `http://namasubdomain-anda.rf.gd`. Lakukan pengujian:

- [ ] Halaman **Daftar Produk** tampil beserta gambar.
- [ ] **Detail Produk** terbuka dari klik kartu produk.
- [ ] **Login** sebagai `admin@bultang.com` / `admin123` berhasil.
- [ ] Admin dapat **menambah / mengubah / menghapus** produk (CRUD).
- [ ] Login sebagai pembeli → **tambah ke keranjang** → **checkout**.
- [ ] Pesanan tersimpan (cek **Pesanan Saya** dan phpMyAdmin tabel `pesanan`).

## Langkah 8 — Amankan (Penting)

- Login sebagai admin → **ubah password admin** (atau daftar akun admin baru lalu
  hapus akun demo).
- Aktifkan **Free SSL** (Control Panel → **SSL Certificates**) agar situs berjalan di `https://`.

---

## Troubleshooting

| Gejala | Penyebab & Solusi |
|--------|-------------------|
| Halaman blank / "Koneksi database gagal" | Kredensial di `config/database.php` salah. Cek **MySQL Host** (bukan `localhost`), username, dan nama database ber-prefix. |
| Muncul error saat import SQL | Berarti memakai `database.sql` (versi lokal). Gunakan **`deploy/database_hosting.sql`**. |
| Halaman putih tanpa pesan | Aktifkan sementara `error_reporting(E_ALL); ini_set('display_errors','1');` di `config/database.php` untuk melihat error. |
| Gambar produk tidak muncul | Folder `assets/img/uploads` belum ada / belum writable. Buat & set permission `755`/`777`. |
| Website belum bisa dibuka | DNS subdomain baru butuh beberapa menit–jam untuk propagasi. Tunggu lalu refresh. |
| Muncul halaman "security check"/`?i=1` | Fitur anti-bot InfinityFree. Tunggu beberapa detik dan refresh; hanya terjadi pada kunjungan awal. |

---

## Checklist Ringkas

1. Buat akun & hosting → dapat subdomain.
2. Create Database → catat 4 kredensial.
3. Import `deploy/database_hosting.sql` via phpMyAdmin.
4. Edit `config/database.php`.
5. Upload semua file ke `htdocs`.
6. Set permission `assets/img/uploads`.
7. Uji seluruh fitur.
8. Ganti password admin & aktifkan SSL.
