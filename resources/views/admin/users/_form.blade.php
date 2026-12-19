@php
    $isEdit = $user->exists;
    $isActive = (string) old('is_active', $isEdit ? (int) $user->is_active : 1) === '1';
@endphp

<div class="form-grid">
    <div class="form-group full">
        <label class="form-label" for="name">Nama Lengkap <span class="req">*</span></label>
        <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" class="form-control"
               placeholder="Contoh: Dr. Budi Santoso" required>
        @error('name')<div class="form-error">{{ $message }}</div>@enderror
    </div>

    <div class="form-group">
        <label class="form-label" for="email">Email <span class="req">*</span></label>
        <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" class="form-control"
               placeholder="nama@konsulpa.test" required>
        @error('email')<div class="form-error">{{ $message }}</div>@enderror
    </div>

    <div class="form-group">
        <label class="form-label" for="role">Role <span class="req">*</span></label>
        <select id="role" name="role" class="form-control" required>
            <option value="admin" @selected(old('role', $user->role) === 'admin')>Admin</option>
            <option value="dosen" @selected(old('role', $user->role) === 'dosen')>Dosen</option>
            <option value="mahasiswa" @selected(old('role', $user->role) === 'mahasiswa')>Mahasiswa</option>
        </select>
        @error('role')<div class="form-error">{{ $message }}</div>@enderror
    </div>

    <div class="form-group">
        <label class="form-label" for="npm">NIM</label>
        <input type="text" id="npm" name="npm" value="{{ old('npm', $user->npm) }}" class="form-control"
               placeholder="Untuk mahasiswa, mis. A1D023001">
        @error('npm')<div class="form-error">{{ $message }}</div>@enderror
        <div class="form-hint">Opsional, harus unik bila diisi.</div>
    </div>

    <div class="form-group">
        <label class="form-label" for="nip">NIP</label>
        <input type="text" id="nip" name="nip" value="{{ old('nip', $user->nip) }}" class="form-control"
               placeholder="Untuk dosen, mis. 198001012005011001">
        @error('nip')<div class="form-error">{{ $message }}</div>@enderror
        <div class="form-hint">Opsional, harus unik bila diisi.</div>
    </div>

    <div class="form-group">
        <label class="form-label" for="password">Password {!! $isEdit ? '' : '<span class="req">*</span>' !!}</label>
        <input type="password" id="password" name="password" class="form-control" autocomplete="new-password"
               placeholder="{{ $isEdit ? 'Kosongkan jika tidak diubah' : 'Minimal 8 karakter' }}" @required(! $isEdit)>
        @error('password')<div class="form-error">{{ $message }}</div>@enderror
    </div>

    <div class="form-group">
        <label class="form-label" for="password_confirmation">Konfirmasi Password {!! $isEdit ? '' : '<span class="req">*</span>' !!}</label>
        <input type="password" id="password_confirmation" name="password_confirmation" class="form-control"
               autocomplete="new-password" placeholder="Ulangi password" @required(! $isEdit)>
    </div>

    <div class="form-group full">
        <input type="hidden" name="is_active" value="0">
        <label class="checkbox-row">
            <input type="checkbox" name="is_active" value="1" @checked($isActive)>
            Akun aktif (dosen nonaktif tidak dapat ditugaskan pada konsultasi)
        </label>
        @error('is_active')<div class="form-error">{{ $message }}</div>@enderror
    </div>
</div>

<div class="form-actions">
    <button type="submit" class="btn btn-primary">
        <x-icon name="check" /> {{ $isEdit ? 'Simpan Perubahan' : 'Simpan User' }}
    </button>
    <a href="{{ route('admin.users.index') }}" class="btn btn-outline">Batal</a>
</div>
