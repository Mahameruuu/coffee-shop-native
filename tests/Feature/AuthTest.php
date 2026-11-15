<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get(route('login'))->assertOk()->assertSee('Login');
    }

    public function test_login_berhasil_dengan_akun_seeder(): void
    {
        $this->post(route('login.attempt'), ['email' => 'owner@coffee.com', 'password' => 'owner123'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->owner());

        $this->get(route('dashboard'))->assertOk()->assertSee('Dashboard');
    }

    public function test_login_gagal_dengan_password_salah(): void
    {
        $this->from(route('login'))
            ->post(route('login.attempt'), ['email' => 'owner@coffee.com', 'password' => 'salah'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_logout(): void
    {
        $this->actingAs($this->kasirUser())->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_hak_akses_kasir(): void
    {
        $this->actingAs($this->kasirUser());

        // Kasir: POS, pesanan online, riwayat, serta master menu, stok, dan member.
        foreach (['dashboard', 'transaksi.create', 'transaksi.index', 'pesanan-online.index', 'menu.index', 'menu.create',
            'stok.index', 'stok.riwayat', 'member.index', 'member.create'] as $route) {
            $this->get(route($route))->assertOk();
        }

        // Khusus owner.
        foreach (['kasir.index', 'users.index'] as $route) {
            $this->get(route($route))->assertForbidden();
        }
        $this->get(route('laporan.show', 'harian'))->assertForbidden();
        $this->get(route('laporan.export', ['harian', 'pdf']))->assertForbidden();

        $this->get(route('dashboard'))->assertSee('Produk')->assertSee('Member')->assertDontSee('Laporan Penjualan');
    }

    public function test_hak_akses_owner(): void
    {
        $this->actingAs($this->owner());

        // Owner: menu, stok, riwayat transaksi, laporan, kasir, user.
        foreach (['dashboard', 'transaksi.index', 'menu.index', 'menu.create', 'stok.index', 'stok.riwayat',
            'kasir.index', 'kasir.create', 'users.index', 'users.create'] as $route) {
            $this->get(route($route))->assertOk();
        }
        $this->get(route('laporan.show', 'harian'))->assertOk();

        // Melayani pembeli dan member menjadi tugas kasir.
        foreach (['transaksi.create', 'pesanan-online.index', 'member.index'] as $route) {
            $this->get(route($route))->assertForbidden();
        }

        $this->get(route('dashboard'))->assertSee('Laporan Penjualan')->assertDontSee('Mulai Transaksi')->assertDontSee('Transaksi POS');
    }
}
