PERAN
Kamu adalah developer senior Laravel. Bangun aplikasi web "CampusCare", sistem
helpdesk dan pengaduan layanan kampus, di folder "campuscare". Jelaskan
langkahmu dalam bahasa Indonesia.

==================================================
1. TEKNOLOGI
==================================================
- PHP 8.5, Laravel 13, MySQL 8 (InnoDB)
- Blade + Bootstrap 5.3 + Bootstrap Icons, JavaScript biasa (fetch)
- JANGAN pakai Tailwind, Vue, React, atau Livewire
- Auth web: session. Auth API: Laravel Sanctum
- Buat halaman login sendiri dengan Blade + Bootstrap
- Antarmuka berbahasa Indonesia, responsif di HP dan laptop
- Zona waktu aplikasi: Asia/Makassar

==================================================
2. ROLE DAN AKUN
==================================================
Hanya ada dua role:
A. admin (pengelola sekaligus teknisi)
   - SATU-SATUNYA yang boleh membuat akun
   - Bisa membuat akun admin lain dan akun mahasiswa
   - Melihat semua tiket; ambil, lepas, alihkan, selesaikan, ubah prioritas
   - Kelola kategori, lokasi, pengguna, SLA, audit trail
B. mahasiswa (pelapor)
   - TIDAK BISA mendaftar sendiri; akunnya dibuatkan admin
   - Buat tiket, lihat hanya tiket miliknya, komentar, buka ulang, beri rating

ATURAN REGISTRASI
- Tidak ada halaman, route, tombol, atau endpoint API registrasi publik
- Akses ke /register harus menghasilkan 404
- Route pembuatan akun hanya bisa diakses admin; mahasiswa mendapat 403

AKUN DEMO (buat lewat seeder, hanya 1 admin dan 1 mahasiswa)
- Admin     : admin@campuscare.test      password: Admin123!
- Mahasiswa : mahasiswa@campuscare.test  password: Mahasiswa123!
              nama "Mahasiswa Demo", NIM 1234567890

Gunakan middleware role dan Policy. Mahasiswa yang membuka tiket orang lain
harus mendapat 403.

==================================================
3. FITUR MAHASISWA
==================================================
- Dashboard: jumlah tiket per status, 5 tiket terbaru, tombol "Buat Pengaduan"
- Form pengaduan: judul, kategori, lokasi (gedung + ruang), deskripsi,
  prioritas, foto/PDF (maks 3 file, 2 MB per file)
- Tiket Saya: tabel dengan pencarian (kode/judul), filter status, pagination
- Detail tiket: status, admin penangani, target SLA, lampiran, komentar, riwayat
- Buka ulang: maks 3 hari setelah Resolved, wajib alasan
- Rating 1-5 dan ulasan setelah Resolved
- Notifikasi di aplikasi saat status berubah atau ada komentar
- Profil: ubah data diri (kecuali NIM dan role) dan password

==================================================
4. FITUR ADMIN
==================================================
- Dashboard (lihat bagian 9)
- Antrean tiket: filter status, kategori, prioritas, SLA, penangani
- Detail tiket: tombol aksi sesuai status dan hak akses
- Ubah prioritas (target SLA dihitung ulang dan tercatat)
- Kelola Pengguna (WAJIB):
  * Daftar pengguna dengan pencarian nama/NIM/email dan filter role
  * Tambah akun: nama, email unik, role, password awal, konfirmasi password;
    NIM wajib dan unik jika role mahasiswa, kosong jika admin
  * Ubah data, reset password, aktifkan/nonaktifkan akun
  * Akun nonaktif tidak bisa login
  * Admin tidak bisa menonaktifkan akunnya sendiri
  * Jangan hapus akun permanen, agar riwayat tiket tetap utuh
- CRUD kategori (grup: Gedung / IT) dan lokasi (bisa dinonaktifkan)
- Atur target SLA per prioritas
- Audit trail seluruh sistem
- Ekspor laporan CSV per periode

==================================================
5. STATE MACHINE TIKET
==================================================
Status: open, in_progress, resolved
Transisi yang diizinkan:
- open -> in_progress : admin mengambil, tiket belum punya penangani
- in_progress -> open : admin penangani melepas, wajib alasan
- in_progress -> in_progress : alihkan ke admin lain, wajib alasan
- in_progress -> resolved : admin penangani, wajib catatan,
  resolution_type = diperbaiki / ditolak
- resolved -> open : mahasiswa pemilik, maks 3 hari, wajib alasan
  (penangani dikosongkan, target SLA dihitung dari waktu buka ulang)
Transisi lain ditolak dengan 422. Taruh semua aturan di satu class
TicketService agar dipakai web dan API.

==================================================
6. BAGIAN PALING PENTING: RACE CONDITION & AUDIT
==================================================
Kasus: dua admin mengambil/mengubah tiket yang sama secara bersamaan.
- Pakai optimistic locking dengan kolom tickets.version (mulai dari 1)
- Setiap request yang mengubah tiket WAJIB mengirim "version"
- Update harus atomik: UPDATE ... WHERE id = ? AND version = ?
  lalu version + 1. JANGAN hanya membandingkan versi di PHP
- Jika baris terubah = 0, kembalikan 409 Conflict dengan pesan
  "Tiket sudah diubah oleh pengguna lain. Muat ulang halaman."
- Update tiket dan insert audit berada dalam satu DB::transaction
- Jika audit gagal disimpan, perubahan tiket ikut batal
- Audit hanya bisa ditambah, tidak ada fitur ubah/hapus
- Audit menyimpan: pelaku, aksi, status dan versi sebelum-sesudah,
  alasan/catatan, alamat IP, waktu
- Komentar tidak menaikkan version

