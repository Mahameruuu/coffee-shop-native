<?php

namespace Database\Seeders;

use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Data awal aplikasi (akun demo). Jalankan: php artisan migrate:fresh --seed
 * Untuk data presentasi, lihat PresentasiSeeder.
 *
 * Aman dijalankan berulang (php artisan db:seed): data yang sudah ada
 * dilewati, hanya data yang belum ada yang ditambahkan.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DataDasarSeeder::class); // akun owner + menu

        User::firstOrCreate(
            ['email' => 'kasir@coffee.com'],
            ['name' => 'Kasir Coffee', 'password' => 'kasir123', 'role' => User::ROLE_KASIR],
        );

        // Pelanggan lain bisa mendaftar sendiri lewat halaman /daftar.
        User::firstOrCreate(
            ['email' => 'pelanggan@coffee.com'],
            ['name' => 'Pelanggan Demo', 'password' => 'pelanggan123', 'role' => User::ROLE_PELANGGAN],
        )->pastikanMember(); // setiap pelanggan otomatis menjadi member

        foreach (['Rizky Pratama' => 10, 'Dewi Lestari' => 100] as $nama => $poin) {
            Member::firstOrCreate(['nama_member' => $nama], ['total_poin' => $poin]);
        }
    }
}
