<?php

namespace App\Http\Controllers;

use App\Models\Transaksi;
use App\Services\PesananOnlineService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman kasir/owner untuk pesanan yang dibuat pelanggan dari HP masing-masing.
 * Kasir menyiapkan pesanan, lalu klik "Pesanan Selesai" saat siap diambil.
 */
class PesananOnlineController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->query('tab') === 'selesai' ? 'selesai' : 'diproses';

        $pesanan = Transaksi::online()
            ->with(['user', 'details.menu'])
            ->when($tab === 'diproses', fn ($q) => $q->where('status', Transaksi::STATUS_DIPROSES)->oldest('dibayar_pada'))
            ->when($tab === 'selesai', fn ($q) => $q->where('status', Transaksi::STATUS_SELESAI)
                ->where('selesai_pada', '>=', today()->startOfDay())
                ->latest('selesai_pada'))
            ->get();

        return view('pesanan-online.index', [
            'tab' => $tab,
            'pesanan' => $pesanan,
            'jumlahDiproses' => Transaksi::online()->where('status', Transaksi::STATUS_DIPROSES)->count(),
        ]);
    }

    public function selesai(Transaksi $transaksi, PesananOnlineService $service): RedirectResponse
    {
        $service->selesaikan($transaksi);

        return back()->with('success', "Pesanan {$transaksi->no_bon} ({$transaksi->namaPelanggan()}) ditandai selesai. Pelanggan akan melihat status Selesai.");
    }
}
