@php
    // Hitung notifikasi untuk lonceng topbar (aman jika query gagal)
    try {
        $topbarOverdue = \App\Models\Consultation::overdue()->count();
        $topbarPending = \App\Models\Consultation::where('status', \App\Models\Consultation::STATUS_PENDING)->count();
        $topbarNotifications = $topbarOverdue > 0 ? $topbarOverdue : $topbarPending;
    } catch (\Throwable $e) {
        $topbarOverdue = 0;
        $topbarPending = 0;
        $topbarNotifications = 0;
    }
@endphp

<header class="topbar">
    <div class="topbar-left">
        <button type="button" class="hamburger" id="hamburgerBtn" aria-label="Toggle sidebar">
            <x-icon name="bars" />
        </button>
        <div class="topbar-heading">
            <p class="topbar-eyebrow">Admin Portal</p>
            <p class="topbar-page-title">@yield('title', 'Dashboard')</p>
        </div>
    </div>

    <div class="topbar-right">
        <a href="{{ route('admin.consultations.index') }}" class="topbar-bell"
           title="{{ $topbarOverdue > 0 ? $topbarOverdue.' konsultasi melewati batas SLA' : 'Tidak ada konsultasi terlambat' }}">
            <x-icon name="bell" />
            @if ($topbarNotifications > 0)
                <span class="bell-badge">{{ $topbarNotifications > 99 ? '99+' : $topbarNotifications }}</span>
            @endif
        </a>

        <div class="profile-menu">
            <button type="button" class="profile-trigger" id="profileTrigger" aria-haspopup="true" aria-expanded="false">
                <span class="avatar">{{ auth()->user()->initials() }}</span>
                <span class="profile-name">Admin</span>
                <x-icon name="chevron-down" />
            </button>

            <div class="profile-dropdown" id="profileDropdown">
                <div style="padding:8px 10px 6px;">
                    <div style="font-size:12.5px;font-weight:600;">{{ auth()->user()->name }}</div>
                    <div style="font-size:11px;color:var(--text-muted);">{{ auth()->user()->email }}</div>
                </div>
                <div class="dropdown-divider"></div>
                <a href="{{ route('admin.settings.index') }}" class="dropdown-item">
                    <x-icon name="cog" /> Pengaturan
                </a>
                <div class="dropdown-divider"></div>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="dropdown-item danger">
                        <x-icon name="logout" /> Logout
                    </button>
                </form>
            </div>
        </div>
    </div>
</header>
