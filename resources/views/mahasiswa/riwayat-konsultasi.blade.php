
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Konsultasi | Academic Connect</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-slate-100 min-h-screen">

<div class="flex min-h-screen">

    <!-- Sidebar -->
  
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


    <!-- Konten Utama -->
    <main class="flex-1 p-6 md:p-10">

        <div class="mb-8">

            <p class="text-blue-700 font-semibold">
                Academic Connect
            </p>

            <h2 class="text-3xl font-bold text-slate-800 mt-2">
                Riwayat Konsultasi
            </h2>

            <p class="text-slate-500 mt-2">
                Lihat perkembangan pengajuan konsultasi kamu.
            </p>

        </div>

        <!-- Ringkasan -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-8">

            <div class="bg-white p-6 rounded-2xl shadow-sm">

                <p class="text-slate-500">
                    Menunggu keputusan
                </p>

                <h3 class="text-3xl font-bold text-yellow-600 mt-2">
                    {{ $consultations->where('status', 'pending')->count() }}
                </h3>

            </div>

            <div class="bg-white p-6 rounded-2xl shadow-sm">

                <p class="text-slate-500">
                    Disetujui
                </p>

                <h3 class="text-3xl font-bold text-green-600 mt-2">
                    {{ $consultations->where('status', 'approved')->count() }}
                </h3>

            </div>

            <div class="bg-white p-6 rounded-2xl shadow-sm">

                <p class="text-slate-500">
                    Ditolak
                </p>

                <h3 class="text-3xl font-bold text-red-600 mt-2">
                    {{ $consultations->where('status', 'rejected')->count() }}
                </h3>

            </div>

        </div>

        <!-- Daftar Riwayat -->
        <div class="bg-white rounded-2xl shadow-sm p-6">

            <h3 class="text-xl font-bold text-slate-800 mb-6">
                Daftar Riwayat Pengajuan
            </h3>

            <div class="space-y-5">

                @forelse ($consultations as $consultation)

                    <div class="border border-slate-200 rounded-xl p-5">

                        <div class="flex flex-col md:flex-row justify-between gap-4">

                            <!-- Informasi Konsultasi -->
                            <div>

                                <h4 class="font-bold text-lg text-slate-800">
                                    {{ $consultation->topic }}
                                </h4>

                                <p class="text-slate-600 text-sm mt-2">
                                    {{ $consultation->description }}
                                </p>

                                @if ($consultation->consultationSlot)

                                    <div class="mt-4 text-sm text-slate-600">

                                        <p>
                                            <strong>Dosen:</strong>
                                            {{ $consultation->consultationSlot->lecturer_name }}
                                        </p>

                                        <p class="mt-1">
                                            <strong>Tanggal:</strong>
                                            {{ $consultation->consultationSlot->consultation_date }}
                                        </p>

                                        <p class="mt-1">
                                            <strong>Waktu:</strong>
                                            {{ $consultation->consultationSlot->start_time }}
                                            -
                                            {{ $consultation->consultationSlot->end_time }}
                                        </p>

                                        <p class="mt-1">
                                            <strong>Lokasi:</strong>
                                            {{ $consultation->consultationSlot->location }}
                                        </p>

                                    </div>

                                @endif

                            </div>

                            <!-- Status -->
                            <div class="md:text-right">

                                <span class="inline-block px-4 py-2 rounded-lg text-sm font-semibold
                                    {{ $consultation->status == 'pending'
                                        ? 'bg-yellow-100 text-yellow-700'
                                        : ($consultation->status == 'approved'
                                            ? 'bg-green-100 text-green-700'
                                            : 'bg-red-100 text-red-700') }}">

                                    {{ $consultation->status == 'pending'
                                        ? 'Menunggu Keputusan'
                                        : ($consultation->status == 'approved'
                                            ? 'Disetujui'
                                            : 'Ditolak') }}

                                </span>

                            </div>

                        </div>

                        <!-- Alasan Penolakan -->
                        @if ($consultation->status == 'rejected')

                            <div class="mt-5 bg-red-50 border border-red-200 p-4 rounded-lg">

                                <p class="font-semibold text-red-700">
                                    Alasan Penolakan
                                </p>

                                <p class="text-red-600 mt-2">
                                    {{ $consultation->rejection_reason }}
                                </p>

                            </div>

                        @endif

                        <!-- Informasi Disetujui -->
                        @if ($consultation->status == 'approved')

                            <div class="mt-5 bg-green-50 border border-green-200 p-4 rounded-lg">

                                <p class="text-green-700 font-semibold">
                                    Pengajuan konsultasi kamu telah disetujui dosen.
                                </p>

                            </div>

                        @endif

                    </div>

                @empty

                    <div class="bg-yellow-50 text-yellow-800 p-5 rounded-xl">

                        Belum ada riwayat pengajuan konsultasi.

                    </div>

                @endforelse

            </div>

        </div>

    </main>

</div>

</body>
</html>
