
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajukan Konsultasi | Academic Connect</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-slate-100 min-h-screen">

<div class="flex min-h-screen">

    <!-- SIDEBAR -->

<aside id="sidebar"
    class="fixed md:static inset-y-0 left-0 z-40 w-64 bg-[#102A56] text-white flex flex-col -translate-x-full md:translate-x-0 transition-transform duration-300">

    <div class="p-6 border-b border-white/10">
        <h1 class="text-xl font-bold">🎓 Academic Connect</h1>
        <p class="text-blue-200 text-xs mt-1">Student Portal</p>
    </div>

    <nav class="p-4 space-y-2 flex-1">

        <p class="text-xs text-blue-300 mb-4">MENU UTAMA</p>

        <a href="/mahasiswa/dashboard"
           class="block p-3 rounded-xl hover:bg-white/10">
            ▦ Dashboard
        </a>

        <a href="/mahasiswa/ajukan-konsultasi"
           class="block p-3 rounded-xl bg-white/15">
            ✚ Konsultasi Saya
        </a>

        <a href="/mahasiswa/riwayat-konsultasi"
           class="block p-3 rounded-xl hover:bg-white/10">
            ◷ Riwayat Konsultasi
        </a>

        <a href="/mahasiswa/profil"
           class="block p-3 rounded-xl hover:bg-white/10">
            👤 Profil
        </a>

    </nav>

    <div class="p-5 border-t border-white/10">
        <p class="font-semibold">
            {{ auth()->user()->name ?? 'Mahasiswa' }}
        </p>

        <p class="text-xs text-blue-200">Student Account</p>

        <form action="{{ route('logout') }}" method="POST" class="mt-5">
            @csrf
            <button type="submit"
                class="text-sm text-blue-200 hover:text-white">
                ↪ Keluar
            </button>
        </form>
    </div>

