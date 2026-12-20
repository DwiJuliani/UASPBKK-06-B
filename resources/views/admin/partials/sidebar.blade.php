<aside class="sidebar" id="adminSidebar">
    <a href="{{ route('admin.dashboard') }}" class="sidebar-logo" aria-label="ACADEMIC CONNECT Dashboard">
        <span class="sidebar-logo-icon"><x-icon name="academic-cap" /></span>
        <span>
            <span class="sidebar-logo-text">
    ACADEMIC<br>CONNECT
</span>
            <span class="sidebar-logo-sub">Administrator Portal</span>
        </span>
    </a>

    <nav class="sidebar-nav" aria-label="Menu admin">
        <p class="sidebar-menu-label">MENU UTAMA</p>

        <a href="{{ route('admin.dashboard') }}"
           class="sidebar-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
            <x-icon name="dashboard" />
            <span class="nav-label">Dashboard</span>
        </a>

        <a href="{{ route('admin.users.index') }}"
           class="sidebar-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
            <x-icon name="users" />
            <span class="nav-label">Kelola User</span>
        </a>

        <a href="{{ route('admin.schedules.index') }}"
            class="sidebar-link {{ request()->routeIs('admin.schedules.*') ? 'active' : '' }}">
                <x-icon name="calendar" />
                <span class="nav-label">Kelola Jadwal Dosen</span>
        </a>

        <a href="{{ route('admin.consultations.index') }}"
           class="sidebar-link {{ request()->routeIs('admin.consultations.*') ? 'active' : '' }}">
            <x-icon name="chat" />
            <span class="nav-label">Kelola Konsultasi</span>
        </a>

        <a href="{{ route('admin.reports.index') }}"
           class="sidebar-link {{ request()->routeIs('admin.reports.*') ? 'active' : '' }}">
            <x-icon name="chart-bar" />
            <span class="nav-label">Laporan</span>
        </a>

        <a href="{{ route('admin.settings.index') }}"
           class="sidebar-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">
            <x-icon name="cog" />
            <span class="nav-label">Pengaturan</span>
        </a>
    </nav>

    <div class="sidebar-bottom">
        <div class="sidebar-account">
            <div class="sidebar-account-name">
                {{ auth()->user()->name }}
            </div>
            <div class="sidebar-account-role">Administrator</div>
        </div>

        <form method="POST" action="{{ route('admin.logout') }}">
            @csrf
            <button type="submit" class="sidebar-link sidebar-logout">
                <x-icon name="logout" />
                <span class="nav-label">Logout</span>
            </button>
        </form>
    </div>
</aside>
