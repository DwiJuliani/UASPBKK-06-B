<aside class="sidebar" id="adminSidebar">
    <a href="{{ route('admin.dashboard') }}" class="sidebar-logo" aria-label="KonsulPA Dashboard">
        <span class="sidebar-logo-icon"><x-icon name="academic-cap" /></span>
        <span class="sidebar-logo-text">KonsulPA</span>
    </a>

    <nav class="sidebar-nav" aria-label="Menu admin">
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
        <svg class="sidebar-wave" viewBox="0 0 160 150" preserveAspectRatio="none" aria-hidden="true">
            <path d="M0,90 C35,45 70,125 105,85 C130,58 148,68 160,80 L160,150 L0,150 Z" fill="currentColor"/>
        </svg>

        <form method="POST" action="{{ route('admin.logout') }}">
            @csrf
            <button type="submit" class="sidebar-link sidebar-logout">
                <x-icon name="logout" />
                <span class="nav-label">Logout</span>
            </button>
        </form>
    </div>
</aside>
