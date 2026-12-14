# CampusCare

Sistem helpdesk dan pengaduan layanan kampus. Dibangun dengan **PHP 8.5 + Laravel 13 + Blade + Bootstrap 5.3**, tanpa Tailwind/Vue/React/Livewire.

> **Status: Selesai (final).** Seluruh tahap 1–5 sudah dikerjakan, diuji (**86 tes / 459 asersi**), dan disetujui.

## Ringkasan Tahap 5

Tahap 5 menutup proyek dengan pengujian menyeluruh, perbaikan tampilan, dan dokumentasi akhir:

- **Target SLA dinamis**: beranda dan dashboard mahasiswa sekarang membaca kebijakan SLA yang tersimpan, bukan angka tetap. Perubahan target oleh admin langsung tampil di seluruh halaman.
- **Halaman error konsisten** untuk **403, 404, 409, 419, 422, 429, dan 500**:
  - memakai layout publik khusus yang tetap bisa dibuka tanpa login;
  - menjelaskan penyebab, langkah aman, dan tombol aksi (kembali, muat ulang, ke dashboard);
  - respons API tetap mengembalikan JSON, bukan HTML.
- **Aksesibilitas**:
  - tautan **Lewati ke konten utama** pada layout publik, tamu, aplikasi, dan error;
  - landmark `main`, `nav` berlabel, serta `aria-current` pada menu aktif;
  - label eksplisit untuk textarea komentar admin, grup rating bintang, tombol ikon audit/pengguna/laporan;
  - `autocomplete` pada form login, lupa password, dan profil;
  - fokus keyboard terlihat jelas dan dukungan `prefers-reduced-motion`.
- **Tampilan cetak**: halaman laporan punya gaya cetak yang menyembunyikan navigasi dan tombol.
- **Pengujian tambahan** (`tests/Feature/StageFiveTest.php`): SLA dinamis, halaman error, landmark aksesibilitas, throttle login, dan pagination/kecepatan daftar 1.000 tiket (< 2 detik).
- **Dokumentasi akhir**: README ini memuat ringkasan seluruh tahap, matriks hak akses, struktur berkas, daftar endpoint API, hasil pengujian, dan panduan mencoba.

## Ringkasan Tahap 4

Tahap 4 melengkapi SLA, komentar, dashboard baru, rating, notifikasi, profil, dan ekspor laporan:

- **Pengaturan SLA** (admin):
  - target respons dan penyelesaian per prioritas dapat diubah;
  - validasi Form Request `UpdateSlaPolicyRequest`, termasuk larangan target selesai lebih cepat dari target respons;
  - ringkasan tiket aktif per indikator **Aman / Hampir Terlambat / Terlambat** dan jumlah tiket per prioritas.
- **Indikator SLA**:
  - dihitung dari `resolution_due_at` relatif terhadap waktu mulai (`reopened_at` atau `created_at`);
  - **Hampir Terlambat** saat pemakaian waktu ≥ 75%, **Terlambat** setelah melewati target;
  - tiket `Resolved` ditandai **Selesai**;
  - respons yang melewati `response_due_at` ditandai terpisah di detail tiket.
- **Komentar**:
  - mahasiswa dan admin dapat berkomentar pada tiket (termasuk tiket Resolved);
  - komentar masuk audit trail `commented`;
  - komentar mahasiswa memberi notifikasi ke admin aktif, komentar admin memberi notifikasi ke pelapor.
- **Dashboard desain baru**:
  - hero gradient ungu-biru, tanggal, sapaan, dan aksi cepat;
  - kartu KPI Open / In Progress / Lewat SLA / Resolved;
  - grafik batang tiket masuk 7 hari, distribusi kategori, dan tabel tiket berisiko;
  - panel **Kesehatan SLA** dengan bar tersegmentasi Aman / Hampir Terlambat / Terlambat;
  - dashboard mahasiswa menampilkan kesehatan SLA tiket sendiri, notifikasi, dan target SLA.
