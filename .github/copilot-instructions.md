# Proyek: Pantau Santri (Sistem Absensi & Pemantauan Santri Berbasis Web)

## Ringkasan
Aplikasi backend REST API untuk pondok pesantren/asrama. Santri TIDAK punya akun;
mereka diidentifikasi lewat kode QR pada Kartu Tanda Santri. Satpam memindai QR untuk
absensi masuk/keluar. Wali santri mengajukan izin, melihat status, nilai, dan tagihan.
Izin keluar wajib disetujui 2 saksi (Pengurus/admin dan Satpam).

## Tech Stack
- Laravel (PHP 8.2+), arsitektur REST API, awalan route `/api`
- MySQL (kompatibel MariaDB)
- Laravel Sanctum (Bearer token)
- Swagger/OpenAPI 3 via `darkaonline/l5-swagger` (anotasi `@OA\...` di controller)
- `simplesoftwareio/simple-qrcode` (QR), `barryvdh/laravel-dompdf` (PDF izin)
- Laravel Scheduler untuk tugas otomatis

## Konvensi Kode
- PSR-12, MVC + Service layer (logika bisnis di `app/Services`), API Resource untuk output,
  Form Request untuk validasi, Policy/Middleware untuk otorisasi berbasis role.
- Gunakan Eloquent (tanpa raw query tidak aman), migration + seeder untuk semua tabel.
- Format respons seragam:
  `{ "success": true, "message": "...", "data": {...}, "meta": {...} }`
  Saat error: `success=false` dan `errors` berisi detail validasi.
- Kode HTTP: 200, 201, 401 (tanpa token), 403 (role tidak berhak), 404, 422 (validasi), 429 (throttle).
- Daftar data wajib pagination (`page`, `per_page`), pencarian (`search`), dan filter via query string.
- Pesan error dan teks antarmuka berbahasa Indonesia.
- Password di-hash bcrypt; login di-throttle; token & password tidak boleh masuk log.
- Operasi scan QR dan persetujuan izin WAJIB dalam DB transaction.
- Upload foto maksimal 2 MB (jpg/png).

## Role (kolom users.role)
`admin` (Pengurus), `satpam`, `guru`, `wali`.
- Akun admin/satpam/guru yang baru daftar: `is_active = 0`, tidak bisa login sampai diaktifkan admin.
- Wali mendaftar dengan memverifikasi NIS santri; setelah itu `items.wali_id` diisi.
- Wali HANYA boleh mengakses data santri yang `items.wali_id`-nya = id wali tersebut.

## Skema Database (9 tabel; semua punya created_at & updated_at)
1. **users**: id, name(100), email(150, unique), phone(20, null), password(255), role ENUM(admin,satpam,guru,wali), is_active TINYINT default 0
2. **categories**: id, name(100), type ENUM(status_keberadaan,tunggakan,performa_belajar), description(255, null), color(20, null); UNIQUE(type,name)
3. **items** (data santri, soft delete): id, nis(20, unique), name(100), gender ENUM(L,P), birth_date(null), room(50,null), photo(255,null), qr_code(64, unique), father_name, mother_name, parent_phone(20), address TEXT (semuanya nullable), wali_id FK users (null, SET NULL), pic_id FK users (null, SET NULL), status_category_id FK categories, tunggakan_category_id FK categories, performa_category_id FK categories (null), is_active default 1, deleted_at; INDEX(name), INDEX(status_category_id)
4. **transactions** (izin keluar): id, permission_number(30, unique, mis. IZN/2026/0001), item_id FK items, requested_by FK users, reason TEXT, leave_date DATETIME, return_date DATETIME, status ENUM(diajukan,disetujui,ditolak,dibatalkan,berlangsung,terlambat,selesai) default diajukan, reject_reason(255,null), decided_at(null); INDEX(item_id,status)
5. **transaction_details** (2 baris saksi per izin): id, transaction_id FK (CASCADE), witness_role ENUM(pengurus,satpam), witness_id FK users (null sampai memutuskan), decision ENUM(menunggu,setuju,tolak) default menunggu, note(255,null), decided_at(null); UNIQUE(transaction_id,witness_role)
6. **attendances**: id, item_id FK, scanned_by FK users, transaction_id FK (null), direction ENUM(masuk,keluar), scanned_at DATETIME, is_late TINYINT default 0, late_minutes INT UNSIGNED default 0, note(255,null); INDEX(item_id,scanned_at)
7. **payments**: id, item_id FK, title(100), amount DECIMAL(12,2), due_date DATE, paid_at(null), status ENUM(belum_bayar,terlambat,lunas) default belum_bayar, recorded_by FK users (null, SET NULL), note(255,null); INDEX(item_id,status), INDEX(due_date)
8. **grades**: id, item_id FK, teacher_id FK users, subject(100), assessment(50, mis. Harian/UTS/UAS), semester(20, mis. 2026/Ganjil), score DECIMAL(5,2) 0–100, notes(255,null); INDEX(item_id,semester)
9. **notifications** (user_id CASCADE): id, user_id FK, item_id FK (null), type ENUM(status_keberadaan,pengingat_pembayaran,izin,sistem), title(150), message TEXT, is_read default 0, read_at(null); INDEX(user_id,is_read)

