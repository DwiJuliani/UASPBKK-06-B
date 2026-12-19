@extends('layouts.admin')

@section('title', 'Pengaturan')

@section('content')
    <div class="page-head">
        <div>
            <h1 class="page-title">Pengaturan</h1>
            <p class="page-subtitle">Kelola profil admin, ganti password, dan atur batas SLA konsultasi.</p>
        </div>
    </div>

    <div class="settings-grid">
        <div class="settings-stack">
            <section class="panel">
                <div class="panel-head">
                    <h2 class="panel-title">Profil Admin</h2>
                    <span class="badge badge-admin">Admin</span>
                </div>
                <div class="panel-body">
                    <form method="POST" action="{{ route('admin.settings.profile') }}">
                        @csrf
                        @method('PUT')
                        <div class="form-group">
                            <label class="form-label" for="name">Nama Lengkap <span class="req">*</span></label>
                            <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" class="form-control" required>
                            @error('name')<div class="form-error">{{ $message }}</div>@enderror
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="email">Email <span class="req">*</span></label>
                            <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" class="form-control" required>
                            @error('email')<div class="form-error">{{ $message }}</div>@enderror
                        </div>
                        <div class="form-group">
                            <label class="form-label">NIP</label>
                            <input type="text" value="{{ $user->nip ?: '-' }}" class="form-control" readonly>
                        </div>
                        <div class="form-actions" style="margin-top:4px;">
                            <button type="submit" class="btn btn-primary"><x-icon name="check" /> Simpan Profil</button>
                        </div>
                    </form>
                </div>
            </section>

            <section class="panel">
                <div class="panel-head">
                    <h2 class="panel-title">Ganti Password</h2>
                </div>
                <div class="panel-body">
                    @if ($errors->has('current_password') || $errors->has('password'))
                        {{-- Error ditampilkan global di layout --}}
                    @endif
                    <form method="POST" action="{{ route('admin.settings.password') }}">
                        @csrf
                        @method('PUT')
                        <div class="form-group">
                            <label class="form-label" for="current_password">Password Saat Ini <span class="req">*</span></label>
                            <input type="password" id="current_password" name="current_password" class="form-control" autocomplete="current-password" required>
                            @error('current_password')<div class="form-error">{{ $message }}</div>@enderror
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="password">Password Baru <span class="req">*</span></label>
                            <input type="password" id="password" name="password" class="form-control" autocomplete="new-password" placeholder="Minimal 8 karakter" required>
                            @error('password')<div class="form-error">{{ $message }}</div>@enderror
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="password_confirmation">Konfirmasi Password Baru <span class="req">*</span></label>
                            <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" autocomplete="new-password" required>
                        </div>
                        <div class="form-actions" style="margin-top:4px;">
                            <button type="submit" class="btn btn-primary"><x-icon name="lock" /> Ganti Password</button>
                        </div>
                    </form>
                </div>
            </section>
        </div>

        <div class="settings-stack">
            <section class="panel">
                <div class="panel-head">
                    <h2 class="panel-title">Batas SLA Konsultasi</h2>
                    <span class="badge badge-pending"><x-icon name="clock" /> {{ $slaHours }} jam</span>
                </div>
                <div class="panel-body">
                    <form method="POST" action="{{ route('admin.settings.sla') }}">
                        @csrf
                        @method('PUT')
                        <div class="form-group">
                            <label class="form-label" for="sla_hours">Batas Waktu (jam) <span class="req">*</span></label>
                            <input type="number" id="sla_hours" name="sla_hours" class="form-control"
                                   value="{{ old('sla_hours', $slaHours) }}" min="1" max="168" required>
                            @error('sla_hours')<div class="form-error">{{ $message }}</div>@enderror
                            <div class="form-hint">
                                Konsultasi berstatus <strong>Menunggu</strong> yang lebih lama dari nilai ini akan ditandai
                                <strong>Terlambat SLA</strong> di dashboard dan tabel konsultasi.
                            </div>
                        </div>
                        <div class="form-actions" style="margin-top:4px;">
                            <button type="submit" class="btn btn-primary"><x-icon name="check" /> Simpan Batas SLA</button>
                        </div>
                    </form>
                </div>
            </section>

            <section class="panel">
                <div class="panel-head">
                    <h2 class="panel-title">Keterangan Status</h2>
                </div>
                <div class="panel-body" style="display:flex;flex-direction:column;gap:10px;font-size:12.5px;">
                    <div style="display:flex;align-items:center;gap:9px;">
                        <span class="badge badge-pending">Menunggu</span>
                        <span class="cell-muted">Konsultasi baru, belum ditugaskan ke dosen.</span>
                    </div>
                    <div style="display:flex;align-items:center;gap:9px;">
                        <span class="badge badge-approved">Diproses</span>
                        <span class="cell-muted">Sudah memiliki dosen aktif yang ditugaskan.</span>
                    </div>
                    <div style="display:flex;align-items:center;gap:9px;">
                        <span class="badge badge-completed">Selesai</span>
                        <span class="cell-muted">Konsultasi telah dituntaskan oleh dosen.</span>
                    </div>
                    <div style="display:flex;align-items:center;gap:9px;">
                        <span class="badge badge-rejected">Ditolak</span>
                        <span class="cell-muted">Ditolak melalui modul dosen; menjadi status akhir.</span>
                    </div>
                    <div class="form-hint" style="margin-top:2px;">
                        Transisi yang melompati tahap (mis. Menunggu langsung ke Selesai) ditolak oleh sistem.
                    </div>
                </div>
            </section>
        </div>
    </div>
@endsection
