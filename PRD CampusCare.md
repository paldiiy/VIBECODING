# PRD CampusCare

Dec 13, 2026 · @wewe

## Ringkasan dan tujuan

CampusCare adalah aplikasi web helpdesk untuk melaporkan kerusakan fasilitas Gedung dan IT di kampus. Mahasiswa melapor dan memantau tiket, sedangkan admin menangani tiket sebagai teknisi.

Masalah yang diselesaikan: laporan lisan atau lewat chat mudah hilang, statusnya tidak jelas, dan tidak ada catatan siapa yang menangani.

**Tujuan:**

- Setiap laporan punya nomor tiket dan status yang bisa dilacak.
- Waktu penanganan dipantau dengan SLA (Service Level Agreement).
- Dua admin tidak bisa saling menimpa perubahan pada tiket yang sama.
- Setiap perubahan tiket tercatat: siapa, melakukan apa, dan kapan.

**Di luar cakupan versi 1:** aplikasi mobile native, live chat real-time, integrasi SIAKAD, dan notifikasi WhatsApp.

## Pengguna dan hak akses

Hanya ada dua role: **mahasiswa** (pelapor) dan **admin** (pengelola sekaligus teknisi).

| Aktivitas | Mahasiswa | Admin |
| --- | --- | --- |
| Daftar akun sendiri | Ya | Tidak, dibuat lewat seeder atau admin lain |
| Buat tiket pengaduan | Ya | Tidak |
| Lihat tiket | Milik sendiri | Semua |
| Ambil, lepas, alihkan, selesaikan tiket | Tidak | Ya |
| Buka ulang tiket dan beri rating | Milik sendiri | Tidak |
| Komentar pada tiket | Milik sendiri | Semua |
| Kelola kategori, lokasi, SLA, pengguna | Tidak | Ya |
| Lihat audit trail | Riwayat tiket sendiri | Lengkap |

## Fitur

Prioritas **Wajib** harus ada saat dikumpulkan; **Tambahan** dikerjakan jika waktu cukup.

### Mahasiswa

| Fitur | Keterangan | Prioritas |
| --- | --- | --- |
| Registrasi dan login | Nama, NIM, email, password; NIM dan email unik | Wajib |
| Buat pengaduan | Judul, kategori, lokasi, deskripsi, prioritas, foto (maks. 3 file, 2 MB per file) | Wajib |
| Daftar tiket saya | Cari nomor atau judul, filter status | Wajib |
| Detail dan pelacakan | Status, admin penangani, target SLA, riwayat | Wajib |
| Komentar | Tanya jawab dengan admin di dalam tiket | Wajib |
| Buka ulang tiket | Paling lambat 3 hari setelah Resolved, wajib isi alasan | Wajib |
| Rating layanan | Bintang 1–5 dan ulasan setelah Resolved | Tambahan |
| Notifikasi di aplikasi | Saat status berubah atau ada komentar | Tambahan |
| Profil | Ubah data diri dan password | Tambahan |

### Admin

| Fitur | Keterangan | Prioritas |
| --- | --- | --- |
| Dashboard | Jumlah tiket per status, tiket terlambat SLA, tiket per kategori | Wajib |
| Antrean tiket | Filter status, kategori, prioritas, SLA, penangani | Wajib |
| Tangani tiket | Ambil, lepas, alihkan, selesaikan atau tolak dengan catatan | Wajib |
| Ubah prioritas | Target SLA dihitung ulang dan tercatat | Wajib |
| Audit trail | Riwayat per tiket dan log seluruh sistem | Wajib |
| Kelola kategori dan lokasi | Tambah, ubah, nonaktifkan | Wajib |
| Kelola pengguna | Lihat, nonaktifkan, tambah admin | Tambahan |
| Atur SLA | Ubah target jam per prioritas | Tambahan |
| Ekspor laporan | CSV atau PDF per periode | Tambahan |

## Alur status tiket dan SLA

Status hanya boleh berubah lewat transisi di bawah ini; permintaan lain ditolak oleh API.

&#91;embedded content: alur status tiket · 3 status\]

