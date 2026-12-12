<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $inputKey = $request->has('login') ? 'login' : 'email';

        $validated = $request->validate([
            $inputKey => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $identifier = trim($validated[$inputKey]);
        $credentialField = filter_var($identifier, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        $credentials = [
            $credentialField => $credentialField === 'username' ? strtolower($identifier) : $identifier,
            'password' => $validated['password'],
        ];

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $user = Auth::user();

            if ($user->status === UserStatus::SUSPENDED) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors([
                    $inputKey => 'Akun Anda sedang dinonaktifkan. Silakan hubungi administrator.',
                ])->onlyInput($inputKey);
            }

            $request->session()->regenerate();

            if ($user->role === UserRole::ADMIN) {
                return redirect()->intended('/admin/dashboard');
            }

            return redirect()->intended(route('user.dashboard'));
        }

        return back()->withErrors([
            $inputKey => 'Email/username atau kata sandi yang Anda masukkan salah.',
        ])->onlyInput($inputKey);
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        if ($request->filled('username')) {
            $request->merge(['username' => strtolower(trim((string) $request->input('username')))]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:191'],
            'username' => ['nullable', 'string', 'min:3', 'max:50', 'alpha_dash', 'unique:users,username'],
            'email' => ['required', 'string', 'email', 'max:191', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'username' => $validated['username'] ?? null,
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'password' => $validated['password'],
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('user.dashboard')->with('success', 'Registrasi berhasil! Selamat datang di Balikin.id.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('success', 'Anda telah berhasil keluar.');
    }
}
