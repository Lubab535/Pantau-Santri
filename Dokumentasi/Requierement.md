# Requirement Pantau Santri

Dokumen ini merangkum kebutuhan fungsional dan teknis aplikasi Pantau Santri.

## 1. Tujuan

Menyediakan sistem berbasis web/API untuk pendataan santri asrama, absensi menggunakan QR, persetujuan izin keluar oleh dua saksi, pemantauan tagihan dan nilai, serta notifikasi kepada pengguna terkait.

## 2. Pengguna dan Otorisasi

- **Admin/Pengurus**: mengelola akun, kategori, santri, nilai, tagihan, melihat absensi/riwayat, dan bertindak sebagai saksi Pengurus.
- **Satpam**: memindai QR, melihat data santri/absensi/izin, dan bertindak sebagai saksi Satpam.
- **Guru**: melihat santri dan mencatat nilai; hanya boleh mengubah atau menghapus nilai miliknya.
- **Wali**: mendaftar dengan NIS, melihat data anak yang terhubung, mengajukan atau membatalkan izin yang masih diajukan, serta melihat status, tagihan, nilai, dan dokumen izin anak.
- Santri tidak memiliki akun aplikasi.
- Pendaftaran akun Admin tidak dibuka untuk umum. Akun Satpam dan Guru harus diaktifkan Admin sebelum dapat login.
- Setiap endpoint harus memeriksa autentikasi dan otorisasi yang sesuai. Wali tidak boleh membaca atau mengubah data santri lain.

## 3. Requirement Fungsional

### 3.1 Akun dan autentikasi

- Menyediakan pendaftaran, login, logout, dan endpoint informasi pengguna saat ini.
- Menggunakan password hash dan token API Bearer Sanctum.
- Menolak login akun yang belum aktif dan menerapkan throttle login.
- Pendaftaran Wali wajib memverifikasi NIS santri aktif yang belum terhubung ke wali lain, lalu menghubungkan santri ke akun tersebut.
- Admin dapat melihat daftar pengguna dengan filter/pencarian, memperbarui, mengaktifkan, dan menghapus akun.

### 3.2 Kategori dan data santri

- Menyediakan CRUD kategori untuk keberadaan, tunggakan, dan performa belajar.
- Menyediakan CRUD data santri, pencarian nama/NIS, filter kategori/kamar, pagination, status aktif, serta riwayat.
- Menghasilkan `qr_code` acak unik berawalan `PS-` untuk santri baru dan menyediakan representasi QR untuk kartu.
- Menyediakan unggah foto JPG/PNG maksimal 2 MB.
- Data santri yang dihapus menggunakan soft delete.

### 3.3 Absensi

- Hanya Satpam yang boleh melakukan scan QR.
- QR tidak valid atau santri nonaktif menghasilkan respons tidak ditemukan.
- Scan keluar dari status Di Dalam wajib memiliki izin disetujui yang masih berlaku; tanpa izin, permintaan ditolak.
- Scan masuk memperbarui status keberadaan dan menyelesaikan izin yang berjalan.
- Scan masuk setelah waktu kembali menandai keterlambatan dan menghitung menit terlambat.
- Scan, perubahan status, dan catatan absensi harus konsisten melalui transaksi database.
- Perubahan keberadaan memicu notifikasi untuk wali terkait.
- Daftar absensi menyediakan filter tanggal, santri, dan keterlambatan serta pagination.

### 3.4 Izin keluar

- Wali dapat membuat izin dengan waktu keluar dan kembali serta alasan.
- Satu izin memiliki dua keputusan saksi yang terpisah: Pengurus dan Satpam.
- Izin hanya disetujui jika kedua saksi setuju; satu penolakan menjadikan izin ditolak dengan alasan.
- Hanya Admin/Satpam yang boleh memutuskan sebagai saksi sesuai role.
- Wali hanya boleh membatalkan izin dengan status diajukan.
- Keputusan izin harus dilakukan secara atomik menggunakan transaksi database.
- Izin disetujui menyediakan dokumen PDF yang memuat nomor izin dan informasi kedua saksi.
- Permohonan dan keputusannya mengirim notifikasi ke pihak terkait.

### 3.5 Pembayaran

- Admin dapat membuat, melihat, mengubah, dan menghapus tagihan serta mencatat pembayaran lunas.
- Pembayaran lunas mencatat waktu pembayaran dan Admin pencatat.
- Sistem memperbarui kategori tunggakan santri dan mengirim notifikasi konfirmasi.
- Scheduler mengirim pengingat sesuai konfigurasi hari sebelum jatuh tempo dan menandai tagihan yang lewat jatuh tempo.
- Wali hanya dapat melihat tagihan milik anak yang terhubung.

### 3.6 Nilai dan performa

- Admin dan Guru dapat mencatat nilai untuk santri aktif.
- Admin dapat memilih Guru pencatat; Guru yang login tercatat sebagai pemilik nilai.
- Guru hanya dapat mengubah/menghapus nilai yang dibuatnya.
- Kategori performa santri dihitung dari rata-rata seluruh nilai menggunakan ambang konfigurasi.
- Wali hanya dapat melihat nilai anak yang terhubung.

