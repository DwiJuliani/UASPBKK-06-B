# Academic Connect: Pengembangan Platform Konsultasi Akademik antara Mahasiswa dan Dosen Berbasis Web

ACADEMIC CONNECT merupakan aplikasi berbasis web yang dikembangkan untuk mempermudah proses konsultasi akademik antara mahasiswa dan dosen. Sistem ini menyediakan tiga hak akses pengguna, yaitu Admin, Dosen, dan Mahasiswa.

Setiap pengguna memiliki fitur sesuai dengan perannya. Admin bertugas mengelola data pengguna, jadwal konsultasi, pengajuan konsultasi, dan aktivitas sistem. Dosen dapat mengelola jadwal konsultasi serta memproses pengajuan konsultasi dari mahasiswa. Sementara itu, mahasiswa dapat melihat jadwal yang tersedia, mengajukan konsultasi, dan melihat riwayat konsultasi.

Tagline: *"Solusi konsultasi akademik lebih mudah, cepat, dan terintegrasi."*

## Pembagian Tugas dan Tanggung Jawab

| No. | Anggota dan NPM| Tanggung Jawab |
|---|---|---|
| 1 | Elsha Dwi Yanthi Sianipar (G1A024074)| **Backend & Data** – Bertanggung jawab terhadap arsitektur sistem, basis data, logika bisnis, dan kontrol akses. |
| 2 | Dwi Juliani (G1A024084) | **Frontend & Integrasi** – Bertanggung jawab terhadap antarmuka pengguna, alur pengguna, integrasi sistem, dan validasi. |
| 3 | Adiva Luthfiyyah Yulian (G1A024110)| **QA & Pengembangan** – Bertanggung jawab terhadap pengujian otomatis, pengembangan fitur tambahan, uji pengguna, dan dokumentasi. |

## Ruang Lingkup

- **Dikerjakan:** login admin, otorisasi role, dashboard admin, CRUD User, CRUD Konsultasi (termasuk penugasan dosen dan alur status), Laporan (CSV/PDF), Pengaturan (profil, password, SLA), audit log, halaman error 403/404/500.
- **Disiapkan tetapi tanpa UI:** role `dosen` dan `mahasiswa` tersedia di tabel `users`, middleware `role`, dan data seeder. Halaman login dosen/mahasiswa yang sudah ada tetap dipertahankan.
- **Kontribusi orisinal:**
  1. **Penugasan dosen otomatis berbasis beban kerja** — tombol *Tugaskan Otomatis* memilih dosen aktif dengan jumlah konsultasi terbuka (`Menunggu` + `Diproses`) paling sedikit.
  2. **Peringatan konsultasi terlambat (SLA)** — konsultasi berstatus `Menunggu` lebih lama dari X jam (diatur di Pengaturan, default 24 jam) ditandai di dashboard dan tabel konsultasi.
  3. **Audit log** — aksi penting admin dicatat di tabel `activity_logs` dan ditampilkan di kartu *Aktivitas Terbaru* dashboard serta halaman Riwayat Aktivitas.

## Stack

| Komponen | Teknologi |
| --- | --- |
| Framework | Laravel 13 (PHP 8.3+) |
| Database | SQLite (default `.env.example`) / MySQL (mendukung) |
| Tampilan | Blade + CSS kustom (`public/css/admin.css`) + JavaScript vanilla |
| Ikon | Heroicons outline (inline SVG via komponen Blade `<x-icon>`) |
| Font | Inter & Poppins (Google Fonts, fallback system-ui) |
| Pengujian | PHPUnit 12 (`php artisan test`) |
| PDF | Generator internal `App\Support\SimplePdf` (tanpa dependensi eksternal) |

> Aset admin (CSS, JS, gambar) diletakkan di `public/` sehingga **tidak memerlukan `npm install`/`npm run build`** untuk menjalankan modul admin.

## Instalasi Lokal

Prasyarat: PHP >= 8.3 dengan ekstensi `pdo_sqlite` (atau MySQL), Composer.

```bash
composer install
copy .env.example .env        # Windows PowerShell
# cp .env.example .env        # Linux/macOS
php artisan key:generate
```

### Database SQLite (paling mudah)

`.env.example` sudah memakai SQLite. Buat file database bila belum ada:

```powershell
New-Item -ItemType File -Path database/database.sqlite -Force
```

### Database MySQL (opsional)

Ubah `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=...
DB_PORT=....
DB_DATABASE=...
DB_USERNAME=...
DB_PASSWORD=
```

### Migrasi + Seeder data sintetis

