<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\Transaksi;
use App\Services\TransaksiService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman utama pelanggan: pilih menu, kelola keranjang, pilih metode bayar, lalu Pesan.
 */
class PesanController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $keranjang = $user->keranjang()->with('menu')->get()->sortBy('menu.nama_menu')->values();
        $subtotal = $keranjang->sum(fn ($item) => $item->subtotal());

        return view('pelanggan.pesan', [
            'menus' => Menu::aktif()->orderBy('nama_menu')->get(),
            'keranjang' => $keranjang,
            'qtyDiKeranjang' => $keranjang->pluck('qty', 'id_menu'),
            'ringkasan' => TransaksiService::hitungRingkasan($subtotal, 0, 0, false),
            'adaMasalah' => $keranjang->contains(fn ($item) => $item->masalah() !== null),
            // Pesanan yang masih berjalan ditampilkan sebagai pengingat di atas halaman.
            'pesananBerjalan' => $user->pesananOnline()
                ->whereIn('status', [Transaksi::STATUS_MENUNGGU, Transaksi::STATUS_DIPROSES])
                ->latest('tanggal_waktu')
                ->get(),
        ]);
    }
}
