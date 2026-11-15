<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\Keranjang;
use App\Models\Menu;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * CRUD item keranjang pelanggan:
 * tambah (store), ubah jumlah (update), hapus (destroy). Daftarnya tampil di halaman Pesan.
 */
class KeranjangController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'id_menu' => ['required', 'integer', Rule::exists('menu', 'id_menu')->where('aktif', true)],
            'qty' => ['nullable', 'integer', 'min:1', 'max:100'],
        ], [
            'id_menu.exists' => 'Menu tidak tersedia.',
        ]);

        $menu = Menu::findOrFail($data['id_menu']);
        $item = Keranjang::firstOrNew(['id_user' => $request->user()->id, 'id_menu' => $menu->id_menu]);
        $qtyBaru = ($item->exists ? $item->qty : 0) + ($data['qty'] ?? 1);

        if ($qtyBaru > $menu->stok) {
            return back()->with('error', $menu->stok === 0
                ? "Maaf, {$menu->nama_menu} sedang habis."
                : "Stok {$menu->nama_menu} hanya {$menu->stok}.");
        }

        try {
            $item->fill(['qty' => $qtyBaru])->save();
        } catch (UniqueConstraintViolationException) {
            // Tombol tertekan dua kali bersamaan: item sudah masuk dari klik pertama.
        }

        return redirect()->to(route('pesan.index').'#menu-'.$menu->id_menu)
            ->with('success', "{$menu->nama_menu} ditambahkan ke keranjang.");
    }

    public function update(Request $request, Keranjang $keranjang): RedirectResponse
    {
        $this->pastikanMilik($request, $keranjang);

        $data = $request->validate(['qty' => ['required', 'integer', 'min:1', 'max:100']]);
        $menu = $keranjang->menu;

        // Menambah jumlah tidak boleh melebihi stok; mengurangi selalu boleh.
        if ($data['qty'] > $keranjang->qty && $data['qty'] > $menu->stok) {
            return back()->with('error', "Stok {$menu->nama_menu} hanya {$menu->stok}.");
        }

        $keranjang->update(['qty' => $data['qty']]);

        return redirect()->to(route('pesan.index').'#keranjang')
            ->with('success', "Jumlah {$menu->nama_menu} diubah menjadi {$data['qty']}.");
    }

    public function destroy(Request $request, Keranjang $keranjang): RedirectResponse
    {
        $this->pastikanMilik($request, $keranjang);

        $keranjang->delete();

        return redirect()->to(route('pesan.index').'#keranjang')
            ->with('success', "{$keranjang->menu->nama_menu} dihapus dari keranjang.");
    }

    /** Pelanggan hanya boleh mengubah keranjangnya sendiri. */
    private function pastikanMilik(Request $request, Keranjang $keranjang): void
    {
        abort_unless((int) $keranjang->id_user === (int) $request->user()->id, 404);
    }
}
