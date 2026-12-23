<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\Transaksi;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Profil pelanggan: identitas akun dan tipe member (Silver/Gold) beserta poinnya. */
class ProfilController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        $member = $user->pastikanMember();

        $pesananTerbayar = Transaksi::online()->terbayar()->where('id_user', $user->id);

        return view('pelanggan.profil', [
            'user' => $user,
            'member' => $member,
            'poinGold' => Member::poinGold(),
            'jumlahPesanan' => (clone $pesananTerbayar)->count(),
            'totalBelanja' => (float) (clone $pesananTerbayar)->sum('total_bayar'),
            'rupiahPerPoin' => (int) config('coffeeshop.rupiah_per_poin'),
        ]);
    }
}
