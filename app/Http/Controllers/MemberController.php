<?php

namespace App\Http\Controllers;

use App\Models\Member;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MemberController extends Controller
{
    /** Daftar member per tipe (Gold / Silver). Dibuka kasir dan owner (owner hanya melihat). */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search'));
        $tipe = array_key_exists($request->query('tipe'), Member::TIPE) ? $request->query('tipe') : Member::TIPE_GOLD;

        $cari = fn ($q) => $q->when($search !== '', fn ($q) => $q->where('nama_member', 'like', "%{$search}%"));

        $members = Member::filterTipe($tipe)
            ->tap($cari)
            ->with('user')
            ->withCount(['transaksi' => fn ($q) => $q->terbayar()])
            ->orderByDesc('total_poin')
            ->orderBy('nama_member')
            ->paginate(15)
            ->withQueryString();

        // Jumlah member per tipe untuk label tab filter.
        $jumlah = collect(Member::TIPE)->map(fn ($label, $kode) => Member::filterTipe($kode)->tap($cari)->count());

        return view('member.index', compact('members', 'search', 'tipe', 'jumlah'));
    }

    public function create(): View
    {
        return view('member.form', ['member' => new Member(['total_poin' => 0])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $member = Member::create($this->validated($request));

        return redirect()->route('member.index', ['tipe' => $member->tipe()])
            ->with('success', "Member {$member->nama_member} berhasil ditambahkan sebagai member {$member->labelTipe()}.");
    }

    public function edit(Member $member): View
    {
        return view('member.form', compact('member'));
    }

    public function update(Request $request, Member $member): RedirectResponse
    {
        $member->update($this->validated($request));

        return redirect()->route('member.index', ['tipe' => $member->tipe()])->with('success', 'Data member berhasil diperbarui.');
    }

    public function destroy(Member $member): RedirectResponse
    {
        if ($member->id_user) {
            return back()->with('error', 'Member ini milik akun pelanggan (daftar online), jadi tidak dapat dihapus.');
        }

        // Member yang sudah bertransaksi tidak dihapus agar riwayat & laporan tetap utuh.
        if ($member->transaksi()->exists()) {
            return back()->with('error', 'Member tidak dapat dihapus karena sudah memiliki riwayat transaksi.');
        }

        $member->delete();

        return redirect()->route('member.index')->with('success', 'Data member berhasil dihapus.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'nama_member' => ['required', 'string', 'max:100'],
            'total_poin' => ['required', 'integer', 'min:0'],
        ]);
    }
}
