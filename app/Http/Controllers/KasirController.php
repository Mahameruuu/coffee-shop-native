<?php

namespace App\Http\Controllers;

use App\Models\Kasir;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KasirController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search'));

        $kasirs = Kasir::query()
            ->when($search !== '', fn ($q) => $q->where('nama_kasir', 'like', "%{$search}%"))
            ->withCount('transaksi')
            ->orderBy('nama_kasir')
            ->paginate(15)
            ->withQueryString();

        return view('kasir.index', compact('kasirs', 'search'));
    }

    public function create(): View
    {
        return view('kasir.form', ['kasir' => new Kasir]);
    }

    public function store(Request $request): RedirectResponse
    {
        Kasir::create($this->validated($request));

        return redirect()->route('kasir.index')->with('success', 'Data kasir berhasil ditambahkan.');
    }

    public function edit(Kasir $kasir): View
    {
        return view('kasir.form', compact('kasir'));
    }

    public function update(Request $request, Kasir $kasir): RedirectResponse
    {
        $kasir->update($this->validated($request));

        return redirect()->route('kasir.index')->with('success', 'Data kasir berhasil diperbarui.');
    }

    public function destroy(Kasir $kasir): RedirectResponse
    {
        if ($kasir->transaksi()->exists()) {
            return back()->with('error', 'Kasir tidak dapat dihapus karena sudah memiliki transaksi.');
        }

        $kasir->delete();

        return redirect()->route('kasir.index')->with('success', 'Data kasir berhasil dihapus.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'nama_kasir' => ['required', 'string', 'max:100'],
            'id_cabang' => ['nullable', 'integer', 'min:1'],
        ]);
    }
}
