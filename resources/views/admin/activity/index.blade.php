@extends('layouts.admin')

@section('title', 'Riwayat Aktivitas')

@section('content')
    <div class="page-head">
        <div>
            <h1 class="page-title">Riwayat Aktivitas</h1>
            <p class="page-subtitle">Audit log seluruh aksi penting admin di ACADEMIC CONNECT.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('admin.dashboard') }}" class="btn btn-outline"><x-icon name="arrow-left" /> Kembali ke Dashboard</a>
        </div>
    </div>

    <section class="panel">
        <form method="GET" action="{{ route('admin.activity.index') }}" class="filter-bar">
            <div class="filter-field grow">
                <label for="q">Cari aktivitas</label>
                <div class="input-wrap">
                    <span class="input-icon"><x-icon name="search" /></span>
                    <input type="text" id="q" name="q" value="{{ $q }}" class="form-control"
                           placeholder="Cari deskripsi, aksi, atau nama pelaku">
                </div>
            </div>
            <div class="filter-actions">
                <button type="submit" class="btn btn-primary"><x-icon name="funnel" /> Cari</button>
                <a href="{{ route('admin.activity.index') }}" class="btn btn-outline">Reset</a>
            </div>
        </form>

        @if ($logs->isEmpty())
            <div class="empty-state">
                <x-icon name="clock" />
                <strong>Belum ada aktivitas</strong>
                Aktivitas admin akan tercatat di sini.
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Aksi</th>
                            <th>Deskripsi</th>
                            <th>Pelaku</th>
                            <th>IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($logs as $log)
                            <tr>
                                <td style="white-space:nowrap;">
                                    <div class="cell-main">{{ $log->timeAgo() }}</div>
                                    <div class="cell-sub">{{ $log->created_at?->locale('id')->translatedFormat('d M Y, H:i') }}</div>
                                </td>
                                <td>
                                    <span class="badge badge-neutral" style="font-family:monospace;font-size:10px;">{{ $log->action }}</span>
                                </td>
                                <td>{{ $log->description }}</td>
                                <td>{{ $log->user?->name ?? 'Sistem / Pengguna' }}</td>
                                <td class="cell-muted">{{ $log->ip_address ?: '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @include('admin.partials.pagination', ['paginator' => $logs])
        @endif
    </section>
@endsection
