<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTransaksiRequest;
use App\Models\Kasir;
use App\Models\Member;
use App\Models\Menu;
use App\Models\Transaksi;
use App\Services\TransaksiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class TransaksiController extends Controller
{
    /** Riwayat transaksi (yang sudah dibayar) dengan filter No Bon, sumber, dan rentang tanggal. */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search'));
        $sumber = in_array($request->query('sumber'), [Transaksi::SUMBER_KASIR, Transaksi::SUMBER_ONLINE], true) ? $request->query('sumber') : '';
        $mulai = $this->tanggal($request->query('mulai'));
        $sampai = $this->tanggal($request->query('sampai'));

        $transaksi = Transaksi::terbayar()->with(['kasir', 'member', 'user'])
            ->when($search !== '', fn ($q) => $q->where('no_bon', 'like', "%{$search}%"))
            ->when($sumber !== '', fn ($q) => $q->where('sumber', $sumber))
            ->when($mulai, fn ($q) => $q->where('tanggal_waktu', '>=', $mulai->startOfDay()))
            ->when($sampai, fn ($q) => $q->where('tanggal_waktu', '<=', $sampai->endOfDay()))
            ->latest('tanggal_waktu')
            ->paginate(15)
            ->withQueryString();

        return view('transaksi.index', [
            'transaksi' => $transaksi,
            'search' => $search,
            'sumber' => $sumber,
            'mulai' => $request->query('mulai'),
            'sampai' => $request->query('sampai'),
        ]);
    }

    /** Halaman POS (kasir). */
    public function create(): View
    {
        $menus = Menu::aktif()->orderBy('nama_menu')->get();

        return view('transaksi.create', [
            'kasirs' => Kasir::orderBy('nama_kasir')->get(),
            'members' => Member::orderBy('nama_member')->get(),
            'menus' => $menus,
            // Data menu untuk keranjang di pos.js (dikunci berdasarkan id_menu).
            'dataMenu' => $menus->mapWithKeys(fn (Menu $m) => [$m->id_menu => [
                'id' => $m->id_menu,
                'nama' => $m->nama_menu,
                'harga' => (float) $m->harga,
                'stok' => $m->stok,
            ]]),
        ]);
    }

    public function store(StoreTransaksiRequest $request, TransaksiService $service): RedirectResponse
    {
        $transaksi = $service->simpan($request->validated(), $request->user());

        return redirect()
            ->route('transaksi.struk', $transaksi)
            ->with('success', "Transaksi {$transaksi->no_bon} berhasil disimpan.");
    }

    public function show(Transaksi $transaksi): View
    {
        $transaksi->load(['kasir', 'member', 'user', 'details.menu']);

        return view('transaksi.show', compact('transaksi'));
    }

    public function struk(Transaksi $transaksi): View
    {
        $transaksi->load(['kasir', 'member', 'user', 'details.menu']);

        return view('transaksi.struk', compact('transaksi'));
    }

    /** Tanggal dari filter (format Y-m-d); nilai tidak valid diabaikan. */
    private function tanggal(?string $nilai): ?Carbon
    {
        try {
            return $nilai ? Carbon::createFromFormat('!Y-m-d', $nilai) : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
