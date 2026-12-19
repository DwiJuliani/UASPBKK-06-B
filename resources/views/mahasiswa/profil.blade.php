
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Mahasiswa | Academic Connect</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        body {
            font-family: 'Inter', sans-serif;
        }

        .fade-in {
            animation: fade .5s ease;
        }

        @keyframes fade {
            from {
                opacity: 0;
                transform: translateY(12px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>

<body class="bg-slate-50 text-slate-800">

<div class="min-h-screen flex">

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
               class="block p-3 rounded-xl hover:bg-white/10">
                ✚ Konsultasi Saya
            </a>

            <a href="/mahasiswa/riwayat-konsultasi"
               class="block p-3 rounded-xl hover:bg-white/10">
                ◷ Riwayat Konsultasi
            </a>

            <a href="/mahasiswa/profil"
               class="block p-3 rounded-xl bg-white/15">
                👤 Profil
            </a>

        </nav>

        <div class="p-5 border-t border-white/10">
            <p class="font-semibold">{{ $user->name }}</p>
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

    <!-- KONTEN -->
    <main class="flex-1 min-w-0">

        <!-- HEADER -->
        <header class="bg-white border-b p-5 flex items-center gap-3">

            <button id="menuButton" class="md:hidden text-xl">
                ☰
            </button>

            <div>
                <h2 class="font-bold text-xl">Profil Mahasiswa</h2>
                <p class="text-xs text-slate-500">
                    Informasi akun mahasiswa
                </p>
            </div>

        </header>

        <div class="p-5 md:p-8 max-w-5xl mx-auto fade-in">

            <!-- JUDUL -->
            <div class="mb-7">
                <p class="text-blue-700 font-semibold">
                    Academic Connect
                </p>

                <h1 class="text-3xl font-bold mt-2">
                    Profil Saya
                </h1>

                <p class="text-slate-500 mt-2">
                    Informasi identitas akun mahasiswa yang terdaftar.
                </p>
            </div>

            <!-- KARTU PROFIL -->
            <div class="bg-white rounded-2xl border shadow-sm overflow-hidden">

                <!-- HEADER PROFIL -->
                <div class="bg-[#102A56] p-8 text-white">

                    <div class="flex items-center gap-5">

                        <div class="w-20 h-20 rounded-full bg-white text-[#102A56]
                            flex items-center justify-center text-3xl font-bold">

                            {{ strtoupper(substr($user->name, 0, 1)) }}

                        </div>

                        <div>
                            <h2 class="text-2xl font-bold">
                                {{ $user->name }}
                            </h2>

                            <p class="text-blue-200 mt-1">
                                Mahasiswa Academic Connect
                            </p>

                            <span class="inline-block mt-3 bg-blue-800 px-3 py-1 rounded-full text-xs">
                                Akun Mahasiswa
                            </span>
                        </div>

                    </div>

                </div>

                <!-- DETAIL PROFIL -->
                <div class="p-6 md:p-8">

                    <div class="mb-6">
                        <h3 class="text-lg font-bold">
                            Informasi Pribadi
                        </h3>

                        <p class="text-sm text-slate-500 mt-1">
                            Data identitas mahasiswa yang terdaftar pada sistem.
                        </p>
                    </div>

                    <div class="space-y-5">

                        <!-- NAMA -->
                        <div class="flex items-start gap-4">
                            <div class="w-11 h-11 rounded-xl bg-blue-50 flex items-center justify-center">
                                👤
                            </div>

                            <div>
                                <p class="text-sm text-slate-500">
                                    Nama Lengkap
                                </p>

                                <p class="font-semibold mt-1">
                                    {{ $user->name }}
                                </p>
                            </div>
                        </div>

                        <hr>

                        <!-- NPM -->
                        <div class="flex items-start gap-4">
                            <div class="w-11 h-11 rounded-xl bg-blue-50 flex items-center justify-center">
                                🎓
                            </div>

                            <div>
                                <p class="text-sm text-slate-500">
                                    Nomor Pokok Mahasiswa (NPM)
                                </p>

                                <p class="font-semibold mt-1">
                                    {{ $user->npm ?? '-' }}
                                </p>
                            </div>
                        </div>

                        <hr>

                        <!-- EMAIL -->
                        <div class="flex items-start gap-4">
                            <div class="w-11 h-11 rounded-xl bg-blue-50 flex items-center justify-center">
                                ✉️
                            </div>

                            <div>
                                <p class="text-sm text-slate-500">
                                    Email
                                </p>

                                <p class="font-semibold mt-1">
                                    {{ $user->email }}
                                </p>
                            </div>
                        </div>

                        <hr>

                        <!-- STATUS AKUN -->
                        <div class="flex items-start gap-4">
                            <div class="w-11 h-11 rounded-xl bg-green-50 flex items-center justify-center">
                                ✓
                            </div>

                            <div>
                                <p class="text-sm text-slate-500">
                                    Jenis Akun
                                </p>

                                <p class="font-semibold mt-1">
                                    Mahasiswa
                                </p>
                            </div>
                        </div>

                    </div>

                    <!-- TOMBOL -->
                    <div class="mt-8 pt-6 border-t">

                        <a href="/mahasiswa/dashboard"
                           class="inline-block bg-[#102A56] text-white px-6 py-3 rounded-xl font-semibold hover:bg-blue-900 transition">

                            ← Kembali ke Dashboard

                        </a>

                    </div>

                </div>

            </div>

        </div>

    </main>

</div>

<script>
    const menuButton = document.getElementById('menuButton');
    const sidebar = document.getElementById('sidebar');

    menuButton.addEventListener('click', function () {
        sidebar.classList.toggle('-translate-x-full');
    });
</script>

</body>
</html>
