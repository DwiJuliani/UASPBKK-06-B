<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Academic Connect</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="min-h-screen bg-slate-50 flex flex-col">

    <!-- NAVBAR -->
    <nav class="bg-white border-b border-slate-200 shadow-sm">
        <div class="max-w-6xl mx-auto px-6 py-4 flex justify-between items-center">

            <div class="flex items-center gap-3">
                <div class="w-12 h-12 bg-blue-950 rounded-xl flex items-center justify-center text-white font-bold text-xl">
                    AC
                </div>

                <div>
                    <h1 class="text-lg font-extrabold text-blue-950">
                        Academic Connect
                    </h1>
                    <p class="text-xs text-slate-500">
                        Academic Consultation Platform
                    </p>
                </div>
            </div>

            <span class="hidden sm:block text-sm text-slate-500">
                Layanan Konsultasi Akademik
            </span>

        </div>
    </nav>

    <!-- KONTEN UTAMA -->
    <main class="flex-1 flex items-center justify-center px-5 py-8 relative overflow-hidden">

        <!-- Dekorasi -->
        <div class="absolute -top-20 -right-16 w-64 h-64 bg-blue-100 rounded-full opacity-70"></div>
        <div class="absolute -bottom-24 -left-16 w-72 h-72 bg-blue-100 rounded-full opacity-70"></div>

        <div class="relative w-full max-w-5xl">

            <!-- JUDUL -->
            <div class="text-center mb-9">

                <span class="inline-block bg-blue-100 text-blue-900 text-xs font-bold tracking-widest px-4 py-2 rounded-full mb-4">
                    UNIVERSITAS  BENGKULU
                </span>

                <h2 class="text-3xl md:text-4xl font-extrabold text-blue-950">
                    Konsultasi Akademik
                    <span class="text-blue-700">Informatika</span>
                </h2>

                <p class="text-slate-500 mt-3 text-sm md:text-base max-w-xl mx-auto">
                    Platform digital untuk mempermudah proses konsultasi
                    akademik antara mahasiswa dan dosen secara praktis.
                </p>

            </div>

            <!-- NOTIFIKASI -->
            @if (session('success'))
                <div class="max-w-xl mx-auto bg-green-100 text-green-700 p-3 rounded-xl mb-5 text-center text-sm">
                    {{ session('success') }}
                </div>
            @endif

            <!-- DUA KARTU PORTAL -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                <!-- KARTU MAHASISWA -->
                <div class="bg-white border border-slate-200 rounded-2xl p-7 shadow-lg flex flex-col">

                    <div class="flex justify-between items-center mb-5">
                        <div class="w-14 h-14 bg-blue-100 rounded-xl flex items-center justify-center text-3xl">
                            🎓
                        </div>

                        <span class="text-xs font-bold text-blue-800 bg-blue-50 px-3 py-2 rounded-full">
                            STUDENT PORTAL
                        </span>
                    </div>

                    <h3 class="text-2xl font-extrabold text-blue-950">
                        Portal Mahasiswa
                    </h3>

                    <p class="text-slate-500 text-sm mt-3 leading-relaxed">
                        Ajukan konsultasi akademik, pilih jadwal dosen,
                        dan pantau status pengajuan konsultasimu.
                    </p>

                    <div class="mt-5 space-y-3 text-sm text-slate-600">
                        <p>✓ Pengajuan konsultasi akademik</p>
                        <p>✓ Pemilihan jadwal dosen</p>
                        <p>✓ Riwayat konsultasi</p>
                    </div>

                    <div class="mt-auto pt-7">
                        <a href="{{ route('login.mahasiswa') }}"
                           class="block text-center bg-blue-950 hover:bg-blue-800 text-white py-3 rounded-xl font-bold transition">
                            Login Mahasiswa →
                        </a>

                        <p class="text-center text-xs text-slate-500 mt-4">
                            Belum punya akun?
                            <a href="{{ route('register.mahasiswa.form') }}"
                               class="text-blue-800 font-bold hover:underline">
                                Daftar sekarang
                            </a>
                        </p>
                    </div>

                </div>

                <!-- KARTU DOSEN -->
                <div class="bg-blue-950 rounded-2xl p-7 shadow-lg text-white relative overflow-hidden flex flex-col">

                    <div class="absolute -right-12 -bottom-16 w-48 h-48 bg-blue-700 opacity-40 rounded-full"></div>

                    <div class="relative flex flex-col flex-1">

                        <div class="flex justify-between items-center mb-5">
                            <div class="w-14 h-14 bg-white/10 rounded-xl flex items-center justify-center text-3xl">
                                👨‍🏫
                            </div>

                            <span class="text-xs font-bold text-blue-100 bg-white/10 px-3 py-2 rounded-full">
                                LECTURER PORTAL
                            </span>
                        </div>

                        <h3 class="text-2xl font-extrabold">
                            Portal Dosen
                        </h3>

                        <p class="text-blue-100/75 text-sm mt-3 leading-relaxed">
                            Kelola pengajuan konsultasi mahasiswa,
                            periksa permohonan, dan tentukan persetujuan
                            konsultasi akademik.
                        </p>

                        <div class="mt-5 space-y-3 text-sm text-blue-100">
                            <p>✓ Melihat pengajuan mahasiswa</p>
                            <p>✓ Persetujuan konsultasi</p>
                            <p>✓ Pengelolaan status pengajuan</p>
                        </div>

                        <div class="mt-auto pt-7">
                            <a href="{{ route('login.dosen') }}"
                               class="block text-center bg-white hover:bg-blue-100 text-blue-950 py-3 rounded-xl font-bold transition">
                                Login Dosen →
                            </a>

                            <p class="text-center text-xs text-blue-200 mt-4">
                                Akses khusus akun dosen terdaftar
                            </p>
                        </div>

                    </div>

                </div>

            </div>

            <!-- FOOTER -->
            <p class="text-center text-xs text-slate-400 mt-7">
                © {{ date('Y') }} Academic Connect · Academic Consultation Platform
                · <a href="{{ route('admin.login') }}" class="hover:text-blue-700">Login Admin</a>
            </p>

        </div>

    </main>

</body>
</html>
```