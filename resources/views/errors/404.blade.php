<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - Halaman Tidak Ditemukan | ACADEMIC CONNECT</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>
    <main class="error-page">
        <div class="error-card">
            <div class="error-code">404</div>
            <h1>Halaman Tidak Ditemukan</h1>
            <p>Halaman yang Anda cari tidak tersedia, sudah dipindahkan, atau alamatnya salah ketik.</p>
            <a href="{{ url('/') }}" class="btn btn-primary">Kembali ke Beranda</a>
        </div>
    </main>
</body>
</html>
