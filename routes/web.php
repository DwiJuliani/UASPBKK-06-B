
<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\ConsultationController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\UserController;

use App\Models\Consultation;
use App\Models\ConsultationSlot;


// ======================================
// HALAMAN AWAL
// ======================================

Route::get('/', function () {
    return view('auth.login');
});


// ======================================
// LOGIN MAHASISWA DAN DOSEN
// ======================================

Route::get('/login/mahasiswa', [AuthController::class, 'showStudentLogin'])
    ->name('login.mahasiswa');

Route::get('/login/dosen', [AuthController::class, 'showLecturerLogin'])
    ->name('login.dosen');


// ======================================
// REGISTRASI MAHASISWA
// ======================================

Route::get('/register/mahasiswa', [AuthController::class, 'showRegister'])
    ->name('register.mahasiswa.form');

Route::post('/register/mahasiswa', [AuthController::class, 'register'])
    ->name('register.mahasiswa');


// ======================================
// PROSES LOGIN
// ======================================

Route::post('/login/proses', [AuthController::class, 'login'])
    ->name('login.proses');


// ======================================
// LOGOUT
// ======================================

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
// FORM PENGAJUAN KONSULTASI MAHASISWA
// ======================================

Route::get('/mahasiswa/ajukan-konsultasi', function () {

    if (!auth()->check() || auth()->user()->role !== 'mahasiswa') {
        return redirect('/');
    }

    // Mengambil jadwal aktif yang masih tersedia
    $slots = ConsultationSlot::with('lecturer')
        ->where('is_active', true)
        ->where('remaining_quota', '>', 0)
        ->whereDate('consultation_date', '>=', now()->toDateString())
        ->whereHas('lecturer', function ($query) {
            $query->where('role', 'dosen');
        })
        ->orderBy('consultation_date', 'asc')
        ->orderBy('start_time', 'asc')
        ->get();

    // Mengambil nama dosen tanpa duplikasi
    $lecturers = $slots
        ->pluck('lecturer_name')
        ->filter()
        ->unique()
        ->values();

    return view('mahasiswa.ajukan-konsultasi', [
        'slots' => $slots,
        'lecturers' => $lecturers
    ]);

})->name('mahasiswa.ajukan-konsultasi');


// ======================================
// PROSES PENGAJUAN KONSULTASI MAHASISWA
// ======================================

