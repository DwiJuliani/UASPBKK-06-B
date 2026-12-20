
<aside class="w-64 bg-[#142f59] text-white p-6 hidden md:flex flex-col min-h-screen">

    <div>
        <h1 class="text-2xl font-bold mb-2">ACADEMIC CONNECT</h1>
        <p class="text-blue-200 text-sm mb-10">Lecturer Portal</p>

        <nav class="space-y-3">

            <a href="{{ route('dosen.dashboard') }}"
               class="block px-4 py-3 rounded-lg {{ request()->routeIs('dosen.dashboard') ? 'bg-blue-800' : 'hover:bg-blue-800' }}">
                🏠 Dashboard
            </a>

            <a href="{{ route('dosen.schedules.index') }}"
                class="block px-4 py-3 rounded-lg
                 {{ request()->routeIs('dosen.schedules.*')
                ? 'bg-blue-800'
                : 'hover:bg-blue-800' }}">
                📅 Kelola Jadwal
            </a>

            <a href="{{ route('dosen.pengajuan-konsultasi') }}"
               class="block px-4 py-3 rounded-lg {{ request()->routeIs('dosen.pengajuan-konsultasi') ? 'bg-blue-800' : 'hover:bg-blue-800' }}">
                📋 Konsultasi Masuk
            </a>

            <a href="{{ route('dosen.riwayat') }}"
               class="block px-4 py-3 rounded-lg {{ request()->routeIs('dosen.riwayat') ? 'bg-blue-800' : 'hover:bg-blue-800' }}">
                📁 Riwayat Konsultasi
            </a>

            <a href="{{ route('dosen.profil') }}"
               class="block px-4 py-3 rounded-lg {{ request()->routeIs('dosen.profil') ? 'bg-blue-800' : 'hover:bg-blue-800' }}">
                👤 Profil
            </a>

        </nav>
    </div>

    <div class="mt-auto border-t border-white/20 pt-6">
        <p class="font-semibold">{{ auth()->user()->name }}</p>
        <p class="text-xs text-blue-200 mt-1">Dosen</p>

        <form action="{{ route('logout') }}" method="POST" class="mt-5">
            @csrf
            <button type="submit"
                class="text-sm text-blue-200 hover:text-white">
                ↪ Keluar
            </button>
        </form>
    </div>

</aside>