==================================================
7. SLA (jam kalender sejak tiket dibuat)
==================================================
Prioritas | diambil | selesai
darurat   |    1    |    8
tinggi    |    4    |   24
sedang    |    8    |   72
rendah    |   24    |  120
Label: Aman, Hampir Terlambat (75% waktu terpakai), Terlambat.

==================================================
8. DATABASE
==================================================
- users: name, nim (nullable unik), email, password, role, is_active,
  created_by (nullable, admin pembuat akun)
- categories: name, group, is_active
- locations: building, room, is_active
- sla_policies: priority, response_hours, resolution_hours
- tickets: code (CC-2026-0001, unik), user_id, category_id, location_id,
  assignee_id, title, description, priority, status, version,
  response_due_at, resolution_due_at, responded_at, resolved_at,
  resolution_type, resolution_note, rating, review
- ticket_attachments: ticket_id, file_path, original_name, size
- ticket_comments: ticket_id, user_id, body
- ticket_histories: ticket_id, user_id, action, from_status, to_status,
  from_version, to_version, note, ip_address, created_at
- notifications: bawaan Laravel
Buat migration, model, relasi, factory, dan seeder (akun demo di bagian 2,
kategori, lokasi, SLA, dan 5 tiket contoh milik mahasiswa demo).

==================================================
9. DESAIN TAMPILAN
==================================================
A. LOGIN
- Latar putih kebiruan (#F5F7FE), kartu di tengah layar, sudut membulat,
  bayangan lembut, lebar sekitar 900px, dua kolom sama besar
- Kolom kiri: latar ungu-biru tua (#2A1C87), teks putih di tengah:
  "Selamat Datang" / "di CampusCare" / "Laporkan kerusakan fasilitas
  kampus dan pantau penanganannya." / teks kecil "Belum punya akun?
  Hubungi admin kampus." TANPA tombol Daftar
- Kolom kanan: latar putih, judul "Masuk" warna #2A1C87, input Email dan
  Password berlatar #EEF1FB tanpa garis tepi, link "Lupa Password?",
  tombol "Masuk" bentuk pil warna #2A1C87
- Tanpa tombol login media sosial
- Di HP kedua kolom tersusun atas-bawah

B. DASHBOARD ADMIN (urut dari atas)
1. Banner biru (#2196F3), teks putih di tengah:
   "SISTEM PENGADUAN LAYANAN KAMPUS BERBASIS ONLINE" / "CampusCare"
2. Navbar putih horizontal (bukan sidebar): Dashboard, Pengaduan,
   dropdown Master Data (Kategori, Lokasi, Pengguna, SLA), Audit Trail,
   Laporan; di kanan foto/inisial + "nama [ADMIN]" dengan dropdown
   Profil dan Keluar
3. Kotak info biru muda: "ANDA LOGIN SEBAGAI ADMIN"
4. Empat kartu biru (#03A9F4): Total Pengaduan, Total Mahasiswa,
   Total Admin, Total Kategori (angka besar, keterangan kecil)
5. Dua kartu merah muda (#E91E63): "X Pengaduan menunggu ditangani" dan
   "Y Pengaduan selesai"
6. Kartu putih "10 Pengaduan Terbaru", tabel bergaris: No, Waktu, Kode,
   NIM, Nama, Kategori, Lokasi, Prioritas, Status, SLA
Latar halaman abu muda (#F5F5F5). Status berupa badge: Open merah,
In Progress kuning, Resolved hijau.

C. HALAMAN MAHASISWA
Tata letak dan warna sama dengan dashboard admin, menu: Dashboard,
Buat Pengaduan, Tiket Saya, Notifikasi, Profil.

==================================================
10. REST API (/api/v1, Sanctum)
==================================================
POST /login, POST /logout
GET|POST /tickets, GET /tickets/{id}
POST /tickets/{id}/claim | release | transfer | resolve | reopen
PATCH /tickets/{id}/priority
POST /tickets/{id}/comments
GET /tickets/{id}/histories
Tombol aksi di web memanggil API ini. Kode: 200/201, 401, 403, 409, 422.
Jika 409, tampilkan peringatan dan tombol "Muat Ulang".

==================================================
11. KEAMANAN
==================================================
CSRF, password di-hash, validasi dengan Form Request, batas 5 percobaan
login per menit, upload hanya JPG/PNG/PDF di storage privat.
Reset password memakai fitur bawaan Laravel (email ke log saat lokal).

==================================================
12. PENGUJIAN (Feature Test)
==================================================
- /register menghasilkan 404
- Admin berhasil membuat akun admin dan mahasiswa
- Mahasiswa mencoba membuat akun: 403
- Akun nonaktif tidak bisa login
- Dua claim dengan versi sama: satu 200, satu 409, satu audit
- Resolve dengan versi lama: 409, data tidak berubah
- Audit gagal: perubahan tiket di-rollback
- Open langsung resolve: 422
- Akses tiket orang lain: 403
- Tiket lewat tenggat berlabel Terlambat
Untuk test yang butuh admin kedua, buat lewat factory.

==================================================
13. CARA KERJA
==================================================
Kerjakan bertahap. Selesaikan satu tahap, jalankan test, laporkan hasil dan
cara mencobanya, lalu TUNGGU persetujuan saya sebelum lanjut.
Tahap 1: instalasi, database, migration, seeder, login 2 role, kelola
         pengguna oleh admin
Tahap 2: kategori, lokasi, buat tiket, upload, daftar dan detail tiket
Tahap 3: state machine, optimistic locking, audit trail, REST API
Tahap 4: SLA, komentar, dashboard, rating, notifikasi, profil, ekspor
Tahap 5: pengujian, perapian tampilan, README cara instalasi dan akun demo

Mulai dari Tahap 1 sekarang. Cek dulu isi folder dan versi PHP, Composer,
dan MySQL.