Aturan referensial: tabel riwayat (transactions, attendances, payments, grades) → ON DELETE RESTRICT;
transaction_details & notifications → CASCADE; kolom opsional (wali_id, pic_id, recorded_by) → SET NULL.

## Seeder Awal
- categories: status_keberadaan = Di Dalam, Di Luar, Izin; tunggakan = Lunas, Belum Jatuh Tempo, Menunggak;
  performa_belajar = Sangat Baik, Baik, Cukup, Perlu Pembinaan
- 1 akun admin aktif

## Aturan Bisnis
**Scan QR (POST /api/attendances/scan, body: qr_code, khusus satpam)**
- Cari santri dari qr_code; jika tidak ketemu/tidak aktif → 404 "QR tidak valid".
- Arah ditentukan dari status santri saat ini:
  - Status "Di Dalam" → arah KELUAR: wajib ada izin berstatus `disetujui` yang berlaku. Jika tidak ada → 422
    (peringatan keluar tanpa izin). Jika ada: catat attendance keluar, status santri → "Izin", status izin → `berlangsung`.
  - Status bukan "Di Dalam" → arah MASUK: catat attendance masuk, status santri → "Di Dalam", izin → `selesai`.
    Jika melewati return_date → is_late=1 dan hitung late_minutes.
- Kirim notifikasi status keberadaan ke wali santri tersebut.

**Izin dengan 2 saksi**
- Wali membuat izin (status `diajukan`) → sistem otomatis membuat 2 baris transaction_details
  (pengurus, satpam) dengan decision `menunggu` + kirim notifikasi ke admin & satpam.
- Admin = saksi pengurus, Satpam = saksi satpam. Endpoint approve/reject memakai role pengguna
  untuk menentukan baris saksi mana yang diputuskan; role lain → 403.
- Izin menjadi `disetujui` hanya jika kedua saksi `setuju`; jika salah satu `tolak` → izin `ditolak`
  (simpan reject_reason). Setelah disetujui, dokumen PDF izin (memuat kedua saksi) dapat diunduh.
- Wali bisa membatalkan izin hanya saat status masih `diajukan`.

**Status keberadaan**: Di Dalam ↔ Izin lewat scan. "Di Luar" (di luar asrama tanpa izin berlaku, mis. lewat
batas waktu kembali) ditetapkan oleh Scheduler dan memicu notifikasi ke admin & wali.

**Pembayaran**: tagihan dibuat admin (belum_bayar). Scheduler harian: jika jatuh tempo ≤ 3 hari (konfigurasi)
→ kirim notifikasi pengingat ke wali; jika lewat jatuh tempo → status `terlambat` dan kategori tunggakan
santri → "Menunggak". Saat admin mencatat lunas (PATCH /pay): isi paid_at & recorded_by, kategori tunggakan
diperbarui, kirim konfirmasi ke wali.

**Performa belajar**: dihitung dari rata-rata nilai; ambang default ≥85 Sangat Baik, ≥75 Baik, ≥60 Cukup,
selain itu Perlu Pembinaan (taruh di config agar bisa diubah).

**Scheduler (Laravel Task Scheduling)**: (1) pengingat & penandaan tagihan terlambat, (2) pemeriksaan izin yang
melewati return_date → izin `terlambat` + status santri "Di Luar" + notifikasi.

