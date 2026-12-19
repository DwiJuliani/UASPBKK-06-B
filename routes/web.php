
<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Admin\AdminAuthController;
use App\Models\Consultation;
use App\Models\ConsultationSlot;

// HALAMAN AWAL
Route::get('/', function () {
    return view('auth.login');
});

// PILIHAN LOGIN MAHASISWA DAN DOSEN
Route::get('/login/mahasiswa', [AuthController::class, 'showStudentLogin'])
    ->name('login.mahasiswa');

Route::get('/login/dosen', [AuthController::class, 'showLecturerLogin'])
    ->name('login.dosen');

// REGISTRASI MAHASISWA
Route::get('/register/mahasiswa', [AuthController::class, 'showRegister'])
    ->name('register.mahasiswa.form');

Route::post('/register/mahasiswa', [AuthController::class, 'register'])
    ->name('register.mahasiswa');

// PROSES LOGIN
Route::post('/login/proses', [AuthController::class, 'login'])
    ->name('login.proses');

// LOGOUT
Route::post('/logout', [AuthController::class, 'logout'])
    ->name('logout');


// ======================================
// DASHBOARD MAHASISWA
// ======================================

Route::get('/mahasiswa/dashboard', function () {

    if (!auth()->check() || auth()->user()->role !== 'mahasiswa') {
        return redirect('/');
    }

    return view('mahasiswa.dashboard', [
        'user' => auth()->user()
    ]);

})->name('mahasiswa.dashboard');


// ======================================
// PROFIL MAHASISWA
// ======================================

Route::get('/mahasiswa/profil', function () {

    if (!auth()->check() || auth()->user()->role !== 'mahasiswa') {
        return redirect('/');
    }

    return view('mahasiswa.profil', [
        'user' => auth()->user()
    ]);

})->name('mahasiswa.profil');


// ======================================
// FORM PENGAJUAN KONSULTASI
// ======================================

Route::get('/mahasiswa/ajukan-konsultasi', function () {

    if (!auth()->check() || auth()->user()->role !== 'mahasiswa') {
        return redirect('/');
    }

    // Mengambil jadwal aktif dan dosen yang terhubung
    $slots = ConsultationSlot::with('lecturer')
        ->where('is_active', true)
        ->where('remaining_quota', '>', 0)
        ->whereDate('consultation_date', '>=', now()->toDateString())
        ->whereHas('lecturer', function ($query) {
            $query->where('role', 'dosen');
        })
        ->orderBy('consultation_date')
        ->orderBy('start_time')
        ->get();

    // Mengambil nama dosen tanpa duplikasi
    $lecturers = $slots->pluck('lecturer_name')
        ->unique()
        ->values();

    return view('mahasiswa.ajukan-konsultasi', compact(
        'slots',
        'lecturers'
    ));

})->name('mahasiswa.ajukan-konsultasi');


// ======================================
// PROSES PENGAJUAN KONSULTASI
// ======================================

Route::post('/mahasiswa/ajukan-konsultasi', function (Request $request) {

    if (!auth()->check() || auth()->user()->role !== 'mahasiswa') {
        return redirect('/');
    }

    $validated = $request->validate([
        'lecturer_name' => 'required|string|max:255',
        'major' => 'required|string|max:255',
        'consultation_slot_id' => 'required|exists:consultation_slots,id',
        'topic' => 'required|string|max:255',
        'description' => 'required|string|max:2000',
    ]);

    DB::transaction(function () use ($validated) {

        // Mengunci jadwal agar kuota tidak digunakan bersamaan
        $slot = ConsultationSlot::where('id', $validated['consultation_slot_id'])
            ->lockForUpdate()
            ->firstOrFail();

        // Memastikan jadwal terhubung dengan akun dosen
        $slot->load('lecturer');

        if (
            !$slot->is_active ||
            $slot->remaining_quota < 1 ||
            $slot->consultation_date < now()->toDateString() ||
            !$slot->lecturer ||
            $slot->lecturer->role !== 'dosen' ||
            $slot->lecturer_name !== $validated['lecturer_name']
        ) {
            throw ValidationException::withMessages([
                'consultation_slot_id' =>
                    'Jadwal tidak tersedia atau tidak sesuai dengan dosen yang dipilih.'
            ]);
        }

        // Menyimpan pengajuan mahasiswa
        Consultation::create([
            'consultation_slot_id' => $slot->id,
            'student_name' => auth()->user()->name,
            'student_npm' => auth()->user()->npm,
            'major' => $validated['major'],
            'topic' => $validated['topic'],
            'description' => $validated['description'],
            'status' => 'pending',
        ]);

        // Mengurangi kuota jadwal
        $slot->decrement('remaining_quota');

    });

    return redirect('/mahasiswa/ajukan-konsultasi')
        ->with('success', 'Pengajuan konsultasi berhasil dikirim!');

});


// ======================================
// RIWAYAT KONSULTASI MAHASISWA
// ======================================

Route::get('/mahasiswa/riwayat-konsultasi', function () {

    if (!auth()->check() || auth()->user()->role !== 'mahasiswa') {
        return redirect('/');
    }

    $consultations = Consultation::with('consultationSlot')
        ->where('student_npm', auth()->user()->npm)
        ->latest()
        ->get();

    return view('mahasiswa.riwayat-konsultasi', compact('consultations'));

})->name('mahasiswa.riwayat-konsultasi');


