<?php

namespace Tests\Feature;

use App\Models\Keranjang;
use App\Models\StokMutasi;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Role pelanggan: pesan sendiri dari HP -> bayar VA/QRIS -> kasir klik "Pesanan Selesai".
 */
class PesananOnlineTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-11-06 10:00:00');
    }

    public function test_pelanggan_bisa_mendaftar_sendiri(): void
    {
        $this->get(route('register'))->assertOk()->assertSee('Daftar Pelanggan');

        $this->post(route('register.store'), [
            'name' => 'Budi',
            'email' => 'budi@contoh.com',
            'password' => 'rahasia1',
            'password_confirmation' => 'rahasia1',
            'role' => 'owner', // harus diabaikan
        ])->assertRedirect(route('pesan.index'));

        $budi = User::where('email', 'budi@contoh.com')->firstOrFail();
        $this->assertTrue($budi->isPelanggan());
        $this->assertAuthenticatedAs($budi);

        // Otomatis menjadi member Silver dengan 0 poin.
        $this->assertSame('Budi', $budi->member->nama_member);
        $this->assertSame(0, $budi->member->total_poin);
        $this->assertSame('silver', $budi->member->tipe());

        // Dashboard pelanggan langsung diarahkan ke halaman pesan.
        $this->get(route('dashboard'))->assertRedirect(route('pesan.index'));
    }

    public function test_hak_akses_pelanggan_dan_kasir_terpisah(): void
    {
        $this->actingAs($this->pelanggan());
        foreach (['transaksi.create', 'transaksi.index', 'pesanan-online.index', 'menu.index', 'akun-kasir.index'] as $route) {
            $this->get(route($route))->assertForbidden();
        }
        $this->get(route('pesan.index'))->assertOk()->assertSee('Pesan Menu')->assertDontSee(route('transaksi.create'));
        $this->get(route('pesanan.index'))->assertOk();

        $this->actingAs($this->kasirUser());
        $this->get(route('pesan.index'))->assertForbidden();
        $this->get(route('pesanan.index'))->assertForbidden();
        $this->get(route('pesanan-online.index'))->assertOk();
    }

    public function test_crud_item_keranjang(): void
    {
        $this->actingAs($this->pelanggan());
        $latte = $this->menu('Cafe Latte');

        // Create: tambah dua kali -> qty 2 dalam satu baris.
        $this->post(route('keranjang.store'), ['id_menu' => $latte->id_menu])->assertSessionHas('success');
        $this->post(route('keranjang.store'), ['id_menu' => $latte->id_menu]);
        $item = Keranjang::sole();
        $this->assertSame(2, $item->qty);

        // Read: tampil di halaman pesan beserta total (2 x 28.000 + PPN 11% = 62.160).
        $this->get(route('pesan.index'))->assertSee('Cafe Latte')->assertSee('Rp 62.160');

        // Update: ubah jumlah, tidak boleh melebihi stok (40).
        $this->patch(route('keranjang.update', $item), ['qty' => 5])->assertSessionHas('success');
        $this->assertSame(5, $item->fresh()->qty);
        $this->patch(route('keranjang.update', $item), ['qty' => 41])->assertSessionHas('error');
        $this->patch(route('keranjang.update', $item), ['qty' => 0])->assertSessionHasErrors('qty');
        $this->assertSame(5, $item->fresh()->qty);

        // Pelanggan lain tidak bisa mengubah keranjang ini.
        $this->actingAs(User::factory()->pelanggan()->create());
        $this->patch(route('keranjang.update', $item), ['qty' => 1])->assertNotFound();
        $this->delete(route('keranjang.destroy', $item))->assertNotFound();

        // Delete.
        $this->actingAs($this->pelanggan());
        $this->delete(route('keranjang.destroy', $item))->assertSessionHas('success');
        $this->assertSame(0, Keranjang::count());
    }

    public function test_menu_nonaktif_atau_habis_tidak_bisa_masuk_keranjang(): void
    {
        $this->actingAs($this->pelanggan());
        $espresso = $this->menu('Espresso');

        $espresso->update(['stok' => 0]);
        $this->post(route('keranjang.store'), ['id_menu' => $espresso->id_menu])->assertSessionHas('error');

        $espresso->update(['stok' => 10, 'aktif' => false]);
        $this->post(route('keranjang.store'), ['id_menu' => $espresso->id_menu])->assertSessionHasErrors('id_menu');

        $this->assertSame(0, Keranjang::count());
    }

    public function test_alur_lengkap_pesan_bayar_qris_lalu_diselesaikan_kasir(): void
    {
        $pelanggan = $this->pelanggan();
        $cappuccino = $this->menu('Cappuccino');
        $croissant = $this->menu('Croissant');

        // 1. Pilih item.
        $this->actingAs($pelanggan);
        $this->post(route('keranjang.store'), ['id_menu' => $cappuccino->id_menu, 'qty' => 2]);
        $this->post(route('keranjang.store'), ['id_menu' => $croissant->id_menu]);

        // 2-3. Pilih QRIS, klik Pesan -> Ya.
        $response = $this->post(route('pesanan.store'), ['metode_bayar' => 'qris']);
        $pesanan = Transaksi::sole();
        $response->assertRedirect(route('pesanan.show', $pesanan));

        // Subtotal 2 x 25.000 + 20.000 = 70.000 ; PPN 7.700 ; total 77.700
        $this->assertSame('TRX-20261106-0001', $pesanan->no_bon);
        $this->assertSame(Transaksi::SUMBER_ONLINE, $pesanan->sumber);
        $this->assertSame(Transaksi::STATUS_MENUNGGU, $pesanan->status);
        $this->assertSame($pelanggan->id, $pesanan->id_user);
        $this->assertEquals(77700, $pesanan->total_bayar);
        $this->assertCount(2, $pesanan->details);
        $this->assertSame(0, Keranjang::count(), 'Keranjang dikosongkan setelah memesan');
        $this->assertSame(40, $cappuccino->fresh()->stok, 'Stok belum berkurang sebelum dibayar');

        // 4. Halaman pembayaran QRIS.
        $this->get(route('pesanan.show', $pesanan))->assertOk()
            ->assertSee('Pembayaran QRIS')->assertSee('Rp 77.700')
            ->assertSee('QRIS-SIMULASI;TRX-20261106-0001;77700')
            ->assertSee('Saya Sudah Bayar');

        // Belum dibayar: belum tampil di kasir maupun laporan.
        $this->actingAs($this->kasirUser());
        $this->get(route('pesanan-online.index'))->assertDontSee('TRX-20261106-0001');
        $this->get(route('transaksi.index'))->assertDontSee('TRX-20261106-0001');
        $this->actingAs($this->owner());
        $this->get(route('laporan.show', ['harian', 'tanggal' => '2026-11-06']))->assertDontSee('TRX-20261106-0001');

        // 5. Bayar -> stok berkurang, status diproses, struk online + ucapan terima kasih.
        $this->actingAs($pelanggan);
        $this->post(route('pesanan.bayar', $pesanan))->assertRedirect(route('pesanan.show', $pesanan));
        $pesanan->refresh();
        $this->assertSame(Transaksi::STATUS_DIPROSES, $pesanan->status);
        $this->assertNotNull($pesanan->dibayar_pada);
        $this->assertEquals(77700, $pesanan->uang_tunai);
        $this->assertSame(38, $cappuccino->fresh()->stok);
        $this->assertSame(14, $croissant->fresh()->stok);
        $this->assertSame(2, StokMutasi::where('jenis', 'penjualan')->where('id_transaksi', $pesanan->id_transaksi)->count());

        // Pelanggan otomatis member: 77.700 / 10.000 = 7 poin, ditambahkan saat pembayaran diterima.
        $this->assertSame($pelanggan->member->id_member, $pesanan->id_member);
        $this->assertSame(7, $pesanan->poin_transaksi);
        $this->assertSame(7, $pelanggan->member->fresh()->total_poin);

        $this->get(route('pesanan.show', $pesanan))->assertOk()
            ->assertSee('Terima kasih, Pelanggan Demo!')
            ->assertSee('Sedang Diproses')
            ->assertSee('Struk Online')
            ->assertSee('Download Gambar')
            ->assertSee('LUNAS');
        $this->getJson(route('pesanan.status', $pesanan))->assertExactJson(['status' => 'diproses', 'label' => 'Sedang Diproses']);

        // 6. Kasir melihat pesanan lalu klik "Pesanan Selesai".
        $this->actingAs($this->kasirUser());
        $this->get(route('pesanan-online.index'))->assertOk()
            ->assertSee('TRX-20261106-0001')->assertSee('Pelanggan Demo')->assertSee('Pesanan Selesai');
        $this->get(route('dashboard'))->assertSee('Pesanan Online Diproses');

        Carbon::setTestNow('2026-11-06 10:07:00');
        $this->patch(route('pesanan-online.selesai', $pesanan))->assertSessionHas('success');
        $this->assertSame(Transaksi::STATUS_SELESAI, $pesanan->fresh()->status);
        $this->assertEquals('2026-11-06 10:07:00', $pesanan->fresh()->selesai_pada);
        $this->get(route('pesanan-online.index', ['tab' => 'selesai']))->assertSee('TRX-20261106-0001');

        // Tidak bisa diselesaikan dua kali.
        $this->patch(route('pesanan-online.selesai', $pesanan))->assertSessionHasErrors('pesanan');

        // 7. Status di HP pelanggan ikut berubah.
        $this->actingAs($pelanggan);
        $this->getJson(route('pesanan.status', $pesanan))->assertJson(['status' => 'selesai']);
        $this->get(route('pesanan.show', $pesanan))->assertSee('Pesanan Anda sudah selesai!');

        // Sudah dibayar: masuk laporan & riwayat.
        $this->actingAs($this->owner());
        $this->get(route('laporan.show', ['harian', 'tanggal' => '2026-11-06']))
            ->assertSee('TRX-20261106-0001')->assertSee('Pesanan Online')->assertSee('Rp 77.700');
        $this->get(route('transaksi.index', ['sumber' => 'online']))->assertSee('TRX-20261106-0001')->assertSee('QRIS');
        $this->get(route('transaksi.struk', $pesanan))->assertOk()->assertSee('Pelanggan Demo');
    }

    public function test_virtual_account_dibuat_dari_nomor_bon(): void
    {
        $this->actingAs($this->pelanggan());
        $this->post(route('keranjang.store'), ['id_menu' => $this->menu('Espresso')->id_menu]);
        $this->post(route('pesanan.store'), ['metode_bayar' => 'va']);

        $pesanan = Transaksi::sole();
        $this->assertSame('8808202611060001', $pesanan->kode_bayar);
        $this->get(route('pesanan.show', $pesanan))->assertSee('Nomor Virtual Account')->assertSee('8808 2026 1106 0001');
    }

    public function test_pesan_ditolak_jika_metode_kosong_keranjang_kosong_atau_stok_kurang(): void
    {
        $this->actingAs($this->pelanggan());

        $this->post(route('pesanan.store'), ['metode_bayar' => 'qris'])->assertSessionHasErrors('items');

        $this->post(route('keranjang.store'), ['id_menu' => $this->menu('Croissant')->id_menu, 'qty' => 3]);
        $this->post(route('pesanan.store'), [])->assertSessionHasErrors('metode_bayar');
        $this->post(route('pesanan.store'), ['metode_bayar' => 'tunai'])->assertSessionHasErrors('metode_bayar');

        // Stok turun setelah item masuk keranjang.
        $this->menu('Croissant')->update(['stok' => 2]);
        $this->get(route('pesan.index'))->assertSee('Stok tersisa 2');
        $this->post(route('pesanan.store'), ['metode_bayar' => 'qris'])->assertSessionHasErrors('items');

        $this->assertSame(0, Transaksi::count());
        $this->assertSame(1, Keranjang::count(), 'Keranjang tetap utuh agar bisa diperbaiki');
    }

    public function test_pesanan_belum_dibayar_bisa_dibatalkan(): void
    {
        $this->actingAs($this->pelanggan());
        $this->post(route('keranjang.store'), ['id_menu' => $this->menu('Americano')->id_menu]);
        $this->post(route('pesanan.store'), ['metode_bayar' => 'va']);
        $pesanan = Transaksi::sole();

        $this->post(route('pesanan.batal', $pesanan))->assertRedirect(route('pesanan.show', $pesanan));
        $this->assertSame(Transaksi::STATUS_DIBATALKAN, $pesanan->fresh()->status);
        $this->get(route('pesanan.show', $pesanan))->assertSee('Pesanan dibatalkan');

        // Pesanan batal tidak bisa dibayar, stok tidak berubah.
        $this->post(route('pesanan.bayar', $pesanan))->assertSessionHasErrors('pesanan');
        $this->assertSame(50, $this->menu('Americano')->stok);
    }

    public function test_pesanan_yang_sudah_dibayar_tidak_bisa_dibatalkan_atau_dibayar_ulang(): void
    {
        $this->actingAs($this->pelanggan());
        $this->post(route('keranjang.store'), ['id_menu' => $this->menu('Americano')->id_menu]);
        $this->post(route('pesanan.store'), ['metode_bayar' => 'qris']);
        $pesanan = Transaksi::sole();
        $this->post(route('pesanan.bayar', $pesanan));

        $this->post(route('pesanan.bayar', $pesanan))->assertSessionHasErrors('pesanan');
        $this->post(route('pesanan.batal', $pesanan))->assertSessionHasErrors('pesanan');
        $this->assertSame(49, $this->menu('Americano')->stok, 'Stok hanya berkurang sekali');
    }

    public function test_kasir_tidak_bisa_menyelesaikan_pesanan_yang_belum_dibayar_atau_transaksi_pos(): void
    {
        $this->actingAs($this->pelanggan());
        $this->post(route('keranjang.store'), ['id_menu' => $this->menu('Americano')->id_menu]);
        $this->post(route('pesanan.store'), ['metode_bayar' => 'qris']);
        $pesanan = Transaksi::sole();

        $this->actingAs($this->kasirUser());
        $this->patch(route('pesanan-online.selesai', $pesanan))->assertSessionHasErrors('pesanan');
        $this->assertSame(Transaksi::STATUS_MENUNGGU, $pesanan->fresh()->status);

        $this->post(route('transaksi.store'), $this->dataTransaksi());
        $pos = Transaksi::where('sumber', Transaksi::SUMBER_KASIR)->sole();
        $this->assertSame(Transaksi::STATUS_SELESAI, $pos->status);
        $this->patch(route('pesanan-online.selesai', $pos))->assertSessionHasErrors('pesanan');
    }

    public function test_stok_habis_saat_akan_membayar(): void
    {
        $this->actingAs($this->pelanggan());
        $this->post(route('keranjang.store'), ['id_menu' => $this->menu('Croissant')->id_menu, 'qty' => 10]);
        $this->post(route('pesanan.store'), ['metode_bayar' => 'qris']);
        $pesanan = Transaksi::sole();

        // Sebelum dibayar, stok terjual di kasir.
        $this->menu('Croissant')->update(['stok' => 3]);

        $this->post(route('pesanan.bayar', $pesanan))->assertSessionHasErrors('pesanan');
        $this->assertSame(Transaksi::STATUS_MENUNGGU, $pesanan->fresh()->status);
        $this->assertSame(3, $this->menu('Croissant')->stok);
    }

    public function test_pelanggan_tidak_bisa_melihat_pesanan_orang_lain(): void
    {
        $this->actingAs($this->pelanggan());
        $this->post(route('keranjang.store'), ['id_menu' => $this->menu('Espresso')->id_menu]);
        $this->post(route('pesanan.store'), ['metode_bayar' => 'qris']);
        $pesanan = Transaksi::sole();

        $this->actingAs(User::factory()->pelanggan()->create());
        $this->get(route('pesanan.show', $pesanan))->assertNotFound();
        $this->getJson(route('pesanan.status', $pesanan))->assertNotFound();
        $this->post(route('pesanan.bayar', $pesanan))->assertNotFound();
        $this->post(route('pesanan.batal', $pesanan))->assertNotFound();
        $this->get(route('pesanan.index'))->assertDontSee($pesanan->no_bon);
    }

    public function test_nama_pelanggan_aman_ditampilkan_di_tombol_konfirmasi_kasir(): void
    {
        $nakal = User::factory()->pelanggan()->create(['name' => "O'Neil\"><script>alert(1)</script>"]);
        $this->actingAs($nakal);
        $this->post(route('keranjang.store'), ['id_menu' => $this->menu('Espresso')->id_menu]);
        $this->post(route('pesanan.store'), ['metode_bayar' => 'qris']);
        $this->post(route('pesanan.bayar', Transaksi::sole()));

        $this->actingAs($this->kasirUser());
        $html = $this->get(route('pesanan-online.index'))->assertOk()->getContent();
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringNotContainsString("O'Neil", $html);
    }

    public function test_profil_pelanggan_menampilkan_nama_dan_tipe_member(): void
    {
        $pelanggan = $this->pelanggan();
        $this->actingAs($pelanggan);

        $this->get(route('profil'))->assertOk()
            ->assertSee('Profil Saya')
            ->assertSee($pelanggan->name)
            ->assertSee($pelanggan->email)
            ->assertSee('Member Silver')
            ->assertSee('100 poin lagi');

        $pelanggan->member->update(['total_poin' => 150]);
        $this->get(route('profil'))->assertOk()
            ->assertSee('Member Gold')->assertSee('Kamu sudah Member Gold!')->assertSee('150');

        // Pesanan yang belum dibayar / dibatalkan tidak menambah poin.
        $this->post(route('keranjang.store'), ['id_menu' => $this->menu('Espresso')->id_menu]);
        $this->post(route('pesanan.store'), ['metode_bayar' => 'qris']);
        $pesanan = Transaksi::latest('id_transaksi')->first();
        $this->post(route('pesanan.batal', $pesanan));
        $this->assertSame(150, $pelanggan->member->fresh()->total_poin);

        // Kasir & owner tidak punya halaman profil pelanggan.
        $this->actingAs($this->kasirUser())->get(route('profil'))->assertForbidden();
    }

    public function test_member_milik_akun_pelanggan_tidak_bisa_dihapus_kasir(): void
    {
        $member = $this->pelanggan()->member;
        $this->actingAs($this->kasirUser());

        $this->get(route('member.index', ['tipe' => 'silver']))->assertSee('Akun online');
        $this->delete(route('member.destroy', $member))->assertSessionHas('error');
        $this->assertModelExists($member);
    }
}
