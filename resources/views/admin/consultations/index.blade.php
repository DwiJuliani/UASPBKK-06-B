@extends('layouts.admin')

@section('title', 'Kelola Konsultasi')

@section('content')
    <div class="page-head">
        <div>
            <h1 class="page-title">Kelola Konsultasi</h1>
            <p class="page-subtitle">Pantau pengajuan, tugaskan dosen, dan kelola alur status konsultasi.</p>
        </div>
        <div class="page-actions">
            @if ($pendingCount > 0)
                <form method="POST" action="{{ route('admin.consultations.auto-assign-all') }}"
                      data-confirm="Tugaskan otomatis {{ $pendingCount }} konsultasi berstatus Menunggu ke dosen aktif dengan beban paling sedikit?">
                    @csrf
                    <button type="submit" class="btn btn-teal">
                        <x-icon name="refresh" /> Tugaskan Otomatis Semua
                    </button>
                </form>
            @endif
            <a href="{{ route('admin.consultations.create') }}" class="btn btn-primary">
                <x-icon name="plus" /> Tambah Konsultasi
            </a>
        </div>
    </div>

    <section class="panel">
        <form method="GET" action="{{ route('admin.consultations.index') }}" class="filter-bar">
            <div class="filter-field grow">
                <label for="q">Cari</label>
                <div class="input-wrap">
                    <span class="input-icon"><x-icon name="search" /></span>
                    <input type="text" id="q" name="q" value="{{ $filters['q'] }}" class="form-control"
                           placeholder="Cari topik atau mahasiswa">
                </div>
            </div>

            <div class="filter-field">
                <label for="status">Status</label>
                <select id="status" name="status" class="form-control">
                    <option value="">Semua Status</option>
                    @foreach (\App\Models\Consultation::STATUS_LABELS as $value => $label)
                        <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="filter-field">
                <label for="dosen">Dosen</label>
                <select id="dosen" name="dosen" class="form-control">
                    <option value="">Semua Dosen</option>
                    <option value="unassigned" @selected($filters['dosen'] === 'unassigned')>Belum Ditugaskan</option>
                    @foreach ($lecturers as $lecturer)
                        <option value="{{ $lecturer->id }}" @selected($filters['dosen'] === (string) $lecturer->id)>
                            {{ $lecturer->name }}{{ $lecturer->is_active ? '' : ' (Nonaktif)' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="filter-field">
                <label for="date_from">Dari Tanggal</label>
                <input type="date" id="date_from" name="date_from" value="{{ $filters['date_from'] }}" class="form-control">
            </div>

            <div class="filter-field">
                <label for="date_to">Sampai Tanggal</label>
                <input type="date" id="date_to" name="date_to" value="{{ $filters['date_to'] }}" class="form-control">
            </div>

            <div class="filter-field" style="min-width:auto;flex:0 0 auto;">
                <label>&nbsp;</label>
                <label class="checkbox-row" style="height:36px;">
                    <input type="checkbox" name="overdue" value="1" @checked($filters['overdue'] === '1')>
                    Terlambat SLA
                </label>
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn btn-primary"><x-icon name="funnel" /> Terapkan</button>
                <a href="{{ route('admin.consultations.index') }}" class="btn btn-outline">Reset</a>
            </div>
        </form>

        @if ($consultations->isEmpty())
            <div class="empty-state">
                <x-icon name="chat" />
                <strong>Tidak ada konsultasi</strong>
                Belum ada data yang sesuai dengan filter.
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Mahasiswa</th>
                            <th>Topik</th>
                            <th>Dosen</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($consultations as $consultation)
                            @php
                                $isOverdue = $consultation->isOverdue();
                                $student = $consultation->student;
                                $assignedLecturer = $consultation->assignedLecturer();
                            @endphp
                            <tr>
                                <td>
                                    <div class="role-user">
                                        <span class="avatar">{{ $student?->initials() ?? 'M' }}</span>
                                        <div style="min-width:0;">
                                            <div class="cell-main">{{ $consultation->studentName() }}</div>
                                            <div class="cell-sub">{{ $consultation->studentIdentifier() }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td style="max-width:260px;">
                                    <div class="cell-main">{{ $consultation->topic }}</div>
                                    <div class="cell-sub">#{{ $consultation->id }}</div>
                                </td>
                                <td>
                                    @if ($assignedLecturer)
                                        <div class="cell-main">{{ $assignedLecturer->name }}</div>
                                        @if (! $assignedLecturer->is_active)
                                            <div class="cell-sub" style="color:var(--danger);">Nonaktif</div>
                                        @endif
                                    @else
                                        <span class="badge badge-neutral">Belum ditugaskan</span>
                                    @endif
                                </td>
                                <td class="cell-muted" style="white-space:nowrap;">
                                    {{ $consultation->created_at?->locale('id')->translatedFormat('d M Y, H:i') }}
                                </td>
                                <td>
                                    <span class="badge badge-{{ $consultation->status }}">{{ $consultation->statusLabel() }}</span>
                                    @if ($isOverdue)
                                        <div style="margin-top:4px;">
                                            <span class="badge badge-danger" title="Melewati batas SLA {{ $slaHours }} jam">
                                                <x-icon name="clock" /> Terlambat SLA
                                            </span>
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    <div class="table-actions">
                                        <a href="{{ route('admin.consultations.show', $consultation) }}" class="btn btn-sm btn-outline">
                                            Detail
                                        </a>
                                        <a href="{{ route('admin.consultations.edit', $consultation) }}" class="btn btn-sm btn-outline">
                                            <x-icon name="pencil" /> Ubah
                                        </a>
                                        @if ($consultation->status === \App\Models\Consultation::STATUS_PENDING)
                                            <form method="POST" action="{{ route('admin.consultations.auto-assign', $consultation) }}"
                                                  data-confirm="Tugaskan dosen secara otomatis untuk konsultasi #{{ $consultation->id }}?">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-soft">
                                                    <x-icon name="refresh" /> Tugaskan Otomatis
                                                </button>
                                            </form>
                                        @endif
                                        <form method="POST" action="{{ route('admin.consultations.destroy', $consultation) }}"
                                              data-confirm="Hapus konsultasi #{{ $consultation->id }} ({{ $consultation->topic }})? Tindakan ini tidak dapat dibatalkan.">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-danger-outline">
                                                <x-icon name="trash" />
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @include('admin.partials.pagination', ['paginator' => $consultations])
        @endif
    </section>
@endsection
