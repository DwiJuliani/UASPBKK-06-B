<?php

namespace App\Http\Controllers;

use App\Models\ConsultationSlot;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ScheduleController extends Controller
{
    // =========================
    // ADMIN: LIHAT SEMUA JADWAL
    // =========================
    public function adminIndex()
    {
        $schedules = ConsultationSlot::with('lecturer')
            ->orderByDesc('consultation_date')
            ->orderBy('start_time')
            ->paginate(10);

        return view('admin.schedules.index', compact('schedules'));
    }

    // ADMIN: FORM TAMBAH
    public function adminCreate()
    {
        $lecturers = User::where('role', 'dosen')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('admin.schedules.create', compact('lecturers'));
    }

    // ADMIN: SIMPAN
    public function adminStore(Request $request)
    {
        $data = $this->validateSchedule($request, true);

        $lecturer = User::where('role', 'dosen')
            ->findOrFail($data['lecturer_id']);

        ConsultationSlot::create([
            ...$data,
            'lecturer_name' => $lecturer->name,
            'remaining_quota' => $data['quota'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('admin.schedules.index')
            ->with('success', 'Jadwal dosen berhasil ditambahkan.');
    }

    // ADMIN: FORM EDIT
    public function adminEdit(ConsultationSlot $schedule)
    {
        $lecturers = User::where('role', 'dosen')
            ->orderBy('name')
            ->get();

        return view('admin.schedules.edit', compact(
            'schedule',
            'lecturers'
        ));
    }

    // ADMIN: UPDATE
    public function adminUpdate(Request $request, ConsultationSlot $schedule)
    {
        $data = $this->validateSchedule($request, true);

        $usedQuota = $schedule->quota - $schedule->remaining_quota;

        if ($data['quota'] < $usedQuota) {
            throw ValidationException::withMessages([
                'quota' => 'Kuota tidak boleh lebih kecil dari jumlah mahasiswa yang sudah terdaftar.'
            ]);
        }

        $lecturer = User::where('role', 'dosen')
            ->findOrFail($data['lecturer_id']);

        $schedule->update([
            ...$data,
            'lecturer_name' => $lecturer->name,
            'remaining_quota' => $data['quota'] - $usedQuota,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('admin.schedules.index')
            ->with('success', 'Jadwal dosen berhasil diperbarui.');
    }

    // ADMIN: HAPUS
    public function adminDestroy(ConsultationSlot $schedule)
    {
        if ($schedule->consultations()->exists()) {
            return back()->with(
                'error',
                'Jadwal tidak dapat dihapus karena sudah memiliki pengajuan konsultasi.'
            );
        }

        $schedule->delete();

        return back()->with('success', 'Jadwal berhasil dihapus.');
    }

    // =========================
    // DOSEN: LIHAT JADWAL SENDIRI
    // =========================
    public function dosenIndex()
    {
        $schedules = ConsultationSlot::where('lecturer_id', auth()->id())
            ->orderByDesc('consultation_date')
            ->orderBy('start_time')
            ->paginate(10);

        return view('dosen.schedules.index', compact('schedules'));
    }

    // DOSEN: FORM TAMBAH
    public function dosenCreate()
    {
        return view('dosen.schedules.create');
    }

    // DOSEN: SIMPAN
    public function dosenStore(Request $request)
    {
        $data = $this->validateSchedule($request);

        ConsultationSlot::create([
            ...$data,
            'lecturer_id' => auth()->id(),
            'lecturer_name' => auth()->user()->name,
            'remaining_quota' => $data['quota'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('dosen.schedules.index')
            ->with('success', 'Jadwal konsultasi berhasil dibuat.');
    }

    // DOSEN: FORM EDIT
    public function dosenEdit(ConsultationSlot $schedule)
    {
        $this->authorizeLecturer($schedule);

        return view('dosen.schedules.edit', compact('schedule'));
    }

    // DOSEN: UPDATE
    public function dosenUpdate(Request $request, ConsultationSlot $schedule)
    {
        $this->authorizeLecturer($schedule);

        $data = $this->validateSchedule($request);

        $usedQuota = $schedule->quota - $schedule->remaining_quota;

        if ($data['quota'] < $usedQuota) {
            throw ValidationException::withMessages([
                'quota' => 'Kuota tidak boleh lebih kecil dari jumlah mahasiswa yang sudah terdaftar.'
            ]);
        }

        $schedule->update([
            ...$data,
            'remaining_quota' => $data['quota'] - $usedQuota,
            'lecturer_name' => auth()->user()->name,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('dosen.schedules.index')
            ->with('success', 'Jadwal berhasil diperbarui.');
    }

    // DOSEN: HAPUS
    public function dosenDestroy(ConsultationSlot $schedule)
    {
        $this->authorizeLecturer($schedule);

        if ($schedule->consultations()->exists()) {
            return back()->with(
                'error',
                'Jadwal tidak dapat dihapus karena sudah memiliki pengajuan konsultasi.'
            );
        }

        $schedule->delete();

        return back()->with('success', 'Jadwal berhasil dihapus.');
    }

    // =========================
    // VALIDASI
    // =========================
    private function validateSchedule(Request $request, bool $admin = false): array
    {
        $rules = [
            'consultation_date' => 'required|date|after_or_equal:today',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'location' => 'required|string|max:255',
            'quota' => 'required|integer|min:1|max:100',
            'is_active' => 'nullable|boolean',
        ];

        if ($admin) {
            $rules['lecturer_id'] = [
                'required',
                'exists:users,id',
            ];
        }

        return $request->validate($rules);
    }

    // =========================
    // KEAMANAN DOSEN
    // =========================
    private function authorizeLecturer(ConsultationSlot $schedule): void
    {
        abort_unless(
            $schedule->lecturer_id === auth()->id(),
            403,
            'Kamu tidak memiliki akses ke jadwal dosen lain.'
        );
    }
}
