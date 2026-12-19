
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Mahasiswa | Academic Connect</title>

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
                class="block p-3 rounded-xl bg-white/15">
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

            <!-- MENU PROFIL -->
            <a href="/mahasiswa/profil"
                class="block p-3 rounded-xl hover:bg-white/10">
                👤 Profil
            </a>
        </nav>

        <!-- PROFIL DAN LOGOUT -->
        <div class="p-5 border-t border-white/10">
            <p class="font-semibold">
                {{ auth()->user()->name ?? 'Mahasiswa' }}
            </p>
            <p class="text-xs text-blue-200">Student Account</p>

            <form action="{{ route('logout') }}" method="POST" class="mt-5">
                @csrf

                <button type="submit"
                    class="text-sm text-blue-200 hover:text-white transition">
                    ↪ Keluar
                </button>
            </form>
        </div>

    </aside>

    <!-- KONTEN UTAMA -->
    <main class="flex-1 min-w-0">

        <header class="bg-white border-b p-5 flex items-center justify-between">
            <div class="flex items-center gap-3">

                <button id="menuButton" class="md:hidden text-xl">
                    ☰
                </button>

                <div>
                    <h2 class="font-bold text-xl">Dashboard</h2>
                    <p class="text-xs text-slate-500">
                        Portal Konsultasi Akademik
                    </p>
                </div>

            </div>

            <div class="w-10 h-10 bg-[#102A56] text-white rounded-full flex items-center justify-center font-bold">
                M
            </div>
        </header>

        <div class="p-5 md:p-8 max-w-7xl mx-auto fade-in">

            <!-- WELCOME -->
            <section class="bg-[#102A56] text-white p-8 rounded-2xl">

                <p class="text-blue-200 text-sm mb-3">
                    STUDENT DASHBOARD
                </p>

                <h1 class="text-3xl font-bold mb-3">
                    Selamat Datang, {{ auth()->user()->name ?? 'Mahasiswa' }}!
                </h1>

                <p class="text-blue-100 text-sm max-w-xl">
                    Kelola konsultasi akademikmu dengan mudah.
                    Ajukan pertemuan dan pantau status pengajuan
                    konsultasi bersama dosen di sini.
                </p>

                <a href="/mahasiswa/ajukan-konsultasi"
                    class="inline-block mt-6 bg-white text-[#102A56] px-5 py-3 rounded-xl font-semibold hover:bg-blue-100 transition">
                    + Ajukan Konsultasi
                </a>

            </section>

            <!-- MENU UTAMA -->
            <section class="mt-7">
                <h2 class="text-xl font-bold text-slate-800 mb-4">
                    Layanan Konsultasi
                </h2>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                    <a href="/mahasiswa/ajukan-konsultasi"
                        class="bg-white p-6 rounded-2xl border shadow-sm hover:shadow-md transition">

                        <div class="w-12 h-12 rounded-xl bg-blue-100 text-blue-800 flex items-center justify-center text-2xl">
                            ✚
                        </div>

                        <h3 class="font-bold text-lg mt-4">
                            Ajukan Konsultasi
                        </h3>

                        <p class="text-sm text-slate-500 mt-2">
                            Buat pengajuan konsultasi akademik dan pilih jadwal dosen yang tersedia.
                        </p>

                        <p class="text-blue-800 font-semibold text-sm mt-4">
                            Buka halaman →
                        </p>
                    </a>

                    <a href="/mahasiswa/riwayat-konsultasi"
                        class="bg-white p-6 rounded-2xl border shadow-sm hover:shadow-md transition">

                        <div class="w-12 h-12 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center text-2xl">
                            ◷
                        </div>

                        <h3 class="font-bold text-lg mt-4">
                            Riwayat Konsultasi
                        </h3>

                        <p class="text-sm text-slate-500 mt-2">
                            Lihat daftar pengajuan konsultasi beserta status persetujuan dari dosen.
                        </p>

                        <p class="text-blue-800 font-semibold text-sm mt-4">
                            Buka halaman →
                        </p>
                    </a>

                </div>
            </section>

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
