<?php

namespace App\Http\Controllers;

use App\Models\Member;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MemberController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search'));

        $members = Member::query()
            ->when($search !== '', fn ($q) => $q->where('nama_member', 'like', "%{$search}%"))
            ->withCount('transaksi')
            ->orderBy('nama_member')
            ->paginate(15)
            ->withQueryString();

        return view('member.index', compact('members', 'search'));
    }

    public function create(): View
    {
        return view('member.form', ['member' => new Member(['total_poin' => 0])]);
    }

    public function store(Request $request): RedirectResponse
    {
        Member::create($this->validated($request));

        return redirect()->route('member.index')->with('success', 'Data member berhasil ditambahkan.');
    }

    public function edit(Member $member): View
    {
        return view('member.form', compact('member'));
    }

    public function update(Request $request, Member $member): RedirectResponse
    {
        $member->update($this->validated($request));

        return redirect()->route('member.index')->with('success', 'Data member berhasil diperbarui.');
    }

    public function destroy(Member $member): RedirectResponse
    {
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
