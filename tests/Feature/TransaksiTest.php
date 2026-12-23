<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\StokMutasi;
use App\Models\Transaksi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TransaksiTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-10-24 09:15:00');
        $this->actingAs($this->kasirUser());
    }

    public function test_alur_kasir_member_hingga_struk(): void
    {
        $member = Member::where('nama_member', 'Rizky Pratama')->first();
        $cappuccino = $this->menu('Cappuccino');
        $croissant = $this->menu('Croissant');

        // 2 Cappuccino (50.000) + 1 Croissant diskon 5.000 (15.000) = 65.000
        $response = $this->post(route('transaksi.store'), $this->dataTransaksi([
            'id_member' => $member->id_member,
            'voucher' => 5000,
            'uang_tunai' => 100000,
            'items' => [
                ['id_menu' => $cappuccino->id_menu, 'qty' => 2, 'diskon' => 0],
                ['id_menu' => $croissant->id_menu, 'qty' => 1, 'diskon' => 5000],
            ],
        ]));

        $transaksi = Transaksi::firstOrFail();
        $response->assertRedirect(route('transaksi.struk', $transaksi));

        // PPN 11% dari subtotal (sebelum voucher): 65.000 x 11% = 7.150
        // Total: 65.000 + 7.150 - 5.000 = 67.150 ; kembalian 32.850 ; poin 6
        $this->assertSame('TRX-20261024-0001', $transaksi->no_bon);
        $this->assertEquals(65000, $transaksi->subtotal);
        $this->assertEquals(7150, $transaksi->ppn);
        $this->assertEquals(67150, $transaksi->total_bayar);
        $this->assertEquals(32850, $transaksi->kembalian);
        $this->assertSame(6, $transaksi->poin_transaksi);
        $this->assertSame($this->kasirUser()->id, $transaksi->id_user);
        $this->assertCount(2, $transaksi->details);

        // Stok berkurang dan tercatat di riwayat.
        $this->assertSame(38, $cappuccino->fresh()->stok);
        $this->assertSame(14, $croissant->fresh()->stok);
        $this->assertSame(2, StokMutasi::where('jenis', 'penjualan')->where('id_transaksi', $transaksi->id_transaksi)->count());

        // Poin member bertambah.
        $this->assertSame(16, $member->fresh()->total_poin);

        // Struk dan detail dapat dibuka.
        $this->get(route('transaksi.struk', $transaksi))->assertOk()
            ->assertSee('TRX-20261024-0001')->assertSee('Rp 67.150')->assertSee('Rp 32.850')->assertSee('Rizky Pratama')
            ->assertSee($this->kasirUser()->name); // nama kasir = akun yang login
        $this->get(route('transaksi.show', $transaksi))->assertOk()->assertSee('Cappuccino');
        $this->get(route('transaksi.index'))->assertOk()->assertSee('TRX-20261024-0001');
    }

    public function test_pos_tidak_perlu_memilih_kasir(): void
    {
        $this->get(route('transaksi.create'))->assertOk()
            ->assertSee($this->kasirUser()->name)
            ->assertDontSee('Pilih Kasir')
            ->assertDontSee('name="id_kasir"', false);
    }

    public function test_non_member_tidak_mendapat_poin(): void
    {
        $this->post(route('transaksi.store'), $this->dataTransaksi())->assertSessionHasNoErrors();

        $this->assertSame(0, Transaksi::first()->poin_transaksi);
        $this->get(route('transaksi.struk', Transaksi::first()))->assertSee('Non-Member')->assertDontSee('Poin didapat');
    }

    public function test_nomor_bon_berurutan_per_hari(): void
    {
        $this->post(route('transaksi.store'), $this->dataTransaksi());
        $this->post(route('transaksi.store'), $this->dataTransaksi());

        Carbon::setTestNow('2026-10-25 08:00:00');
        $this->post(route('transaksi.store'), $this->dataTransaksi());

        $this->assertSame(
            ['TRX-20261024-0001', 'TRX-20261024-0002', 'TRX-20261025-0001'],
            Transaksi::orderBy('id_transaksi')->pluck('no_bon')->all()
        );
    }

    public function test_menu_sama_di_beberapa_baris_digabung(): void
    {
        $id = $this->menu('Espresso')->id_menu;

        $this->post(route('transaksi.store'), $this->dataTransaksi([
            'items' => [['id_menu' => $id, 'qty' => 1, 'diskon' => 0], ['id_menu' => $id, 'qty' => 2, 'diskon' => 0]],
        ]))->assertSessionHasNoErrors();

        $detail = Transaksi::first()->details;
        $this->assertCount(1, $detail);
        $this->assertSame(3, $detail->first()->qty);
    }

    /** @return array<string, array{0: array, 1: string}> */
    public static function dataTidakValid(): array
    {
        return [
            'voucher negatif' => [['voucher' => -10000], 'voucher'],
            'uang tunai negatif' => [['uang_tunai' => -1], 'uang_tunai'],
            'pesanan kosong' => [['items' => []], 'items'],
            'member tidak ada' => [['id_member' => 999], 'id_member'],
            'menu tidak ada' => [['items' => [['id_menu' => 999, 'qty' => 1, 'diskon' => 0]]], 'items.0.id_menu'],
            'qty nol' => [['items' => [['id_menu' => 'CAPPUCCINO', 'qty' => 0, 'diskon' => 0]]], 'items.0.qty'],
            'diskon negatif' => [['items' => [['id_menu' => 'CAPPUCCINO', 'qty' => 1, 'diskon' => -5000]]], 'items.0.diskon'],
            'diskon melebihi harga' => [['items' => [['id_menu' => 'CAPPUCCINO', 'qty' => 1, 'diskon' => 30000]]], 'items'],
            'voucher melebihi subtotal' => [['voucher' => 60000], 'voucher'],
            'uang kurang' => [['uang_tunai' => 50000], 'uang_tunai'],
            'stok tidak cukup' => [['items' => [['id_menu' => 'CAPPUCCINO', 'qty' => 41, 'diskon' => 0]], 'uang_tunai' => 2000000], 'items'],
        ];
    }

    #[DataProvider('dataTidakValid')]
    public function test_transaksi_tidak_valid_ditolak_dan_tidak_tersimpan(array $timpa, string $field): void
    {
        if (isset($timpa['items'][0]['id_menu']) && $timpa['items'][0]['id_menu'] === 'CAPPUCCINO') {
            $timpa['items'][0]['id_menu'] = $this->menu('Cappuccino')->id_menu;
        }

        $this->from(route('transaksi.create'))
            ->post(route('transaksi.store'), $this->dataTransaksi($timpa))
            ->assertRedirect(route('transaksi.create'))
            ->assertSessionHasErrors($field);

        $this->assertSame(0, Transaksi::count());
        $this->assertSame(40, $this->menu('Cappuccino')->stok);
        $this->assertSame(0, StokMutasi::where('jenis', 'penjualan')->count());
    }

    public function test_menu_nonaktif_tidak_bisa_dijual_dan_tidak_tampil_di_pos(): void
    {
        $this->menu('Cappuccino')->update(['aktif' => false]);

        $this->get(route('transaksi.create'))->assertOk()->assertDontSee('Cappuccino')->assertSee('Espresso');

        $this->post(route('transaksi.store'), $this->dataTransaksi())->assertSessionHasErrors('items');
        $this->assertSame(0, Transaksi::count());
    }

    public function test_riwayat_bisa_difilter(): void
    {
        $this->post(route('transaksi.store'), $this->dataTransaksi());

        $this->get(route('transaksi.index', ['mulai' => '2026-10-25']))->assertOk()->assertSee('Belum ada transaksi');
        $this->get(route('transaksi.index', ['mulai' => '2026-10-24', 'sampai' => '2026-10-24']))->assertSee('TRX-20261024-0001');
        $this->get(route('transaksi.index', ['mulai' => 'bukan-tanggal']))->assertOk();
    }
}
