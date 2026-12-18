# LaundryDesk

LaundryDesk adalah aplikasi operasional internal untuk **Firman Laundry Self Service**. Aplikasi ini digunakan oleh pemilik dan staf untuk mengelola kegiatan harian outlet.

> Aplikasi ini bukan untuk pelanggan. Pendaftaran akun pelanggan dinonaktifkan, dan akun dibuat melalui proses seeding database.

## Fitur utama

- Login berdasarkan peran: **Pemilik** dan **Staf**
- Pencatatan sesi cuci dengan tarif tetap **Rp10.000 per sesi**
- Pengaturan member dan status kartu member
- Pencatatan barang tertinggal/kehilangan beserta nama pengambil
- Pengelolaan inventaris dan peringatan stok minimum
- Pengajuan pengadaan yang dapat disetujui pemilik
- Laporan operasional berdasarkan rentang tanggal
- Laporan pendapatan, sesi cuci, pengadaan, dan barang tertinggal

## Persyaratan

Pastikan perangkat sudah memiliki:

| Perangkat | Versi minimum | Keterangan |
| --- | --- | --- |
| PHP | 8.2 | Untuk menjalankan Laravel |
| Composer | Versi terbaru | Untuk menginstal package PHP |
| Node.js | 18 atau lebih baru | Untuk mengolah file tampilan |
| npm | Menyertai Node.js | Untuk menginstal package JavaScript |
| SQLite | Sudah tersedia | Database bawaan aplikasi |

Jika menggunakan XAMPP:

- Aktifkan ekstensi PHP `pdo_sqlite` dan `sqlite3`
- Pastikan perintah `php` dan `composer` dapat dijalankan dari terminal
- MySQL dapat digunakan sebagai alternatif, tetapi SQLite sudah cukup untuk penggunaan lokal

## Instalasi untuk pengguna Windows

Tutorial ini menggunakan Windows PowerShell dan database SQLite bawaan.

### 1. Buka folder proyek

Buka PowerShell, lalu masuk ke folder proyek:

```powershell
cd C:\xampp\htdocs\londri\londri
```

Sesuaikan alamat folder jika proyek disimpan di lokasi lain.

### 2. Instal package PHP

```powershell
composer install
```

Perintah ini menginstal Laravel dan package PHP yang dibutuhkan.

### 3. Buat file konfigurasi `.env`

```powershell
Copy-Item .env.example .env
```

Jika file `.env` sudah ada, jangan jalankan perintah ini lagi.

### 4. Buat kunci aplikasi

```powershell
php artisan key:generate
```

### 5. Siapkan database SQLite

Periksa apakah file `database/database.sqlite` sudah ada. Jika belum, buat dengan:

```powershell
New-Item database/database.sqlite -ItemType File
```

Jika file sudah ada, lewati perintah tersebut.

### 6. Jalankan migrasi dan seeder

```powershell
php artisan migrate --seed
```

Perintah ini membuat tabel database, akun demo pemilik serta staf, dan data contoh untuk member, sesi cuci, barang tertinggal, inventaris, serta pengadaan.

Jika login atau data contoh belum tersedia, jalankan:

```powershell
php artisan db:seed
```

Seeder aman dijalankan berulang dan tidak membuat data contoh duplikat.

### 7. Instal package tampilan

```powershell
npm install
```

Kemudian buat file tampilan untuk produksi:

```powershell
npm run build
```

### 8. Jalankan aplikasi

```powershell
php artisan serve
```

Buka browser dan kunjungi:

```text
http://127.0.0.1:8000
```

## Akun login demo

| Peran | Email | Password |
| --- | --- | --- |
| Pemilik | `admin@londry.com` | `password` |
| Staf | `user@londry.com` | `password` |

Kredensial ini hanya untuk pengembangan lokal. Sebelum aplikasi dipasang pada server produksi, ganti password dan jangan menggunakan akun demo.

## Menjalankan untuk pengembangan

Untuk mengubah tampilan saat mengembangkan, buka dua terminal:

Terminal 1:

```powershell
php artisan serve
```

Terminal 2:

```powershell
npm run dev
```

Setelah selesai mengubah kode, gunakan `npm run build` untuk menghasilkan file tampilan final.

## Menggunakan MySQL sebagai alternatif

SQLite sudah menjadi database bawaan. Jika ingin menggunakan MySQL, ubah bagian database pada file `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=londry
DB_USERNAME=root
DB_PASSWORD=
```

Pastikan database `londry` sudah dibuat di MySQL, lalu jalankan:

```powershell
php artisan migrate --seed
```

## Pemeriksaan aplikasi

Untuk menjalankan test otomatis:

```powershell
php artisan test
```

Untuk memastikan tampilan berhasil dibangun:

```powershell
npm run build
```

## Masalah yang sering terjadi

### Login selalu menampilkan “Email atau password salah”

Pastikan akun sudah dibuat:

```powershell
php artisan db:seed
```

Kemudian gunakan email dan password sesuai tabel akun demo di atas. Periksa juga bahwa `.env` menggunakan database yang sama dengan tempat akun dibuat.

### Perintah `php` atau `composer` tidak dikenali

- Pastikan PHP dan Composer sudah terpasang
- Jika memakai XAMPP, tambahkan folder `C:\xampp\php` ke variabel `PATH`
- Tutup dan buka kembali terminal setelah mengubah `PATH`

### Database SQLite tidak ditemukan

Pastikan file berikut ada:

```text
database/database.sqlite
```

Jika belum ada, buat dengan perintah pada langkah 5, lalu jalankan kembali:

```powershell
php artisan migrate --seed
```

### Tampilan tidak muncul atau CSS tidak dimuat

Jalankan:

```powershell
npm install
npm run build
```

Kemudian refresh browser dengan `Ctrl + F5`.

### Error “Vite manifest not found”

File tampilan belum dibangun. Jalankan:

```powershell
npm run build
```

## Struktur singkat

- `app/` — kode aplikasi dan model
- `database/migrations/` — struktur tabel database
- `database/seeders/` — akun demo dan data awal
- `resources/views/` — halaman tampilan
- `routes/web.php` — daftar URL aplikasi
- `tests/` — test otomatis