- **Rating**:
  - hanya pelapor, hanya setelah `Resolved`, dan hanya sekali;
  - rating 1–5 + ulasan opsional, menaikkan `version`, mencatat audit `rated`, dan memberi notifikasi ke admin.
- **Notifikasi**:
  - notifikasi database untuk tiket baru, perubahan status, komentar, dan rating;
  - halaman notifikasi dengan filter **Semua / Belum dibaca**, penanda baru, ikon per jenis, dan aksi tandai semua;
  - lonceng navbar menampilkan jumlah notifikasi belum dibaca.
- **Profil**:
  - ubah nama, NIM (wajib untuk mahasiswa), dan email dengan validasi Form Request;
  - ubah password dengan verifikasi password saat ini;
  - statistik tiket dibuat/selesai, rata-rata rating, dan tiket yang ditangani (admin).
- **Ekspor laporan**:
  - filter periode dengan validasi `ReportRequest`;
  - ringkasan total, selesai, tingkat penyelesaian, rata-rata waktu selesai, rating, tiket lewat SLA, respons terlambat, dan komentar;
  - ekspor CSV berisi target/realisasi respons, target/selesai, hasil, rating, ulasan, indikator SLA, jumlah komentar, dan versi.

## Ringkasan Tahap 3

Tahap 3 menyelaraskan aturan tiket dan membuka REST API penuh:

- **State machine** tiket:
  - `Open → In Progress` saat admin mengambil tiket;
  - `In Progress → Open` saat admin penangani melepas tiket (wajib alasan);
  - `In Progress → In Progress` saat tiket dialihkan ke admin lain (wajib alasan);
  - `In Progress → Resolved` saat admin penangani menyelesaikan/menolak (wajib catatan dan hasil);
  - `Resolved → Open` saat pelapor membuka ulang maksimal 3 hari (wajib alasan).
  - Transisi lain ditolak **422** dengan pesan yang menjelaskan aturannya.
- **Optimistic locking** dengan kolom `version`:
  - setiap aksi wajib mengirim `version`;
  - versi diperiksa di klausa `WHERE` saat menulis (`where('version', $version)`), bukan hanya dibandingkan di PHP;
  - permintaan dengan versi kedaluwarsa ditolak **409 Conflict** dan **tidak ada data yang berubah**;
  - web menampilkan halaman 409, API mengembalikan JSON `{ "code": "conflict" }`.
- **Audit trail append-only**:
  - perubahan tiket dan catatan audit disimpan dalam **satu transaksi**;
  - setiap entri menyimpan pelaku, aksi, status/versi sebelum-sesudah, alasan, alamat IP, dan waktu;
  - model `TicketHistory` menolak operasi ubah dan hapus;
  - halaman **Audit Trail** admin mendukung pencarian tiket, filter aksi, pelaku, dan rentang tanggal.
- **REST API `/api/v1`** dengan Sanctum:
  - `POST /login`, `POST /logout`;
  - `GET/POST /tickets`, `GET /tickets/{id}`;
  - `POST /tickets/{id}/claim`, `/release`, `/transfer`, `/resolve`, `/reopen`, `/rate`;
  - `PATCH /tickets/{id}/priority`;
  - `POST /tickets/{id}/comments`, `GET /tickets/{id}/histories`.
- **Satu sumber aturan**: tombol aksi web dan endpoint API sama-sama memanggil `TicketService`, sehingga state machine, optimistic locking, dan audit hanya ditulis sekali. Validasi juga dipakai bersama lewat Form Request:
  - `ClaimTicketRequest`, `ReleaseTicketRequest`, `TransferTicketRequest`, `ResolveTicketRequest`, `ReopenTicketRequest`, `ChangePriorityRequest`, `RateTicketRequest`, `StoreTicketCommentRequest`.
- **Perubahan prioritas** menghitung ulang `response_due_at` dan `resolution_due_at` serta mencatat audit.
- **Rating** hanya oleh pelapor, hanya setelah `Resolved`, hanya sekali; versi tiket bertambah dan tercatat di audit.
- **UX web**: ringkasan error di atas halaman dan modal aksi otomatis terbuka kembali bila validasi gagal.

