
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengajuan Masuk | Academic Connect</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-slate-100 min-h-screen">

<div class="flex min-h-screen">

    <!-- SIDEBAR -->
    @include('dosen.partials.sidebar')
    
        <!-- PROFIL DAN LOGOUT -->
        <div class="mt-auto border-t border-white/20 pt-6">
            <p class="font-semibold">Dosen</p>
            <p class="text-xs text-blue-200 mt-1">Lecturer Account</p>

            <form action="{{ route('logout') }}" method="POST" class="mt-5">
                @csrf
                <button type="submit"
                    class="text-sm text-blue-200 hover:text-white transition">
                    ↪ Keluar
                </button>
            </form>
        </div>
    </aside>

    <!-- KONTEN -->
    <main class="flex-1 p-6 md:p-10">

        <!-- HEADER -->
        <div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <p class="text-blue-700 font-semibold">Academic Connect</p>
                <h2 class="text-3xl font-bold text-slate-800 mt-2">
                    Pengajuan Konsultasi Masuk
                </h2>
                <p class="text-slate-500 mt-2">
                    Tinjau pengajuan konsultasi dari mahasiswa.
                </p>
            </div>

            <!-- LOGOUT LAYAR KECIL -->
            <form action="{{ route('logout') }}" method="POST" class="md:hidden">
                @csrf
                <button type="submit"
                    class="bg-red-600 hover:bg-red-700 text-white px-5 py-3 rounded-xl font-semibold">
                    ↪ Keluar
                </button>
            </form>
        </div>

        <!-- NOTIFIKASI -->
        @if (session('success'))
            <div class="bg-green-100 text-green-700 p-4 rounded-xl mb-5">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="bg-red-100 text-red-700 p-4 rounded-xl mb-5">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <!-- RINGKASAN -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-8">

            <div class="bg-white p-6 rounded-2xl shadow-sm">
                <p class="text-slate-500">Menunggu keputusan</p>
                <h3 class="text-3xl font-bold text-slate-800 mt-2">
                    {{ $consultations->where('status', 'pending')->count() }}
                </h3>
            </div>

            <div class="bg-white p-6 rounded-2xl shadow-sm">
                <p class="text-slate-500">Disetujui</p>
                <h3 class="text-3xl font-bold text-green-600 mt-2">
                    {{ $consultations->where('status', 'approved')->count() }}
                </h3>
            </div>

            <div class="bg-white p-6 rounded-2xl shadow-sm">
                <p class="text-slate-500">Total pengajuan</p>
                <h3 class="text-3xl font-bold text-blue-700 mt-2">
                    {{ $consultations->count() }}
                </h3>
            </div>

        </div>

        <!-- DAFTAR PENGAJUAN -->
        <div class="bg-white rounded-2xl shadow-sm p-6">

            <h3 class="text-xl font-bold text-slate-800 mb-6">
                Daftar Pengajuan Mahasiswa
            </h3>

            <div class="space-y-5">

                @forelse ($consultations as $consultation)

                    <div class="border border-slate-200 rounded-xl p-5">

                        <div class="flex flex-col md:flex-row md:justify-between gap-4">

                            <div class="flex-1">
                                <h4 class="text-lg font-bold text-slate-800">
                                    {{ $consultation->student_name }}
                                </h4>

                                <p class="text-sm text-slate-500">
                                    NPM: {{ $consultation->student_npm }}
                                </p>

                                <p class="font-semibold text-slate-700 mt-4">
                                    {{ $consultation->topic }}
                                </p>

                                <p class="text-slate-600 mt-2">
                                    {{ $consultation->description }}
                                </p>

                                @if ($consultation->consultationSlot)
                                    <div class="mt-4 text-sm text-slate-600 space-y-1">
                                        <p>
                                            <strong>Dosen:</strong>
                                            {{ $consultation->consultationSlot->lecturer_name }}
                                        </p>
                                        <p>
                                            <strong>Tanggal:</strong>
                                            {{ $consultation->consultationSlot->consultation_date }}
                                        </p>
                                        <p>
                                            <strong>Waktu:</strong>
                                            {{ $consultation->consultationSlot->start_time }}
                                            -
                                            {{ $consultation->consultationSlot->end_time }}
                                        </p>
                                        <p>
                                            <strong>Lokasi:</strong>
                                            {{ $consultation->consultationSlot->location }}
                                        </p>
                                    </div>
                                @endif
                            </div>

                            <!-- STATUS DAN TINDAKAN -->
                            <div class="md:w-64">

                                @if ($consultation->status === 'pending')

                                    <span class="inline-block bg-yellow-100 text-yellow-700 px-3 py-2 rounded-lg text-sm font-semibold">
                                        Menunggu keputusan
                                    </span>

                                    <div class="mt-4 space-y-3">

                                        <form action="{{ route('dosen.konsultasi.approve', $consultation->id) }}"
                                              method="POST">
                                            @csrf
                                            <button type="submit"
                                                class="w-full bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg font-semibold">
                                                Setujui
                                            </button>
                                        </form>

                                        <form action="{{ route('dosen.konsultasi.reject', $consultation->id) }}"
                                              method="POST">
                                            @csrf

                                            <textarea
                                                name="rejection_reason"
                                                rows="3"
                                                required
                                                placeholder="Tuliskan alasan penolakan..."
                                                class="w-full border border-slate-300 rounded-lg p-3 text-sm"
                                            ></textarea>

                                            <button type="submit"
                                                class="w-full mt-2 bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg font-semibold">
                                                Tolak Pengajuan
                                            </button>
                                        </form>

                                    </div>

                                @elseif ($consultation->status === 'approved')

                                    <span class="inline-block bg-green-100 text-green-700 px-3 py-2 rounded-lg text-sm font-semibold">
                                        Disetujui
                                    </span>

                                @elseif ($consultation->status === 'rejected')

                                    <span class="inline-block bg-red-100 text-red-700 px-3 py-2 rounded-lg text-sm font-semibold">
                                        Ditolak
                                    </span>

                                    <p class="text-sm text-slate-600 mt-3">
                                        <strong>Alasan:</strong><br>
                                        {{ $consultation->rejection_reason }}
                                    </p>

                                @endif

                            </div>

                        </div>

                    </div>

                @empty

                    <div class="bg-yellow-50 text-yellow-800 p-5 rounded-xl">
                        Belum ada pengajuan konsultasi dari mahasiswa.
                    </div>

                @endforelse

            </div>
        </div>

    </main>
</div>

</body>
</html>
