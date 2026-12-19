<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class AdminAuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check() && Auth::user()->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        return view('auth.admin-login');
    }

    /**
     * Proses login admin.
     * - Mendukung identifier berupa Email, NIM, atau NIP.
     * - Rate limiter dasar untuk mencegah brute force (5 percobaan / 60 detik).
     */
    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'identifier' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ], [
            'identifier.required' => 'Email/NIM/NIP wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $identifier = trim($validated['identifier']);
        $throttleKey = Str::lower($identifier).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'identifier' => "Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        try {
            $user = User::query()
                ->where(function ($query) use ($identifier) {
                    $query->where('email', $identifier)
                        ->orWhere('npm', $identifier)
                        ->orWhere('nip', $identifier);
                })
                ->first();

            // Hanya admin aktif dengan password benar yang boleh masuk lewat halaman ini.
            if (! $user || ! $user->isAdmin() || ! $user->isActive() || ! Hash::check($validated['password'], $user->password)) {
                RateLimiter::hit($throttleKey, 60);

                throw ValidationException::withMessages([
                    'identifier' => 'Email/NIM/NIP atau password salah.',
                ]);
            }

            RateLimiter::clear($throttleKey);
            Auth::login($user);
            $request->session()->regenerate();

            ActivityLogger::log('login', 'Admin masuk ke sistem');
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);

            throw ValidationException::withMessages([
                'identifier' => 'Terjadi kesalahan saat login. Silakan coba lagi.',
            ]);
        }

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        ActivityLogger::log('logout', 'Admin keluar dari sistem');

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda berhasil keluar.');
    }
}
