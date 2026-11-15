<?php

namespace App\Services;

use App\Models\Menu;
use App\Models\StokMutasi;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Semua perubahan stok lewat class ini supaya stok di tabel menu
 * selalu sama dengan riwayat di tabel stok_mutasi.
 */
class StokService
{
    /**
     * Perubahan stok manual oleh owner/kasir.
     *
     * - masuk       : stok + jumlah
     * - keluar      : stok - jumlah (tidak boleh melebihi stok)
     * - penyesuaian : stok diganti menjadi jumlah (hasil hitung fisik)
     */
    public function mutasiManual(Menu $menu, string $jenis, int $jumlah, User $user, ?string $keterangan = null): StokMutasi
    {
        return DB::transaction(function () use ($menu, $jenis, $jumlah, $user, $keterangan) {
            // Kunci baris menu agar tidak bentrok dengan transaksi yang berjalan bersamaan.
            $menu = Menu::whereKey($menu->getKey())->lockForUpdate()->firstOrFail();

            $perubahan = match ($jenis) {
                'masuk' => $jumlah,
                'keluar' => -$jumlah,
                'penyesuaian' => $jumlah - $menu->stok,
                default => throw ValidationException::withMessages(['jenis' => 'Jenis mutasi tidak valid.']),
            };

            if ($jenis === 'keluar' && $jumlah > $menu->stok) {
                throw ValidationException::withMessages([
                    'jumlah' => "Stok keluar melebihi stok tersedia ({$menu->stok}).",
                ]);
            }

            if ($jenis !== 'penyesuaian' && $jumlah <= 0) {
                throw ValidationException::withMessages(['jumlah' => 'Jumlah harus lebih dari 0.']);
            }

            return $this->catat($menu, $jenis, $perubahan, $user, null, $keterangan);
        });
    }

    /**
     * Mencatat perubahan stok dan memperbarui kolom stok menu.
     * Harus dipanggil di dalam DB::transaction dengan baris menu yang sudah dikunci.
     */
    public function catat(Menu $menu, string $jenis, int $perubahan, ?User $user, ?Transaksi $transaksi = null, ?string $keterangan = null): StokMutasi
    {
        $stokSebelum = $menu->stok;
        $stokSesudah = $stokSebelum + $perubahan;

        $menu->update(['stok' => $stokSesudah]);

        return StokMutasi::create([
            'id_menu' => $menu->id_menu,
            'id_transaksi' => $transaksi?->id_transaksi,
            'id_user' => $user?->id,
            'jenis' => $jenis,
            'jumlah' => $perubahan,
            'stok_sebelum' => $stokSebelum,
            'stok_sesudah' => $stokSesudah,
            'keterangan' => $keterangan,
        ]);
    }
}
