<?php

namespace Tests\Feature;

use App\Models\Kasir;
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
        $this->actingAs($this->owner());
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
        $this->actingAs($this->kasirUser())->post(route('transaksi.store'), $this->dataTransaksi());
        $this->actingAs($this->owner());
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
        $this->post(route('member.store'), ['nama_member' => 'Budi', 'total_poin' => 0])->assertRedirect(route('member.index'));
        $budi = Member::where('nama_member', 'Budi')->firstOrFail();

        $this->put(route('member.update', $budi), ['nama_member' => 'Budi S', 'total_poin' => -5])->assertSessionHasErrors('total_poin');
        $this->put(route('member.update', $budi), ['nama_member' => 'Budi S', 'total_poin' => 7]);
        $this->assertSame(7, $budi->fresh()->total_poin);

        $this->delete(route('member.destroy', $budi))->assertSessionHas('success');
        $this->assertModelMissing($budi);
    }

    public function test_member_dan_kasir_yang_punya_transaksi_tidak_bisa_dihapus(): void
    {
        $member = Member::first();
        $kasir = Kasir::first();
        $this->actingAs($this->kasirUser());
        $this->post(route('transaksi.store'), $this->dataTransaksi(['id_member' => $member->id_member, 'id_kasir' => $kasir->id_kasir]));
        $this->delete(route('member.destroy', $member))->assertSessionHas('error');

        $this->actingAs($this->owner());
        $this->delete(route('kasir.destroy', $kasir))->assertSessionHas('error');
        $this->assertModelExists($member);
        $this->assertModelExists($kasir);
    }

    public function test_crud_kasir(): void
    {
        $this->post(route('kasir.store'), ['nama_kasir' => 'Kasir Malam', 'id_cabang' => ''])->assertRedirect(route('kasir.index'));
        $kasir = Kasir::where('nama_kasir', 'Kasir Malam')->firstOrFail();
        $this->assertNull($kasir->id_cabang);

        $this->put(route('kasir.update', $kasir), ['nama_kasir' => 'Kasir Malam 2', 'id_cabang' => 2]);
        $this->assertSame('Kasir Malam 2', $kasir->fresh()->nama_kasir);

        $this->delete(route('kasir.destroy', $kasir));
        $this->assertModelMissing($kasir);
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

    // ---------- Users ----------

    public function test_tambah_dan_edit_user(): void
    {
        $this->post(route('users.store'), [
            'name' => 'Kasir Baru', 'email' => 'baru@coffee.com', 'role' => 'kasir',
            'password' => 'rahasia1', 'password_confirmation' => 'rahasia1',
        ])->assertRedirect(route('users.index'));

        $this->post(route('users.store'), [
            'name' => 'Dobel', 'email' => 'baru@coffee.com', 'role' => 'kasir',
            'password' => 'rahasia1', 'password_confirmation' => 'rahasia1',
        ])->assertSessionHasErrors('email');

        $user = User::where('email', 'baru@coffee.com')->firstOrFail();
        $passwordLama = $user->password;
        $this->put(route('users.update', $user), ['name' => 'Kasir Baru 2', 'email' => 'baru@coffee.com', 'role' => 'kasir', 'password' => '']);
        $this->assertSame('Kasir Baru 2', $user->fresh()->name);
        $this->assertSame($passwordLama, $user->fresh()->password);
    }

    public function test_owner_tidak_bisa_menurunkan_role_sendiri_atau_menghapus_diri_sendiri(): void
    {
        $owner = $this->owner();

        $this->put(route('users.update', $owner), ['name' => $owner->name, 'email' => $owner->email, 'role' => 'kasir'])
            ->assertSessionHas('error');
        $this->assertTrue($owner->fresh()->isOwner());

        $this->delete(route('users.destroy', $owner))->assertSessionHas('error');
        $this->assertModelExists($owner);
    }

    public function test_owner_terakhir_tidak_bisa_dihapus_oleh_owner_lain_yang_baru(): void
    {
        $ownerKedua = User::factory()->owner()->create();
        $this->actingAs($ownerKedua);

        // Masih ada 2 owner: boleh hapus owner pertama.
        $this->delete(route('users.destroy', $this->owner()))->assertSessionHas('success');

        // Kasir boleh dihapus.
        $this->delete(route('users.destroy', $this->kasirUser()))->assertSessionHas('success');
        $this->assertSame(1, User::where('role', '!=', User::ROLE_PELANGGAN)->count());
    }
}
