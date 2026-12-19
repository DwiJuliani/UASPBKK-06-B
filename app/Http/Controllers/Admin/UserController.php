<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'role' => (string) $request->query('role', ''),
            'status' => (string) $request->query('status', ''),
        ];

        $query = User::query()
            ->withCount(['consultationsAsStudent', 'consultationsAsDosen']);

        if ($filters['q'] !== '') {
            $keyword = '%'.$filters['q'].'%';
            $query->where(function ($sub) use ($keyword) {
                $sub->where('name', 'like', $keyword)
                    ->orWhere('email', 'like', $keyword)
                    ->orWhere('npm', 'like', $keyword)
                    ->orWhere('nip', 'like', $keyword);
            });
        }

        if (in_array($filters['role'], ['admin', 'dosen', 'mahasiswa'], true)) {
            $query->where('role', $filters['role']);
        }

        if ($filters['status'] === 'active') {
            $query->where('is_active', true);
        } elseif ($filters['status'] === 'inactive') {
            $query->where('is_active', false);
        }

        $users = $query->orderByDesc('created_at')->orderByDesc('id')->paginate(10)->withQueryString();

        return view('admin.users.index', compact('users', 'filters'));
    }

    public function create(): View
    {
        $user = new User([
            'role' => User::ROLE_MAHASISWA,
            'is_active' => true,
        ]);

        return view('admin.users.create', compact('user'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateUser($request);

        try {
            DB::transaction(function () use ($request, $validated) {
                $user = User::create([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'role' => $validated['role'],
                    'npm' => $validated['npm'] ?? null,
                    'nip' => $validated['nip'] ?? null,
                    'password' => $validated['password'],
                    'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
                ]);

                ActivityLogger::log('user.created', "Admin menambahkan data user {$user->name}", $user);
            });
        } catch (Throwable $e) {
            report($e);

            return back()->withInput()->with('error', 'Gagal menambahkan user. Silakan coba lagi.');
        }

        return redirect()->route('admin.users.index')->with('success', 'User berhasil ditambahkan.');
    }

    public function edit(User $user): View
    {
        return view('admin.users.edit', compact('user'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $this->validateUser($request, $user);

        $role = $validated['role'];
        $isActive = $request->has('is_active') ? $request->boolean('is_active') : $user->is_active;

        // Pengaman: admin tidak boleh menurunkan role/menonaktifkan dirinya sendiri.
        if ($user->id === auth()->id() && ($role !== User::ROLE_ADMIN || ! $isActive)) {
            throw ValidationException::withMessages([
                'role' => 'Anda tidak dapat menurunkan role atau menonaktifkan akun Anda sendiri.',
            ]);
        }

        // Pengaman: minimal harus ada satu admin aktif di sistem.
        if ($user->role === User::ROLE_ADMIN && $user->is_active && ($role !== User::ROLE_ADMIN || ! $isActive)) {
            $activeAdmins = User::query()->where('role', User::ROLE_ADMIN)->where('is_active', true)->count();
            if ($activeAdmins <= 1) {
                throw ValidationException::withMessages([
                    'role' => 'Minimal harus ada satu admin aktif di sistem.',
                ]);
            }
        }

        try {
            DB::transaction(function () use ($validated, $user, $role, $isActive) {
                $data = [
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'role' => $role,
                    'npm' => $validated['npm'] ?? null,
                    'nip' => $validated['nip'] ?? null,
                    'is_active' => $isActive,
                ];

                if (! empty($validated['password'])) {
                    $data['password'] = $validated['password'];
                }

                $user->update($data);

                ActivityLogger::log('user.updated', "Admin memperbarui data user {$user->name}", $user);
            });
        } catch (Throwable $e) {
            report($e);

            return back()->withInput()->with('error', 'Gagal memperbarui user. Silakan coba lagi.');
        }

        return redirect()->route('admin.users.index')->with('success', 'Data user berhasil diperbarui.');
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        if ($user->role === User::ROLE_ADMIN) {
            $activeAdmins = User::query()->where('role', User::ROLE_ADMIN)->where('is_active', true)->count();
            if ($activeAdmins <= 1) {
                return back()->with('error', 'Admin terakhir tidak dapat dihapus.');
            }
        }

        // Kasus batas: user yang memiliki riwayat konsultasi tidak boleh dihapus
        // agar integritas data konsultasi tetap terjaga.
        if ($user->consultationsAsStudent()->exists() || $user->consultationsAsDosen()->exists()) {
            return back()->with('error', 'User tidak dapat dihapus karena masih memiliki data konsultasi. Nonaktifkan user bila perlu.');
        }

        try {
            DB::transaction(function () use ($user) {
                $name = $user->name;
                $user->delete();
                ActivityLogger::log('user.deleted', "Admin menghapus user {$name}");
            });
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'User gagal dihapus karena masih berelasi dengan data lain.');
        }

        return redirect()->route('admin.users.index')->with('success', 'User berhasil dihapus.');
    }

    private function validateUser(Request $request, ?User $user = null): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_DOSEN, User::ROLE_MAHASISWA])],
            'npm' => ['nullable', 'string', 'max:50', Rule::unique('users', 'npm')->ignore($user?->id)],
            'nip' => ['nullable', 'string', 'max:50', Rule::unique('users', 'nip')->ignore($user?->id)],
            'is_active' => ['nullable', 'boolean'],
        ];

        if ($user) {
            $rules['password'] = ['nullable', 'string', 'min:8', 'confirmed'];
        } else {
            $rules['password'] = ['required', 'string', 'min:8', 'confirmed'];
        }

        return $request->validate($rules, [
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan oleh user lain.',
            'role.required' => 'Role wajib dipilih.',
            'role.in' => 'Role harus admin, dosen, atau mahasiswa.',
            'npm.unique' => 'NIM sudah digunakan oleh user lain.',
            'nip.unique' => 'NIP sudah digunakan oleh user lain.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak sesuai.',
        ]);
    }
}