## Matriks Hak Akses Ringkas
- admin: CRUD akun, kategori, santri, nilai, tagihan; cetak QR; saksi pengurus; lihat absensi & riwayat.
- satpam: scan QR, lihat santri/absensi/izin, saksi satpam.
- guru: lihat santri; input nilai (ubah/hapus hanya nilai yang ia input).
- wali: hanya data anaknya; ajukan/batalkan izin; lihat status, nilai, tagihan, dokumen izin.
- Semua: register/login/logout/me, dashboard (isi sesuai role), notifikasi milik sendiri.

## Daftar Endpoint (prefix /api; semua kecuali register & login butuh Bearer token)
Auth: POST auth/register, POST auth/login, POST auth/logout, GET auth/me
Dashboard & akun: GET dashboard; GET users (filter role,is_active), PUT users/{id}, PATCH users/{id}/activate, DELETE users/{id} (admin)
Kategori: GET/POST categories, GET/PUT/DELETE categories/{id} (tulis: admin)
Santri: GET/POST items (filter: search,status_category_id,tunggakan_category_id,performa_category_id,room,page),
  GET/PUT/DELETE items/{id} (DELETE = soft delete), POST items/{id}/photo, GET items/{id}/qr, GET items/{id}/history
Absensi: POST attendances/scan (satpam), GET attendances (filter tanggal,item_id,is_late)
Izin: POST transactions (wali), GET transactions (filter status,item_id), GET transactions/{id},
  POST transactions/{id}/approve, POST transactions/{id}/reject (admin,satpam), PATCH transactions/{id}/cancel (wali),
  GET transactions/{id}/document (PDF)
Pembayaran: GET/POST payments, GET/PUT/DELETE payments/{id}, PATCH payments/{id}/pay
Nilai: GET/POST grades, PUT/DELETE grades/{id}
Notifikasi: GET notifications, PATCH notifications/{id}/read, PATCH notifications/read-all

## Swagger
Setiap endpoint WAJIB punya anotasi OpenAPI (summary, tags, security bearerAuth, request body, response 200/201/401/403/404/422).
Definisikan `@OA\Info` (title "Pantau Santri API", version 1.0.0) dan `@OA\SecurityScheme(bearerAuth)`.
UI di /api/documentation, generate dengan `php artisan l5-swagger:generate`.

## Cara Kerja Copilot
Kerjakan per tahap sesuai instruksi saya, jangan melompat. Setelah tiap tahap, jelaskan singkat file apa
yang dibuat dan cara mengujinya. Jangan mengarang fitur di luar spesifikasi ini.

## Frontend (Website) — Struktur Folder & Aturan

### Teknologi
Blade + Vite + Tailwind CSS + Alpine.js. Website mengonsumsi REST API (`/api/...`) lewat
`fetch` dengan header `Authorization: Bearer <token>`. Halaman Blade hanya berisi kerangka UI;
data diambil lewat JavaScript dari API.

### Struktur Folder View (WAJIB diikuti, jangan menumpuk di root `resources/views`)

