@php
    $user = auth()->user();
    $roleLabels = [
        'admin' => 'Admin',
        'dosen' => 'Dosen',
        'mahasiswa' => 'Mahasiswa',
    ];
    $roleLabel = $user ? ($roleLabels[$user->role] ?? ucfirst((string) $user->role)) : null;
    $dashboardUrl = match ($user?->role) {
        'admin' => route('admin.dashboard'),
        'dosen' => url('/dosen/dashboard'),
        'mahasiswa' => url('/mahasiswa/dashboard'),
        default => null,
    };
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 - Akses Ditolak | ACADEMIC CONNECT</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>
    <main class="error-page">
        <div class="error-card">
            <div class="error-code">403</div>
            <h1>Akses Ditolak</h1>

            @if ($user)
                <p>
                    Anda masuk sebagai <strong>{{ $user->name }}</strong>
                    ({{ $roleLabel }}). Akun ini tidak memiliki izin untuk membuka
                    area admin ACADEMIC CONNECT.
                </p>
            @else
                <p>Anda tidak memiliki izin untuk mengakses halaman ini. Silakan masuk sebagai admin terlebih dahulu.</p>
            @endif

            <div class="error-actions">
                @if ($user)
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <input type="hidden" name="redirect" value="admin">
                        <button type="submit" class="btn btn-primary">Logout &amp; Masuk sebagai Admin</button>
                    </form>
                @else
                    <a href="{{ route('admin.login') }}" class="btn btn-primary">Masuk sebagai Admin</a>
                @endif

                @if ($dashboardUrl)
                    <a href="{{ $dashboardUrl }}" class="btn btn-outline">Kembali ke Dashboard</a>
                @endif

                <a href="{{ url('/') }}" class="btn btn-outline">Kembali ke Beranda</a>
            </div>
        </div>
    </main>
</body>
</html>
