@extends('layouts.admin')

@section('title', 'Ubah Konsultasi')

@section('content')
    <div class="page-head">
        <div>
            <h1 class="page-title">Ubah Konsultasi #{{ $consultation->id }}</h1>
            <p class="page-subtitle">{{ $consultation->topic }} &middot; status saat ini: {{ $consultation->statusLabel() }}</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('admin.consultations.show', $consultation) }}" class="btn btn-outline"><x-icon name="arrow-left" /> Kembali</a>
        </div>
    </div>

    <section class="panel" style="max-width:860px;">
        <div class="panel-body">
            <form method="POST" action="{{ route('admin.consultations.update', $consultation) }}">
                @csrf
                @method('PUT')
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label" for="mahasiswa_id">Mahasiswa <span class="req">*</span></label>
                        <select id="mahasiswa_id" name="mahasiswa_id" class="form-control" required>
                            @foreach ($students as $student)
                                <option value="{{ $student->id }}"
                                    @selected((string) old('mahasiswa_id', $consultation->mahasiswa_id) === (string) $student->id)>
                                    {{ $student->name }} — {{ $student->npm ?? $student->nip ?? '-' }}
                                </option>
                            @endforeach
                        </select>
                        @error('mahasiswa_id')<div class="form-error">{{ $message }}</div>@enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="major">Program Studi</label>
                        <input type="text" id="major" name="major"
                               value="{{ old('major', $consultation->major) }}" class="form-control"
                               placeholder="Contoh: Informatika">
                        @error('major')<div class="form-error">{{ $message }}</div>@enderror
                    </div>

                    <div class="form-group full">
                        <label class="form-label" for="topic">Topik <span class="req">*</span></label>
                        <input type="text" id="topic" name="topic" value="{{ old('topic', $consultation->topic) }}"
                               class="form-control" required>
                        @error('topic')<div class="form-error">{{ $message }}</div>@enderror
                    </div>

                    <div class="form-group full">
                        <label class="form-label" for="description">Pesan / Kebutuhan Konsultasi <span class="req">*</span></label>
                        <textarea id="description" name="description" class="form-control" required>{{ old('description', $consultation->description) }}</textarea>
                        @error('description')<div class="form-error">{{ $message }}</div>@enderror
                    </div>

                    @if ($consultation->status === \App\Models\Consultation::STATUS_COMPLETED)
                        <div class="form-group">
                            <label class="form-label" for="rating">Rating Kepuasan (1-5)</label>
                            <select id="rating" name="rating" class="form-control">
                                <option value="">Belum ada rating</option>
                                @for ($i = 1; $i <= 5; $i++)
                                    <option value="{{ $i }}" @selected((string) old('rating', $consultation->rating) === (string) $i)>{{ $i }} - {{ ['Sangat Kurang', 'Kurang', 'Cukup', 'Baik', 'Sangat Baik'][$i - 1] }}</option>
                                @endfor
                            </select>
                            @error('rating')<div class="form-error">{{ $message }}</div>@enderror
                        </div>
                    @endif
                </div>

                <div class="alert alert-warning" style="margin-top:16px;margin-bottom:0;">
                    <x-icon name="info" />
                    <div>Status dan penugasan dosen diubah melalui halaman Detail Konsultasi agar alur transisi tetap tervalidasi.</div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><x-icon name="check" /> Simpan Perubahan</button>
                    <a href="{{ route('admin.consultations.show', $consultation) }}" class="btn btn-outline">Batal</a>
                </div>
            </form>
        </div>
    </section>
@endsection
