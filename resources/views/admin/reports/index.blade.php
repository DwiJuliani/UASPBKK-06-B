@extends('layouts.admin')

@section('title', 'Laporan Konsultasi')

@section('content')
    @php
        $exportParams = array_filter([
            'date_from' => $filters['date_from'],
            'date_to' => $filters['date_to'],
            'status' => $filters['status'],
            'dosen_id' => $filters['dosen_id'],
        ], fn ($value) => $value !== '');
        $labels = \App\Models\Consultation::STATUS_LABELS;
    @endphp

    <div class="page-head">
        <div>
            <h1 class="page-title">Laporan Konsultasi</h1>
            <p class="page-subtitle">Rekap konsultasi berdasarkan periode, status, dan dosen untuk diekspor ke CSV atau PDF.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('admin.reports.export', array_merge($exportParams, ['format' => 'csv'])) }}" class="btn btn-outline">
                <x-icon name="download" /> Ekspor CSV
            </a>
            <a href="{{ route('admin.reports.export', array_merge($exportParams, ['format' => 'pdf'])) }}" class="btn btn-primary">
                <x-icon name="document-text" /> Ekspor PDF
            </a>
        </div>
    </div>

    <section class="panel" style="margin-bottom:16px;">
        <form method="GET" action="{{ route('admin.reports.index') }}" class="filter-bar" style="border-bottom:0;">
            <div class="filter-field">
                <label for="date_from">Dari Tanggal</label>
                <input type="date" id="date_from" name="date_from" value="{{ $filters['date_from'] }}" class="form-control">
            </div>

            <div class="filter-field">
                <label for="date_to">Sampai Tanggal</label>
                <input type="date" id="date_to" name="date_to" value="{{ $filters['date_to'] }}" class="form-control">
            </div>

            <div class="filter-field">
                <label for="status">Status</label>
                <select id="status" name="status" class="form-control">
                    <option value="">Semua Status</option>
                    @foreach ($labels as $value => $label)
                        <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="filter-field">
                <label for="dosen_id">Dosen</label>
                <select id="dosen_id" name="dosen_id" class="form-control">
                    <option value="">Semua Dosen</option>
                    <option value="unassigned" @selected($filters['dosen_id'] === 'unassigned')>Belum Ditugaskan</option>
                    @foreach ($lecturers as $lecturer)
                        <option value="{{ $lecturer->id }}" @selected($filters['dosen_id'] === (string) $lecturer->id)>{{ $lecturer->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn btn-primary"><x-icon name="funnel" /> Terapkan</button>
                <a href="{{ route('admin.reports.index') }}" class="btn btn-outline">Reset</a>
            </div>
        </form>
    </section>

    <section class="panel" style="margin-bottom:16px;">
        <div class="panel-head">
            <h2 class="panel-title">Ringkasan Periode</h2>
            <span class="cell-muted">{{ $filters['date_from'] }} s.d. {{ $filters['date_to'] }}</span>
        </div>
        <div class="panel-body">
            <div class="report-summary">
                <div class="mini-stat">
                    <div class="value">{{ number_format($consultations->total(), 0, ',', '.') }}</div>
                    <div class="label">Total Konsultasi</div>
                </div>
                <div class="mini-stat">
                    <div class="value">{{ number_format($byStatus['pending'] ?? 0, 0, ',', '.') }}</div>
                    <div class="label">Menunggu</div>
                </div>
                <div class="mini-stat">
                    <div class="value">{{ number_format($byStatus['approved'] ?? 0, 0, ',', '.') }}</div>
                    <div class="label">Diproses</div>
                </div>
                <div class="mini-stat">
                    <div class="value">{{ number_format($byStatus['completed'] ?? 0, 0, ',', '.') }}</div>
                    <div class="label">Selesai</div>
                </div>
            </div>
            <div style="display:flex;gap:14px;flex-wrap:wrap;font-size:12px;color:var(--text-muted);">
                <span>Ditolak: <strong style="color:var(--text-dark);">{{ $byStatus['rejected'] ?? 0 }}</strong></span>
                <span>Tingkat kepuasan (rating): <strong style="color:var(--text-dark);">{{ $satisfaction }}%</strong></span>
            </div>
        </div>
    </section>

    <section class="panel" style="margin-bottom:16px;">
        <div class="panel-head">
            <h2 class="panel-title">Rekap per Dosen</h2>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Dosen</th>
                        <th>Menunggu</th>
                        <th>Diproses</th>
                        <th>Selesai</th>
                        <th>Ditolak</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($byDosen as $row)
                        <tr>
                            <td class="cell-main">{{ $row['name'] }}</td>
                            <td>{{ $row['counts']['pending'] ?? 0 }}</td>
                            <td>{{ $row['counts']['approved'] ?? 0 }}</td>
                            <td>{{ $row['counts']['completed'] ?? 0 }}</td>
                            <td>{{ $row['counts']['rejected'] ?? 0 }}</td>
                            <td><span class="badge badge-approved">{{ $row['total'] }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="cell-muted" style="text-align:center;padding:20px;">Tidak ada data pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel">
        <div class="panel-head">
            <h2 class="panel-title">Daftar Konsultasi</h2>
            <span class="cell-muted">{{ $consultations->total() }} data</span>
        </div>

        @if ($consultations->isEmpty())
            <div class="empty-state">
                <x-icon name="document-text" />
                <strong>Tidak ada konsultasi</strong>
                Belum ada data yang sesuai dengan filter laporan.
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Tanggal</th>
                            <th>Mahasiswa</th>
                            <th>Dosen</th>
                            <th>Topik</th>
                            <th>Status</th>
                            <th>Rating</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($consultations as $item)
                            <tr>
                                <td class="cell-muted">#{{ $item->id }}</td>
                                <td class="cell-muted" style="white-space:nowrap;">{{ $item->created_at?->locale('id')->translatedFormat('d M Y') }}</td>
                                <td>
                                    <div class="cell-main">{{ $item->studentName() }}</div>
                                    <div class="cell-sub">{{ $item->studentIdentifier() }}</div>
                                </td>
                                <td>{{ $item->assignedLecturer()?->name ?? '-' }}</td>
                                <td style="max-width:240px;">{{ $item->topic }}</td>
                                <td><span class="badge badge-{{ $item->status }}">{{ $item->statusLabel() }}</span></td>
                                <td>{{ $item->rating ? $item->rating.'/5' : '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @include('admin.partials.pagination', ['paginator' => $consultations])
        @endif
    </section>
@endsection
