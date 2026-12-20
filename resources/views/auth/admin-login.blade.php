<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Login Admin | ACADEMIC CONNECT</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body class="portal-login-page">
    <main class="portal-login-card">
        <div class="portal-login-brand">
            <span class="portal-login-brand-icon"><x-icon name="academic-cap" /></span>
            <h1>ACADEMIC CONNECT</h1>
            <p>Login Portal Admin</p>
        </div>

        <div class="portal-login-heading">
            <h2>Selamat Datang!</h2>
            <p>Masuk ke akun Anda untuk melanjutkan<br>ke ACADEMIC CONNECT</p>
        </div>

        @if ($errors->any())
            <div class="login-alert error" role="alert">
                <x-icon name="warning" />
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        @if (session('success'))
            <div class="login-alert success" role="status">
                <x-icon name="check-circle" />
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @auth
            @unless (auth()->user()->isAdmin())
                <div class="login-alert error" role="status">
                    <x-icon name="warning" />
                    <span>
                        Anda masih masuk sebagai {{ auth()->user()->name }}
                        ({{ auth()->user()->isDosen() ? 'Dosen' : (auth()->user()->isMahasiswa() ? 'Mahasiswa' : ucfirst(auth()->user()->role)) }}).
                        Login dengan akun admin akan mengganti sesi ini.
                    </span>
                </div>
            @endunless
        @endauth

        <form class="login-form" method="POST" action="{{ route('login.submit') }}" novalidate>
            @csrf

            <div class="login-field-plain">
                <label class="login-label" for="loginIdentifier">Email / NIP</label>
                <input
                    type="text"
                    id="loginIdentifier"
                    name="identifier"
                    value="{{ old('identifier') }}"
                    placeholder="Masukkan email atau NIP admin"
                    autocomplete="username"
                    aria-label="Email atau NIP"
                    required
                    autofocus
                >
            </div>

            <div class="login-field-plain password">
                <label class="login-label" for="loginPassword">Password</label>
                <input
                    type="password"
                    id="loginPassword"
                    name="password"
                    placeholder="Masukkan password"
                    autocomplete="current-password"
                    aria-label="Password"
                    required
                >
                <button type="button" class="password-toggle" data-toggle-password="#loginPassword" aria-label="Tampilkan password" aria-pressed="false">
                    <x-icon name="eye-slash" class="icon-eye-off" />
                    <x-icon name="eye" class="icon-eye-on" />
                </button>
            </div>

            <button type="submit" class="btn-login">Masuk</button>
        </form>

        <div class="login-divider"><span>atau</span></div>

        <div class="login-roles">
            <a href="{{ route('admin.login') }}" class="login-role active"><x-icon name="cog" /> Admin</a>
            <a href="{{ route('login.dosen') }}" class="login-role"><x-icon name="users" /> Dosen</a>
            <a href="{{ route('login.mahasiswa') }}" class="login-role"><x-icon name="academic-cap" /> Mahasiswa</a>
        </div>

        <p class="login-help">Belum punya akun? <strong>Hubungi admin.</strong></p>

        <a href="{{ url('/') }}" class="portal-login-back">← Kembali ke halaman awal</a>
    </main>

    <script src="{{ asset('js/admin.js') }}"></script>
</body>
</html>
