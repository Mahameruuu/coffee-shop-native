<?php

namespace Tests;

use App\Models\Kasir;
use App\Models\Menu;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function owner(): User
    {
        return User::where('role', User::ROLE_OWNER)->firstOrFail();
    }

    protected function kasirUser(): User
    {
        return User::where('role', User::ROLE_KASIR)->firstOrFail();
    }

    protected function pelanggan(): User
    {
        return User::where('role', User::ROLE_PELANGGAN)->firstOrFail();
    }

    protected function menu(string $nama): Menu
    {
        return Menu::where('nama_menu', $nama)->firstOrFail();
    }

    /** Data form POS yang valid; bisa ditimpa per pengujian. */
    protected function dataTransaksi(array $timpa = []): array
    {
        return array_replace([
            'id_kasir' => Kasir::first()->id_kasir,
            'id_member' => null,
            'voucher' => 0,
            'uang_tunai' => 100000,
            'items' => [
                ['id_menu' => $this->menu('Cappuccino')->id_menu, 'qty' => 2, 'diskon' => 0],
            ],
        ], $timpa);
    }
}
