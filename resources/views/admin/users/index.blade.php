@extends('layouts.admin')

@section('title', 'Kelola User')

@section('content')
    <div class="page-head">
        <div>
            <h1 class="page-title">Kelola User</h1>
            <p class="page-subtitle">Tambah, ubah, cari, dan kelola akun admin, dosen, serta mahasiswa.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('admin.users.create') }}" class="btn btn-primary">
                <x-icon name="plus" /> Tambah User
            </a>
        </div>
    </div>

    <section class="panel">
        <form method="GET" action="{{ route('admin.users.index') }}" class="filter-bar">
            <div class="filter-field grow">
                <label for="q">Cari</label>
                <div class="input-wrap">
                    <span class="input-icon"><x-icon name="search" /></span>
                    <input type="text" id="q" name="q" value="{{ $filters['q'] }}" class="form-control"
                           placeholder="Cari nama, email, NIM, atau NIP">
                </div>
            </div>

            <div class="filter-field">
                <label for="role">Role</label>
                <select id="role" name="role" class="form-control">
                    <option value="">Semua Role</option>
                    <option value="admin" @selected($filters['role'] === 'admin')>Admin</option>
                    <option value="dosen" @selected($filters['role'] === 'dosen')>Dosen</option>
                    <option value="mahasiswa" @selected($filters['role'] === 'mahasiswa')>Mahasiswa</option>
                </select>
            </div>

            <div class="filter-field">
                <label for="status">Status</label>
                <select id="status" name="status" class="form-control">
                    <option value="">Semua Status</option>
                    <option value="active" @selected($filters['status'] === 'active')>Aktif</option>
                    <option value="inactive" @selected($filters['status'] === 'inactive')>Nonaktif</option>
                </select>
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn btn-primary"><x-icon name="funnel" /> Terapkan</button>
                <a href="{{ route('admin.users.index') }}" class="btn btn-outline">Reset</a>
            </div>
        </form>

        @if ($users->isEmpty())
            <div class="empty-state">
                <x-icon name="users" />
                <strong>User tidak ditemukan</strong>
                Coba ubah kata kunci atau filter pencarian.
            </div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Pengguna</th>
                            <th>Role</th>
                            <th>NIM / NIP</th>
                            <th>Status</th>
                            <th>Konsultasi</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $user)
                            <tr>
                                <td>
                                    <div class="role-user">
                                        <span class="avatar">{{ $user->initials() }}</span>
                                        <div style="min-width:0;">
                                            <div class="cell-main">{{ $user->name }}</div>
                                            <div class="cell-sub">{{ $user->email }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge badge-{{ $user->role }}">{{ ucfirst($user->role) }}</span>
                                </td>
                                <td>
                                    @if ($user->npm)
                                        <div>{{ $user->npm }}</div>
                                        <div class="cell-sub">NIM</div>
                                    @elseif ($user->nip)
                                        <div>{{ $user->nip }}</div>
                                        <div class="cell-sub">NIP</div>
                                    @else
                                        <span class="cell-muted">-</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($user->is_active)
                                        <span class="badge badge-success">Aktif</span>
                                    @else
                                        <span class="badge badge-neutral">Nonaktif</span>
                                    @endif
                                </td>
                                <td>
                                    @php
                                        $totalRelated = $user->consultations_as_student_count + $user->consultations_as_dosen_count;
                                    @endphp
                                    <span class="cell-muted">{{ $totalRelated }} konsultasi</span>
                                </td>
                                <td>
                                    <div class="table-actions">
                                        <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-sm btn-outline">
                                            <x-icon name="pencil" /> Ubah
                                        </a>
                                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}"
                                              data-confirm="Hapus user {{ $user->name }}? Tindakan ini tidak dapat dibatalkan.">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-danger-outline">
                                                <x-icon name="trash" /> Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @include('admin.partials.pagination', ['paginator' => $users])
        @endif
    </section>
@endsection
