<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    // Halaman registrasi mahasiswa
    public function showRegister()
    {
        return view('auth.register');
    }

    // Proses registrasi mahasiswa
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'npm' => 'required|string|max:50|unique:users,npm',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'npm' => $validated['npm'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => 'mahasiswa',
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect('/mahasiswa/dashboard')
            ->with('success', 'Registrasi berhasil!');
    }

    // Halaman login mahasiswa
    public function showStudentLogin()
    {
        return view('auth.login-mahasiswa');
    }

    // Halaman login dosen
    public function showLecturerLogin()
    {
        return view('auth.login-dosen');
    }

    // Proses login
    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
            'role' => 'required|in:mahasiswa,dosen',
        ]);

        if (Auth::attempt([
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => $validated['role'],
        ])) {

            $request->session()->regenerate();

            // Login mahasiswa
            if ($validated['role'] === 'mahasiswa') {
                return redirect('/mahasiswa/dashboard');
            }

            // Login dosen masuk ke dashboard dosen
            return redirect('/dosen/dashboard');
        }

        throw ValidationException::withMessages([
            'email' => 'Email, password, atau jenis akun tidak sesuai.',
        ]);
    }

    // Logout
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('success', 'Berhasil logout.');
    }
}
