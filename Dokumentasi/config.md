# Setup, Menjalankan, dan Panduan Pengguna

## 1. Prasyarat

- PHP 8.3 dengan ekstensi yang dibutuhkan Laravel dan driver database yang dipilih (misalnya `pdo_mysql` atau `pdo_sqlite`).
- Composer.
- Node.js dan npm.
- MySQL/MariaDB untuk penggunaan normal, atau SQLite untuk pengembangan lokal ringan.
- Git untuk mengambil source code.

Di Windows, Laragon dapat menyediakan PHP, MySQL, dan terminal. Pastikan perintah `php`, `composer`, `node`, dan `npm` dapat dijalankan dari terminal.

## 2. Instalasi Lokal

Jalankan perintah dari folder root proyek.

### 2.1 Pasang dependencies dan siapkan environment

```powershell
composer install
npm install
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
```

Jika `.env` sudah ada, jangan menimpanya; cukup edit file tersebut. Buat database MySQL/MariaDB kosong melalui Laragon atau alat administrasi database yang digunakan.

Atur setidaknya nilai berikut dalam `.env`:

```dotenv
APP_NAME="Pantau Santri"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pantau_santri
DB_USERNAME=root
DB_PASSWORD=

ADMIN_INITIAL_EMAIL=admin@pantausantri.local
ADMIN_INITIAL_PASSWORD="GANTI_DENGAN_PASSWORD_ADMIN_YANG_KUAT"
PANTAU_PAYMENT_REMINDER_DAYS=3
```

Sesuaikan nama database, user, dan password dengan konfigurasi lokal Anda. Jangan gunakan password contoh di atas pada server bersama/produksi, dan jangan commit file `.env`.

Untuk memakai SQLite, biarkan `DB_CONNECTION=sqlite` seperti `.env.example`, lalu pastikan file `database/database.sqlite` tersedia:

```powershell
New-Item -ItemType File -Path database\database.sqlite -Force
```

### 2.2 Buat kunci, migrasikan database, dan isi data awal

```powershell
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
```

`ADMIN_INITIAL_PASSWORD` wajib diisi sebelum `migrate --seed`; seeder akan gagal dengan pesan yang menjelaskan konfigurasi yang belum tersedia bila kosong. Seeder menambahkan kategori awal dan akun Admin jika belum ada.

### 2.3 Jalankan aplikasi

Buka dua terminal di folder proyek. Jalankan backend pada terminal pertama:

```powershell
php artisan serve
```

Kemudian jalankan Vite pada terminal kedua:

```powershell
npm run dev
```

Buka `http://localhost:8000`. Jika menggunakan domain Laragon, sesuaikan `APP_URL` dan URL yang dibuka. Pada lingkungan lokal non-HTTPS, akses kamera browser umumnya hanya diizinkan melalui `localhost`; deployment harus menggunakan HTTPS.

Untuk membuat bundle frontend produksi:

```powershell
npm run build
```

## 3. API dan Dokumentasi Swagger

Endpoint REST berada pada prefix `/api`. Setelah dependensi tersedia, generate dokumentasi OpenAPI:

```powershell
php artisan l5-swagger:generate
```

Buka UI dokumentasi di:

```text
http://localhost:8000/api/documentation
```

Register dan login adalah endpoint publik. Endpoint lainnya menggunakan header:

```http
Authorization: Bearer <token>
Accept: application/json
```

Antarmuka web mengirim token secara otomatis setelah pengguna login.

## 4. Menjalankan Task Terjadwal

Task proses aplikasi didaftarkan setiap hari pukul 01.00. Untuk memeriksa proses secara manual saat development:

```powershell
php artisan pantau:process-scheduled-tasks
```

Untuk development, Laravel dapat menjalankan scheduler terus-menerus:

```powershell
php artisan schedule:work
```

Di server produksi, tambahkan satu cron yang menjalankan Laravel Scheduler tiap menit:

```cron
* * * * * cd /path/ke/Pantau-Santri && php artisan schedule:run >> /dev/null 2>&1
```

Ganti `/path/ke/Pantau-Santri` dengan lokasi instalasi di server. Scheduler menggunakan timezone aplikasi; atur nilai `timezone` di `config/app.php` (default `UTC`) dan timezone server sesuai jadwal operasional.

## 5. Tutorial Pengguna

### 5.1 Admin/Pengurus

