<?php

namespace App\Http\Controllers;

use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Akun Kasir: owner menambah, mengubah, dan menghapus akun login kasir (anak buahnya).
 * Halaman ini hanya mengelola user ber-role kasir; akun owner & pelanggan tidak bisa diubah di sini.
 */
class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search'));

        $users = User::where('role', User::ROLE_KASIR)
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('users.index', compact('users', 'search'));
    }

    public function create(): View
    {
        return view('users.form', ['user' => new User]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        // Role selalu kasir, apa pun yang dikirim dari form.
        User::create([...$data, 'role' => User::ROLE_KASIR]);

        return redirect()->route('akun-kasir.index')->with('success', 'Akun kasir berhasil ditambahkan.');
    }

    public function edit(User $user): View
    {
        $this->pastikanKasir($user);

        return view('users.form', compact('user'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->pastikanKasir($user);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ]);

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->update($data);

        return redirect()->route('akun-kasir.index')->with('success', 'Akun kasir berhasil diperbarui.');
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->pastikanKasir($user);

        // Nama kasir di riwayat/struk diambil dari akun ini, jadi akun yang sudah bertransaksi tidak dihapus.
        if (Transaksi::where('id_user', $user->id)->exists()) {
            return back()->with('error', 'Akun kasir tidak dapat dihapus karena sudah memiliki transaksi.');
        }

        $user->delete();

        return redirect()->route('akun-kasir.index')->with('success', 'Akun kasir berhasil dihapus.');
    }

    /** Owner hanya boleh mengelola akun kasir. */
    private function pastikanKasir(User $user): void
    {
        abort_unless($user->role === User::ROLE_KASIR, 404);
    }
}