```bash
php artisan migrate --seed
# atau untuk mengulang dari awal:
php artisan migrate:fresh --seed
```

Seeder `KonsulPaSeeder` membuat 1 admin, 5 dosen aktif, 5 mahasiswa, 16 konsultasi dengan berbagai status (termasuk 1 konsultasi `Menunggu` yang melewati SLA), jadwal konsultasi, pengaturan SLA 24 jam, dan contoh audit log. **Semua data bersifat sintetis, bukan data pribadi nyata.**

### Menjalankan aplikasi

```bash
php artisan serve
```

Buka `http://localhost:8000` untuk portal Academic Connect (Mahasiswa/Dosen) atau `http://localhost:8000/admin/login` untuk login Admin KonsulPA.

## Akun Demo & Cara Masuk Admin

- **URL login admin:** `http://127.0.0.1:8000/admin/login` (halaman yang sama juga tersedia di `/login`).
- **Email admin:** `admin@konsulpa.test`
- **NIP admin:** `199001012015011001`
- **Password admin:** `password`
- Login admin dapat memakai **email atau NIP**. Setelah berhasil, admin diarahkan ke `/admin/dashboard`.

Akun mahasiswa memakai password: `password`. Akun dosen (portal Academic Connect) memakai password: `dosen12345`.

| Peran | Email | Keterangan |
| --- | --- | --- |
| Admin | `admin@konsulpa.test` | Masuk melalui `/admin/login` atau `/login` |
| Dosen | `ahmadfauzi@gmail.com`, `rinamarlina@gmail.com`, `budisantoso@gmail.com`, `siti.rahmawati@gmail.com`, `andipratama@gmail.com` | Aktif, masuk melalui `/login/dosen` |
| Mahasiswa | `nama disesuaikan` | NIM `disesuaikan`, masuk melalui `/login/mahasiswa` |

### Troubleshooting akses admin

- Jika muncul **403 "Akses Ditolak"** padahal ingin masuk admin, berarti browser masih menyimpan sesi Dosen/Mahasiswa. Klik **"Logout & Masuk sebagai Admin"** di halaman 403, atau buka jendela **Incognito/Private** lalu kunjungi `/admin/login`.
- Halaman 403 menampilkan nama dan role akun yang sedang aktif; tombol **"Kembali ke Dashboard"** mengarah ke dashboard sesuai role tersebut.
- Jika akun admin hilang/rusak, jalankan ulang seeder: `php artisan db:seed --class=KonsulPaSeeder`.
- Jika password admin lupa, reset ke `password` (khusus lokal): `php artisan admin:reset-password` atau `php artisan admin:reset-password admin@konsulpa.test`.

> Kredensial di atas hanya untuk data sintetis. Jangan dipakai di lingkungan produksi. File `.env` sudah masuk `.gitignore` dan `.env.example` tidak berisi rahasia.

## Cara Menjalankan Tes

```bash
php artisan test
```

Saat pengembangan, seluruh **40 tes (237 assertion)** lulus. Rincian skenario dan hasilnya ada di [`docs/hasil-pengujian.md`](docs/hasil-pengujian.md).

## Fitur Admin

1. **Autentikasi & otorisasi**
   - Login dengan Email/NIM/NIP + password, password di-hash (cast `hashed`), session regenerate.
   - Rate limiter 5 percobaan / 60 detik per identifier+IP, ditambah middleware `throttle:10,1` pada route.
   - Middleware `auth` + `role:admin` di semua route `/admin/*`; pengguna non-admin mendapat **403**.
   - Logout menghapus session dan mencatat audit log.
2. **Dashboard Admin**
   - 4 kartu statistik dari database: Total Pengguna, Total Konsultasi, Konsultasi Hari Ini, Tingkat Kepuasan (rata-rata rating 1–5 → persen).
   - Grafik garis SVG *Statistik Konsultasi* dengan filter 7/30 hari (sumbu Y 0–150 kelipatan 50, area fill teal).
   - *Aktivitas Terbaru* dengan waktu relatif Bahasa Indonesia.
   - Banner peringatan SLA jika ada konsultasi terlambat.
3. **Kelola User**
   - Tambah/lihat/ubah/hapus user (admin, dosen, mahasiswa), pencarian, filter role/status, pagination.
   - Validasi email/NIM/NIP unik, password minimal 8 karakter + konfirmasi, role valid.
   - Perlindungan: tidak dapat menghapus diri sendiri/admin terakhir; user yang punya konsultasi tidak dapat dihapus (konfirmasi modal sebelum hapus).
