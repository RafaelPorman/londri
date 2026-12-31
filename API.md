# REST API Londri

Jalankan composer install, php artisan migrate, lalu php artisan serve.
Gunakan database dan APP_KEY yang sudah dikonfigurasi pada .env.

POST /api/login menerima email, password, dan device_name opsional.
Respons berisi token, token_type Bearer, dan user.
Kirim Authorization: Bearer <token> untuk endpoint lain.
Token berlaku 30 hari. POST /api/logout mencabut token yang digunakan.
GET /api/me mengembalikan pengguna.

Pemilik dan staf dapat memakai endpoint berikut.
- GET dan POST /api/member
- PUT /api/member/{member}
- GET dan POST /api/sesi-cuci
- GET dan POST /api/inventaris
- PATCH /api/inventaris/{inventory}
- GET dan POST /api/barang-tertinggal
- PATCH /api/barang-tertinggal/{lostItem}
- GET dan POST /api/pengadaan

GET daftar menggunakan pagination 20 data per halaman dengan parameter page.
Field penulisan dan aturan validasi mengikuti LaundryController yang juga digunakan web.
Respons penulisan berisi message, status 201 untuk pembuatan dan 200 untuk pembaruan.
Respons dashboard dan laporan menggunakan pembungkus data.

Khusus pemilik
- GET /api/pemilik/dashboard
- GET /api/pemilik/laporan?start_date=2027-01-01&end_date=2027-01-31
- PATCH /api/pemilik/pengadaan/{procurement}/selesai

Khusus staf
- GET /api/staf/dashboard

Role lama admin dan user tetap dipetakan ke pemilik dan staf.
Login dibatasi 5 permintaan per menit per IP.
Error API selalu JSON, termasuk 401, 403, 404 dan validasi 422.
Tidak ada endpoint pendaftaran publik atau pengubahan role.

Pengujian lokal menggunakan SQLite in-memory.
23 tes dan 119 assertion lulus, termasuk tes web yang sudah ada.