## Ringkasan Tahap 2

Tahap 2 mencakup master data dan alur pengaduan mahasiswa:

- **Kategori** (admin): tambah, ubah, aktif/nonaktifkan. Kategori nonaktif tidak muncul di form pengaduan baru, tetapi tetap tersimpan pada tiket lama.
- **Lokasi** (admin): tambah gedung/ruang, ubah, aktif/nonaktifkan. Lokasi nonaktif tidak muncul di form pengaduan baru.
- **Buat pengaduan** (mahasiswa): judul, kategori, lokasi, deskripsi, prioritas, dan lampiran.
- **Upload lampiran**: maksimal 3 file, 2 MB per file, hanya JPG/PNG/PDF, disimpan di **storage privat** (`storage/app/private`) dan diunduh lewat route ber-otorisasi.
- **Kode tiket otomatis** berformat `CC-2026-0001`, dimulai dari versi `1` dan status `Open`.
- **Daftar tiket mahasiswa**: hanya tiket milik sendiri, pencarian kode/judul, filter status, dan pengurutan.
- **Detail tiket**: status, penangani, target SLA, deskripsi, lampiran, riwayat, dan versi tiket.
- **Antrean admin**: seluruh tiket dengan filter status, prioritas, kategori, SLA, dan penangani.
- Validasi master data memakai Form Request (`Store/UpdateCategoryRequest`, `Store/UpdateLocationRequest`).
- Modal ubah kategori/lokasi membuka kembali otomatis bila validasi gagal, dengan ringkasan error di atas halaman.

Modul state machine, optimistic locking, audit, dan REST API yang sudah ada sebagai fondasi telah diselaraskan penuh pada Tahap 3.

## Ringkasan Tahap 1

Tahap 1 mencakup fondasi aplikasi dan pengelolaan akun:

- Instalasi Laravel 13, koneksi database, seluruh migration, model, factory, dan seeder.
- Zona waktu aplikasi **Asia/Makassar**.
- Login session untuk dua role: **admin** dan **mahasiswa**.
- **Tidak ada registrasi publik.** `GET/POST /register` menghasilkan **404**; route, controller, view, dan tautan pendaftaran sudah dihapus.
- **Hanya admin yang dapat membuat akun** (admin maupun mahasiswa).
- Halaman **Kelola Pengguna**:
  - daftar pengguna dengan pencarian nama/NIM/email dan filter role;
  - tambah akun dengan nama, email unik, role, password awal + konfirmasi;
  - NIM wajib dan unik untuk mahasiswa; otomatis kosong untuk admin;
  - ubah nama/email/NIM (role tidak diubah agar riwayat tetap konsisten);
  - reset password;
  - aktifkan/nonaktifkan akun, dengan larangan menonaktifkan akun sendiri;
  - tidak ada route penghapusan permanen.
- Akun nonaktif tidak bisa login dan token API-nya dicabut.
- Lupa/reset password memakai fitur bawaan Laravel. Pada lingkungan lokal, email ditulis ke `storage/logs/laravel.log` (`MAIL_MAILER=log`).
- Middleware role + Policy: mahasiswa yang membuka area admin mendapat **403**.
- Tampilan login dua kolom sesuai desain: latar `#F5F7FE`, panel kiri `#2A1C87`, input `#EEF1FB`, tombol pil, tanpa tombol daftar/media sosial.
- Navigasi dalam aplikasi memakai **navbar horizontal putih**, bukan sidebar.

Modul tiket (state machine, optimistic locking, audit, SLA) sudah ada sebagai fondasi dari pekerjaan sebelumnya. State machine, optimistic locking, dan audit diselaraskan pada Tahap 3; SLA, komentar, dashboard, rating, notifikasi, profil, dan ekspor laporan diselesaikan pada Tahap 4.

## Teknologi