1. Buka `/login`, masuk menggunakan email `ADMIN_INITIAL_EMAIL` dan password yang ditetapkan pada `.env` sebelum seeding.
2. Pada menu **Pengguna**, tinjau akun Satpam/Guru yang menunggu aktivasi; aktifkan akun sebelum pengguna tersebut login.
3. Atur kategori melalui menu **Kategori**.
4. Tambahkan data santri melalui **Data Santri → Tambah Santri**. QR dibuat otomatis; foto opsional dengan batas JPG/PNG 2 MB.
5. Buka menu kartu QR dari daftar santri untuk melihat dan mencetak Kartu Tanda Santri.
6. Kelola nilai melalui **Nilai**, tagihan melalui **Tagihan**, dan permohonan izin melalui **Izin Keluar**. Pada halaman izin, berikan keputusan sebagai saksi Pengurus.
7. Periksa dashboard, notifikasi, absensi, atau riwayat santri sesuai menu yang tersedia.

### 5.2 Satpam

1. Daftar melalui `/register` dengan role Satpam, lalu tunggu Admin mengaktifkan akun.
2. Setelah aktif, login melalui `/login`.
3. Buka **Scan QR** untuk memulai kamera dan pindai QR pada kartu santri. Izinkan akses kamera di browser.
4. Buka **Cek Santri** untuk mencari/memeriksa data, dan **Absensi** untuk meninjau catatan scan.
5. Buka **Izin Keluar** untuk meninjau permohonan dan memberi keputusan sebagai saksi Satpam.

Scan keluar membutuhkan izin yang sudah disetujui kedua saksi dan masih berlaku. Jika browser tidak menyediakan akses kamera, pastikan izin kamera aktif dan akses melalui localhost atau HTTPS.

### 5.3 Guru

1. Daftar melalui `/register` dengan role Guru.
2. Minta Admin mengaktifkan akun, kemudian login.
3. Buka **Data Santri** untuk mencari dan melihat informasi santri sesuai hak akses.
4. Buka **Nilai → Tambah Nilai** untuk memilih santri, memasukkan mata pelajaran, penilaian, semester, skor, dan catatan.
5. Nilai dapat diubah atau dihapus oleh Guru yang mencatatnya. Nilai lain tetap ditampilkan tanpa aksi tersebut.

### 5.4 Wali

1. Pastikan data santri sudah dibuat Admin dan NIS diketahui.
2. Daftar melalui `/register` dengan role Wali serta NIS santri. NIS harus valid dan belum terhubung ke akun Wali lain. Setelah berhasil, akun Wali aktif dan data anak terhubung.
3. Login melalui `/login`, lalu buka **Anak** untuk memeriksa biodata dan status keberadaan.
4. Gunakan **Izin Keluar** untuk membuat permohonan. Pantau status dan keputusan kedua saksi; izin yang masih diajukan dapat dibatalkan.
5. Setelah izin disetujui, buka detail izin untuk mengunduh dokumen PDF.
6. Buka **Tagihan** dan **Nilai** untuk melihat informasi milik anak yang terhubung, serta **Notifikasi** untuk membaca pembaruan.

## 6. Pengujian dan Troubleshooting

Jalankan seluruh tes:

```powershell
php artisan test --compact
```

Bangun aset frontend:

```powershell
npm run build
```

| Gejala | Pemeriksaan |
| --- | --- |
| Seeder Admin gagal | Pastikan `ADMIN_INITIAL_PASSWORD` telah diisi di `.env`, lalu jalankan `php artisan config:clear` dan ulangi `php artisan migrate --seed`. |
| Koneksi database gagal | Periksa `DB_CONNECTION`, nama database, host, port, user, dan password; pastikan service MySQL/MariaDB berjalan. |
| Foto tersimpan tetapi tidak tampil | Jalankan `php artisan storage:link` dan pastikan `APP_URL` mengarah ke host aplikasi. |
| Aset Vite tidak ditemukan | Untuk development, jalankan `npm run dev`; untuk penggunaan bundle, jalankan `npm run build`. |
| Kamera QR tidak bisa dibuka | Periksa izin kamera browser dan gunakan localhost atau HTTPS. |
| Pengguna tidak dapat login | Untuk Satpam/Guru, minta Admin mengaktifkan akun. Pastikan email/password benar dan akun Wali telah berhasil terhubung menggunakan NIS. |
| Pengingat atau penandaan terlambat tidak berjalan | Jalankan `php artisan schedule:work` saat development atau periksa cron `schedule:run` di server. |
