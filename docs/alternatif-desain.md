# Alternatif Desain dan Alasan Pemilihan

Dokumen ini membandingkan alternatif desain utama yang dipertimbangkan saat membangun modul Admin KonsulPA.

## 1. Penugasan Dosen: Manual Saja vs. Otomatis Berbasis Beban Kerja

| Kriteria | Hanya manual | Hanya otomatis | **Manual + otomatis (dipilih)** |
| --- | --- | --- | --- |
| Kecepatan admin | Lambat (harus membandingkan beban dosen sendiri) | Cepat | Cepat untuk kasus umum, tetap fleksibel |
| Keadilan beban | Tergantung ketelitian admin | Tinggi, objektif (jumlah terbuka paling sedikit) | Tinggi secara default, admin tetap bisa menimpa |
| Kontrol admin | Penuh | Rendah (tidak bisa koreksi kasus khusus) | Penuh (pemindahan dosen tetap tersedia) |
| Kompleksitas kode | Rendah | Sedang | Sedang (`ConsultationWorkflowService`) |
| Kemudahan diuji | Mudah | Mudah | Mudah (service terisolasi + feature test) |
| Risiko | Beban menumpuk pada dosen tertentu | Salah pilih jika ada kondisi khusus | Rendah |

**Keputusan:** menyediakan **keduanya**. Tombol *Tugaskan Otomatis* memilih dosen `role = dosen`, `is_active = true`, dengan `open_consultations_count` paling sedikit. Konsultasi terbuka dihitung dari status `pending` dan `approved` (milik dosen tersebut). Seri jumlah beban dipecah dengan `id` terkecil agar deterministik dan mudah diuji. Admin tetap dapat memilih/memindahkan dosen secara manual. Dosen nonaktif selalu ditolak baik pada jalur manual maupun otomatis.

**Alternatif yang ditolak:** memilih dosen berdasarkan jumlah total konsultasi sepanjang waktu (tidak mencerminkan beban saat ini) atau round-robin (tidak mempertimbangkan beban nyata).

## 2. Penyimpanan Role: Kolom `users.role` vs. Tabel `roles` Terpisah (Many-to-Many)

| Kriteria | **Kolom `role` (dipilih)** | Tabel `roles` + `role_user` |
| --- | --- | --- |
| Kesesuaian dengan proyek | Sudah ada `users.role` dan dipakai modul mahasiswa/dosen | Perlu migrasi data dan mengubah seluruh kode lama |
| Kesederhanaan | Tinggi (satu kolom string tervalidasi) | Sedang–tinggi (join/pivot) |
| Kebutuhan saat ini | Satu user = satu role (admin/dosen/mahasiswa) | Multi-role per user tidak dibutuhkan |
| Performa query role | Langsung, tanpa join | Perlu join |
| Fleksibilitas masa depan | Cukup untuk 3 role; dapat ditingkatkan | Lebih fleksibel bila suatu saat butuh banyak role |

**Keputusan:** mempertahankan kolom `users.role` dengan validasi `Rule::in(['admin','dosen','mahasiswa'])` dan middleware `role:...`. Ini menjaga kompatibilitas dengan modul yang sudah berjalan dan menghindari perubahan besar yang berisiko. Jika di masa depan dibutuhkan multi-role/hak akses granular, tabel role terpisah dapat ditambahkan tanpa mengubah kontrak route.

## 3. Nilai Status: Mengganti ke Bahasa Indonesia vs. Memetakan Label

| Kriteria | Mengganti nilai DB menjadi `menunggu/diproses/selesai` | **Memetakan label (dipilih)** |
| --- | --- | --- |
| Kompatibilitas modul lama | Rendah — modul dosen/mahasiswa memakai `pending/approved/completed/rejected` | Tinggi — tidak mengubah data maupun query modul lama |
| Kejelasan UI | Baik | Baik — label Indonesia tampil di seluruh UI admin |
| Risiko | Tinggi (enum SQLite/MySQL, query lama rusak) | Rendah |

**Keputusan:** nilai internal dipertahankan dan dipetakan ke label Indonesia di model (`Consultation::STATUS_LABELS`). Transisi sah didefinisikan di `Consultation::ALLOWED_TRANSITIONS` dan divalidasi di service.

## 4. Penyimpanan Pengaturan: Tabel Kolom Tetap vs. Key-Value

- **Kolom tetap** (mis. `settings.sla_hours`): query sederhana, tetapi setiap pengaturan baru memerlukan migration.
- **Key-value (dipilih):** `settings(key, value)` dengan helper `Setting::get/set` dan `Setting::slaHours()`. Fleksibel untuk pengaturan berikutnya tanpa migration, tetap sederhana, dan mudah diuji.

## 5. Ekspor PDF: Library Eksternal vs. Generator Internal

- **Library eksternal (mis. Dompdf):** hasil lebih kaya, tetapi menambah dependensi Composer yang harus terpasang di lingkungan penguji/dosen dan berpotensi gagal saat instalasi offline.
- **Generator internal `SimplePdf` (dipilih):** menghasilkan PDF 1.4 valid (A4 landscape) untuk tabel laporan tanpa dependensi tambahan. Keterbatasan: hanya teks ASCII dan tata letak tabel sederhana — memadai untuk laporan rekap akademik dan mengurangi risiko lingkungan.

## 6. Penyimpanan SLA

SLA disimpan di `settings.sla_hours` dengan default 24 jam dan batas validasi 1–168 jam. Konsultasi dianggap terlambat bila `status = pending` dan `created_at < now() - sla_hours`. Pendekatan ini tidak memerlukan kolom tambahan di `consultations`, sehingga perubahan batas SLA langsung berlaku untuk seluruh data historis maupun baru.
