
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Dosen | ACADEMIC CONNECT</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-slate-100 min-h-screen">

<div class="flex min-h-screen">

    @include('dosen.partials.sidebar')

    <main class="flex-1 p-6 md:p-10">

        <h1 class="text-3xl font-bold text-slate-800">
            Profil Dosen
        </h1>

        <p class="text-slate-500 mt-2 mb-8">
            Informasi akun dosen yang sedang digunakan.
        </p>

        <div class="bg-white rounded-2xl shadow-sm p-8 max-w-2xl">

            <div class="w-20 h-20 rounded-full bg-blue-100
                        flex items-center justify-center text-3xl mb-6">
                👤
            </div>

            <div class="space-y-5">

                <div>
                    <p class="text-sm text-slate-500">Nama Lengkap</p>
                    <p class="font-semibold text-slate-800">
                        {{ $user->name }}
                    </p>
                </div>

                <div>
                    <p class="text-sm text-slate-500">Email</p>
                    <p class="font-semibold text-slate-800">
                        {{ $user->email }}
                    </p>
                </div>

                <div>
                    <p class="text-sm text-slate-500">Peran</p>
                    <p class="font-semibold text-slate-800">
                        Dosen
                    </p>
                </div>

            </div>

        </div>

    </main>
</div>

</body>
</html>
