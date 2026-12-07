# Dokumentasi Pantau Santri

## 1. Gambaran Umum

Pantau Santri adalah aplikasi web dan REST API untuk membantu pondok pesantren atau asrama mengelola data santri, absensi QR, izin keluar, pembayaran, nilai, dan pemberitahuan. Santri tidak memiliki akun aplikasi; identitasnya tersimpan sebagai data santri dan dapat dikenali melalui QR pada Kartu Tanda Santri.

Website dibuat menggunakan Blade dan mengambil data melalui REST API. Dengan demikian, halaman web menampilkan kerangka antarmuka, sedangkan data dan aturan akses diproses oleh API.

## 2. Teknologi

- Backend: PHP 8.3 dan Laravel 13.
- Database: MySQL/MariaDB; SQLite juga tersedia untuk pengembangan atau pengujian.
- Autentikasi API: Laravel Sanctum dengan Bearer token.
- Dokumentasi API: OpenAPI 3 melalui L5 Swagger.
- QR: `simplesoftwareio/simple-qrcode`.
- Dokumen izin PDF: `barryvdh/laravel-dompdf`.
- Frontend: Blade, Vite, Tailwind CSS 4, Alpine.js, dan `html5-qrcode`.

## 3. Metode dan Arsitektur

- Route API berada di `routes/api.php` dan menggunakan prefix `/api`; route halaman web dikelompokkan di `routes/web/`.
- Controller API memproses request dan mengembalikan JSON; logika domain dipisahkan ke Service, validasi menggunakan Form Request, dan representasi data menggunakan API Resource.
- Eloquent ORM digunakan untuk akses dan relasi data. Policy serta middleware role digunakan untuk membatasi operasi.
- Respons API memakai bentuk umum `success`, `message`, `data`, dan `meta`. Error validasi menyertakan `errors`.
- Daftar data menggunakan pagination, pencarian, serta filter yang relevan.
- Pemindaian QR dan proses keputusan izin dijalankan dalam database transaction.
- JavaScript halaman memakai modul API bersama di `resources/js/api/`; token Bearer disimpan di `localStorage`.
- Tugas terjadwal dijalankan lewat Laravel Scheduler.

## 4. Role dan Hak Akses

| Role | Tanggung jawab utama |
| --- | --- |
| Admin/Pengurus | Mengelola akun dan aktivasi, kategori, data santri, nilai, tagihan, serta memberikan keputusan sebagai saksi Pengurus. |
| Satpam | Memindai QR untuk absensi, memeriksa data santri, melihat absensi dan izin, serta memberikan keputusan sebagai saksi Satpam. |
| Guru | Melihat data santri dan mencatat nilai. Guru hanya dapat mengubah atau menghapus nilai yang dicatatnya sendiri. |
| Wali | Melihat data anak yang terhubung ke akunnya, mengajukan atau membatalkan izin yang masih diajukan, dan melihat nilai, tagihan, serta dokumen izin anak. |

Akun Satpam dan Guru yang baru mendaftar menunggu aktivasi Admin. Akun Wali menghubungkan diri ke satu data santri melalui NIS saat mendaftar. Hak akses API tetap menjadi batas utama; mengetahui URL halaman web tidak memberikan akses ke data yang tidak diizinkan.

## 5. Fitur dan Alur Bisnis

### Autentikasi dan akun

- Pendaftaran dan login tersedia untuk Wali, Satpam, dan Guru; Admin awal disediakan oleh seeder.
- Login akun yang belum aktif ditolak. Percobaan login dibatasi dengan throttle.
- API menyediakan logout dan endpoint profil pengguna saat ini.
- Admin dapat mencari, memperbarui, mengaktifkan, dan menghapus akun.

### Data santri dan QR

