<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class SettingController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();
        $slaHours = Setting::slaHours();

        return view('admin.settings.index', compact('user', 'slaHours'));
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = auth()->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan oleh user lain.',
        ]);

        try {
            $user->update([
                'name' => $validated['name'],
                'email' => $validated['email'],
            ]);

            ActivityLogger::log('settings.profile', 'Admin memperbarui profil', $user);
        } catch (Throwable $e) {
            report($e);

            return back()->withInput()->with('error', 'Gagal memperbarui profil. Silakan coba lagi.');
        }

        return redirect()->route('admin.settings.index')->with('success', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak sesuai.',
        ]);

        $user = auth()->user();

        if (! Hash::check($validated['current_password'], $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => 'Password saat ini tidak sesuai.',
            ]);
        }

        try {
            $user->update(['password' => $validated['password']]);
            ActivityLogger::log('settings.password', 'Admin mengganti password', $user);
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Gagal mengganti password. Silakan coba lagi.');
        }

        return redirect()->route('admin.settings.index')->with('success', 'Password berhasil diganti.');
    }

    public function updateSla(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'sla_hours' => ['required', 'integer', 'between:1,168'],
        ], [
            'sla_hours.required' => 'Batas SLA wajib diisi.',
            'sla_hours.integer' => 'Batas SLA harus berupa angka.',
            'sla_hours.between' => 'Batas SLA harus antara 1 sampai 168 jam.',
        ]);

        try {
            Setting::set('sla_hours', $validated['sla_hours']);
            ActivityLogger::log('settings.updated', "Admin mengubah batas SLA menjadi {$validated['sla_hours']} jam");
        } catch (Throwable $e) {
            report($e);

            return back()->withInput()->with('error', 'Gagal menyimpan pengaturan SLA. Silakan coba lagi.');
        }

        return redirect()->route('admin.settings.index')->with('success', 'Batas SLA berhasil diperbarui.');
    }
}