| Komponen | Versi / pilihan |
| --- | --- |
| PHP | 8.5.12 |
| Laravel | 13.46 |
| Database | MySQL/MariaDB (lingkungan ini: MariaDB 10.4 XAMPP) |
| Auth web | Session |
| Auth API | Laravel Sanctum |
| Tampilan | Blade + Bootstrap 5.3 + Bootstrap Icons |
| Pengujian | PHPUnit (SQLite in-memory) |

Catatan: PRD menyebut MySQL 8. Lingkungan pengembangan hanya menyediakan MariaDB 10.4. Skema dan query yang dipakai kompatibel dengan keduanya.

## Instalasi

```bash
composer install
copy .env.example .env        # Linux/macOS: cp .env.example .env
php artisan key:generate
```

Buat database (nama default di `.env` adalah `campuscare_v1`):

```sql
CREATE DATABASE campuscare_v1 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Sesuaikan `DB_*` pada `.env`, lalu:

```bash
php artisan migrate:fresh --seed
php artisan serve
```

Buka `http://127.0.0.1:8000`.

Database lama bernama `campuscare` tidak digunakan dan tidak diubah.

## Akun demo

Seeder hanya membuat **satu admin dan satu mahasiswa** sesuai spesifikasi.

| Role | Email | Password | Keterangan |
| --- | --- | --- | --- |
| Admin | `admin@campuscare.test` | `Admin123!` | Pengelola sekaligus teknisi |
| Mahasiswa | `mahasiswa@campuscare.test` | `Mahasiswa123!` | Nama: **Mahasiswa Demo**, NIM: **1234567890** |

Seeder juga membuat 8 kategori, 8 lokasi, 4 kebijakan SLA, dan 5 tiket contoh milik mahasiswa demo.

## Cara mencoba

1. Jalankan `php artisan migrate:fresh --seed` lalu `php artisan serve`, buka `http://127.0.0.1:8000`.
2. **Sebagai mahasiswa** (`mahasiswa@campuscare.test` / `Mahasiswa123!`):
   - buka **Buat Pengaduan**, isi judul/deskripsi, pilih kategori, lokasi, prioritas, dan lampiran;
   - pantau **Tiket Saya**, buka detail, balas komentar admin;
   - setelah tiket **Resolved**, buka ulang (maks. 3 hari) atau beri rating bintang;
   - cek **Notifikasi** dan **Profil**.
3. **Sebagai admin** (`admin@campuscare.test` / `Admin123!`):
   - lihat KPI dan kesehatan SLA di dashboard;
   - buka **Pengaduan**, ambil tiket (claim), ubah prioritas, alihkan/lepas, lalu selesaikan dengan catatan;
   - kelola **Kategori**, **Lokasi**, **Pengguna**, dan **Pengaturan SLA**;
   - tinjau **Audit Trail** dan unduh **Laporan CSV**.
4. Coba error yang ditangani: buka URL acak (**404**), akses `/admin` sebagai mahasiswa (**403**), atau kirim form tanpa token (**419**).
5. Coba API dengan `POST /api/v1/login` untuk memperoleh token, lalu akses endpoint pada tabel **REST API**.

## Hak akses

| Area | Admin | Mahasiswa |
| --- | --- | --- |
| Login | Ya | Ya |
| Buat akun | Ya | 403 |
| Kelola pengguna | Ya | 403 |
| Kelola kategori &amp; lokasi | Ya | 403 |
| Buat tiket | 403 | Ya |
| Lihat tiket | Semua | Milik sendiri |
| Aksi status tiket (claim/release/transfer/resolve/priority) | Ya | 403 |
| Buka ulang & rating | 403 | Ya (sesuai aturan) |
| Daftar publik `/register` | 404 | 404 |
| Nonaktifkan akun sendiri | Ditolak | — |

## Struktur penting

