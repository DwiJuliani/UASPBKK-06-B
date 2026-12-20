
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Konsultasi | ACADEMIC CONNECT</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen">

<div class="flex min-h-screen">

    @include('dosen.partials.sidebar')

    <main class="flex-1 p-6 md:p-10">

        <h1 class="text-3xl font-bold text-slate-800">
            Riwayat Konsultasi
        </h1>

        <p class="text-slate-500 mt-2 mb-8">
            Daftar konsultasi mahasiswa yang telah diproses.
        </p>

        <div class="bg-white rounded-2xl shadow-sm p-6">

            @forelse ($consultations as $consultation)

                <div class="border rounded-xl p-5 mb-4">

                    <h3 class="font-bold text-lg">
                        {{ $consultation->student_name }}
                    </h3>

                    <p class="text-sm text-slate-500">
                        NPM: {{ $consultation->student_npm }}
                    </p>

                    <p class="font-semibold mt-3">
                        {{ $consultation->topic }}
                    </p>

                    <p class="text-slate-600 mt-2">
                        {{ $consultation->description }}
                    </p>

                    <div class="mt-3">
                        @if ($consultation->status === 'approved')
                            <span class="bg-green-100 text-green-700 px-3 py-2 rounded-lg text-sm">
                                Disetujui
                            </span>
                        @else
                            <span class="bg-red-100 text-red-700 px-3 py-2 rounded-lg text-sm">
                                Ditolak
                            </span>
                        @endif
                    </div>

                    @if ($consultation->status === 'rejected')
                        <p class="text-sm text-slate-600 mt-3">
                            Alasan: {{ $consultation->rejection_reason }}
                        </p>
                    @endif

                </div>

            @empty

                <div class="text-center text-slate-500 py-10">
                    Belum ada riwayat konsultasi.
                </div>

            @endforelse

        </div>

    </main>
</div>

</body>
</html>
