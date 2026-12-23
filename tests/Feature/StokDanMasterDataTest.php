<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\Menu;
use App\Models\StokMutasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StokDanMasterDataTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        // Menu & stok dikelola kasir.
        $this->actingAs($this->kasirUser());
    }

    // ---------- Stok ----------

    public function test_stok_masuk_keluar_dan_penyesuaian(): void
    {
        $menu = $this->menu('Croissant'); // stok awal 15

        $this->post(route('stok.store', $menu), ['jenis' => 'masuk', 'jumlah' => 10, 'keterangan' => 'Belanja'])
            ->assertRedirect(route('stok.index'));
        $this->assertSame(25, $menu->fresh()->stok);

        $this->post(route('stok.store', $menu), ['jenis' => 'keluar', 'jumlah' => 5]);
        $this->assertSame(20, $menu->fresh()->stok);

        $this->post(route('stok.store', $menu), ['jenis' => 'penyesuaian', 'jumlah' => 18]);
        $this->assertSame(18, $menu->fresh()->stok);

        // Riwayat: stok awal (+15), masuk (+10), keluar (-5), penyesuaian (20 -> 18 = -2)
        $this->assertSame([15, 10, -5, -2], StokMutasi::where('id_menu', $menu->id_menu)
            ->orderBy('id_mutasi')->pluck('jumlah')->all());

        $this->get(route('stok.riwayat', ['menu' => $menu->id_menu]))->assertOk()->assertSee('Belanja');
    }

    public function test_stok_keluar_tidak_boleh_melebihi_stok(): void
    {
        $menu = $this->menu('Croissant');

        $this->post(route('stok.store', $menu), ['jenis' => 'keluar', 'jumlah' => 99])->assertSessionHasErrors('jumlah');
        $this->post(route('stok.store', $menu), ['jenis' => 'masuk', 'jumlah' => -3])->assertSessionHasErrors('jumlah');
        $this->post(route('stok.store', $menu), ['jenis' => 'penjualan', 'jumlah' => 1])->assertSessionHasErrors('jenis');
        $this->assertSame(15, $menu->fresh()->stok);
    }

    // ---------- Menu ----------

    public function test_tambah_menu_dengan_stok_awal(): void
    {
        $this->post(route('menu.store'), ['nama_menu' => 'Matcha Latte', 'harga' => 30000, 'stok_awal' => 12, 'aktif' => '1'])
            ->assertRedirect(route('menu.index'));

        $menu = $this->menu('Matcha Latte');
        $this->assertSame(12, $menu->stok);
        $this->assertTrue($menu->aktif);
        $this->assertDatabaseHas('stok_mutasi', ['id_menu' => $menu->id_menu, 'jenis' => 'masuk', 'jumlah' => 12]);
    }

    public function test_edit_menu_tidak_mengubah_stok_dan_harga_tidak_boleh_negatif(): void
    {
        $menu = $this->menu('Espresso');

        $this->put(route('menu.update', $menu), ['nama_menu' => 'Espresso Single', 'harga' => 19000, 'aktif' => '0', 'stok' => 999]);
        $menu->refresh();
        $this->assertSame('Espresso Single', $menu->nama_menu);
        $this->assertFalse($menu->aktif);
        $this->assertSame(50, $menu->stok);

        $this->put(route('menu.update', $menu), ['nama_menu' => 'X', 'harga' => -1])->assertSessionHasErrors('harga');
    }

    public function test_menu_yang_pernah_terjual_tidak_bisa_dihapus(): void
    {
        $this->post(route('transaksi.store'), $this->dataTransaksi());
        $menu = $this->menu('Cappuccino');

        $this->delete(route('menu.destroy', $menu))->assertSessionHas('error');
        $this->assertModelExists($menu);

        $this->patch(route('menu.status', $menu));
        $this->assertFalse($menu->fresh()->aktif);

        $baru = Menu::create(['nama_menu' => 'Teh', 'harga' => 10000]);
        $this->delete(route('menu.destroy', $baru))->assertSessionHas('success');
        $this->assertModelMissing($baru);
    }

    // ---------- Member & Kasir ----------

    public function test_crud_member_dan_poin_tidak_boleh_negatif(): void
    {
        // Member dikelola kasir.
        $this->actingAs($this->kasirUser());
        $this->post(route('member.store'), ['nama_member' => 'Budi', 'total_poin' => 0])->assertRedirect(route('member.index', ['tipe' => 'silver']));
        $budi = Member::where('nama_member', 'Budi')->firstOrFail();

        $this->put(route('member.update', $budi), ['nama_member' => 'Budi S', 'total_poin' => -5])->assertSessionHasErrors('total_poin');
        $this->put(route('member.update', $budi), ['nama_member' => 'Budi S', 'total_poin' => 7]);
        $this->assertSame(7, $budi->fresh()->total_poin);

        $this->delete(route('member.destroy', $budi))->assertSessionHas('success');
        $this->assertModelMissing($budi);
    }

    public function test_daftar_member_difilter_gold_dan_silver(): void
    {
        // Seeder: Rizky Pratama (10 poin) = Silver, Dewi Lestari (100 poin) = Gold.
        Member::create(['nama_member' => 'Sari', 'total_poin' => 99]);
        Member::create(['nama_member' => 'Andi', 'total_poin' => 250]);
        $this->actingAs($this->kasirUser());

        // Default tab Gold.
        $this->get(route('member.index'))->assertOk()
            ->assertSeeInOrder(['Andi', 'Dewi Lestari'])           // urut poin terbanyak
            ->assertDontSee('Sari')->assertDontSee('Rizky Pratama');

        $this->get(route('member.index', ['tipe' => 'silver']))->assertOk()
            ->assertSee('Sari')->assertSee('1 poin lagi ke Gold')->assertSee('Rizky Pratama')
            ->assertDontSee('Andi');

        // Pencarian tetap di dalam tipe yang dipilih; tipe tidak dikenal kembali ke Gold.
        $this->get(route('member.index', ['tipe' => 'silver', 'search' => 'sar']))->assertSee('Sari')->assertDontSee('Rizky Pratama');
        $this->get(route('member.index', ['tipe' => 'platinum']))->assertOk()->assertSee('Andi')->assertDontSee('Sari');

        // Naik ke Gold otomatis begitu poin mencapai batas.
        $sari = Member::where('nama_member', 'Sari')->first();
        $sari->increment('total_poin');
        $this->assertSame('gold', $sari->fresh()->tipe());
    }

    public function test_owner_hanya_bisa_melihat_daftar_member(): void
    {
        $member = Member::first();
        $this->actingAs($this->owner());

        $this->get(route('member.index', ['tipe' => 'silver']))->assertOk()
            ->assertSee('Rizky Pratama')->assertDontSee('Tambah Member')->assertDontSee(route('member.edit', $member));
        $this->get(route('member.create'))->assertForbidden();
        $this->post(route('member.store'), ['nama_member' => 'X', 'total_poin' => 0])->assertForbidden();
        $this->delete(route('member.destroy', $member))->assertForbidden();
    }

    public function test_member_dan_akun_kasir_yang_punya_transaksi_tidak_bisa_dihapus(): void
    {
        $member = Member::first();
        $kasir = $this->kasirUser();
        $this->actingAs($kasir);
        $this->post(route('transaksi.store'), $this->dataTransaksi(['id_member' => $member->id_member]));
        $this->delete(route('member.destroy', $member))->assertSessionHas('error');

        $this->actingAs($this->owner());
        $this->delete(route('akun-kasir.destroy', $kasir))->assertSessionHas('error');
        $this->assertModelExists($member);
        $this->assertModelExists($kasir);
    }

    public function test_kasir_bisa_mengelola_menu_dan_stok(): void
    {
        $this->actingAs($this->kasirUser());

        $this->post(route('menu.store'), ['nama_menu' => 'Kopi Susu', 'harga' => 20000, 'stok_awal' => 10, 'aktif' => '1'])
            ->assertRedirect(route('menu.index'));
        $menu = $this->menu('Kopi Susu');
        $this->assertSame(10, $menu->stok);

        $this->put(route('menu.update', $menu), ['nama_menu' => 'Kopi Susu Gula Aren', 'harga' => 22000, 'aktif' => '1'])
            ->assertRedirect(route('menu.index'));
        $this->post(route('stok.store', $menu), ['jenis' => 'masuk', 'jumlah' => 5])->assertRedirect(route('stok.index'));
        $this->assertSame(15, $menu->fresh()->stok);
        $this->assertSame($this->kasirUser()->id, StokMutasi::latest('id_mutasi')->first()->id_user);

        $this->delete(route('menu.destroy', $menu))->assertSessionHas('success');
    }

    // ---------- Akun Kasir (dikelola owner) ----------

    public function test_owner_menambah_dan_mengedit_akun_kasir(): void
    {
        $this->actingAs($this->owner());

        $this->post(route('akun-kasir.store'), [
            'name' => 'Kasir Baru', 'email' => 'baru@coffee.com', 'role' => 'owner', // role diabaikan
            'password' => 'rahasia1', 'password_confirmation' => 'rahasia1',
        ])->assertRedirect(route('akun-kasir.index'));

        $this->post(route('akun-kasir.store'), [
            'name' => 'Dobel', 'email' => 'baru@coffee.com',
            'password' => 'rahasia1', 'password_confirmation' => 'rahasia1',
        ])->assertSessionHasErrors('email');

        $user = User::where('email', 'baru@coffee.com')->firstOrFail();
        $this->assertSame(User::ROLE_KASIR, $user->role);

        $passwordLama = $user->password;
        $this->put(route('akun-kasir.update', $user), ['name' => 'Kasir Baru 2', 'email' => 'baru@coffee.com', 'role' => 'owner', 'password' => '']);
        $this->assertSame('Kasir Baru 2', $user->fresh()->name);
        $this->assertSame(User::ROLE_KASIR, $user->fresh()->role);
        $this->assertSame($passwordLama, $user->fresh()->password);

        $this->get(route('akun-kasir.index'))->assertSee('Kasir Baru 2')->assertDontSee('owner@coffee.com');

        // Kasir baru bisa login.
        $this->post(route('logout'));
        $this->post(route('admin.login.attempt'), ['email' => 'baru@coffee.com', 'password' => 'rahasia1'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user->fresh());
    }

    public function test_owner_menghapus_akun_kasir(): void
    {
        $this->actingAs($this->owner());
        $kasir = $this->kasirUser();

        $this->delete(route('akun-kasir.destroy', $kasir))->assertSessionHas('success');
        $this->assertModelMissing($kasir);
    }

    public function test_halaman_akun_kasir_tidak_bisa_mengubah_owner_atau_pelanggan(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner);

        $this->get(route('akun-kasir.edit', $owner))->assertNotFound();
        $this->put(route('akun-kasir.update', $owner), ['name' => 'X', 'email' => $owner->email])->assertNotFound();
        $this->delete(route('akun-kasir.destroy', $owner))->assertNotFound();
        $this->delete(route('akun-kasir.destroy', $this->pelanggan()))->assertNotFound();
        $this->assertModelExists($owner);
    }
}