```
resources/
├── css/
│   └── app.css
├── js/
│   ├── app.js                      # entry point Vite
│   ├── api/
│   │   ├── client.js               # wrapper fetch (base URL, Bearer token, handle 401/403/422)
│   │   ├── auth.js
│   │   ├── items.js
│   │   ├── attendances.js
│   │   ├── transactions.js
│   │   ├── payments.js
│   │   ├── grades.js
│   │   └── notifications.js
│   ├── components/                 # logika UI yang dipakai ulang
│   │   ├── qr-scanner.js
│   │   ├── toast.js
│   │   └── data-table.js
│   └── pages/                      # 1 file JS per halaman, nama mengikuti folder view
│       ├── auth/
│       ├── admin/
│       ├── satpam/
│       ├── guru/
│       └── wali/
└── views/
    ├── layouts/
    │   ├── app.blade.php           # layout utama setelah login
    │   ├── guest.blade.php         # layout login/registrasi
    │   └── partials/
    │       ├── navbar.blade.php
    │       ├── sidebar-admin.blade.php
    │       ├── sidebar-satpam.blade.php
    │       ├── sidebar-guru.blade.php
    │       ├── sidebar-wali.blade.php
    │       └── flash.blade.php
    ├── components/                 # Blade component (<x-...>) yang dipakai ulang
    │   ├── ui/
    │   │   ├── button.blade.php
    │   │   ├── card.blade.php
    │   │   ├── badge-status.blade.php
    │   │   ├── modal.blade.php
    │   │   ├── table.blade.php
    │   │   ├── pagination.blade.php
    │   │   └── empty-state.blade.php
    │   └── form/
    │       ├── input.blade.php
    │       ├── select.blade.php
    │       ├── textarea.blade.php
    │       └── file-upload.blade.php
    ├── auth/
    │   ├── login.blade.php
    │   └── register.blade.php
    ├── dashboard/
    │   ├── admin.blade.php
    │   ├── satpam.blade.php
    │   ├── guru.blade.php
    │   └── wali.blade.php
    ├── admin/
    │   ├── pengguna/               # kelola akun & aktivasi
    │   │   └── index.blade.php
    │   ├── kategori/
    │   │   └── index.blade.php
    │   ├── santri/
    │   │   ├── index.blade.php
    │   │   ├── create.blade.php
    │   │   ├── edit.blade.php
    │   │   └── kartu-qr.blade.php  # tampilan cetak Kartu Tanda Santri
    │   ├── nilai/
    │   │   └── index.blade.php
    │   ├── tagihan/
    │   │   ├── index.blade.php
    │   │   └── form.blade.php
    │   └── izin/
    │       ├── index.blade.php     # daftar + keputusan saksi 1
    │       └── show.blade.php
    ├── satpam/
    │   ├── scan/
    │   │   └── index.blade.php     # halaman pemindaian QR (mobile-first)
    │   ├── cek-santri/
    │   │   └── index.blade.php     # cek status saat ada tamu
    │   ├── absensi/
    │   │   └── index.blade.php
    │   └── izin/
    │       ├── index.blade.php     # daftar + keputusan saksi 2
    │       └── show.blade.php
    ├── guru/
    │   ├── santri/
    │   │   └── index.blade.php
    │   └── nilai/
    │       ├── index.blade.php
    │       └── form.blade.php
    ├── wali/
    │   ├── anak/
    │   │   └── show.blade.php      # status keberadaan + biodata anak
    │   ├── izin/
    │   │   ├── index.blade.php
    │   │   ├── create.blade.php
    │   │   └── show.blade.php      # + tombol unduh dokumen
    │   ├── tagihan/
    │   │   └── index.blade.php
    │   └── nilai/
    │       └── index.blade.php
    ├── shared/                     # dipakai lebih dari satu role
    │   ├── notifikasi/
    │   │   └── index.blade.php
    │   ├── riwayat/
    │   │   └── santri.blade.php
    │   └── santri/
    │       └── detail.blade.php
    ├── pdf/
    │   └── izin.blade.php          # template dompdf dokumen izin 2 saksi
    └── errors/
        ├── 401.blade.php
        ├── 403.blade.php
        ├── 404.blade.php
        └── 500.blade.php
```

### Struktur Route & Controller Web (pisahkan dari API)
```
routes/
├── api.php                         # endpoint REST (prefix /api)
├── web.php                         # hanya memuat file di bawah
└── web/
    ├── auth.php
    ├── admin.php
    ├── satpam.php
    ├── guru.php
    ├── wali.php
    └── shared.php

app/Http/Controllers/
├── Api/                            # controller REST API (+ anotasi Swagger)
│   ├── AuthController.php
│   ├── ItemController.php
│   └── ...
└── Web/                            # controller yang hanya me-return view
    ├── Auth/
    ├── Admin/
    ├── Satpam/
    ├── Guru/
    ├── Wali/
    └── Shared/
```

### Aturan Frontend
- Satu halaman = satu file Blade di folder rolenya + (jika perlu) satu file JS di `js/pages/<role>/`.
- Dilarang menaruh view langsung di root `resources/views` (kecuali `welcome` jika ada).
- Dilarang menulis blok `<script>` panjang (>15 baris) di dalam Blade; pindahkan ke `resources/js/pages/`.
- Bagian UI yang muncul di ≥2 halaman WAJIB dijadikan Blade component di `components/`.
- Semua panggilan API lewat `js/api/client.js`; jangan `fetch` langsung di halaman.
- Token disimpan di `localStorage`; jika API membalas 401, hapus token dan redirect ke halaman login.
- Menu sidebar dan akses halaman mengikuti role; role yang salah diarahkan ke 403.
- Halaman scan Satpam wajib responsif untuk ponsel/tablet (mobile-first), berbahasa Indonesia.
- Badge status memakai warna konsisten: Di Dalam (hijau), Izin (kuning), Di Luar (merah).