### 3.7 Notifikasi dan dashboard

- Menyediakan daftar notifikasi milik pengguna, penandaan baca individual, dan penandaan semua telah dibaca.
- Menyediakan dashboard yang menampilkan informasi sesuai role.
- Notifikasi mencakup perubahan status keberadaan, izin, pembayaran, dan proses sistem yang relevan.

### 3.8 Website

- Menggunakan Blade sebagai kerangka tampilan dan mengambil data aplikasi melalui REST API.
- Memusatkan request API di wrapper client yang menambahkan Bearer token dan menangani respons 401/403/422.
- Menyediakan halaman sesuai role untuk dashboard dan fitur masing-masing.
- Halaman scan Satpam mendukung kamera pada browser/perangkat yang kompatibel.
- Teks antarmuka dan pesan pengguna menggunakan Bahasa Indonesia.

## 4. Requirement Data

Database domain terdiri dari sembilan tabel:

| Tabel | Data yang disimpan |
| --- | --- |
| `users` | Nama, email unik, telepon, password hash, role, dan status aktif. |
| `categories` | Nama, jenis kategori, deskripsi, dan warna; kombinasi jenis/nama unik. |
| `items` | NIS unik, biodata, foto, QR unik, relasi wali/PIC/kategori, status aktif, dan `deleted_at`. |
| `transactions` | Nomor izin unik, santri, pemohon, alasan, waktu keluar/kembali, status, alasan penolakan, dan waktu keputusan. |
| `transaction_details` | Dua baris per izin untuk role saksi Pengurus dan Satpam, keputusan, catatan, serta waktu keputusan. |
| `attendances` | Santri, petugas scan, izin opsional, arah, waktu scan, dan informasi keterlambatan. |
| `payments` | Santri, judul, jumlah, jatuh tempo, waktu lunas, status, pencatat, dan catatan. |
| `grades` | Santri, Guru pencatat, mata pelajaran, jenis penilaian, semester, nilai 0–100, dan catatan. |
| `notifications` | Pengguna, santri opsional, tipe, judul, isi, status baca, dan waktu baca. |

Semua tabel memiliki `created_at` dan `updated_at`. Riwayat transaksi, absensi, pembayaran, dan nilai menggunakan aturan foreign key yang mencegah penghapusan referensi yang masih dipakai. Detail izin dan notifikasi mengikuti aturan cascade yang ditetapkan migration.

## 5. Requirement API dan Validasi

- Semua endpoint REST menggunakan prefix `/api`.
- Endpoint selain register dan login membutuhkan token Bearer.
- Respons berhasil mengikuti format `{ "success": true, "message": "...", "data": {}, "meta": {} }`; validasi gagal menggunakan `success: false` dan rincian `errors`.
- Menggunakan kode status HTTP sesuai hasil autentikasi, otorisasi, keberadaan data, validasi, dan throttle (termasuk 401, 403, 404, 422, dan 429).
- Daftar data mendukung pagination dan parameter filter/pencarian sesuai modul.
- Dokumentasi endpoint dibuat dalam OpenAPI 3 dan dapat dilihat melalui L5 Swagger.

## 6. Requirement Non-Fungsional dan Keamanan

- Stack aplikasi menggunakan PHP 8.3, Laravel 13, MySQL/MariaDB, Composer, Node.js/npm, dan Vite.
- Password harus di-hash; password/token tidak dimasukkan ke log.
- Validasi request wajib dilakukan di server meskipun form web memiliki validasi antarmuka.
- Akses wali dibatasi pada santri yang telah terhubung; operasi Admin/Guru/Satpam dibatasi sesuai role dan policy.
- Operasi absensi QR dan keputusan izin harus menjaga konsistensi transaksi.
- Aplikasi harus dijalankan melalui HTTPS di deployment agar akses kamera browser dan token terlindungi.
- Task terjadwal harus dijalankan di lingkungan produksi untuk memproses pengingat pembayaran dan keterlambatan izin.
- Perubahan penting dibuktikan dengan Feature Test dan build frontend.

## 7. Seeder Awal

Seeder membuat kategori awal untuk status keberadaan, tunggakan, performa belajar, serta satu akun Admin aktif. Email awal diatur melalui `ADMIN_INITIAL_EMAIL`, sedangkan password wajib diisi melalui `ADMIN_INITIAL_PASSWORD` sebelum menjalankan seeder.

Pada environment `local` atau `testing`, `DatabaseSeeder` juga membuat data demo yang dapat di-seed ulang: 3 akun Pengurus tambahan (total 4 termasuk Admin awal), 12 Wali, 2 Satpam, 5 Guru, 20 santri, 8 izin dengan status yang bervariasi, dan 60 nilai. Akun demo aktif dan menggunakan password `password`; seeder demo menolak dijalankan di environment lain. Jangan gunakan akun demo di produksi.
