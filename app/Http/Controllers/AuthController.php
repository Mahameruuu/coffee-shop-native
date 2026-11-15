<?php

namespace App\Http\Controllers;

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
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials)) {
            return back()->withErrors(['email' => __('auth.failed')])->onlyInput('email');
        }

        // Session ID diganti setelah login untuk mencegah session fixation.
        $request->session()->regenerate();

        $sapaan = Auth::user()->isPelanggan() ? 'Selamat datang' : 'Selamat bekerja';

        return redirect()->intended(route('dashboard'))->with('success', "Login berhasil. {$sapaan}, ".Auth::user()->name.'!');
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    /** Pendaftaran mandiri hanya untuk role pelanggan. Akun owner/kasir dibuat owner di menu User. */
    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $user = User::create([...$data, 'role' => User::ROLE_PELANGGAN]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('pesan.index')->with('success', "Akun berhasil dibuat. Selamat datang, {$user->name}! Silakan pilih menu.");
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Logout berhasil.');
    }
}
