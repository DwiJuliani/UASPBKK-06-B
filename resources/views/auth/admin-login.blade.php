<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk | KonsulPA</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body class="login-page">
    <main class="login-card">
        {{-- Panel kiri: foto kampus + overlay navy + logo + tagline --}}
        <section class="login-left">
            <img class="login-photo" src="{{ asset('images/kampus.jpg') }}" alt="Gedung kampus" onerror="this.style.display='none'">
            <div class="login-left-overlay"></div>

            <div class="login-brand">
                <span class="login-brand-icon"><x-icon name="academic-cap" /></span>
                <div>
                    <h1>KonsulPA</h1>
                    <p>Sistem Informasi Konsultasi Akademik</p>
                </div>
            </div>

            <p class="login-tagline">Solusi konsultasi akademik lebih mudah, cepat, dan terintegrasi.</p>

            <svg class="login-wave login-wave-bottom" viewBox="0 0 500 170" preserveAspectRatio="none" aria-hidden="true">
                <path d="M0,105 C90,35 165,160 255,105 C330,58 405,78 500,120 L500,170 L0,170 Z" fill="rgba(46,196,198,.34)"/>
                <path d="M0,135 C110,80 190,165 290,130 C370,102 440,118 500,145 L500,170 L0,170 Z" fill="rgba(46,196,198,.55)"/>
            </svg>
            <svg class="login-wave login-wave-right" viewBox="0 0 120 400" preserveAspectRatio="none" aria-hidden="true">
                <path d="M120,0 C45,55 85,140 25,215 C-5,255 15,330 120,400 Z" fill="rgba(46,196,198,.20)"/>
                <path d="M120,60 C70,105 100,175 60,235 C35,270 55,330 120,380 Z" fill="rgba(46,196,198,.28)"/>
            </svg>
        </section>

        {{-- Panel kanan: form login --}}
        <section class="login-right">
            <div class="login-cap"><x-icon name="academic-cap" /></div>
            <h2>Selamat Datang!</h2>
            <p class="login-sub">Masuk ke akun Anda untuk melanjutkan<br>ke KonsulPA</p>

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

            <form class="login-form" method="POST" action="{{ route('login.submit') }}" novalidate>
                @csrf
                <div class="login-field">
                    <span class="login-field-icon"><x-icon name="user" /></span>
                    <input
                        type="text"
                        name="identifier"
                        value="{{ old('identifier') }}"
                        placeholder="Email / NIM / NIP"
                        autocomplete="username"
                        aria-label="Email, NIM, atau NIP"
                        required
                        autofocus
                    >
                </div>

                <div class="login-field">
                    <span class="login-field-icon"><x-icon name="lock" /></span>
                    <input
                        type="password"
                        id="loginPassword"
                        name="password"
                        placeholder="Password"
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
                <a href="{{ route('login') }}" class="login-role active"><x-icon name="cog" /> Admin</a>
                <a href="{{ route('login.dosen') }}" class="login-role"><x-icon name="users" /> Dosen</a>
                <a href="{{ route('login.mahasiswa') }}" class="login-role"><x-icon name="academic-cap" /> Mahasiswa</a>
            </div>

            <p class="login-help">Belum punya akun? <strong>Hubungi admin.</strong></p>
        </section>
    </main>

    <script src="{{ asset('js/admin.js') }}"></script>
</body>
</html>