// ======================================
// DASHBOARD PENGAJUAN DOSEN
// ======================================

// DASHBOARD DOSEN
Route::get('/dosen/dashboard', function () {

    if (!auth()->check() || auth()->user()->role !== 'dosen') {
        return redirect('/');
    }

    $consultations = Consultation::with('consultationSlot')
        ->whereHas('consultationSlot', function ($query) {
            $query->where('lecturer_id', auth()->id());
        })
        ->latest()
        ->get();

    $pendingCount = $consultations->where('status', 'pending')->count();
    $approvedCount = $consultations->where('status', 'approved')->count();
    $totalCount = $consultations->count();

    $recentConsultations = $consultations->take(5);

    return view('dosen.dashboard', compact(
        'consultations',
        'pendingCount',
        'approvedCount',
        'totalCount',
        'recentConsultations'
    ));

})->name('dosen.dashboard');

Route::get('/dosen/pengajuan-konsultasi', function () {

    if (!auth()->check() || auth()->user()->role !== 'dosen') {
        return redirect('/');
    }

    // Hanya mengambil pengajuan untuk dosen yang sedang login
    $consultations = Consultation::with('consultationSlot')
        ->whereHas('consultationSlot', function ($query) {
            $query->where('lecturer_id', auth()->id());
        })
        ->latest()
        ->get();

    return view('dosen.pengajuan-konsultasi', compact('consultations'));

})->name('dosen.pengajuan-konsultasi');


// ======================================
// SETUJUI PENGAJUAN
// ======================================

Route::post('/dosen/konsultasi/{id}/approve', function ($id) {

    if (!auth()->check() || auth()->user()->role !== 'dosen') {
        return redirect('/');
    }

    DB::transaction(function () use ($id) {

        // Dosen hanya dapat memproses pengajuan miliknya
        $consultation = Consultation::whereHas('consultationSlot', function ($query) {
            $query->where('lecturer_id', auth()->id());
        })
        ->where('id', $id)
        ->lockForUpdate()
        ->firstOrFail();

        if ($consultation->status !== 'pending') {
            throw ValidationException::withMessages([
                'status' => 'Pengajuan ini sudah diproses.',
            ]);
        }

        $consultation->update([
            'status' => 'approved',
            'rejection_reason' => null,
        ]);

    });

    return back()->with('success', 'Pengajuan konsultasi berhasil disetujui!');

})->name('dosen.konsultasi.approve');


// ======================================
// TOLAK PENGAJUAN
// ======================================

Route::post('/dosen/konsultasi/{id}/reject', function (Request $request, $id) {

    if (!auth()->check() || auth()->user()->role !== 'dosen') {
        return redirect('/');
    }

    $validated = $request->validate([
        'rejection_reason' => 'required|string|max:1000',
    ]);

    DB::transaction(function () use ($id, $validated) {

        // Memastikan pengajuan memang milik dosen yang login
        $consultation = Consultation::whereHas('consultationSlot', function ($query) {
            $query->where('lecturer_id', auth()->id());
        })
        ->where('id', $id)
        ->lockForUpdate()
        ->firstOrFail();

        if ($consultation->status !== 'pending') {
            throw ValidationException::withMessages([
                'status' => 'Pengajuan ini sudah diproses.',
            ]);
        }

        $consultation->update([
            'status' => 'rejected',
            'rejection_reason' => $validated['rejection_reason'],
        ]);

        // Mengembalikan kuota jadwal
        $slot = ConsultationSlot::where(
            'id',
            $consultation->consultation_slot_id
        )
        ->lockForUpdate()
        ->first();

        if ($slot) {
            $slot->increment('remaining_quota');
        }

    });

    return back()->with('success', 'Pengajuan konsultasi berhasil ditolak!');

})->name('dosen.konsultasi.reject');


// RIWAYAT KONSULTASI DOSEN
Route::get('/dosen/riwayat', function () {

    if (!auth()->check() || auth()->user()->role !== 'dosen') {
        return redirect('/');
    }

    $consultations = Consultation::with('consultationSlot')
        ->whereHas('consultationSlot', function ($query) {
            $query->where('lecturer_id', auth()->id());
        })
        ->whereIn('status', ['approved', 'rejected'])
        ->latest()
        ->get();

    return view('dosen.riwayat', compact('consultations'));

})->name('dosen.riwayat');


// PROFIL DOSEN
Route::get('/dosen/profil', function () {

    if (!auth()->check() || auth()->user()->role !== 'dosen') {
        return redirect('/');
    }

    $user = auth()->user();

    return view('dosen.profil', compact('user'));

})->name('dosen.profil');

// ======================================
// AUTENTIKASI ADMIN (KonsulPA)
// ======================================
Route::get('/login', [AdminAuthController::class, 'showLogin'])
    ->name('login');

Route::post('/login', [AdminAuthController::class, 'login'])
    ->middleware('throttle:10,1')
    ->name('login.submit');

Route::post('/admin/logout', [AdminAuthController::class, 'logout'])
    ->middleware('auth')
    ->name('admin.logout');