```
app/
  Enums/                         Role, TicketStatus, Priority, ResolutionType, CategoryGroup
  Http/Requests/Admin/           StoreUserRequest, UpdateUserRequest, ResetUserPasswordRequest,
                                 StoreCategoryRequest, UpdateCategoryRequest, StoreLocationRequest, UpdateLocationRequest,
                                 UpdateSlaPolicyRequest, ReportRequest
  Http/Requests/UpdateProfileRequest.php  Validasi profil
  Http/Requests/UpdatePasswordRequest.php Validasi ubah password
  Http/Requests/Ticket/          Claim, Release, Transfer, Resolve, Reopen, ChangePriority, Rate,
                                 dan StoreTicketComment — validasi aksi tiket untuk web dan API
  Http/Requests/StoreTicketRequest.php  Validasi pengaduan + lampiran
  Http/Controllers/Auth/         LoginController, PasswordResetLinkController, NewPasswordController
  Http/Controllers/Admin/        UserController, DashboardController, TicketController, TicketActionController,
                                 master data, audit, laporan
  Http/Controllers/Student/      DashboardController, TicketController (buat, daftar, detail, komentar,
                                 buka ulang, rating)
  Http/Controllers/Api/          REST API v1 (Sanctum): AuthController + TicketController
  Http/Middleware/EnsureRole.php Pemeriksaan role + status aktif
  Models/User.php                Relasi creator/createdUsers, created_by
  Models/Ticket.php              Relasi tiket + scopeVisibleTo + indikator SLA
  Models/TicketHistory.php       Audit append-only (menolak update/delete)
  Services/TicketService.php     State machine + optimistic locking + audit (satu transaksi),
                                 dipakai bersama oleh web dan API
  Services/SlaService.php        Perhitungan target SLA
  Support/SlaStatus.php          Indikator Aman / Hampir Terlambat / Terlambat + ringkasan
  Notifications/                 TicketActivityNotification (database, jenis created/status/comment/rating)
  Exceptions/                    TicketConflictException (409) dan InvalidTransitionException (422)
database/migrations/             Skema termasuk users.created_by dan notifications
database/seeders/                Akun demo, master data, 5 tiket
resources/views/auth/            Login, lupa password, reset password
resources/views/admin/users/     Kelola pengguna
resources/views/admin/categories/  Kelola kategori
resources/views/admin/locations/   Kelola lokasi
resources/views/admin/tickets/     Antrean dan detail/aksi tiket
resources/views/admin/audit/       Audit trail seluruh sistem
resources/views/student/tickets/   Buat, daftar, dan detail tiket mahasiswa
resources/views/errors/            403, 404, 409, 419, 422, 429, dan 500 (layout publik)
resources/views/components/        Badge status/prioritas/SLA, avatar, kartu error
resources/views/layouts/           Layout publik, tamu, aplikasi (navbar horizontal), dan error
tests/Feature/                   Pengujian akun, master data, pengaduan, state machine/API,
                                 alur tiket, Tahap 4, Tahap 5, dan smoke test halaman
```

## Pengujian

```bash
php artisan test
```

Hasil Tahap 5 (final):

```
Tests: 86 passed (459 assertions)
```

Pengujian khusus Tahap 5 (`tests/Feature/StageFiveTest.php`):

- beranda dan dashboard mahasiswa menampilkan target SLA yang tersimpan dan berubah saat kebijakan diubah;
- halaman **404** dan **403** memakai layout error bermerek dan tetap menyediakan tautan keluar;
- view **419**, **429**, **500**, **409**, dan **422** tampil dengan judul yang benar;
- layout publik, tamu, dan aplikasi memiliki skip link, landmark `main`, `nav` berlabel, dan `aria-current`;
- login diblokir setelah 5 percobaan gagal dalam satu menit;
- antrean 1.005 tiket tetap terpaginasikan 10 per halaman dan tampil di bawah 2 detik;
- target 1.000 tiket sesuai kriteria performa PRD.

Hasil Tahap 4:

```
Tests: 81 passed (422 assertions)
```

Pengujian khusus Tahap 4 (`tests/Feature/StageFourTest.php`):

