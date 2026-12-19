# Template Pengukuran Efektivitas Fitur Orisinal

Dokumen ini adalah **template** yang diisi setelah uji pengguna (mahasiswa/dosen/admin atau penguji) dilakukan. Tujuannya mengukur dampak fitur *Penugasan Dosen Otomatis Berbasis Beban Kerja* dan *Peringatan SLA* terhadap pekerjaan admin.

## 1. Tujuan Pengukuran

1. Mengukur perubahan **waktu** yang dibutuhkan admin untuk menugaskan satu konsultasi berstatus *Menunggu*.
2. Mengukur perubahan **jumlah langkah/klik** untuk menyelesaikan tugas yang sama.
3. Mengukur perubahan **jumlah kesalahan** (mis. memilih dosen nonaktif, mencoba transisi status yang tidak valid).
4. Mengetahui persepsi kemudahan penggunaan oleh admin.

## 2. Definisi Metrik

| Metrik | Definisi operasional | Satuan |
| --- | --- | --- |
| Waktu penugasan | Dari admin membuka daftar konsultasi sampai pesan sukses muncul | detik |
| Jumlah langkah | Jumlah klik + input + halaman yang dibuka | langkah |
| Jumlah kesalahan | Salah pilih dosen nonaktif, lupa menyimpan, transisi status tidak valid | kejadian per tugas |
| Persepsi kemudahan | Kuesioner singkat 1–5 (1 = sangat sulit, 5 = sangat mudah) | skor |

## 3. Skenario Tugas

- **Tugas A (sebelum / cara manual):** Diberikan 3 konsultasi *Menunggu*. Admin harus membuka tiap konsultasi, membandingkan jumlah konsultasi terbuka tiap dosen (dari daftar user/konsultasi), memilih dosen aktif, lalu menyimpan penugasan.
- **Tugas B (sesudah / fitur otomatis):** Diberikan 3 konsultasi *Menunggu*. Admin menekan **Tugaskan Otomatis** (satu per konsultasi atau **Tugaskan Otomatis Semua** di halaman Kelola Konsultasi).
- **Tugas C (validasi):** Admin mencoba mengubah konsultasi *Menunggu* langsung menjadi *Selesai* dan mencoba menugaskan dosen nonaktif. Catat apakah sistem menolak dengan pesan yang jelas.

## 4. Tabel Pengukuran (isi setelah uji pengguna)

Responden: ____ orang | Tanggal uji: ____ | Perangkat/browser: ____

| No | Responden | Waktu Manual (detik) | Waktu Otomatis (detik) | Penurunan Waktu (%) | Langkah Manual | Langkah Otomatis | Kesalahan Manual | Kesalahan Otomatis | Skor Kemudahan (1–5) |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | | | | | | | | | |
| 2 | | | | | | | | | |
| 3 | | | | | | | | | |
| 4 | | | | | | | | | |
| 5 | | | | | | | | | |
| **Rata-rata** | | | | | | | | | |

Rumus penurunan waktu:

```
Penurunan waktu (%) = ((Waktu Manual - Waktu Otomatis) / Waktu Manual) x 100
```

Ringkasan hasil (diisi nanti):

- Rata-rata waktu manual: ____ detik → otomatis: ____ detik (turun ____%).
- Rata-rata langkah manual: ____ → otomatis: ____.
- Total kesalahan manual: ____ → otomatis: ____.
- Rata-rata skor kemudahan: ____ / 5.
- Kesimpulan singkat: ____.

## 5. Prosedur Pengujian yang Disarankan

1. Siapkan data sintetis dengan `php artisan migrate:fresh --seed` dan catat kondisi awal (jumlah konsultasi terbuka tiap dosen).
2. Jelaskan tugas secara identik kepada setiap responden tanpa menunjukkan langkah penyelesaian.
3. Mulai pencatatan waktu saat responden mulai membuka halaman Kelola Konsultasi dan hentikan saat pesan sukses tampil.
4. Catat jumlah klik/input dan setiap kesalahan yang terjadi.
5. Setelah kedua cara dicoba, minta responden mengisi skor kemudahan 1–5 untuk fitur otomatis.
6. Ulangi minimal 5 responden atau sesuaikan dengan waktu yang tersedia.

## 6. Keterbatasan

- Jumlah responden kecil (mahasiswa/dosen di lingkungan Informatika UNIB) sehingga hasil belum dapat digeneralisasi.
- Terdapat *learning effect*: responden yang mencoba cara manual lebih dulu dapat lebih cepat saat mencoba fitur otomatis.
- Data yang digunakan adalah data sintetis; pola beban kerja nyata dapat berbeda.
- Algoritma penugasan otomatis hanya mempertimbangkan **jumlah konsultasi terbuka** (belum mempertimbangkan bidang keahlian dosen, jadwal, atau bobot topik).
- Pengukuran waktu bergantung pada perangkat, koneksi, dan ketelitian pencatat.
- Fitur SLA mengukur penanda keterlambatan, bukan kualitas penanganan konsultasi; efektivitas penurunan keterlambatan perlu diukur terpisah dalam periode penggunaan nyata.
- Hasil pengukuran belum diisi pada dokumen ini dan akan dilengkapi setelah uji pengguna dilakukan.