Route::post('/mahasiswa/ajukan-konsultasi', function (Request $request) {

    if (!auth()->check() || auth()->user()->role !== 'mahasiswa') {
        return redirect('/');
    }

    $validated = $request->validate([
        'lecturer_name' => 'required|string|max:255',
        'consultation_slot_id' => 'required|exists:consultation_slots,id',
        'topic' => 'required|string|max:255',
        'description' => 'required|string|max:2000',
    ]);

    DB::transaction(function () use ($validated) {

        // Mengunci jadwal agar kuota tidak digunakan bersamaan
        $slot = ConsultationSlot::where('id', $validated['consultation_slot_id'])
            ->lockForUpdate()
            ->firstOrFail();

        $slot->load('lecturer');

        // Memastikan jadwal masih tersedia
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
// DASHBOARD DOSEN
// ======================================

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


// ======================================
// PENGAJUAN KONSULTASI DOSEN
// ======================================

Route::get('/dosen/pengajuan-konsultasi', function () {

    if (!auth()->check() || auth()->user()->role !== 'dosen') {
        return redirect('/');
    }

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


// ======================================
// RIWAYAT KONSULTASI DOSEN
// ======================================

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


// ======================================
// PROFIL DOSEN
// ======================================

Route::get('/dosen/profil', function () {

    if (!auth()->check() || auth()->user()->role !== 'dosen') {
        return redirect('/');
    }

    $user = auth()->user();

    return view('dosen.profil', compact('user'));

})->name('dosen.profil');


// ======================================
// KELOLA JADWAL DOSEN
// ======================================

Route::middleware(['auth', 'role:dosen'])
    ->prefix('dosen')
    ->name('dosen.')
    ->group(function () {

        Route::get('/jadwal', [ScheduleController::class, 'dosenIndex'])
            ->name('schedules.index');

        Route::get('/jadwal/create', [ScheduleController::class, 'dosenCreate'])
            ->name('schedules.create');

        Route::post('/jadwal', [ScheduleController::class, 'dosenStore'])
            ->name('schedules.store');

        Route::get('/jadwal/{schedule}/edit', [ScheduleController::class, 'dosenEdit'])
            ->name('schedules.edit');

        Route::put('/jadwal/{schedule}', [ScheduleController::class, 'dosenUpdate'])
            ->name('schedules.update');

        Route::delete('/jadwal/{schedule}', [ScheduleController::class, 'dosenDestroy'])
            ->name('schedules.destroy');

    });


// ======================================
// AUTENTIKASI ADMIN
// ======================================

Route::get('/login', [AdminAuthController::class, 'showLogin'])
    ->name('login');

Route::get('/admin/login', [AdminAuthController::class, 'showLogin'])
    ->name('admin.login');

Route::post('/login', [AdminAuthController::class, 'login'])
    ->middleware('throttle:10,1')
    ->name('login.submit');

Route::get('/admin', [AdminAuthController::class, 'entry'])
    ->name('admin.home');

Route::post('/admin/logout', [AdminAuthController::class, 'logout'])
    ->middleware('auth')
    ->name('admin.logout');


// ======================================
// MODUL ADMIN
// ======================================

Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        // Dashboard
        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->name('dashboard');


        // ======================================
        // KELOLA USER
        // ======================================

        Route::get('/users', [UserController::class, 'index'])
            ->name('users.index');

        Route::get('/users/create', [UserController::class, 'create'])
            ->name('users.create');

        Route::post('/users', [UserController::class, 'store'])
            ->name('users.store');

        Route::get('/users/{user}/edit', [UserController::class, 'edit'])
            ->name('users.edit');

        Route::put('/users/{user}', [UserController::class, 'update'])
            ->name('users.update');

        Route::delete('/users/{user}', [UserController::class, 'destroy'])
            ->name('users.destroy');


        // ======================================
        // KELOLA JADWAL DOSEN - ADMIN
        // ======================================

        Route::get('/jadwal', [ScheduleController::class, 'adminIndex'])
            ->name('schedules.index');

        Route::get('/jadwal/create', [ScheduleController::class, 'adminCreate'])
            ->name('schedules.create');

        Route::post('/jadwal', [ScheduleController::class, 'adminStore'])
            ->name('schedules.store');

        Route::get('/jadwal/{schedule}/edit', [ScheduleController::class, 'adminEdit'])
            ->name('schedules.edit');

        Route::put('/jadwal/{schedule}', [ScheduleController::class, 'adminUpdate'])
            ->name('schedules.update');

        Route::delete('/jadwal/{schedule}', [ScheduleController::class, 'adminDestroy'])
            ->name('schedules.destroy');


        // ======================================
        // KELOLA KONSULTASI
        // ======================================

        Route::get('/consultations', [ConsultationController::class, 'index'])
            ->name('consultations.index');

        Route::post('/consultations/auto-assign-all', [ConsultationController::class, 'autoAssignAll'])
            ->name('consultations.auto-assign-all');

        Route::get('/consultations/create', [ConsultationController::class, 'create'])
            ->name('consultations.create');

        Route::post('/consultations', [ConsultationController::class, 'store'])
            ->name('consultations.store');

        Route::get('/consultations/{consultation}', [ConsultationController::class, 'show'])
            ->name('consultations.show');

        Route::get('/consultations/{consultation}/edit', [ConsultationController::class, 'edit'])
            ->name('consultations.edit');

        Route::put('/consultations/{consultation}', [ConsultationController::class, 'update'])
            ->name('consultations.update');

        Route::delete('/consultations/{consultation}', [ConsultationController::class, 'destroy'])
            ->name('consultations.destroy');

        Route::post('/consultations/{consultation}/assign', [ConsultationController::class, 'assign'])
            ->name('consultations.assign');

        Route::post('/consultations/{consultation}/auto-assign', [ConsultationController::class, 'autoAssign'])
            ->name('consultations.auto-assign');

        Route::post('/consultations/{consultation}/transition', [ConsultationController::class, 'transition'])
            ->name('consultations.transition');


        // ======================================
        // LAPORAN
        // ======================================

        Route::get('/reports', [ReportController::class, 'index'])
            ->name('reports.index');

        Route::get('/reports/export', [ReportController::class, 'export'])
            ->name('reports.export');


        // ======================================
        // PENGATURAN
        // ======================================

        Route::get('/settings', [SettingController::class, 'index'])
            ->name('settings.index');

        Route::put('/settings/profile', [SettingController::class, 'updateProfile'])
            ->name('settings.profile');

        Route::put('/settings/password', [SettingController::class, 'updatePassword'])
            ->name('settings.password');

        Route::put('/settings/sla', [SettingController::class, 'updateSla'])
            ->name('settings.sla');


        // ======================================
        // AUDIT LOG
        // ======================================

        Route::get('/activity-logs', [ActivityLogController::class, 'index'])
            ->name('activity.index');

    });
