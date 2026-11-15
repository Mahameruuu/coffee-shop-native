<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\StokMutasi;
use App\Services\StokService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Pengelolaan stok oleh owner dan kasir: stok masuk, stok keluar, penyesuaian, dan riwayat.
 * Pengurangan stok karena penjualan dilakukan otomatis oleh TransaksiService.
 */
class StokController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search'));

        $menus = Menu::query()
            ->when($search !== '', fn ($q) => $q->where('nama_menu', 'like', "%{$search}%"))
            ->orderBy('stok')
            ->orderBy('nama_menu')
            ->paginate(20)
            ->withQueryString();

        return view('stok.index', compact('menus', 'search'));
    }

    public function create(Menu $menu): View
    {
        return view('stok.form', [
            'menu' => $menu,
            'jenisManual' => array_diff_key(StokMutasi::JENIS, ['penjualan' => true]),
        ]);
    }

    public function store(Request $request, Menu $menu, StokService $stokService): RedirectResponse
    {
        $data = $request->validate([
            'jenis' => ['required', Rule::in(['masuk', 'keluar', 'penyesuaian'])],
            'jumlah' => ['required', 'integer', 'min:0', 'max:100000'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $mutasi = $stokService->mutasiManual($menu, $data['jenis'], (int) $data['jumlah'], $request->user(), $data['keterangan'] ?? null);

        return redirect()->route('stok.index')->with(
            'success',
            "Stok {$menu->nama_menu} diperbarui: {$mutasi->stok_sebelum} → {$mutasi->stok_sesudah}."
        );
    }

    public function riwayat(Request $request): View
    {
        $idMenu = $request->integer('menu') ?: null;
        $jenis = $request->query('jenis');

        $mutasi = StokMutasi::with(['menu', 'user', 'transaksi'])
            ->when($idMenu, fn ($q) => $q->where('id_menu', $idMenu))
            ->when(array_key_exists((string) $jenis, StokMutasi::JENIS), fn ($q) => $q->where('jenis', $jenis))
            ->latest('id_mutasi')
            ->paginate(25)
            ->withQueryString();

        return view('stok.riwayat', [
            'mutasi' => $mutasi,
            'menus' => Menu::orderBy('nama_menu')->get(['id_menu', 'nama_menu']),
            'idMenu' => $idMenu,
            'jenis' => $jenis,
        ]);
    }
}
