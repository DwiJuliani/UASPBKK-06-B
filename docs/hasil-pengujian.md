# Hasil Pengujian Modul Admin KonsulPA

Tanggal pengujian: 19 Desember 2026

## Ringkasan

- **Pengujian otomatis:** `php artisan test` → **26 tes lulus, 129 assertion** (waktu ±3,3 detik; SQLite in-memory via `RefreshDatabase`).
- **Smoke test HTTP nyata:** server lokal + database SQLite hasil `migrate:fresh --seed`:
  - `GET /login` → 200
  - `POST /login` (admin@konsulpa.test / password) → redirect ke `/admin/dashboard`, halaman memuat "Dashboard Admin", "Total Pengguna", dan banner SLA.
  - `GET /admin/users`, `/admin/consultations`, `/admin/reports`, `/admin/settings`, `/admin/activity-logs` → semuanya 200.
  - `GET /admin/reports/export?format=pdf` → 200, `application/pdf` (±11,8 KB).
  - `GET /admin/reports/export?format=csv` → 200, `text/csv; charset=UTF-8`.

## Tabel Skenario Pengujian

| No | Skenario | Langkah | Hasil yang Diharapkan | Hasil Aktual | Status |
| --- | --- | --- | --- | --- | --- |
| 1 | Login admin berhasil (normal) | Buka `/login`, isi `admin@konsulpa.test` / `password`, submit | Redirect ke `/admin/dashboard`, terautentikasi, tercatat `activity_logs.action = login` | `AuthTest::test_admin_dapat_login_dengan_kredensial_benar` lulus; smoke test redirect ke dashboard | Lulus |
| 2 | Login gagal (password salah) | Submit email admin dengan password salah | Kembali ke `/login` dengan error "Email/NIM/NIP atau password salah", tetap guest | `AuthTest::test_login_gagal_dengan_password_salah` lulus; error pada field `identifier`; guest | Lulus |
| 3 | Tambah user dengan input tidak valid (email duplikat/kosong) | Sebagai admin, POST tambah user dengan nama kosong, email duplikat, role `superadmin`, password 3 karakter | Validasi gagal pada `name`, `email`, `role`, `password`; jumlah user tidak bertambah | `UserManagementTest::test_tambah_user_dengan_input_tidak_valid_ditolak` lulus; 4 error field; `assertDatabaseCount('users', 2)` | Lulus |
| 4 | User non-admin mengakses route admin → ditolak | `actingAs` mahasiswa dan dosen, akses `/admin/dashboard`, `/admin/users`, `/admin/consultations`, `/admin/reports`, `/admin/settings` | Setiap akses mendapat HTTP **403** | `AuthTest::test_user_non_admin_tidak_dapat_mengakses_route_admin` lulus (10 akses → 403) | Lulus |
| 5 | Pengguna belum login mengakses dashboard → redirect ke login | Guest `GET /admin/dashboard` | Redirect ke `/login` | `AuthTest::test_guest_diarahkan_ke_halaman_login_saat_mengakses_dashboard_admin` lulus | Lulus |
| 6 | Penugasan otomatis memilih dosen dengan beban paling sedikit | Dosen A aktif (2 konsultasi terbuka), Dosen B aktif (0), Dosen C nonaktif (0); konsultasi `pending`; POST `auto-assign` | Dosen B terpilih, status berubah `pending` → `approved`, dosen nonaktif diabaikan, audit log `consultation.auto_assigned` tercatat | `ConsultationWorkflowTest::test_penugasan_otomatis_memilih_dosen_aktif_dengan_beban_paling_sedikit` lulus; `dosen_id = B`, status `approved` | Lulus |
| 7 | Transisi status tidak valid ditolak (kasus batas) | Konsultasi `pending` tanpa dosen; POST transisi ke `completed` (melompati tahap) lalu ke `approved` | Ditolak dengan flash error; status tetap `pending` | `ConsultationWorkflowTest::test_transisi_status_tidak_valid_ditolak` lulus; kedua percobaan ditolak, status tetap `pending` | Lulus |
| 8 | Menghapus user yang punya konsultasi (kasus batas) | User mahasiswa & dosen masing-masing terkait satu konsultasi; admin menghapus keduanya | Penghapusan ditolak dengan pesan error; data user tetap ada | `UserManagementTest::test_menghapus_user_yang_punya_konsultasi_ditolak` lulus; kedua user masih di database | Lulus |
| 9 | Alur status sah Menunggu → Diproses → Selesai | Tugaskan dosen aktif (status menjadi Diproses), lalu POST transisi ke Selesai | Status akhir `completed`; pesan sukses | `ConsultationWorkflowTest::test_alur_status_valid_menunggu_diproses_selesai` lulus | Lulus |
| 10 | Penugasan manual ke dosen nonaktif ditolak | POST assign dengan `dosen_id` dosen `is_active = false` | Flash error; `dosen_id` tetap null dan status tetap `pending` | `ConsultationWorkflowTest::test_penugasan_manual_menolak_dosen_nonaktif` lulus | Lulus |
| 11 | Peringatan SLA mengikuti pengaturan (kasus batas) | SLA 24 jam; konsultasi `pending` berumur 30 jam dan 1 jam; hitung scope `overdue`; ubah SLA menjadi 48 jam | Awalnya 1 terlambat; setelah SLA 48 jam menjadi 0 | `ConsultationWorkflowTest::test_konsultasi_terlambat_sla_mengikuti_pengaturan` lulus; dashboard seeded menampilkan banner "melewati batas SLA" | Lulus |
| 12 | Brute force login dibatasi (throttle) | 5 kali login gagal berturut-turut untuk email yang sama, lalu percobaan ke-6 | Percobaan ke-6 ditolak dengan pesan "Terlalu banyak percobaan login..." | `AuthTest::test_password_salah_berulang_kena_throttle` lulus | Lulus |
| 13 | Login ditolak untuk non-admin dan admin nonaktif | Dosen mencoba login di `/login`; admin `is_active = false` mencoba login | Keduanya gagal dengan error, tetap guest | `AuthTest::test_pengguna_non_admin_ditolak_di_halaman_login_admin` dan `test_admin_nonaktif_tidak_dapat_login` lulus | Lulus |
| 14 | Logout admin | Admin POST `/admin/logout` | Redirect ke `/login`, session berakhir, audit log `logout` tercatat | `AuthTest::test_admin_dapat_logout` lulus | Lulus |
| 15 | Admin tidak dapat menghapus diri sendiri / menonaktifkan admin terakhir | Admin menghapus akunnya sendiri; admin mengubah role dirinya menjadi mahasiswa | Ditolak (flash error / error validasi `role`); data admin tetap | `UserManagementTest::test_admin_tidak_dapat_menghapus_atau_menonaktifkan_dirinya_sendiri` lulus | Lulus |
| 16 | Menghapus user tanpa konsultasi | Admin menghapus mahasiswa baru yang tidak punya konsultasi | Redirect ke daftar user + sukses; user terhapus dari database | `UserManagementTest::test_admin_dapat_menghapus_user_tanpa_konsultasi` lulus | Lulus |
| 17 | Ekspor laporan CSV dan PDF | Admin membuka laporan lalu mengakses `reports/export?format=csv` dan `format=pdf` | CSV `text/csv` dengan header kolom; PDF valid berawalan `%PDF-1.4`; audit log `report.exported` | `AdminPagesTest::test_admin_dapat_mengekspor_laporan_csv` dan `test_admin_dapat_mengekspor_laporan_pdf` lulus; smoke test 200 | Lulus |
| 18 | Pengaturan SLA dan ganti password | Admin PUT SLA = 12; ganti password dengan password saat ini benar; ganti password dengan password saat ini salah | SLA tersimpan 12 jam; password baru ter-hash dan cocok; password saat ini salah ditolak | `AdminPagesTest::test_admin_dapat_mengubah_sla_dan_password` lulus | Lulus |
| 19 | Semua halaman admin & login dapat dirender | Admin membuka dashboard (range 7 & 30), user index/create/edit, konsultasi index/create/show/edit, laporan, pengaturan, riwayat aktivitas; guest membuka `/login` | Semua halaman HTTP 200 dan memuat judul/konten utama tanpa error Blade | `AdminPagesTest::test_halaman_admin_dapat_dirender`, `AuthTest::test_halaman_login_dapat_dibuka`, `ConsultationWorkflowTest::test_admin_dapat_melihat_semua_halaman_konsultasi`, dan smoke test HTTP | Lulus |