- admin dapat mengubah kebijakan SLA; target selesai yang lebih cepat dari target respons ditolak;
- mahasiswa tidak dapat mengubah SLA → **403**;
- halaman SLA dan dashboard menampilkan ringkasan kesehatan SLA;
- indikator berubah menjadi **Hampir Terlambat** pada pemakaian waktu ≥ 75%;
- komentar mahasiswa menulis audit dan mengirim notifikasi ke admin;
- komentar admin mengirim notifikasi ke pelapor; mahasiswa lain tidak dapat berkomentar → **403**;
- rating hanya sekali, menaikkan versi, mencatat audit, dan mengirim notifikasi; rating kedua → **422**;
- mahasiswa lain tidak dapat menilai tiket orang lain → **403**;
- profil dapat diperbarui; password lama yang salah ditolak; password baru tersimpan ter-hash;
- notifikasi dapat difilter belum dibaca, ditandai dibaca, dan ditandai semua;
- ekspor CSV mengikuti periode, memuat kolom indikator SLA/komentar, dan tidak memuat tiket di luar periode;
- halaman laporan menampilkan ringkasan periode dan menolak rentang tanggal terbalik.

Hasil Tahap 3 (tetap dipertahankan):

```
Tests: 68 passed (349 assertions)
```

Pengujian khusus Tahap 3 (`tests/Feature/TicketStateMachineApiTest.php`):

- siklus penuh lewat API: claim → transfer → release → claim → resolve;
- setiap transisi menaikkan `version` tepat satu dan menulis satu baris audit;
- klaim dengan versi lama → **409** `conflict`, data dan jumlah audit tidak berubah;
- transisi ilegal (mis. `Open → Resolved`) → **422** `invalid_transition`;
- prioritas tiket `Resolved` tidak dapat diubah → **422**;
- mahasiswa tidak dapat claim/ubah prioritas lewat API → **403**; admin tidak dapat reopen → **403**;
- endpoint rating menaikkan versi, mencatat audit, dan menolak rating kedua → **422**;
- mahasiswa lain tidak dapat menilai tiket orang lain → **403**;
- endpoint histories mengembalikan aktor, aksi, versi, dan waktu;
- aksi web lalu aksi API memakai versi yang sama (satu state machine);
- route aksi web menolak mahasiswa → **403**;
- validasi `version`, `reason` minimal 10 karakter, target transfer harus admin aktif dan bukan diri sendiri;
- audit trail menolak `update` dan `delete`;
- audit HTTP mencatat pelaku, IP, dan versi sebelum-sesudah.

`tests/Feature/TicketWorkflowTest.php` tetap dipertahankan untuk race condition dua admin, rollback audit, batas reopen 3 hari, indikator SLA, dan otorisasi API.

Hasil Tahap 2:

```
Tests: 55 passed (261 assertions)
```

Pengujian khusus Tahap 2:

- `tests/Feature/MasterDataTest.php`
  - hanya admin dapat membuka dan mengubah kategori/lokasi → mahasiswa **403**;
  - tambah, ubah, aktif/nonaktifkan kategori;
  - tambah, ubah, aktif/nonaktifkan lokasi, termasuk lokasi tanpa ruang;
  - validasi nama kategori duplikat dan grup tidak valid.
- `tests/Feature/TicketSubmissionTest.php`
  - mahasiswa membuat tiket → kode `CC-2026-0001`, versi `1`, status `Open`, audit `created`;
  - kode tiket berurutan per tahun;
  - field wajib dan kategori/lokasi nonaktif ditolak;
  - form hanya menampilkan kategori/lokasi aktif;
  - upload 3 lampiran JPG/PNG/PDF tersimpan di disk privat;
  - pemilik dapat mengunduh lampiran, mahasiswa lain **403**;
  - lebih dari 3 file, file > 2 MB, dan tipe tidak didukung ditolak;
  - daftar tiket hanya berisi tiket milik sendiri dan mendukung pencarian/filter;
  - admin melihat seluruh tiket di antrean dan dapat membuka detail;
  - detail menampilkan versi, target SLA, dan riwayat;
  - mahasiswa lain tidak dapat membuka tiket orang lain → **403**;
  - admin tidak dapat membuat tiket mahasiswa → **403**.

Hasil Tahap 1:

```
Tests: 34 passed (143 assertions)
```

