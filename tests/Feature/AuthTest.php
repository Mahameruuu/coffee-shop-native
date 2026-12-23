<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_tamu_diarahkan_ke_halaman_login_yang_sesuai(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get(route('pesan.index'))->assertRedirect(route('login'));
        $this->get(route('transaksi.index'))->assertRedirect(route('admin.login'));
        $this->get(route('laporan.show', 'harian'))->assertRedirect(route('admin.login'));

        // Login pelanggan punya link Daftar; login owner & kasir tidak.
        $this->get(route('login'))->assertOk()->assertDontSee('Login Pelanggan')->assertSee(route('register'))->assertDontSee(route('admin.login'));
        $this->get(route('admin.login'))->assertOk()->assertSee('Login Pengelola')->assertSee('Akun kasir dibuat dan dikelola oleh Owner.')->assertDontSee('Login Owner')->assertDontSee(route('register'))->assertDontSee('Login sebagai pelanggan');
    }

    public function test_login_dipisah_berdasarkan_role(): void
    {
        // Owner/kasir tidak bisa login di halaman pelanggan, begitu juga sebaliknya.
        $this->from(route('login'))->post(route('login.attempt'), ['email' => 'owner@coffee.com', 'password' => 'owner123'])
            ->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->from(route('admin.login'))->post(route('admin.login.attempt'), ['email' => 'pelanggan@coffee.com', 'password' => 'pelanggan123'])
            ->assertRedirect(route('admin.login'))->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('login.attempt'), ['email' => 'pelanggan@coffee.com', 'password' => 'pelanggan123'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->pelanggan());

        // Logout kembali ke halaman login masing-masing.
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->actingAs($this->kasirUser())->post(route('logout'))->assertRedirect(route('admin.login'));
    }

    public function test_login_berhasil_dengan_akun_seeder(): void
    {
        $this->post(route('admin.login.attempt'), ['email' => 'owner@coffee.com', 'password' => 'owner123'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->owner());

        $this->get(route('dashboard'))->assertOk()->assertSee('Dashboard');
    }

    public function test_halaman_login_tidak_menampilkan_akun_demo(): void
    {
        $this->get(route('login'))->assertOk()
            ->assertDontSee('Akun demo')->assertDontSee('owner@coffee.com')->assertDontSee('owner123');
    }

    public function test_login_gagal_dengan_password_salah(): void
    {
        $this->from(route('admin.login'))
            ->post(route('admin.login.attempt'), ['email' => 'owner@coffee.com', 'password' => 'salah'])
            ->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_logout(): void
    {
        $this->actingAs($this->kasirUser())->post(route('logout'))->assertRedirect(route('admin.login'));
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
        foreach (['akun-kasir.index'] as $route) {
            $this->get(route($route))->assertForbidden();
        }
        $this->get(route('laporan.show', 'harian'))->assertForbidden();
        $this->get(route('laporan.export', ['harian', 'pdf']))->assertForbidden();

        $this->get(route('dashboard'))->assertSee('Produk')->assertSee('Member')->assertDontSee('Laporan Penjualan');
    }

    public function test_hak_akses_owner(): void
    {
        $this->actingAs($this->owner());

        // Owner: dashboard, riwayat transaksi, laporan, dan kasir.
        foreach (['dashboard', 'transaksi.index', 'member.index', 'akun-kasir.index', 'akun-kasir.create'] as $route) {
            $this->get(route($route))->assertOk();
        }
        $this->get(route('laporan.show', 'harian'))->assertOk();

        // Melayani pembeli, menu, stok, dan member menjadi tugas kasir.
        foreach (['transaksi.create', 'pesanan-online.index', 'member.create', 'menu.index', 'menu.create',
            'stok.index', 'stok.riwayat'] as $route) {
            $this->get(route($route))->assertForbidden();
        }

        $this->get(route('dashboard'))->assertSee('Laporan Penjualan')->assertSee('Akun Kasir')
            ->assertDontSee('Mulai Transaksi')->assertDontSee(route('transaksi.create'))->assertDontSee('Stok Menipis');
    }
}
