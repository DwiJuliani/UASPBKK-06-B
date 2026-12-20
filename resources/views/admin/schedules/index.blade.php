@extends('layouts.admin')

@section('title', 'Kelola Jadwal Dosen')

@section('content')
<div class="page-header">
    <div>
        <h1>Kelola Jadwal Dosen</h1>
        <p>Kelola seluruh jadwal konsultasi dosen.</p>
    </div>

    <a href="{{ route('admin.schedules.create') }}" class="btn btn-primary">
        + Tambah Jadwal
    </a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Dosen</th>
                    <th>Tanggal</th>
                    <th>Waktu</th>
                    <th>Lokasi</th>
                    <th>Kuota</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
                @forelse($schedules as $schedule)
                <tr>
                    <td>{{ $schedules->firstItem() + $loop->index }}</td>
                    <td>{{ $schedule->lecturer_name }}</td>
                    <td>{{ \Carbon\Carbon::parse($schedule->consultation_date)->format('d/m/Y') }}</td>
                    <td>
                        {{ substr($schedule->start_time, 0, 5) }}
                        -
                        {{ substr($schedule->end_time, 0, 5) }}
                    </td>
                    <td>{{ $schedule->location }}</td>
                    <td>
                        {{ $schedule->remaining_quota }}/{{ $schedule->quota }}
                    </td>
                    <td>
                        @if($schedule->is_active)
                            <span class="badge badge-success">Aktif</span>
                        @else
                            <span class="badge badge-danger">Nonaktif</span>
                        @endif
                    </td>
                    <td>
                        <a href="{{ route('admin.schedules.edit', $schedule) }}"
                           class="btn btn-sm btn-primary">
                            Edit
                        </a>

                        <form action="{{ route('admin.schedules.destroy', $schedule) }}"
                              method="POST"
                              style="display:inline"
                              onsubmit="return confirm('Yakin ingin menghapus jadwal ini?')">
                            @csrf
                            @method('DELETE')

                            <button class="btn btn-sm btn-danger" type="submit">
                                Hapus
                            </button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" style="text-align:center">
                        Belum ada jadwal dosen.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $schedules->links() }}
</div>
@endsection
