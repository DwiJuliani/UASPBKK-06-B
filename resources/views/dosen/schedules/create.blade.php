<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Jadwal | ACADEMIC CONNECT</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-slate-100 min-h-screen">

<div class="flex min-h-screen">

    @include('dosen.partials.sidebar')

    <main class="flex-1 min-w-0 p-6 md:p-10">

        {{-- HEADER --}}
        <div class="mb-8">
            <p class="text-teal-600 font-semibold">ACADEMIC CONNECT</p>

            <h2 class="text-3xl font-bold text-slate-800 mt-2">
                Tambah Jadwal Konsultasi
            </h2>

            <p class="text-slate-500 mt-2">
                Buat jadwal konsultasi baru untuk mahasiswa.
            </p>
        </div>

        {{-- ERROR VALIDASI --}}
        @if($errors->any())
            <div class="bg-red-100 border border-red-200 text-red-700 p-4 rounded-xl mb-6">
                <p class="font-semibold mb-2">Periksa kembali data berikut:</p>
                <ul class="list-disc list-inside text-sm">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- FORM --}}
        <div class="bg-white rounded-2xl shadow-sm p-6 md:p-8 max-w-4xl">

            <h3 class="text-xl font-bold text-slate-800 mb-2">
                Form Jadwal Konsultasi
            </h3>

            <p class="text-sm text-slate-500 mb-7">
                Lengkapi informasi jadwal konsultasi di bawah ini.
            </p>

            <form action="{{ route('dosen.schedules.store') }}" method="POST">
                @csrf

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                    {{-- TANGGAL --}}
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">
                            Tanggal Konsultasi
                        </label>

                        <input type="date"
                               name="consultation_date"
                               value="{{ old('consultation_date') }}"
                               min="{{ date('Y-m-d') }}"
                               required
                               class="w-full border border-slate-300 rounded-xl px-4 py-3 focus:ring-2 focus:ring-teal-500 focus:border-teal-500 outline-none">
                    </div>

                    {{-- LOKASI --}}
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">
                            Lokasi Konsultasi
                        </label>

                        <input type="text"
                               name="location"
                               value="{{ old('location') }}"
                               placeholder="Contoh: Ruang Dosen 1"
                               required
                               class="w-full border border-slate-300 rounded-xl px-4 py-3 focus:ring-2 focus:ring-teal-500 focus:border-teal-500 outline-none">
                    </div>

                    {{-- JAM MULAI --}}
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">
                            Jam Mulai
                        </label>

                        <input type="time"
                               name="start_time"
                               value="{{ old('start_time') }}"
                               required
                               class="w-full border border-slate-300 rounded-xl px-4 py-3 focus:ring-2 focus:ring-teal-500 focus:border-teal-500 outline-none">
                    </div>

                    {{-- JAM SELESAI --}}
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">
                            Jam Selesai
                        </label>

                        <input type="time"
                               name="end_time"
                               value="{{ old('end_time') }}"
                               required
                               class="w-full border border-slate-300 rounded-xl px-4 py-3 focus:ring-2 focus:ring-teal-500 focus:border-teal-500 outline-none">
                    </div>

                    {{-- KUOTA --}}
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">
                            Kuota Mahasiswa
                        </label>

                        <input type="number"
                               name="quota"
                               value="{{ old('quota', 5) }}"
                               min="1"
                               required
                               class="w-full border border-slate-300 rounded-xl px-4 py-3 focus:ring-2 focus:ring-teal-500 focus:border-teal-500 outline-none">
                    </div>

                    {{-- STATUS --}}
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">
                            Status Jadwal
                        </label>

                        <select name="is_active"
                                required
                                class="w-full border border-slate-300 rounded-xl px-4 py-3 focus:ring-2 focus:ring-teal-500 focus:border-teal-500 outline-none bg-white">
                            <option value="1" {{ old('is_active', '1') == '1' ? 'selected' : '' }}>
                                Aktif
                            </option>
                            <option value="0" {{ old('is_active') == '0' ? 'selected' : '' }}>
                                Nonaktif
                            </option>
                        </select>
                    </div>

                </div>

                {{-- TOMBOL --}}
                <div class="flex flex-col sm:flex-row justify-end gap-3 mt-8 pt-6 border-t border-slate-100">

                    <a href="{{ route('dosen.schedules.index') }}"
                       class="px-5 py-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-center transition">
                        Batal
                    </a>

                    <button type="submit"
                            class="px-5 py-3 rounded-xl bg-teal-600 hover:bg-teal-700 text-white font-semibold shadow-sm transition">
                        Simpan Jadwal
                    </button>

                </div>

            </form>

        </div>

    </main>

</div>

</body>
</html>