## Daftar Berkas Tes Otomatis

| Berkas | Fokus |
| --- | --- |
| `tests/Feature/Admin/AuthTest.php` | Login sukses/gagal, role, guest redirect, throttle, akses 403, logout |
| `tests/Feature/Admin/UserManagementTest.php` | Tambah user, validasi, proteksi hapus user dengan konsultasi, hapus user biasa, proteksi diri sendiri |
| `tests/Feature/Admin/ConsultationWorkflowTest.php` | Auto-assign beban kerja, tolak dosen nonaktif, transisi status sah/tidak sah, SLA, render halaman konsultasi |
| `tests/Feature/Admin/AdminPagesTest.php` | Render dashboard & halaman admin, ekspor CSV/PDF, pengaturan SLA & password |

## Catatan Pengujian Tampilan (Manual)

- Halaman login dan dashboard dibangun mengikuti design token dan tata letak referensi (login 2 kolom, sidebar navy 160px, topbar 50px, 4 kartu statistik, grafik garis teal dengan area fill, Aktivitas Terbaru, gelombang teal).
- Verifikasi otomatis memastikan seluruh halaman merender HTML dengan status 200. Untuk verifikasi visual akhir, disarankan membuka `http://localhost:8000/login` dan dashboard pada lebar ±1440px lalu membandingkan dengan gambar referensi; sesuaikan gambar kampus dengan mengganti `public/images/kampus.jpg`.
- Versi responsif (tablet/mobile) telah disiapkan melalui media query di `public/css/admin.css` (sidebar menjadi drawer, kartu statistik menjadi 1–2 kolom, form menjadi 1 kolom).

## Cara Mengulang Pengujian

```bash
php artisan test
```
