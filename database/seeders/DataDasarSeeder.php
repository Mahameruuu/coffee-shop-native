<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\StokMutasi;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Data dasar yang selalu dibutuhkan: akun owner dan daftar menu beserta stok awal.
 * Dipanggil oleh DatabaseSeeder (data demo) dan PresentasiSeeder (data presentasi).
 */
class DataDasarSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::firstOrCreate(
            ['email' => 'owner@coffee.com'],
            ['name' => 'Owner Coffee', 'password' => 'owner123', 'role' => User::ROLE_OWNER],
        );

        $menus = [
            ['Espresso', 18000, 50],
            ['Americano', 22000, 50],
            ['Cappuccino', 25000, 40],
            ['Cafe Latte', 28000, 40],
            ['Croissant', 20000, 15],
        ];

        foreach ($menus as [$nama, $harga, $stok]) {
            $menu = Menu::firstOrCreate(
                ['nama_menu' => $nama],
                ['harga' => $harga, 'stok' => $stok, 'aktif' => true],
            );

            // Stok awal hanya dicatat untuk menu yang baru dibuat.
            if ($menu->wasRecentlyCreated) {
                StokMutasi::create([
                    'id_menu' => $menu->id_menu,
                    'id_user' => $owner->id,
                    'jenis' => 'masuk',
                    'jumlah' => $stok,
                    'stok_sebelum' => 0,
                    'stok_sesudah' => $stok,
                    'keterangan' => 'Stok awal',
                ]);
            }
        }
    }
}