</aside>

    <!-- KONTEN UTAMA -->
    <main class="flex-1 p-6 md:p-10">

        <div class="mb-8">
            <p class="text-blue-700 font-semibold">Academic Connect</p>

            <h2 class="text-3xl font-bold text-slate-800 mt-2">
                Ajukan Konsultasi
            </h2>

            <p class="text-slate-500 mt-2">
                Silakan lengkapi formulir untuk mengajukan konsultasi akademik.
            </p>
        </div>

        <div class="bg-white rounded-2xl shadow-sm p-6 md:p-8 max-w-4xl">

            <!-- PESAN BERHASIL -->
            @if(session('success'))
                <div class="bg-green-50 text-green-700 p-4 rounded-xl mb-5">
                    {{ session('success') }}
                </div>
            @endif

            <!-- PESAN ERROR -->
            @if($errors->any())
                <div class="bg-red-50 text-red-700 p-4 rounded-xl mb-5">
                    <ul class="list-disc pl-5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="/mahasiswa/ajukan-konsultasi"
                  method="POST"
                  class="space-y-6">

                @csrf

                <!-- NAMA DOSEN -->
                <div>
                    <label class="block font-semibold text-slate-700 mb-2">
                        Nama Dosen
                    </label>

                    <select name="lecturer_name"
                            id="lecturer_name"
                            required
                            class="w-full border border-slate-300 rounded-xl px-4 py-3 bg-white">

                        <option value="">-- Pilih Nama Dosen --</option>

                        @foreach($lecturers as $lecturer)
                            <option value="{{ $lecturer }}"
                                {{ old('lecturer_name') == $lecturer ? 'selected' : '' }}>
                                {{ $lecturer }}
                            </option>
                        @endforeach

                    </select>
                </div>

                <!-- JURUSAN -->
                <div>
                    <label class="block font-semibold text-slate-700 mb-2">
                        Jurusan
                    </label>

                    <select name="major"
                            required
                            class="w-full border border-slate-300 rounded-xl px-4 py-3 bg-white">

                        <option value="">-- Pilih Jurusan --</option>

                        @foreach([
                            'Informatika',
                            'Sistem Informasi',
                            'Teknik Sipil',
                            'Teknik Mesin',
                            'Teknik Elektro',
                            'Teknik Arsitektur',
                            'Lainnya'
                        ] as $major)

                            <option value="{{ $major }}"
                                {{ old('major') == $major ? 'selected' : '' }}>
                                {{ $major }}
                            </option>

                        @endforeach

                    </select>
                </div>

                <!-- JADWAL KONSULTASI -->
                <div>
                    <label class="block font-semibold text-slate-700 mb-3">
                        Pilih Jadwal Konsultasi
                    </label>

                    <div class="space-y-3">

                        @forelse($slots as $slot)

                            <label
                                class="slot-card block border border-slate-200 rounded-xl p-5 hover:border-blue-500 cursor-pointer"
                                data-lecturer="{{ $slot->lecturer_name }}">

                                <div class="flex items-start justify-between gap-4">

                                    <div class="flex items-start gap-3">

                                        <input type="radio"
                                               name="consultation_slot_id"
                                               value="{{ $slot->id }}"
                                               required
                                               {{ old('consultation_slot_id') == $slot->id ? 'checked' : '' }}
                                               class="mt-1">

                                        <div>
                                            <p class="font-semibold text-slate-800">
                                                {{ $slot->lecturer_name }}
                                            </p>

                                            <p class="text-sm text-slate-600 mt-1">
                                                {{ \Carbon\Carbon::parse($slot->consultation_date)->translatedFormat('l, d F Y') }}
                                            </p>

                                            <p class="text-sm text-slate-600">
                                                {{ substr($slot->start_time, 0, 5) }}
                                                -
                                                {{ substr($slot->end_time, 0, 5) }}
                                            </p>

                                            <p class="text-sm text-slate-600">
                                                Lokasi: {{ $slot->location }}
                                            </p>
                                        </div>

                                    </div>

                                    <span class="bg-blue-50 text-blue-800 px-3 py-2 rounded-lg text-sm">
                                        Sisa kuota: {{ $slot->remaining_quota }}
                                    </span>

                                </div>

                            </label>

                        @empty

                            <div class="bg-yellow-50 text-yellow-800 p-4 rounded-xl">
                                Belum ada jadwal konsultasi tersedia.
                            </div>

                        @endforelse

                    </div>
                </div>

                <!-- TOPIK KONSULTASI -->
                <div>
                    <label class="block font-semibold text-slate-700 mb-2">
                        Topik Konsultasi
                    </label>

                    <select name="topic"
                            required
                            class="w-full border border-slate-300 rounded-xl px-4 py-3 bg-white">

                        <option value="">-- Pilih Topik Konsultasi --</option>

                        @foreach([
                            'Konsultasi Akademik',
                            'Bimbingan Tugas Kuliah',
                            'Konsultasi Kartu Rencana Studi (KRS)',
                            'Konsultasi Kartu Hasil Studi (KHS)',
                            'Bimbingan Tugas Akhir / Skripsi',
                            'Konsultasi Permasalahan Perkuliahan',
                            'Konsultasi Penelitian',
                            'Lainnya'
                        ] as $topic)

                            <option value="{{ $topic }}"
                                {{ old('topic') == $topic ? 'selected' : '' }}>
                                {{ $topic }}
                            </option>

                        @endforeach

                    </select>
                </div>

                <!-- DESKRIPSI -->
                <div>
                    <label class="block font-semibold text-slate-700 mb-2">
                        Deskripsi Konsultasi
                    </label>

                    <textarea name="description"
                              rows="5"
                              required
                              maxlength="2000"
                              placeholder="Jelaskan secara lengkap hal yang ingin dikonsultasikan..."
                              class="w-full border border-slate-300 rounded-xl px-4 py-3 outline-none focus:ring-2 focus:ring-blue-500">{{ old('description') }}</textarea>

                    <p class="text-xs text-slate-400 mt-2">
                        Maksimal 2000 karakter.
                    </p>
                </div>

                <!-- INFORMASI -->
                <div class="bg-blue-50 border border-blue-100 rounded-xl p-4 text-sm text-blue-800">
                    <strong>Informasi:</strong>
                    Pengajuan konsultasi akan berstatus menunggu
                    sampai dosen memberikan persetujuan.
                </div>

                <!-- TOMBOL -->
                <div class="flex flex-col sm:flex-row gap-3 pt-2">

                    <a href="/mahasiswa/dashboard"
                       class="text-center px-6 py-3 rounded-xl border border-slate-300 text-slate-600 hover:bg-slate-50">
                        Kembali
                    </a>

                    <button type="submit"
                            class="px-6 py-3 rounded-xl bg-[#142f59] text-white font-semibold hover:bg-blue-900">
                        Kirim Pengajuan
                    </button>

                </div>

            </form>

        </div>

    </main>

</div>

<!-- FILTER JADWAL BERDASARKAN DOSEN -->
<script>
    const lecturerSelect = document.getElementById('lecturer_name');

    const slotCards = document.querySelectorAll('.slot-card');

    function filterSlots() {
        const selectedLecturer = lecturerSelect.value;

        slotCards.forEach(card => {
            const lecturer = card.dataset.lecturer;

            const radio = card.querySelector('input[type="radio"]');

            if (lecturer === selectedLecturer) {
                card.style.display = 'block';
            } else {
                card.style.display = 'none';
                radio.checked = false;
            }
        });
    }

    lecturerSelect.addEventListener('change', filterSlots);

    filterSlots();
</script>

</body>
</html>
