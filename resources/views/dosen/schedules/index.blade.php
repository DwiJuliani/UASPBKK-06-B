
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Jadwal | ACADEMIC CONNECT</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-slate-100 min-h-screen">

<div class="flex min-h-screen">

    {{-- SIDEBAR --}}
    @include('dosen.partials.sidebar')

    {{-- KONTEN UTAMA --}}
    <main class="flex-1 min-w-0 p-6 md:p-10">

        {{-- HEADER --}}
        <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-4 mb-8">

            <div>
                <p class="text-teal-600 font-semibold">ACADEMIC CONNECT</p>

                <h2 class="text-3xl font-bold text-slate-800 mt-2">
                    Kelola Jadwal Konsultasi
                </h2>

                <p class="text-slate-500 mt-2">
                    Atur jadwal konsultasi mahasiswa Anda.
                </p>
            </div>

            <a href="{{ route('dosen.schedules.create') }}"
               class="bg-teal-600 hover:bg-teal-700 text-white font-semibold px-5 py-3 rounded-xl shadow-sm transition duration-200">
                + Tambah Jadwal
            </a>

        </div>

        {{-- NOTIFIKASI --}}
        @if(session('success'))
            <div class="bg-green-100 border border-green-200 text-green-700 p-4 rounded-xl mb-5">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="bg-red-100 border border-red-200 text-red-700 p-4 rounded-xl mb-5">
                {{ session('error') }}
            </div>
        @endif

        {{-- DAFTAR JADWAL --}}
        <div class="bg-white rounded-2xl shadow-sm p-6">

            <div class="flex justify-between items-center mb-6">

                <div>
                    <h3 class="text-xl font-bold text-slate-800">
                        Daftar Jadwal Konsultasi
                    </h3>

                    <p class="text-sm text-slate-500 mt-1">
                        Jadwal konsultasi yang telah Anda buat.
                    </p>
                </div>

                <div class="hidden sm:block text-3xl">
                    📅
                </div>

            </div>

            <div class="overflow-x-auto">

                <table class="w-full text-sm text-left">

                    {{-- HEADER TABEL --}}
                    <thead class="bg-slate-50 text-slate-600">
                        <tr>
                            <th class="p-4 rounded-tl-xl">Tanggal</th>
                            <th class="p-4">Waktu</th>
                            <th class="p-4">Lokasi</th>
                            <th class="p-4">Kuota</th>
                            <th class="p-4">Status</th>
                            <th class="p-4 rounded-tr-xl text-center">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse($schedules as $schedule)

                            <tr class="border-b border-slate-100 hover:bg-slate-50 transition">

                                {{-- TANGGAL --}}
                                <td class="p-4 font-semibold text-slate-700 whitespace-nowrap">
                                    {{ \Carbon\Carbon::parse($schedule->consultation_date)->format('d/m/Y') }}
                                </td>

                                {{-- WAKTU --}}
                                <td class="p-4 text-slate-600 whitespace-nowrap">
                                    {{ substr($schedule->start_time, 0, 5) }}
                                    -
                                    {{ substr($schedule->end_time, 0, 5) }}
                                </td>

                                {{-- LOKASI --}}
                                <td class="p-4 text-slate-600">
                                    {{ $schedule->location }}
                                </td>

                                {{-- KUOTA --}}
                                <td class="p-4">
                                    <span class="bg-teal-50 text-teal-700 px-3 py-2 rounded-lg font-semibold">
                                        {{ $schedule->remaining_quota }}/{{ $schedule->quota }}
                                    </span>
                                </td>

                                {{-- STATUS --}}
                                <td class="p-4">

                                    @if($schedule->is_active)

                                        <span class="bg-green-100 text-green-700 px-3 py-2 rounded-lg text-xs font-semibold">
                                            Aktif
                                        </span>

                                    @else

                                        <span class="bg-red-100 text-red-700 px-3 py-2 rounded-lg text-xs font-semibold">
                                            Nonaktif
                                        </span>

                                    @endif

                                </td>

                                {{-- AKSI --}}
                                <td class="p-4 whitespace-nowrap text-center">

                                    <a href="{{ route('dosen.schedules.edit', $schedule) }}"
                                       class="inline-block bg-blue-100 hover:bg-blue-200 text-blue-700 px-3 py-2 rounded-lg font-semibold transition">
                                        Edit
                                    </a>

                                    <form method="POST"
                                          action="{{ route('dosen.schedules.destroy', $schedule) }}"
                                          class="inline"
                                          onsubmit="return confirm('Hapus jadwal ini?')">

                                        @csrf
                                        @method('DELETE')

                                        <button type="submit"
                                                class="bg-red-100 hover:bg-red-200 text-red-700 px-3 py-2 rounded-lg font-semibold ml-1 transition">
                                            Hapus
                                        </button>

                                    </form>

                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="6" class="p-10 text-center">

                                    <div class="text-4xl mb-3">📅</div>

                                    <h4 class="font-bold text-slate-700">
                                        Belum Ada Jadwal
                                    </h4>

                                    <p class="text-slate-500 text-sm mt-2">
                                        Silakan tambahkan jadwal konsultasi terlebih dahulu.
                                    </p>

                                </td>
                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

            {{-- PAGINATION --}}
            @if($schedules->hasPages())
                <div class="mt-6">
                    {{ $schedules->links() }}
                </div>
            @endif

        </div>

    </main>

</div>

</body>
</html>