Pengujian khusus Tahap 1 (`tests/Feature/AccountManagementTest.php`):

- `/register` (GET dan POST) → **404**, tidak ada akun terbuat.
- Admin dapat membuat akun admin dan mahasiswa.
- NIM wajib untuk mahasiswa, unik; email unik.
- Mahasiswa tidak dapat membuka atau memakai endpoint kelola pengguna → **403**.
- Akun nonaktif tidak dapat login.
- Admin tidak dapat menonaktifkan akun sendiri.
- Reset password dan permintaan tautan reset berfungsi.
- Akun tidak pernah dihapus permanen.
- Seeder sesuai spesifikasi: 1 admin, 1 mahasiswa, 5 tiket, password demo benar.

Pengujian alur tiket (`TicketWorkflowTest`) tetap dipertahankan dan kini menjadi bagian dari suite Tahap 3: race condition dua admin, optimistic locking, rollback audit, transisi ilegal, batas reopen, dan kepemilikan tiket.

## REST API

Semua endpoint berada di bawah `/api/v1` dan memakai **Laravel Sanctum**. Kirim header `Authorization: Bearer <token>` dan `Accept: application/json`.

| Method | Endpoint | Fungsi | Akses |
| --- | --- | --- | --- |
| POST | `/login` | Masuk, mengembalikan token | Semua |
| POST | `/logout` | Mencabut token aktif | Semua |
| GET | `/tickets` | Daftar tiket + filter/paginasi | Mahasiswa (miliknya), admin |
| POST | `/tickets` | Buat tiket | Mahasiswa |
| GET | `/tickets/{id}` | Detail tiket beserta `version` | Pemilik, admin |
| POST | `/tickets/{id}/claim` | Ambil tiket | Admin |
| POST | `/tickets/{id}/release` | Lepas tiket | Admin penangani |
| POST | `/tickets/{id}/transfer` | Alihkan tiket | Admin |
| POST | `/tickets/{id}/resolve` | Selesaikan atau tolak | Admin penangani |
| POST | `/tickets/{id}/reopen` | Buka ulang | Pemilik |
| POST | `/tickets/{id}/rate` | Nilai layanan | Pemilik |
| PATCH | `/tickets/{id}/priority` | Ubah prioritas + hitung ulang SLA | Admin |
| POST | `/tickets/{id}/comments` | Tambah komentar | Pemilik, admin |
| GET | `/tickets/{id}/histories` | Audit trail tiket | Pemilik, admin |

Setiap aksi yang mengubah tiket wajib menyertakan `version`. Respons error yang penting:

| Status | Arti |
| --- | --- |
| `401` | Belum login / token tidak valid |
| `403` | Role atau kepemilikan tidak sesuai |
| `409` | Versi tiket sudah kedaluwarsa (`code: conflict`) |
| `422` | Validasi gagal atau transisi status tidak diizinkan (`code: invalid_transition`) |

## Keamanan

- Password di-hash (bcrypt) melalui cast `hashed`.
- CSRF aktif pada seluruh form web.
- Validasi memakai Form Request.
- Login dibatasi 5 percobaan per menit.
- Upload (tahap tiket) hanya JPG/PNG/PDF, maksimal 3 file × 2 MB, disimpan di storage privat.
- Aksi tiket memakai optimistic locking (`version`) dan audit trail append-only dalam satu transaksi.
- Akun nonaktif ditolak saat login dan seluruh request berikutnya.
- Token Sanctum dicabut saat akun dinonaktifkan atau password direset.

## Rencana tahap berikutnya

Tahap 1–5 selesai. Proyek siap ditinjau dan diserahkan setelah persetujuan akhir.

Pengembangan lanjutan yang mungkin (di luar lingkup PRD saat ini):

1. Integrasi email/SMTP nyata untuk notifikasi dan reset password.
2. Lampiran pada komentar dan pratinjau gambar.
3. Ekspor laporan ke PDF dan penjadwalan laporan berkala.
4. Single sign-on kampus (OAuth/LDAP) dan audit login.
