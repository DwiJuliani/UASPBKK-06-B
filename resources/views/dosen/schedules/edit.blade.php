<div class="min-h-screen bg-gray-100 flex">
    @include('dosen.partials.sidebar')

    <main class="flex-1 p-8">
        <h1 class="text-2xl font-bold mb-6">Edit Jadwal Konsultasi</h1>

        <div class="bg-white rounded-xl shadow-sm p-6 max-w-2xl">
            <form method="POST"
                  action="{{ route('dosen.schedules.update', $schedule) }}">
                @csrf
                @method('PUT')

                @include('dosen.schedules._form')
            </form>
        </div>
    </main>
</div>