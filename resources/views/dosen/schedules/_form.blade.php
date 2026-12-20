<div class="space-y-5">

    <div>
        <label class="block mb-2 font-semibold">Tanggal Konsultasi</label>
        <input type="date" name="consultation_date"
               min="{{ now()->toDateString() }}"
               value="{{ old('consultation_date', $schedule->consultation_date ?? '') }}"
               class="w-full border rounded-lg p-3" required>
    </div>

    <div>
        <label class="block mb-2 font-semibold">Jam Mulai</label>
        <input type="time" name="start_time"
               value="{{ old('start_time', isset($schedule) ? substr($schedule->start_time, 0, 5) : '') }}"
               class="w-full border rounded-lg p-3" required>
    </div>

    <div>
        <label class="block mb-2 font-semibold">Jam Selesai</label>
        <input type="time" name="end_time"
               value="{{ old('end_time', isset($schedule) ? substr($schedule->end_time, 0, 5) : '') }}"
               class="w-full border rounded-lg p-3" required>
    </div>

    <div>
        <label class="block mb-2 font-semibold">Lokasi</label>
        <input type="text" name="location"
               value="{{ old('location', $schedule->location ?? '') }}"
               placeholder="Contoh: Ruang Dosen 01"
               class="w-full border rounded-lg p-3" required>
    </div>

    <div>
        <label class="block mb-2 font-semibold">Kuota Mahasiswa</label>
        <input type="number" name="quota" min="1" max="100"
               value="{{ old('quota', $schedule->quota ?? 5) }}"
               class="w-full border rounded-lg p-3" required>
    </div>

    <div>
        <label class="block mb-2 font-semibold">Status Jadwal</label>
        <select name="is_active" class="w-full border rounded-lg p-3">
            <option value="1" @selected((string) old('is_active', isset($schedule) ? (int) $schedule->is_active : 1) === '1')>
                Aktif
            </option>
            <option value="0" @selected((string) old('is_active', isset($schedule) ? (int) $schedule->is_active : 1) === '0')>
                Nonaktif
            </option>
        </select>
    </div>

    <button type="submit"
            class="bg-blue-800 text-white px-6 py-3 rounded-lg">
        Simpan Jadwal
    </button>

    <a href="{{ route('dosen.schedules.index') }}"
       class="ml-3 text-gray-600">
        Kembali
    </a>
</div>