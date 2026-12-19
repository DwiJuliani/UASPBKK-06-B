<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 - Akses Ditolak | KonsulPA</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>
    <main class="error-page">
        <div class="error-card">
            <div class="error-code">403</div>
            <h1>Akses Ditolak</h1>
            <p>Anda tidak memiliki izin untuk mengakses halaman ini. Halaman ini hanya dapat dibuka oleh admin yang berwenang.</p>
            <a href="{{ url('/admin/dashboard') }}" class="btn btn-primary">Kembali ke Dashboard</a>
        </div>
    </main>
</body>
</html>