- Admin mengelola data santri, status, foto, serta kategori keberadaan, tunggakan, dan performa.
- Foto santri dibatasi ke JPG/PNG maksimal 2 MB.
- Kode QR acak dibuat untuk santri saat data dibuat. Admin dapat melihat dan mencetak kartu QR.
- Penghapusan santri dilakukan sebagai soft delete. Riwayat aktivitas dapat dilihat sesuai otorisasi pengguna.
- Wali hanya dapat mengakses data santri yang terhubung ke akunnya.

### Absensi QR

Satpam memindai QR dari halaman scan. Jika status santri Di Dalam, sistem mencatat arah keluar dan memerlukan izin yang disetujui serta masih berlaku. Jika santri berada di luar, pemindaian mencatat arah masuk dan memperbarui status keberadaan. Keterlambatan dihitung terhadap waktu kembali izin. Perubahan absensi dan status dikelola oleh API dalam transaksi database.

### Izin keluar dengan dua saksi

1. Wali mengajukan izin untuk anak yang terhubung.
2. Sistem membuat keputusan saksi Pengurus dan Satpam dengan status menunggu.
3. Admin dan Satpam memberikan persetujuan atau penolakan. Izin baru disetujui setelah kedua saksi setuju; penolakan satu saksi menolak izin.
4. Wali dapat membatalkan izin selama statusnya masih diajukan.
5. Dokumen izin PDF tersedia setelah izin disetujui dan memuat informasi kedua saksi.

### Pembayaran

- Admin membuat dan mengelola tagihan, lalu mencatat pembayaran melalui aksi Catat lunas.
- Task terjadwal mengirim pengingat menjelang jatuh tempo dan menandai pembayaran terlambat.
- Status tunggakan santri diperbarui sesuai kondisi tagihan.
- Wali hanya melihat tagihan milik anak yang terhubung.

### Nilai

- Admin dan Guru dapat mencatat nilai sesuai hak akses masing-masing.
- Performa belajar dihitung dari rata-rata nilai santri. Ambang kategori dapat diatur di `config/pantau.php`.
- Wali dapat melihat nilai anak yang terhubung.

### Notifikasi dan task terjadwal

Pengguna dapat melihat notifikasi miliknya, menandai notifikasi individual telah dibaca, atau menandai semuanya telah dibaca. Scheduler dijadwalkan setiap hari pukul 01.00 untuk memproses pengingat dan tunggakan pembayaran serta izin yang melewati waktu kembali.

## 6. Data Utama

Aplikasi mengelola sembilan tabel domain:

1. `users` — akun dan role pengguna.
2. `categories` — kategori keberadaan, tunggakan, dan performa.
3. `items` — biodata santri, QR, status, wali, dan soft delete.
4. `transactions` — permohonan izin keluar.
5. `transaction_details` — keputusan saksi Pengurus dan Satpam.
6. `attendances` — catatan scan masuk dan keluar.
7. `payments` — tagihan dan status pembayaran.
8. `grades` — penilaian akademik.
9. `notifications` — notifikasi per pengguna.

Relasi dan aturan penghapusan data diterapkan melalui migration dan foreign key.

## 7. API dan Dokumentasi API

API menggunakan prefix `/api`. Endpoint selain pendaftaran dan login membutuhkan Bearer token. Endpoint utama meliputi:

- Autentikasi: `/api/auth/register`, `/api/auth/login`, `/api/auth/logout`, `/api/auth/me`.
- Dashboard dan akun: `/api/dashboard`, `/api/users`.
- Kategori dan santri: `/api/categories`, `/api/items`, termasuk foto, QR, dan riwayat.
- Absensi: `/api/attendances`, `/api/attendances/scan`.
- Izin: `/api/transactions`, termasuk keputusan saksi, pembatalan, dan dokumen.
- Pembayaran: `/api/payments`, termasuk aksi `/pay`.
- Nilai: `/api/grades`.
- Notifikasi: `/api/notifications`, termasuk `/read` dan `/read-all`.

Skema OpenAPI dan UI Swagger tersedia di `/api/documentation` setelah dokumentasi digenerate. Lihat [config.md](config.md) untuk perintah generate.
