<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Consultation;
use App\Models\Setting;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\ConsultationWorkflowService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class ConsultationController extends Controller
{
    public function __construct(private readonly ConsultationWorkflowService $workflow)
    {
    }

    public function index(Request $request): View
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'status' => (string) $request->query('status', ''),
            'dosen' => (string) $request->query('dosen', ''),
            'date_from' => (string) $request->query('date_from', ''),
            'date_to' => (string) $request->query('date_to', ''),
            'overdue' => $request->boolean('overdue') ? '1' : '',
        ];

        $query = Consultation::query()->with(['student', 'lecturer', 'consultationSlot.lecturer']);

        if ($filters['q'] !== '') {
            $keyword = '%'.$filters['q'].'%';
            $query->where(function ($sub) use ($keyword) {
                $sub->where('topic', 'like', $keyword)
                    ->orWhere('student_name', 'like', $keyword)
                    ->orWhere('student_npm', 'like', $keyword)
                    ->orWhereHas('student', function ($studentQuery) use ($keyword) {
                        $studentQuery->where('name', 'like', $keyword)
                            ->orWhere('npm', 'like', $keyword);
                    });
            });
        }

        if (array_key_exists($filters['status'], Consultation::STATUS_LABELS)) {
            $query->where('status', $filters['status']);
        }

        if ($filters['dosen'] === 'unassigned') {
            $query->unassignedLecturer();
        } elseif (ctype_digit($filters['dosen'])) {
            $query->assignedToLecturer((int) $filters['dosen']);
        }

        if ($filters['date_from'] !== '') {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if ($filters['date_to'] !== '') {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        if ($filters['overdue'] === '1') {
            $query->overdue();
        }

        $consultations = $query->latest()->paginate(10)->withQueryString();
        $lecturers = User::query()->where('role', User::ROLE_DOSEN)->orderBy('name')->get();
        $slaHours = Setting::slaHours();
        $pendingCount = Consultation::query()->where('status', Consultation::STATUS_PENDING)->count();

        return view('admin.consultations.index', compact(
            'consultations',
            'filters',
            'lecturers',
            'slaHours',
            'pendingCount',
        ));
    }

    public function create(): View
    {
        $consultation = new Consultation(['status' => Consultation::STATUS_PENDING]);
        $students = User::query()->where('role', User::ROLE_MAHASISWA)->orderBy('name')->get();
        $lecturers = User::query()
            ->where('role', User::ROLE_DOSEN)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('admin.consultations.create', compact('consultation', 'students', 'lecturers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'mahasiswa_id' => [
                'required',
                Rule::exists('users', 'id')->where(fn ($q) => $q->where('role', User::ROLE_MAHASISWA)),
            ],
            'dosen_id' => [
                'nullable',
                Rule::exists('users', 'id')->where(fn ($q) => $q->where('role', User::ROLE_DOSEN)->where('is_active', true)),
            ],
            'topic' => ['required', 'string', 'max:255'],
            'major' => ['nullable', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:2000'],
            'consultation_slot_id' => ['nullable', 'exists:consultation_slots,id'],
        ], $this->messages(), $this->attributes());

        try {
            $consultation = DB::transaction(function () use ($validated) {
                $student = User::query()->findOrFail($validated['mahasiswa_id']);
                $dosen = ! empty($validated['dosen_id']) ? User::query()->find($validated['dosen_id']) : null;

                if ($dosen && ($dosen->role !== User::ROLE_DOSEN || ! $dosen->is_active)) {
                    throw new DomainException('Dosen yang dipilih nonaktif atau bukan dosen.');
                }

                $consultation = Consultation::create([
                    'consultation_slot_id' => $validated['consultation_slot_id'] ?? null,
                    'mahasiswa_id' => $student->id,
                    'dosen_id' => $dosen?->id,
                    'student_name' => $student->name,
                    'student_npm' => $student->npm ?? $student->nip ?? '-',
                    'major' => $validated['major'] ?? null,
                    'topic' => $validated['topic'],
                    'description' => $validated['description'],
                    // Bila dosen langsung dipilih, status masuk ke Diproses.
                    'status' => $dosen ? Consultation::STATUS_APPROVED : Consultation::STATUS_PENDING,
                ]);

                if ($dosen) {
                    // Selaraskan dengan jadwal dosen yang dibaca web tim (Academic Connect).
                    $this->workflow->linkLecturerSlot($consultation, $dosen);
                }

                ActivityLogger::log('consultation.created', "Admin menambahkan konsultasi baru: {$consultation->topic}", $consultation);

                return $consultation;
            });
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            report($e);

            return back()->withInput()->with('error', 'Gagal menambahkan konsultasi. Silakan coba lagi.');
        }

        return redirect()->route('admin.consultations.show', $consultation)
            ->with('success', 'Konsultasi berhasil ditambahkan.');
    }

    public function show(Consultation $consultation): View
    {
        $consultation->load(['student', 'lecturer', 'consultationSlot.lecturer']);
        $slaHours = Setting::slaHours();

        $activeLecturers = User::query()
            ->where('role', User::ROLE_DOSEN)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        // Pratinjau beban kerja dosen aktif (konsultasi terbuka: Menunggu + Diproses),
        // mencakup penugasan admin maupun jadwal dari web tim.
        $workload = $this->workflow->workloadCounts($consultation->id);
        $lecturerLoads = User::query()
            ->where('role', User::ROLE_DOSEN)
            ->where('is_active', true)
            ->get()
            ->map(function (User $lecturer) use ($workload) {
                $lecturer->setAttribute('open_consultations_count', $workload[$lecturer->id] ?? 0);

                return $lecturer;
            })
            ->sort(fn (User $a, User $b) => [$a->open_consultations_count, $a->name] <=> [$b->open_consultations_count, $b->name])
            ->values();

        return view('admin.consultations.show', compact(
            'consultation',
            'slaHours',
            'activeLecturers',
            'lecturerLoads',
        ));
    }

    public function edit(Consultation $consultation): View
    {
        $consultation->load(['student', 'lecturer', 'consultationSlot.lecturer']);
        $students = User::query()->where('role', User::ROLE_MAHASISWA)->orderBy('name')->get();

        return view('admin.consultations.edit', compact('consultation', 'students'));
    }

    public function update(Request $request, Consultation $consultation): RedirectResponse
    {
        $validated = $request->validate([
            'mahasiswa_id' => [
                'required',
                Rule::exists('users', 'id')->where(fn ($q) => $q->where('role', User::ROLE_MAHASISWA)),
            ],
            'topic' => ['required', 'string', 'max:255'],
            'major' => ['nullable', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:2000'],
            'rating' => ['nullable', 'integer', 'between:1,5'],
        ], $this->messages(), $this->attributes());

        if (! empty($validated['rating']) && $consultation->status !== Consultation::STATUS_COMPLETED) {
            throw ValidationException::withMessages([
                'rating' => 'Rating hanya dapat diberikan untuk konsultasi yang sudah selesai.',
            ]);
        }

        try {
            DB::transaction(function () use ($validated, $consultation) {
                $student = User::query()->findOrFail($validated['mahasiswa_id']);

                $consultation->update([
                    'mahasiswa_id' => $student->id,
                    'student_name' => $student->name,
                    'student_npm' => $student->npm ?? $student->nip ?? '-',
                    'topic' => $validated['topic'],
                    'major' => $validated['major'] ?? null,
                    'description' => $validated['description'],
                    'rating' => $validated['rating'] ?? null,
                ]);

                ActivityLogger::log('consultation.updated', "Admin memperbarui konsultasi #{$consultation->id}", $consultation);
            });
        } catch (Throwable $e) {
            report($e);

            return back()->withInput()->with('error', 'Gagal memperbarui konsultasi. Silakan coba lagi.');
        }

        return redirect()->route('admin.consultations.show', $consultation)
            ->with('success', 'Konsultasi berhasil diperbarui.');
    }

    public function destroy(Consultation $consultation): RedirectResponse
    {
        try {
            DB::transaction(function () use ($consultation) {
                $id = $consultation->id;
                $consultation->delete();
                ActivityLogger::log('consultation.deleted', "Admin menghapus konsultasi #{$id}");
            });
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Konsultasi gagal dihapus. Silakan coba lagi.');
        }

        return redirect()->route('admin.consultations.index')->with('success', 'Konsultasi berhasil dihapus.');
    }

    public function assign(Request $request, Consultation $consultation): RedirectResponse
    {
        $validated = $request->validate([
            'dosen_id' => ['required', 'exists:users,id'],
        ], [
            'dosen_id.required' => 'Pilih dosen terlebih dahulu.',
            'dosen_id.exists' => 'Dosen yang dipilih tidak ditemukan.',
        ]);

        try {
            $lecturer = User::query()->findOrFail($validated['dosen_id']);
            $updated = $this->workflow->assign($consultation, $lecturer);

            $message = $updated->status === Consultation::STATUS_APPROVED
                ? "Dosen {$lecturer->name} berhasil ditugaskan. Status konsultasi menjadi Diproses."
                : "Dosen {$lecturer->name} berhasil ditugaskan.";

            return back()->with('success', $message);
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Gagal menugaskan dosen. Silakan coba lagi.');
        }
    }

    public function autoAssign(Consultation $consultation): RedirectResponse
    {
        try {
            $updated = $this->workflow->autoAssign($consultation);
            $name = $updated->lecturer?->name ?? 'dosen aktif';

            return back()->with('success', "Penugasan otomatis berhasil: {$name} dipilih karena memiliki beban konsultasi terbuka paling sedikit.");
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Gagal melakukan penugasan otomatis. Silakan coba lagi.');
        }
    }

    public function autoAssignAll(): RedirectResponse
    {
        $pending = Consultation::query()->where('status', Consultation::STATUS_PENDING)->orderBy('created_at')->get();

        if ($pending->isEmpty()) {
            return back()->with('error', 'Tidak ada konsultasi berstatus Menunggu untuk ditugaskan.');
        }

        $success = 0;
        $failed = 0;

        try {
            foreach ($pending as $consultation) {
                try {
                    $this->workflow->autoAssign($consultation);
                    $success++;
                } catch (DomainException $e) {
                    $failed++;
                }
            }
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Terjadi kesalahan saat penugasan otomatis.');
        }

        if ($success === 0) {
            return back()->with('error', 'Tidak ada konsultasi yang berhasil ditugaskan otomatis. Pastikan ada dosen aktif.');
        }

        $message = "{$success} konsultasi berhasil ditugaskan otomatis ke dosen dengan beban paling sedikit.";
        if ($failed > 0) {
            $message .= " {$failed} konsultasi gagal ditugaskan.";
        }

        return back()->with('success', $message);
    }

    public function transition(Request $request, Consultation $consultation): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys(Consultation::STATUS_LABELS))],
        ], [
            'status.required' => 'Status tujuan wajib dipilih.',
            'status.in' => 'Status tujuan tidak valid.',
        ]);

        try {
            $updated = $this->workflow->transition($consultation, $validated['status']);

            return back()->with('success', "Status konsultasi berhasil diubah menjadi {$updated->statusLabel()}.");
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Gagal mengubah status konsultasi. Silakan coba lagi.');
        }
    }

    private function messages(): array
    {
        return [
            'mahasiswa_id.required' => 'Mahasiswa wajib dipilih.',
            'mahasiswa_id.exists' => 'Mahasiswa yang dipilih tidak valid.',
            'dosen_id.exists' => 'Dosen yang dipilih tidak valid atau nonaktif.',
            'topic.required' => 'Topik konsultasi wajib diisi.',
            'topic.max' => 'Topik konsultasi maksimal 255 karakter.',
            'description.required' => 'Pesan konsultasi wajib diisi.',
            'description.max' => 'Pesan konsultasi maksimal 2000 karakter.',
            'rating.between' => 'Rating harus bernilai antara 1 sampai 5.',
        ];
    }

    private function attributes(): array
    {
        return [
            'mahasiswa_id' => 'mahasiswa',
            'dosen_id' => 'dosen',
            'topic' => 'topik',
            'description' => 'pesan',
            'major' => 'program studi',
            'rating' => 'rating',
        ];
    }
}
