# Entity Relationship Diagram (ERD)

Diagram di bawah menggunakan Mermaid. Tabel `consultation_slots` dan sebagian kolom `consultations` berasal dari modul mahasiswa/dosen yang sudah ada; kolom bertanda `(admin)` ditambahkan oleh modul admin.

```mermaid
erDiagram
    USERS {
        bigint id PK
        string name
        string email UK
        string password "hashed"
        string role "admin | dosen | mahasiswa"
        string npm UK "nullable, NIM mahasiswa"
        string nip UK "nullable, NIP dosen (admin)"
        boolean is_active "(admin) default true"
        timestamp email_verified_at
        timestamp created_at
        timestamp updated_at
    }

    CONSULTATIONS {
        bigint id PK
        bigint consultation_slot_id FK "nullable (admin), jadwal asal"
        bigint mahasiswa_id FK "(admin) users.id"
        bigint dosen_id FK "(admin) users.id, nullable sebelum ditugaskan"
        string student_name "kolom lama, tetap diisi"
        string student_npm "kolom lama, tetap diisi"
        string major "program studi"
        string topic "topik konsultasi"
        text description "pesan konsultasi"
        string status "pending | approved | completed | rejected"
        tinyint rating "(admin) 1-5, nullable"
        text rejection_reason "dipakai modul dosen"
        timestamp created_at
        timestamp updated_at
    }

    CONSULTATION_SLOTS {
        bigint id PK
        bigint lecturer_id FK "users.id, nullable"
        string lecturer_name
        date consultation_date
        time start_time
        time end_time
        string location
        int quota
        int remaining_quota
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }

    ACTIVITY_LOGS {
        bigint id PK
        bigint user_id FK "users.id, nullable (sistem)"
        string action "contoh: user.created, consultation.auto_assigned"
        string description "teks untuk Aktivitas Terbaru"
        string subject_type "nullable, kelas model terkait"
        bigint subject_id "nullable"
        string ip_address "nullable"
        timestamp created_at
        timestamp updated_at
    }

    SETTINGS {
        bigint id PK
        string key UK "contoh: sla_hours"
        text value "contoh: 24"
        timestamp created_at
        timestamp updated_at
    }

    USERS ||--o{ CONSULTATIONS : "mahasiswa_id (mengajukan)"
    USERS ||--o{ CONSULTATIONS : "dosen_id (ditugaskan)"
    USERS ||--o{ CONSULTATION_SLOTS : "lecturer_id (mengajar)"
    CONSULTATION_SLOTS ||--o{ CONSULTATIONS : "consultation_slot_id (opsional)"
    USERS ||--o{ ACTIVITY_LOGS : "user_id (pelaku)"
```

## Penjelasan Relasi

| Relasi | Kardinalitas | Keterangan |
| --- | --- | --- |
| `users` → `consultations` (`mahasiswa_id`) | 1 : N | Satu mahasiswa dapat mengajukan banyak konsultasi. `nullOnDelete` menjaga agar data konsultasi tidak rusak, tetapi controller juga mencegah penghapusan user yang memiliki konsultasi. |
| `users` → `consultations` (`dosen_id`) | 1 : N | Satu dosen dapat ditugaskan pada banyak konsultasi. Hanya dosen dengan `role = dosen` dan `is_active = true` yang boleh ditugaskan. |
| `users` → `consultation_slots` (`lecturer_id`) | 1 : N | Jadwal konsultasi milik dosen (modul lama). `nullOnDelete`. |
| `consultation_slots` → `consultations` | 1 : N | Konsultasi dari modul mahasiswa terhubung ke slot jadwal. Kolom dibuat opsional agar admin bisa membuat konsultasi langsung. |
| `users` → `activity_logs` | 1 : N | Pelaku aksi admin. `user_id` nullable untuk aksi sistem/pengguna lain (contoh log seeder). |

## Pemetaan Status

| Nilai internal `consultations.status` | Label admin | Transisi yang diizinkan |
| --- | --- | --- |
| `pending` | Menunggu | → `approved` (wajib punya dosen aktif) |
| `approved` | Diproses | → `completed` |
| `completed` | Selesai | tidak ada (status akhir) |
| `rejected` | Ditolak | tidak ada (status akhir, berasal dari modul dosen) |

> Catatan: `settings` tidak memiliki relasi foreign key; dipakai sebagai penyimpanan konfigurasi key-value (saat ini `sla_hours`). Penghapusan user tidak menggunakan soft delete, melainkan proteksi relasi + konfirmasi modal di UI.
