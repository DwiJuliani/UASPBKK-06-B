@extends('layouts.admin')

@section('title', 'Detail Konsultasi')

@section('content')
    @php
        $isOverdue = $consultation->isOverdue();
        $lecturer = $consultation->assignedLecturer();
        $canAssign = in_array($consultation->status, [
            \App\Models\Consultation::STATUS_PENDING,
            \App\Models\Consultation::STATUS_APPROVED,
        ], true);
        $nextStatuses = $consultation->allowedNextStatuses();
    @endphp

    <div class="page-head">
        <div>
            <h1 class="page-title">Detail Konsultasi #{{ $consultation->id }}</h1>
            <p class="page-subtitle">{{ $consultation->topic }}</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('admin.consultations.index') }}" class="btn btn-outline"><x-icon name="arrow-left" /> Kembali</a>
            <a href="{{ route('admin.consultations.edit', $consultation) }}" class="btn btn-outline"><x-icon name="pencil" /> Ubah</a>
            <form method="POST" action="{{ route('admin.consultations.destroy', $consultation) }}"
                  data-confirm="Hapus konsultasi #{{ $consultation->id }}? Tindakan ini tidak dapat dibatalkan.">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger-outline"><x-icon name="trash" /> Hapus</button>
            </form>
        </div>
    </div>

    <div class="detail-grid">
        <section class="panel">
            <div class="panel-head">
                <h2 class="panel-title">Informasi Konsultasi</h2>
                <div>
                    <span class="badge badge-{{ $consultation->status }}">{{ $consultation->statusLabel() }}</span>
                    @if ($isOverdue)
                        <span class="badge badge-danger"><x-icon name="clock" /> Terlambat SLA</span>
                    @endif
                </div>
            </div>
            <div class="panel-body">
                <dl class="detail-list">
                    <dt>Mahasiswa</dt>
                    <dd>{{ $consultation->studentName() }}</dd>

                    <dt>NIM</dt>
                    <dd>{{ $consultation->studentIdentifier() }}</dd>

                    <dt>Program Studi</dt>
                    <dd>{{ $consultation->major ?: '-' }}</dd>

                    <dt>Topik</dt>
                    <dd>{{ $consultation->topic }}</dd>

                    <dt>Dosen</dt>
                    <dd>
                        @if ($lecturer)
                            {{ $lecturer->name }}
                            @if (! $lecturer->is_active)
                                <span class="badge badge-danger" style="margin-left:4px;">Nonaktif</span>
                            @endif
                        @else
                            <span class="badge badge-neutral">Belum ditugaskan</span>
                        @endif
                    </dd>

                    <dt>Tanggal Pengajuan</dt>
                    <dd>{{ $consultation->created_at?->locale('id')->translatedFormat('d F Y, H:i') }}</dd>

                    <dt>Status</dt>
                    <dd>
                        {{ $consultation->statusLabel() }}
                        @if ($consultation->status === \App\Models\Consultation::STATUS_PENDING && ! $isOverdue)
                            <span class="cell-muted">(batas SLA {{ $slaHours }} jam)</span>
                        @endif
                    </dd>

                    <dt>Rating</dt>
                    <dd>
                        @if ($consultation->rating)
                            <span class="rating-stars">
                                @for ($i = 1; $i <= 5; $i++)
                                    <x-icon name="star" class="{{ $i <= $consultation->rating ? '' : 'off' }}" />
                                @endfor
                            </span>
                            <span class="cell-muted" style="margin-left:4px;">{{ $consultation->rating }}/5</span>
                        @else
                            <span class="cell-muted">Belum ada rating</span>
                        @endif
                    </dd>
                </dl>

                <div style="margin-top:18px;">
                    <div class="section-label">Pesan Konsultasi</div>
                    <div class="detail-message">{{ $consultation->description }}</div>
                </div>
            </div>
        </section>

        <div class="settings-stack">
            {{-- Penugasan dosen manual + otomatis --}}
            <section class="panel">
                <div class="panel-head">
                    <h2 class="panel-title">Penugasan Dosen</h2>
                </div>
                <div class="panel-body">
                    @if ($canAssign)
                        <form method="POST" action="{{ route('admin.consultations.assign', $consultation) }}">
                            @csrf
                            <div class="form-group">
                                <label class="form-label" for="dosen_id">Pilih Dosen Aktif</label>
                                <select id="dosen_id" name="dosen_id" class="form-control" required>
                                    <option value="">Pilih dosen</option>
                                    @foreach ($activeLecturers as $active)
                                        <option value="{{ $active->id }}"
                                            @selected((string) old('dosen_id', $lecturer?->is_active ? $lecturer->id : '') === (string) $active->id)>
                                            {{ $active->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @if ($lecturer && ! $lecturer->is_active)
                                    <div class="form-hint" style="color:var(--danger);">
                                        Dosen saat ini nonaktif. Pindahkan ke dosen aktif lain.
                                    </div>
                                @endif
                                <div class="form-hint">Menugaskan konsultasi Menunggu akan mengubah status menjadi Diproses.</div>
                            </div>
                            <button type="submit" class="btn btn-primary" style="width:100%;">
                                <x-icon name="check" /> {{ $lecturer ? 'Simpan / Pindahkan Dosen' : 'Tugaskan Dosen' }}
                            </button>
                        </form>

                        @if ($consultation->status === \App\Models\Consultation::STATUS_PENDING)
                            <form method="POST" action="{{ route('admin.consultations.auto-assign', $consultation) }}"
                                  style="margin-top:10px;"
                                  data-confirm="Tugaskan otomatis konsultasi ini ke dosen aktif dengan beban konsultasi terbuka paling sedikit?">
                                @csrf
                                <button type="submit" class="btn btn-teal" style="width:100%;">
                                    <x-icon name="refresh" /> Tugaskan Otomatis
                                </button>
                            </form>
                        @endif

                        <div style="margin-top:16px;">
                            <div class="section-label">Beban Kerja Dosen Aktif</div>
                            @forelse ($lecturerLoads as $index => $load)
                                <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;padding:7px 0;border-bottom:1px solid #EEF3F6;font-size:12px;">
                                    <span style="display:flex;align-items:center;gap:7px;min-width:0;">
                                        <span class="avatar avatar-sm">{{ $load->initials() }}</span>
                                        <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $load->name }}</span>
                                    </span>
                                    <span class="badge {{ $index === 0 ? 'badge-approved' : 'badge-neutral' }}">
                                        {{ $load->open_consultations_count }} terbuka
                                    </span>
                                </div>
                            @empty
                                <div class="cell-muted">Belum ada dosen aktif.</div>
                            @endforelse
                            @if ($lecturerLoads->isNotEmpty())
                                <div class="form-hint" style="margin-top:6px;">Urutan pertama adalah kandidat pada penugasan otomatis.</div>
                            @endif
                        </div>
                    @else
                        <div class="cell-muted">Konsultasi berstatus {{ $consultation->statusLabel() }}, penugasan dosen tidak dapat diubah lagi.</div>
                    @endif
                </div>
            </section>

            {{-- Alur status konsultasi --}}
            <section class="panel">
                <div class="panel-head">
                    <h2 class="panel-title">Alur Status</h2>
                    <span class="badge badge-{{ $consultation->status }}">{{ $consultation->statusLabel() }}</span>
                </div>
                <div class="panel-body">
                    <div class="cell-muted" style="margin-bottom:10px;">
                        Urutan status: Menunggu &rarr; Diproses &rarr; Selesai. Transisi yang melompati tahap akan ditolak sistem.
                    </div>

                    @if (empty($nextStatuses))
                        <div class="alert alert-warning" style="margin-bottom:0;">
                            <x-icon name="info" />
                            <div>Status {{ $consultation->statusLabel() }} adalah status akhir.</div>
                        </div>
                    @else
                        @foreach ($nextStatuses as $target)
                            <form method="POST" action="{{ route('admin.consultations.transition', $consultation) }}" style="margin-bottom:8px;">
                                @csrf
                                <input type="hidden" name="status" value="{{ $target }}">
                                <button type="submit" class="btn {{ $target === 'completed' ? 'btn-teal' : 'btn-primary' }}" style="width:100%;">
                                    <x-icon name="check-circle" />
                                    Ubah menjadi {{ \App\Models\Consultation::STATUS_LABELS[$target] }}
                                </button>
                            </form>
                        @endforeach

                        @if ($consultation->status === \App\Models\Consultation::STATUS_PENDING && ! $consultation->assignedLecturerId())
                            <div class="form-hint">Status Menunggu baru dapat menjadi Diproses setelah dosen ditugaskan.</div>
                        @endif
                    @endif
                </div>
            </section>
        </div>
    </div>
@endsection