| Transisi | Pelaku | Syarat |
| --- | --- | --- |
| Open → In Progress | Admin | Tiket belum punya penangani |
| In Progress → Open | Admin penangani | Wajib isi alasan |
| In Progress → In Progress (alihkan) | Admin | Pilih admin tujuan, wajib isi alasan |
| In Progress → Resolved | Admin penangani | Wajib isi catatan; hasil: diperbaiki atau ditolak |
| Resolved → Open | Mahasiswa pelapor | Maks. 3 hari, wajib isi alasan |

### Target SLA

Angka berikut adalah usulan awal, dihitung dalam jam kalender sejak tiket dibuat.

| Prioritas | Contoh | Target diambil (jam) | Target selesai (jam) |
| --- | --- | --- | --- |
| Darurat | Korsleting, kebocoran besar | 1 | 8 |
| Tinggi | Internet satu gedung mati | 4 | 24 |
| Sedang | Proyektor atau AC kelas rusak | 8 | 72 |
| Rendah | Kursi rusak, cat mengelupas | 24 | 120 |

Indikator SLA: **Aman**, **Hampir Terlambat** (75% waktu terpakai), dan **Terlambat**. Jika tiket dibuka ulang, target dihitung lagi dari waktu pembukaan ulang.

## Hard problem: race condition dan audit trail

Saat dua admin mengubah tiket yang sama, permintaan yang lebih dulu tersimpan berhasil. Permintaan kedua ditolak dengan **409 Conflict**. Teknik yang dipakai adalah **optimistic locking** dengan kolom `version` untuk mencegah *lost update*.

| Urutan | Admin A | Admin B | Tiket di database |
| --- | --- | --- | --- |
| 1 | Membuka tiket | Membuka tiket | Open, versi 1 |
| 2 | Klik Ambil, mengirim versi 1 |  | In Progress (A), versi 2 |
| 3 |  | Klik Ambil, mengirim versi 1 | Tidak berubah |
| 4 | Menerima 200 OK | Menerima 409 Conflict, diminta memuat ulang | In Progress (A), versi 2 |

Perubahan tiket dan catatan audit disimpan dalam satu transaksi, sehingga keduanya berhasil atau keduanya batal:

```php
DB::transaction(function () use ($ticket, $admin, $version) {
    $affected = Ticket::whereKey($ticket->id)
        ->where('version', $version)
        ->where('status', 'open')
        ->update([
            'status'      => 'in_progress',
            'assignee_id' => $admin->id,
            'version'     => $version + 1,
        ]);

    abort_if($affected === 0, 409, 'Tiket sudah diubah. Muat ulang halaman.');

    TicketHistory::create([
        'ticket_id'    => $ticket->id,
        'user_id'      => $admin->id,
        'action'       => 'claimed',
        'from_status'  => 'open',
        'to_status'    => 'in_progress',
        'from_version' => $version,
        'to_version'   => $version + 1,
    ]);
});
```

**Aturan wajib:**

- Semua permintaan yang mengubah tiket harus menyertakan `version`.
- Versi diperiksa di klausa `WHERE` saat menulis, bukan hanya dibaca lalu dibandingkan di PHP.
- Tabel audit hanya bisa ditambah; aplikasi tidak menyediakan ubah atau hapus.
- Audit menyimpan pelaku, aksi, status dan versi sebelum-sesudah, alasan, alamat IP, dan waktu.

## Rancangan database

Database yang diusulkan adalah MySQL 8 dengan engine InnoDB, yang mendukung transaksi.

| Tabel | Kolom utama |
| --- | --- |
| `users` | id, name, nim (unik, kosong untuk admin), email, password, role, is\_active |
| `categories` | id, name, group (Gedung atau IT), is\_active |
| `locations` | id, building, room, is\_active |
| `sla_policies` | id, priority, response\_hours, resolution\_hours |
| `tickets` | id, code, user\_id, category\_id, location\_id, assignee\_id, title, description, priority, status, **version**, response\_due\_at, resolution\_due\_at, responded\_at, resolved\_at, resolution\_type, resolution\_note, rating, review |
| `ticket_attachments` | id, ticket\_id, file\_path, original\_name, size |
| `ticket_comments` | id, ticket\_id, user\_id, body, created\_at |
| `ticket_histories` | id, ticket\_id, user\_id, action, from\_status, to\_status, from\_version, to\_version, note, ip\_address, created\_at |
| `notifications` | tabel bawaan Laravel |

