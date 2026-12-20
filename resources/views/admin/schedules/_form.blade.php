<div class="form-group">
    <label>Nama Dosen</label>
    <select name="lecturer_id" required>
        <option value="">-- Pilih Dosen --</option>
        @foreach($lecturers as $lecturer)
            <option value="{{ $lecturer->id }}"
                @selected(old('lecturer_id', $schedule->lecturer_id ?? '') == $lecturer->id)>
                {{ $lecturer->name }}
            </option>
        @endforeach
    </select>
</div>

<div class="form-group">
    <label>Tanggal Konsultasi</label>
    <input type="date" name="consultation_date"
        value="{{ old('consultation_date', isset($schedule) ? $schedule->consultation_date : '') }}"
        min="{{ now()->toDateString() }}" required>
</div>

<div class="form-group">
    <label>Jam Mulai</label>
    <input type="time" name="start_time"
        value="{{ old('start_time', isset($schedule) ? substr($schedule->start_time, 0, 5) : '') }}"
        required>
</div>

<div class="form-group">
    <label>Jam Selesai</label>
    <input type="time" name="end_time"
        value="{{ old('end_time', isset($schedule) ? substr($schedule->end_time, 0, 5) : '') }}"
        required>
</div>

<div class="form-group">
    <label>Lokasi</label>
    <input type="text" name="location"
        value="{{ old('location', $schedule->location ?? '') }}"
        placeholder="Contoh: Ruang Dosen 01" required>
</div>

<div class="form-group">
    <label>Kuota Mahasiswa</label>
    <input type="number" name="quota" min="1" max="100"
        value="{{ old('quota', $schedule->quota ?? 5) }}" required>
</div>

<div class="form-group">
    <label>Status Jadwal</label>
    <select name="is_active">
        <option value="1"
            @selected((string) old('is_active', isset($schedule) ? (int) $schedule->is_active : 1) === '1')>
            Aktif
        </option>
        <option value="0"
            @selected((string) old('is_active', isset($schedule) ? (int) $schedule->is_active : 1) === '0')>
            Nonaktif
        </option>
    </select>
</div>

<button type="submit" class="btn btn-primary">Simpan Jadwal</button>
<a href="{{ route('admin.schedules.index') }}" class="btn btn-outline">
    Kembali
</a>
