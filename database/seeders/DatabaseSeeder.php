<?php

namespace Database\Seeders;

use App\Models\Kasir;
use App\Models\Member;
use App\Models\Menu;
use App\Models\StokMutasi;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Data awal aplikasi. Jalankan: php artisan migrate:fresh --seed
 *
 * Aman dijalankan berulang (php artisan db:seed): data yang sudah ada
 * dilewati, hanya data yang belum ada yang ditambahkan.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::firstOrCreate(
            ['email' => 'owner@coffee.com'],
            ['name' => 'Owner Coffee', 'password' => 'owner123', 'role' => User::ROLE_OWNER],
        );

        User::firstOrCreate(
            ['email' => 'kasir@coffee.com'],
            ['name' => 'Kasir Coffee', 'password' => 'kasir123', 'role' => User::ROLE_KASIR],
        );

        // Pelanggan lain bisa mendaftar sendiri lewat halaman /daftar.
        User::firstOrCreate(
            ['email' => 'pelanggan@coffee.com'],
            ['name' => 'Pelanggan Demo', 'password' => 'pelanggan123', 'role' => User::ROLE_PELANGGAN],
        );

        foreach (['Kasir Pagi', 'Kasir Sore'] as $nama) {
            Kasir::firstOrCreate(['nama_kasir' => $nama], ['id_cabang' => 1]);
        }

        foreach (['Member Umum' => 10, 'Member Gold' => 100] as $nama => $poin) {
            Member::firstOrCreate(['nama_member' => $nama], ['total_poin' => $poin]);
        }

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
