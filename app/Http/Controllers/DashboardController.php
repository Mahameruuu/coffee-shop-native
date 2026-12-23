<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\Transaksi;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View|RedirectResponse
    {
        // Pelanggan tidak memakai dashboard; langsung ke halaman pesan menu.
        if (auth()->user()->isPelanggan()) {
            return redirect()->route('pesan.index');
        }

        $hariIni = Transaksi::terbayar()->whereBetween('tanggal_waktu', [today()->startOfDay(), today()->endOfDay()]);

        $data = [
            'transaksiHariIni' => (clone $hariIni)->count(),
            'pendapatanHariIni' => (float) (clone $hariIni)->sum('total_bayar'),
            'transaksiTerbaru' => Transaksi::terbayar()->with(['member', 'user'])->latest('tanggal_waktu')->limit(5)->get(),
        ];

        if (auth()->user()->isOwner()) {
            $data['pendapatanBulanIni'] = (float) Transaksi::terbayar()->whereBetween('tanggal_waktu', [now()->startOfMonth(), now()->endOfMonth()])->sum('total_bayar');
        } else {
            // Stok dikelola kasir, jadi hanya kasir yang melihat pesanan online & stok menipis.
            $data['pesananOnlineDiproses'] = Transaksi::online()->where('status', Transaksi::STATUS_DIPROSES)->count();
            $data['stokMenipis'] = Menu::aktif()->where('stok', '<=', config('coffeeshop.stok_minimum'))->orderBy('stok')->get();
        }

        return view('dashboard', $data);
    }
}
