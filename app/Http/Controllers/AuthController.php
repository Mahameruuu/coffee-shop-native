<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Login dibedakan menjadi dua halaman:
 *  - /login        : pelanggan (bisa daftar akun sendiri lewat /daftar)
 *  - /admin/login  : owner & kasir (akun kasir dibuat owner, tidak bisa daftar sendiri)
 * Akun yang login di halaman yang salah ditolak dan diarahkan ke halaman yang benar.
 */
class AuthController extends Controller
{
    public const LOGIN_PELANGGAN = 'pelanggan';

    public const LOGIN_STAF = 'staf';

    public function showLogin(): View
    {
        return view('auth.login', ['mode' => self::LOGIN_PELANGGAN]);
    }

    public function showLoginStaf(): View
    {
        return view('auth.login', ['mode' => self::LOGIN_STAF]);
    }

    public function login(Request $request): RedirectResponse
    {
        return $this->prosesLogin($request, self::LOGIN_PELANGGAN);
    }

    public function loginStaf(Request $request): RedirectResponse
    {
        return $this->prosesLogin($request, self::LOGIN_STAF);
    }

    private function prosesLogin(Request $request, string $mode): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::validate($credentials)) {
            return back()->withErrors(['email' => __('auth.failed')])->onlyInput('email');
        }

        // Cek halaman login sesuai role sebelum benar-benar login.
        $user = User::where('email', $credentials['email'])->first();
        if ($user->isPelanggan() !== ($mode === self::LOGIN_PELANGGAN)) {
            $pesan = $user->isPelanggan()
                ? 'Akun ini adalah akun pelanggan. Silakan login di halaman Login Pelanggan.'
                : 'Akun ini adalah akun owner/kasir. Silakan login di halaman Login Owner & Kasir.';

            return back()->withErrors(['email' => $pesan])->onlyInput('email');
        }

        Auth::login($user, false);

        // Session ID diganti setelah login untuk mencegah session fixation.
        $request->session()->regenerate();

        $sapaan = $user->isPelanggan() ? 'Selamat datang' : 'Selamat bekerja';

        return redirect()->intended(route('dashboard'))->with('success', "Login berhasil. {$sapaan}, {$user->name}!");
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    /** Pendaftaran mandiri hanya untuk role pelanggan. Akun kasir dibuat owner di menu Akun Kasir. */
    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $user = User::create([...$data, 'role' => User::ROLE_PELANGGAN]);
        $user->pastikanMember(); // pelanggan baru otomatis menjadi member Silver (0 poin)

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('pesan.index')->with('success', "Akun berhasil dibuat. Selamat datang, {$user->name}! Silakan pilih menu.");
    }

    public function logout(Request $request): RedirectResponse
    {
        // Kembali ke halaman login sesuai role.
        $halamanLogin = $request->user()?->isPelanggan() ? 'login' : 'admin.login';

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route($halamanLogin)->with('success', 'Logout berhasil.');
    }
}
