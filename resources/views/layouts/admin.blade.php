<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin') | KonsulPA</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>
    <div class="admin-shell">
        @include('admin.partials.sidebar')

        <div class="sidebar-overlay" id="sidebarOverlay"></div>

        <div class="admin-body">
            @include('admin.partials.topbar')

            <main class="admin-main">
                {{-- Dekorasi gelombang teal di sudut kanan bawah area konten --}}
                <svg class="content-wave" viewBox="0 0 500 260" preserveAspectRatio="none" aria-hidden="true">
                    <path d="M500,40 C360,20 300,120 190,105 C100,92 40,150 0,220 L0,260 L500,260 Z" fill="currentColor"/>
                    <path d="M500,110 C390,90 330,170 230,160 C140,150 70,200 20,260 L500,260 Z" fill="currentColor" opacity=".65"/>
                </svg>

                <div class="admin-content">
                    @if (session('success'))
                        <div class="alert alert-success" role="status">
                            <x-icon name="check-circle" />
                            <div>{{ session('success') }}</div>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-error" role="alert">
                            <x-icon name="x-circle" />
                            <div>{{ session('error') }}</div>
                        </div>
                    @endif

                    @if (session('warning'))
                        <div class="alert alert-warning" role="alert">
                            <x-icon name="warning" />
                            <div>{{ session('warning') }}</div>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="alert alert-error" role="alert">
                            <x-icon name="warning" />
                            <div>
                                <strong>Periksa kembali data yang diisi:</strong>
                                <ul>
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    @endif

                    @yield('content')
                </div>
            </main>
        </div>
    </div>

    {{-- Modal konfirmasi hapus / aksi berisiko --}}
    <div class="modal-backdrop" id="confirmModal" role="dialog" aria-modal="true" aria-labelledby="confirmTitle">
        <div class="modal-card">
            <div class="modal-icon"><x-icon name="warning" /></div>
            <h3 id="confirmTitle">Konfirmasi</h3>
            <p id="confirmMessage">Apakah Anda yakin ingin melanjutkan aksi ini?</p>
            <div class="modal-actions">
                <button type="button" class="btn btn-outline" id="confirmCancel">Batal</button>
                <button type="button" class="btn btn-danger" id="confirmOk">Ya, Lanjutkan</button>
            </div>
        </div>
    </div>

    <script src="{{ asset('js/admin.js') }}"></script>
    @stack('scripts')
</body>
</html>
