<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Services\StokService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search'));

        $menus = Menu::query()
            ->when($search !== '', fn ($q) => $q->where('nama_menu', 'like', "%{$search}%"))
            ->orderByDesc('aktif')
            ->orderBy('nama_menu')
            ->paginate(15)
            ->withQueryString();

        return view('menu.index', compact('menus', 'search'));
    }

    public function create(): View
    {
        return view('menu.form', ['menu' => new Menu(['aktif' => true])]);
    }

    public function store(Request $request, StokService $stokService): RedirectResponse
    {
        $data = $request->validate([
            ...$this->rules(),
            'stok_awal' => ['required', 'integer', 'min:0'],
        ]);

        DB::transaction(function () use ($data, $request, $stokService) {
            $menu = Menu::create([
                'nama_menu' => $data['nama_menu'],
                'harga' => $data['harga'],
                'aktif' => $request->boolean('aktif'),
                'stok' => 0,
            ]);

            // Stok awal dicatat sebagai stok masuk supaya tercatat di riwayat stok.
            if ($data['stok_awal'] > 0) {
                $stokService->catat($menu, 'masuk', (int) $data['stok_awal'], $request->user(), null, 'Stok awal');
            }
        });

        return redirect()->route('menu.index')->with('success', 'Menu berhasil ditambahkan.');
    }

    public function edit(Menu $menu): View
    {
        return view('menu.form', compact('menu'));
    }

    public function update(Request $request, Menu $menu): RedirectResponse
    {
        $data = $request->validate($this->rules());

        // Stok tidak diubah di sini, melainkan lewat menu Stok (agar tercatat riwayatnya).
        $menu->update([...$data, 'aktif' => $request->boolean('aktif')]);

        return redirect()->route('menu.index')->with('success', 'Menu berhasil diperbarui.');
    }

    public function destroy(Menu $menu): RedirectResponse
    {
        if ($menu->detailTransaksi()->exists()) {
            return back()->with('error', "Menu {$menu->nama_menu} sudah pernah terjual sehingga tidak dapat dihapus. Nonaktifkan saja agar tidak tampil di POS.");
        }

        $menu->delete();

        return redirect()->route('menu.index')->with('success', 'Menu berhasil dihapus.');
    }

    /** Mengaktifkan / menonaktifkan menu di POS. */
    public function toggleAktif(Menu $menu): RedirectResponse
    {
        $menu->update(['aktif' => ! $menu->aktif]);

        return back()->with('success', "Menu {$menu->nama_menu} ".($menu->aktif ? 'diaktifkan.' : 'dinonaktifkan.'));
    }

    private function rules(): array
    {
        return [
            'nama_menu' => ['required', 'string', 'max:150'],
            'harga' => ['required', 'numeric', 'min:0', 'max:9999999999'],
        ];
    }
}
