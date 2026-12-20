<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Dosen | ACADEMIC CONNECT</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-slate-100 min-h-screen">

<div class="flex min-h-screen">

    <!-- SIDEBAR -->
    @include('dosen.partials.sidebar')


    <!-- KONTEN UTAMA -->
    <main class="flex-1 p-6 md:p-10">

        <!-- HEADER -->
        <div class="flex justify-between items-center mb-8">

            <div>
                <p class="text-teal-600 font-semibold">ACADEMIC CONNECT</p>

                <h2 class="text-3xl font-bold text-slate-800 mt-2">
                    Dashboard Dosen 👋
                </h2>

                <p class="text-slate-500 mt-2">
                    Selamat datang, {{ auth()->user()->name }}.
                    Kelola konsultasi mahasiswa Anda.
                </p>
            </div>

            <div class="hidden sm:block text-right">
                <p class="font-bold text-slate-800">
                    {{ auth()->user()->name }}
                </p>
                <p class="text-sm text-slate-500">Dosen</p>
            </div>

        </div>


        <!-- RINGKASAN -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-8">

            <div class="bg-white p-6 rounded-2xl shadow-sm">
                <div class="text-2xl">💬</div>
                <p class="text-slate-500 mt-3">Konsultasi Masuk</p>
                <h3 class="text-3xl font-bold text-slate-800 mt-2">
                    {{ $pendingCount }}
                </h3>
            </div>

            <div class="bg-white p-6 rounded-2xl shadow-sm">
                <div class="text-2xl">✅</div>
                <p class="text-slate-500 mt-3">Konsultasi Disetujui</p>
                <h3 class="text-3xl font-bold text-teal-600 mt-2">
                    {{ $approvedCount }}
                </h3>
            </div>

            <div class="bg-white p-6 rounded-2xl shadow-sm">
                <div class="text-2xl">📊</div>
                <p class="text-slate-500 mt-3">Total Konsultasi</p>
                <h3 class="text-3xl font-bold text-blue-700 mt-2">
                    {{ $totalCount }}
                </h3>
            </div>

        </div>


        <!-- DAFTAR KONSULTASI -->
        <div class="bg-white rounded-2xl shadow-sm p-6">

            <div class="flex justify-between items-center mb-6">

                <h3 class="text-xl font-bold text-slate-800">
                    Konsultasi Masuk
                </h3>

                <a href="{{ route('dosen.pengajuan-konsultasi') }}"
                   class="text-teal-600 font-semibold text-sm hover:underline">
                    Lihat Semua →
                </a>

            </div>


            <div class="space-y-4">

                @forelse ($recentConsultations as $consultation)

                    <div class="border border-slate-200 rounded-xl p-5
                        flex flex-col md:flex-row md:justify-between gap-4">

                        <div>

                            <h4 class="font-bold text-slate-800">
                                {{ $consultation->student_name }}
                            </h4>

                            <p class="text-sm text-slate-500">
                                NPM: {{ $consultation->student_npm }}
                            </p>

                            <p class="font-semibold text-slate-700 mt-3">
                                {{ $consultation->topic }}
                            </p>

                            <p class="text-sm text-slate-500 mt-1">
                                {{ $consultation->description }}
                            </p>

                        </div>

                        <div>

                            @if ($consultation->status === 'pending')

                                <span class="bg-yellow-100 text-yellow-700
                                    px-3 py-2 rounded-lg text-sm font-semibold">
                                    Menunggu
                                </span>

                            @elseif ($consultation->status === 'approved')

                                <span class="bg-green-100 text-green-700
                                    px-3 py-2 rounded-lg text-sm font-semibold">
                                    Disetujui
                                </span>

                            @else

                                <span class="bg-red-100 text-red-700
                                    px-3 py-2 rounded-lg text-sm font-semibold">
                                    Ditolak
                                </span>

                            @endif

                        </div>

                    </div>

                @empty

                    <div class="bg-slate-50 text-slate-500 p-6 rounded-xl text-center">
                        Belum ada konsultasi dari mahasiswa.
                    </div>

                @endforelse

            </div>

        </div>

    </main>

</div>

</body>
</html>
