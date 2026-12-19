
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Mahasiswa | Academic Connect</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-slate-100 min-h-screen flex items-center justify-center p-5">
C:\laragon\www\konsultasi-akademik.
    <div class="bg-white w-full max-w-md rounded-2xl shadow-lg p-8">

        <h1 class="text-2xl font-bold text-blue-900 text-center">
            Academic Connect
        </h1>

        <p class="text-slate-500 text-center mt-2 mb-7">
            Login Portal Mahasiswa
        </p>

        @if ($errors->any())
            <div class="bg-red-100 text-red-700 p-3 rounded-lg mb-4">
                @foreach ($errors->all() as $error)
                    <p class="text-sm">{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form action="{{ route('login.proses') }}" method="POST">
            @csrf

            <input type="hidden" name="role" value="mahasiswa">

            <div class="mb-4">
                <label class="block text-sm font-semibold mb-2">
                    Email
                </label>

                <input
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    required
                    class="w-full border rounded-lg p-3 focus:ring-2 focus:ring-blue-500"
                    placeholder="Masukkan email"
                >
            </div>

            <div class="mb-6">
                <label class="block text-sm font-semibold mb-2">
                    Password
                </label>

                <input
                    type="password"
                    name="password"
                    required
                    class="w-full border rounded-lg p-3 focus:ring-2 focus:ring-blue-500"
                    placeholder="Masukkan password"
                >
            </div>

            <button
                type="submit"
                class="w-full bg-blue-800 hover:bg-blue-900 text-white font-semibold py-3 rounded-lg"
            >
                Login Mahasiswa
            </button>

        </form>

        <p class="text-center text-sm text-slate-500 mt-6">
            Belum punya akun?

            <a
                href="{{ route('register.mahasiswa.form') }}"
                class="text-blue-700 font-semibold"
            >
                Daftar di sini
            </a>
        </p>

        <p class="text-center text-sm mt-4">
            <a href="/" class="text-slate-500 hover:text-blue-700">
                ← Kembali ke halaman awal
            </a>
        </p>

    </div>

</body>
</html>
