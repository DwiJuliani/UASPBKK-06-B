# Arsitektur Modul Admin KonsulPA

## 1. Pola MVC

Proyek ini memakai pola **Model–View–Controller (MVC)** bawaan Laravel.

| Lapisan | Tanggung jawab | Contoh file |
| --- | --- | --- |
| **Route** | Mendefinisikan URL, method HTTP, middleware, dan nama route | `routes/web.php` |
| **Middleware** | Menyaring request sebelum masuk controller (autentikasi & role) | `app/Http/Middleware/EnsureUserHasRole.php` |
| **Controller** | Menerima request, validasi input, memanggil service/model, memilih response | `app/Http/Controllers/Admin/*` |
| **Service** | Logika bisnis yang tidak bergantung HTTP dan mudah diuji | `app/Services/ConsultationWorkflowService.php`, `ActivityLogger.php` |
| **Model** | Representasi tabel, relasi Eloquent, scope, cast, helper domain | `app/Models/User.php`, `Consultation.php`, `ActivityLog.php`, `Setting.php` |
| **View** | Template Blade; layout admin dan komponen ikon dipakai ulang | `resources/views/layouts/admin.blade.php`, `resources/views/admin/**` |
| **Support** | Utilitas murni tanpa state request | `app/Support/SimplePdf.php` |

Pemisahan penting:

- **Validasi** dilakukan di controller (aturan + pesan Bahasa Indonesia). Pelanggaran aturan bisnis (mis. transisi status tidak sah, dosen nonaktif) dilempar sebagai `DomainException` dari service dan ditangkap controller untuk diubah menjadi flash message.
- **Transaksi database** (`DB::transaction` + `lockForUpdate`) dipakai pada penugasan dosen, transisi status, CRUD user, dan konsultasi.
- **Audit log** dipusatkan di `ActivityLogger::log()` dan dibungkus `try/catch` agar kegagalan pencatatan tidak membatalkan aksi utama.
- **Otorisasi** dilakukan di sisi server lewat middleware `role`, bukan hanya menyembunyikan menu di tampilan.

## 2. Alasan Memilih Laravel

1. **Sudah dipakai proyek** — modul mahasiswa/dosen lebih dulu dibangun dengan Laravel 13, sehingga modul admin harus konsisten dan dapat memakai ulang model, migration, serta autentikasi yang ada.
2. **Fitur keamanan bawaan** — CSRF token, session, hashing password (`hashed` cast), rate limiter, middleware, dan binding model (route model binding) tersedia tanpa pustaka tambahan.
3. **Produktivitas & keterlacakan** — Eloquent ORM, migration berversi, seeder, dan validasi terintegrasi mempercepat pengembangan CRUD yang benar dan dapat direproduksi.
4. **Pengujian** — `php artisan test` (PHPUnit) mudah menulis feature test dengan `RefreshDatabase` dan SQLite in-memory, cocok untuk target C6 (menciptakan solusi dan memverifikasinya).
5. **Ekosistem & pemeliharaan** — dokumentasi luas dan konvensi yang jelas sehingga anggota tim lain dapat melanjutkan modul dosen/mahasiswa.

## 3. Alur Request Admin

Contoh alur ketika admin menekan **Tugaskan Otomatis** pada sebuah konsultasi:

```mermaid
flowchart TD
    A[Browser admin<br/>POST /admin/consultations/:id/auto-assign] --> B{Route middleware<br/>auth + role:admin}
    B -- belum login --> C[Redirect /login]
    B -- bukan admin --> D[403 Halaman Akses Ditolak]
    B -- admin --> E[ConsultationController@autoAssign]
    E --> F[ConsultationWorkflowService@autoAssign]
    F --> G{Status konsultasi = pending?}
    G -- tidak --> H[DomainException<br/>hanya untuk status Menunggu]
    G -- ya --> I[leastLoadedLecturer<br/>hitung konsultasi terbuka<br/>dosen aktif, pilih paling sedikit]
    I --> J[assign: DB::transaction + lockForUpdate]
    J --> K[Update dosen_id, status pending -> approved]
    K --> L[ActivityLogger::log<br/>activity_logs]
    L --> M[Redirect back + flash sukses]
    H --> N[Redirect back + flash error]
```

Alur umum halaman admin:

```mermaid
sequenceDiagram
    participant U as Admin (Browser)
    participant R as routes/web.php
    participant M as Middleware auth + role:admin
    participant C as Controller Admin
    participant S as Service / Model
    participant DB as Database
    participant V as Blade View

    U->>R: GET /admin/dashboard
    R->>M: Teruskan request
    M->>M: Cek session login & users.role = admin
    alt Tidak berhak
        M-->>U: Redirect /login atau 403
    else Berhak
        M->>C: DashboardController@index
        C->>S: Query statistik, grafik, log, SLA
        S->>DB: SELECT (users, consultations, activity_logs, settings)
        DB-->>S: Hasil query
        S-->>C: Data view
        C->>V: Render layouts/admin + dashboard
        V-->>U: HTML 200
    end
```

## 4. Keputusan Arsitektur Penting

- **Kompatibilitas status:** nilai internal `pending/approved/completed/rejected` dipertahankan agar modul dosen/mahasiswa yang sudah ada tetap berjalan. UI admin memakai label Indonesia (`Menunggu/Diproses/Selesai/Ditolak`). Transisi sah didefinisikan satu tempat di `Consultation::ALLOWED_TRANSITIONS`.
- **Kolom relasi baru, bukan tabel baru:** `consultations.mahasiswa_id` dan `dosen_id` ditambahkan agar admin dapat menugaskan dosen tanpa bergantung pada `consultation_slots`. Kolom lama tetap diisi agar modul lama tetap kompatibel; `consultation_slot_id` dibuat opsional.
- **Setting key-value:** tabel `settings (key, value)` dipilih agar penambahan pengaturan baru tidak memerlukan migration baru. `Setting::slaHours()` membatasi nilai 1–720 jam.
- **Role sebagai kolom `users.role`:** lihat `docs/alternatif-desain.md`.
- **CSS/JS statis di `public/`:** halaman admin tidak bergantung pada pipeline Vite/Tailwind CDN sehingga dapat dijalankan di lingkungan kampus tanpa build frontend dan tetap konsisten dengan aset gambar lokal.
- **PDF internal:** `SimplePdf` menghasilkan PDF 1.4 valid tanpa library eksternal sehingga tidak menambah dependensi atau risiko instalasi di komputer dosen/penguji.

## 5. Pertimbangan Keamanan

- Password tidak pernah disimpan plaintext; cast `hashed` pada model `User`.
- Semua form memakai `@csrf`; method `PUT/DELETE` memakai `@method`.
- Semua query memakai Eloquent binding (aman dari SQL injection) dan output Blade di-escape (`{{ }}`).
- Route admin dilindungi `auth` + `role:admin`; route login dibatasi `throttle:10,1` dan RateLimiter internal (5 percobaan/60 detik per identifier+IP).
- Hapus user dicegah bila user masih memiliki konsultasi, sedang menghapus diri sendiri, atau admin terakhir.
- `.env` tidak di-commit (gitignore); `.env.example` hanya berisi placeholder tanpa kredensial.
