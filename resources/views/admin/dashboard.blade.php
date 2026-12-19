@extends('layouts.admin')

@section('title', 'Dashboard Admin')

@section('content')
    <div class="page-head">
        <div>
            <h1 class="page-title">Dashboard Admin 👋</h1>
            <p class="page-subtitle">Kelola sistem dengan mudah dan pantau aktivitas pengguna.</p>
        </div>
    </div>

    {{-- Peringatan SLA: konsultasi Menunggu yang melewati batas jam di Pengaturan --}}
    @if ($overdueCount > 0)
        <div class="sla-banner" role="alert">
            <x-icon name="warning" />
            <div class="sla-banner-content">
                <strong>{{ $overdueCount }} konsultasi</strong> berstatus Menunggu telah melewati batas SLA {{ $slaHours }} jam
                @if ($overdueConsultations->isNotEmpty())
                    — terlama: {{ $overdueConsultations->first()->topic }}
                @endif
            </div>
            <a href="{{ route('admin.consultations.index', ['overdue' => 1]) }}">Lihat &rarr;</a>
        </div>
    @endif

    <div class="stat-grid">
        <div class="stat-card">
            <div class="stat-icon"><x-icon name="users" /></div>
            <div style="min-width:0;">
                <div class="stat-value">{{ number_format($totalUsers, 0, ',', '.') }}</div>
                <div class="stat-label">Total Pengguna</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon"><x-icon name="chat" /></div>
            <div style="min-width:0;">
                <div class="stat-value">{{ number_format($totalConsultations, 0, ',', '.') }}</div>
                <div class="stat-label">Total Konsultasi</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon"><x-icon name="chart-bar" /></div>
            <div style="min-width:0;">
                <div class="stat-value">{{ number_format($todayConsultations, 0, ',', '.') }}</div>
                <div class="stat-label">Konsultasi Hari Ini</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon"><x-icon name="document-text" /></div>
            <div style="min-width:0;">
                <div class="stat-value">{{ $satisfaction }}%</div>
                <div class="stat-label">Tingkat Kepuasan</div>
            </div>
        </div>
    </div>

    <div class="dashboard-grid">
        <section class="panel">
            <div class="panel-head">
                <h2 class="panel-title">Statistik Konsultasi</h2>
                <form method="GET" action="{{ route('admin.dashboard') }}">
                    <select name="range" class="chart-select" data-auto-submit aria-label="Pilih rentang waktu grafik">
                        <option value="7" @selected($range === 7)>7 Hari Terakhir</option>
                        <option value="30" @selected($range === 30)>30 Hari Terakhir</option>
                    </select>
                </form>
            </div>
            <div class="chart-wrap">
                @include('admin.partials.line-chart', ['labels' => $labels, 'values' => $values])
            </div>
        </section>

        <section class="panel">
            <div class="panel-head">
                <h2 class="panel-title">Aktivitas Terbaru</h2>
                <a href="{{ route('admin.activity.index') }}" class="panel-link">Lihat Semua <x-icon name="arrow-right" /></a>
            </div>

            @if ($recentLogs->isEmpty())
                <div class="empty-state">
                    <x-icon name="clock" />
                    <strong>Belum ada aktivitas</strong>
                    Aktivitas admin akan tercatat di sini.
                </div>
            @else
                <div class="activity-list">
                    @foreach ($recentLogs as $log)
                        <div class="activity-row">
                            <span class="avatar avatar-sm"><x-icon name="{{ $log->iconName() }}" style="width:14px;height:14px;" /></span>
                            <div class="activity-text">
                                {{ $log->description }}
                                @if ($log->user)
                                    <div class="activity-sub">oleh {{ $log->user->name }}</div>
                                @endif
                            </div>
                            <span class="activity-time">{{ $log->timeAgo() }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