4. **Kelola Konsultasi**
   - Daftar dengan filter status, dosen, rentang tanggal, dan *Terlambat SLA*; pencarian; pagination.
   - Detail, tambah, ubah, hapus, penugasan/pemindahan dosen aktif.
   - Alur status tervalidasi: **Menunggu → Diproses → Selesai** (status `Ditolak` dari modul dosen merupakan status akhir).
   - Menolak penugasan ke dosen nonaktif dan menolak transisi status yang melompati tahap.
5. **Laporan**
   - Rekap per periode, status, dan dosen; ringkasan kepuasan; ekspor **CSV** dan **PDF** sesuai filter.
6. **Pengaturan**
   - Ubah profil admin, ganti password (verifikasi password saat ini), atur batas SLA (1–168 jam).
7. **Penanganan kesalahan**
   - Halaman error 403/404/500 kustom, pesan validasi Bahasa Indonesia (`lang/id/validation.php`), flash message sukses/gagal, `try/catch` + `DB::transaction` pada operasi penting.

## Pemetaan Status dengan Modul yang Sudah Ada

Modul dosen/mahasiswa yang sudah ada menggunakan nilai status internal `pending`, `approved`, `completed`, `rejected`. Agar kompatibel tanpa merusak modul tersebut, modul admin memakai nilai internal yang sama dengan label Indonesia:

| Nilai internal | Label admin | Arti |
| --- | --- | --- |
| `pending` | Menunggu | Belum ditugaskan ke dosen |
| `approved` | Diproses | Sudah ditugaskan ke dosen aktif |
| `completed` | Selesai | Konsultasi selesai |
| `rejected` | Ditolak | Ditolak lewat modul dosen (status akhir) |

Kolom tambahan `mahasiswa_id`, `dosen_id`, `rating` pada `consultations` dan `is_active`, `nip` pada `users` ditambahkan lewat migration tanpa menghapus kolom lama (`student_name`, `student_npm`, `consultation_slot_id`, dll.).

## Struktur Penting

```
app/
  Http/Controllers/Admin/       # AdminAuthController, DashboardController, UserController,
                                # ConsultationController, ReportController, SettingController,
                                # ActivityLogController
  Http/Middleware/EnsureUserHasRole.php
  Models/                       # User, Consultation, ActivityLog, Setting, ConsultationSlot
  Services/                     # ConsultationWorkflowService, ActivityLogger
  Support/SimplePdf.php         # Generator PDF internal
database/migrations/            # 4 migration tambahan modul admin
database/seeders/KonsulPaSeeder.php
public/css/admin.css            # Design tokens & seluruh gaya login/admin
public/js/admin.js              # Sidebar, dropdown, toggle password, modal konfirmasi
public/images/kampus.jpg        # Placeholder foto kampus (dapat diganti)
resources/views/auth/admin-login.blade.php
resources/views/layouts/admin.blade.php
resources/views/admin/          # dashboard, users, consultations, reports, settings, activity
resources/views/errors/         # 403, 404, 500
tests/Feature/Admin/            # AuthTest, UserManagementTest, ConsultationWorkflowTest, AdminPagesTest
docs/                           # arsitektur, ERD, alternatif desain, pengujian, AI, efektivitas
```

## Dokumentasi

- [`docs/arsitektur.md`](docs/arsitektur.md) — pola MVC, alasan framework, alur request admin (Mermaid).
- [`docs/erd.md`](docs/erd.md) — ERD dan relasi antar tabel (Mermaid).
- [`docs/alternatif-desain.md`](docs/alternatif-desain.md) — perbandingan alternatif desain dan alasan pemilihan.
- [`docs/ukur-efektivitas.md`](docs/ukur-efektivitas.md) — template pengukuran sebelum/sesudah (diisi saat uji pengguna).
- [`docs/penggunaan-ai.md`](docs/penggunaan-ai.md) — catatan penggunaan AI generatif.
- [`docs/hasil-pengujian.md`](docs/hasil-pengujian.md) — tabel hasil pengujian otomatis dan skenario.

## Catatan

- Foto gedung kampus di `public/images/kampus.jpg` adalah placeholder yang dibuat secara sintetis. Ganti file tersebut dengan foto kampus asli (rasio lanskap) tanpa perlu mengubah kode. Jika gambar gagal dimuat, panel kiri login tetap menampilkan gradasi navy dan pola gelombang.
- Modul admin tidak membuat dashboard dosen/mahasiswa. Untuk pengembangan lanjutan, gunakan middleware `role:admin`, `role:dosen`, `role:mahasiswa` yang sudah tersedia.
