# Catatan Penggunaan AI Generatif

Dokumen ini mencatat penggunaan alat AI generatif selama pengembangan modul Admin ACADEMIC CONNECT agar proses dan tanggung jawab pengembang tetap transparan, terutama untuk keperluan ujian individu.

## 1. Alat yang Digunakan

- Asisten pemrograman AI berbasis LLM (opencode) sebagai pendamping coding di dalam repositori.
- Tidak ada data pribadi nyata, kredensial produksi, atau berkas rahasia yang dikirim/dimasukkan ke prompt.

## 2. Area yang Dibantu AI

| Tahap | Bentuk bantuan | Verifikasi yang dilakukan pengembang |
| --- | --- | --- |
| Analisis proyek | Membaca struktur Laravel, migration, model, route, dan view yang sudah ada | Memastikan modul mahasiswa/dosen tidak ditimpa dan tetap kompatibel |
| Migration, model, seeder | Draf kolom tambahan, relasi, dan seeder data sintetis | Menjalankan `migrate:fresh --seed`, memeriksa relasi dan data hasil seed |
| Auth & keamanan | Draf login identifier, RateLimiter, middleware role, proteksi hapus user | Meninjau ulang alur otorisasi dan menguji 403/redirect/throttle |
| Tampilan | Draf layout login/admin, CSS design token, ikon SVG, grafik SVG, JS interaksi | Menyesuaikan dengan deskripsi desain referensi, memeriksa render halaman di 1440px dan responsif |
| CRUD & fitur orisinal | Draf controller, service beban kerja, SLA, audit log, ekspor CSV/PDF | Meninjau logika bisnis, transisi status, dan kasus batas; menjalankan feature test |
| Pengujian | Draf skenario PHPUnit | Menjalankan `php artisan test` (26 tes, 129 assertion) dan smoke test HTTP |
| Dokumentasi | Draf README, arsitektur, ERD, alternatif desain, hasil pengujian | Memastikan isi sesuai implementasi aktual dan tidak melebih-lebihkan hasil |

## 3. Contoh Prompt yang Digunakan

- "Baca struktur Laravel dan modul yang sudah ada, lalu buat hanya modul admin tanpa menimpa modul mahasiswa/dosen."
- "Buat migration tambahan yang kompatibel dengan tabel `consultations` yang sudah ada, lengkap dengan seeder data sintetis."
- "Implementasikan penugasan dosen otomatis berdasarkan jumlah konsultasi terbuka paling sedikit dan tulis feature test-nya."
- "Buat halaman login dan layout admin sesuai design token yang diberikan, responsif, dan dapat dijelaskan saat ujian."

## 4. Bagian yang Diverifikasi dan Dikuasai Pengembang

- Alasan pemilihan kolom `users.role` dibanding tabel role terpisah, dan pemetaan status internal ke label Indonesia.
- Alur request admin: route → middleware `auth` + `role:admin` → controller → service/model → view.
- Logika `ConsultationWorkflowService`: pemilihan dosen aktif dengan beban terbuka paling sedikit, penolakan dosen nonaktif, dan peta transisi status.
- Perhitungan SLA (`Setting::slaHours()` + scope `overdue`) dan pencatatan audit log.
- Isi setiap test di `tests/Feature/Admin/` dan cara menjalankan `php artisan test` serta `migrate:fresh --seed`.
- Cara mengganti foto kampus di `public/images/kampus.jpg` dan menyesuaikan design token di `public/css/admin.css`.

## 5. Batasan dan Etika

- Kode yang dihasilkan AI selalu ditinjau, dijalankan, dan diuji sebelum di-commit; AI tidak dianggap sebagai sumber kebenaran tunggal.
- Tidak ada kredensial nyata yang disimpan di repositori. Akun demo di README/seeder hanya data sintetis.
- Seluruh data konsultasi dan pengguna pada seeder dibuat-buat (nama, email `@konsulpa.test`, NIM/NIP fiktif).
- Pengembang bertanggung jawab penuh memahami dan menjelaskan setiap bagian kode pada ujian individu.
