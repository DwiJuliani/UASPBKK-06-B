@extends('layouts.admin')

@section('title', 'Tambah Konsultasi')

@section('content')
    <div class="page-head">
        <div>
            <h1 class="page-title">Tambah Konsultasi</h1>
            <p class="page-subtitle">Catat pengajuan konsultasi baru atas nama mahasiswa.</p>
        </div>
        <div class="page-actions">
            <a href="{{ route('admin.consultations.index') }}" class="btn btn-outline"><x-icon name="arrow-left" /> Kembali</a>
        </div>
    </div>

    <section class="panel" style="max-width:860px;">
        <div class="panel-body">
            <form method="POST" action="{{ route('admin.consultations.store') }}">
                @csrf
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label" for="mahasiswa_id">Mahasiswa <span class="req">*</span></label>
                        <select id="mahasiswa_id" name="mahasiswa_id" class="form-control" required>
                            <option value="">Pilih mahasiswa</option>
                            @foreach ($students as $student)
                                <option value="{{ $student->id }}" @selected((string) old('mahasiswa_id') === (string) $student->id)>
                                    {{ $student->name }} — {{ $student->npm ?? $student->nip ?? '-' }}
                                </option>
                            @endforeach
                        </select>
                        @error('mahasiswa_id')<div class="form-error">{{ $message }}</div>@enderror
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="dosen_id">Dosen (opsional)</label>
                        <select id="dosen_id" name="dosen_id" class="form-control">
                            <option value="">Belum ditugaskan (status Menunggu)</option>
                            @foreach ($lecturers as $lecturer)
                                <option value="{{ $lecturer->id }}" @selected((string) old('dosen_id') === (string) $lecturer->id)>
                                    {{ $lecturer->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('dosen_id')<div class="form-error">{{ $message }}</div>@enderror
                        <div class="form-hint">Jika dosen dipilih, status langsung menjadi Diproses.</div>
                    </div>

                    <div class="form-group full">
                        <label class="form-label" for="topic">Topik <span class="req">*</span></label>
                        <input type="text" id="topic" name="topic" value="{{ old('topic') }}" class="form-control"
                               placeholder="Contoh: Bimbingan skripsi bab 3" required>
                        @error('topic')<div class="form-error">{{ $message }}</div>@enderror
                    </div>

                    <div class="form-group full">
                        <label class="form-label" for="major">Program Studi</label>
                        <input type="text" id="major" name="major" value="{{ old('major', 'Informatika') }}" class="form-control"
                               placeholder="Contoh: Informatika">
                        @error('major')<div class="form-error">{{ $message }}</div>@enderror
                    </div>

                    <div class="form-group full">
                        <label class="form-label" for="description">Pesan / Kebutuhan Konsultasi <span class="req">*</span></label>
                        <textarea id="description" name="description" class="form-control"
                                  placeholder="Tuliskan ringkasan kebutuhan konsultasi" required>{{ old('description') }}</textarea>
                        @error('description')<div class="form-error">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><x-icon name="check" /> Simpan Konsultasi</button>
                    <a href="{{ route('admin.consultations.index') }}" class="btn btn-outline">Batal</a>
                </div>
            </form>
        </div>
    </section>
@endsection