Relasi utama: satu mahasiswa punya banyak tiket; satu tiket punya banyak lampiran, komentar, dan riwayat. Format kode tiket: `CC-2026-0001`.

## REST API

API memakai awalan `/api/v1` dan autentikasi Laravel Sanctum. Tombol aksi tiket di halaman web memanggil API yang sama, sehingga aturan state machine hanya ditulis sekali.

| Method | Endpoint | Fungsi | Akses |
| --- | --- | --- | --- |
| POST | `/login`, `/logout` | Masuk dan keluar | Semua |
| GET | `/tickets` | Daftar tiket | Mahasiswa (miliknya), admin |
| POST | `/tickets` | Buat tiket | Mahasiswa |
| GET | `/tickets/{id}` | Detail beserta `version` | Pemilik, admin |
| POST | `/tickets/{id}/claim` | Ambil tiket | Admin |
| POST | `/tickets/{id}/release` | Lepas tiket | Admin penangani |
| POST | `/tickets/{id}/transfer` | Alihkan tiket | Admin |
| POST | `/tickets/{id}/resolve` | Selesaikan atau tolak | Admin penangani |
| POST | `/tickets/{id}/reopen` | Buka ulang | Pemilik |
| PATCH | `/tickets/{id}/priority` | Ubah prioritas | Admin |
| POST | `/tickets/{id}/comments` | Tambah komentar | Pemilik, admin |
| GET | `/tickets/{id}/histories` | Audit trail tiket | Pemilik, admin |

| Kode respons | Arti |
| --- | --- |
| 200 / 201 | Berhasil |
| 401 / 403 | Belum login / tidak berhak |
| 409 | `version` kedaluwarsa |
| 422 | Input tidak valid atau transisi status tidak diizinkan |

## Teknologi, halaman, dan kebutuhan non-fungsional

| Bagian | Pilihan |
| --- | --- |
| Bahasa | PHP 8.5 |
| Framework | Laravel 13 |
| Tampilan | Blade dan Bootstrap 5 |
| Database | MySQL 8 |
| Autentikasi | Session untuk web, Sanctum untuk API |
| Folder proyek | `campuscare` |

### Halaman

- **Umum:** beranda, login, registrasi.
- **Mahasiswa:** dashboard, buat pengaduan, tiket saya, detail tiket, profil.
- **Admin:** dashboard, antrean tiket, detail tiket, kategori, lokasi, pengguna, pengaturan SLA, audit trail, laporan.

### Non-fungsional

- **Keamanan:** password di-hash, proteksi CSRF, Policy untuk hak akses, batas 5 percobaan login per menit.
- **Upload:** hanya JPG, PNG, atau PDF; disimpan di storage privat.
- **Tampilan:** responsif di HP dan laptop, berbahasa Indonesia.
- **Performa:** daftar memakai pagination dan tampil di bawah 2 detik pada data uji 1.000 tiket.

## Kriteria penerimaan dan tahapan

Proyek dianggap selesai jika semua fitur Wajib berjalan dan skenario berikut lolos uji.

| Skenario uji | Hasil yang diharapkan |
| --- | --- |
| Dua admin mengambil tiket dengan versi yang sama | Satu 200, satu 409, hanya satu catatan audit |
| Admin menyelesaikan tiket memakai versi lama | 409, data tidak berubah |
| Penyimpanan audit sengaja digagalkan | Perubahan tiket ikut dibatalkan |
| Tiket Open langsung diminta Resolved | 422 |
| Mahasiswa membuka tiket orang lain | 403 |
| Target selesai terlewati | Tiket bertanda Terlambat |

### Tahapan pengerjaan

1. Instalasi Laravel 13, database, migrasi, seeder, dan login dua role.
2. Kategori, lokasi, buat tiket, upload, daftar dan detail tiket.
3. State machine, optimistic locking, audit trail, dan REST API.
4. SLA, komentar, dashboard, dan fitur Tambahan.
5. Pengujian, perbaikan tampilan, dan dokumentasi.
