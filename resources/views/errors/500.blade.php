<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>500 - Kesalahan Server | ACADEMIC CONNECT</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>
    <main class="error-page">
        <div class="error-card">
            <div class="error-code">500</div>
            <h1>Terjadi Kesalahan Server</h1>
            <p>Maaf, sistem mengalami kendala saat memproses permintaan Anda. Silakan muat ulang halaman beberapa saat lagi.</p>
            <a href="{{ url('/') }}" class="btn btn-primary">Muat Ulang</a>
        </div>
    </main>
</body>
</html>
