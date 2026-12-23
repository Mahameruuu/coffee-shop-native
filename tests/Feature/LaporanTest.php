<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class LaporanTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();

        // Dua transaksi Oktober, satu transaksi November.
        $this->actingAs($this->kasirUser());
        Carbon::setTestNow('2026-10-24 10:00:00');
        $this->post(route('transaksi.store'), $this->dataTransaksi());      // total 55.500
        $this->post(route('transaksi.store'), $this->dataTransaksi());      // total 55.500
        Carbon::setTestNow('2026-11-02 10:00:00');
        $this->post(route('transaksi.store'), $this->dataTransaksi([
            'items' => [['id_menu' => $this->menu('Espresso')->id_menu, 'qty' => 1, 'diskon' => 0]],
        ]));                                                                // total 19.980

        $this->flushSession(); // buang pesan "berhasil disimpan" dari request sebelumnya
        $this->actingAs($this->owner());
    }

    public function test_laporan_harian(): void
    {
        $this->get(route('laporan.show', ['harian', 'tanggal' => '2026-10-24']))->assertOk()
            ->assertSee('24 Oktober 2026')
            ->assertSee('Rp 111.000')
            ->assertSee('TRX-20261024-0002')
            ->assertDontSee('TRX-20261102-0001');

        $this->get(route('laporan.show', ['harian', 'tanggal' => 'ngawur']))->assertOk();
    }

    public function test_laporan_bulanan_dan_menu_terlaris(): void
    {
        $this->get(route('laporan.show', ['bulanan', 'bulan' => 11, 'tahun' => 2026]))->assertOk()
            ->assertSee('November 2026')
            ->assertSee('Rp 19.980')
            ->assertSee('Espresso')
            ->assertDontSee('TRX-20261024-0001');
    }

    public function test_laporan_tahunan_dengan_rekap_bulanan(): void
    {
        $this->get(route('laporan.show', ['tahunan', 'tahun' => 2026]))->assertOk()
            ->assertSee('Rekap per Bulan')
            ->assertSee('Rp 130.980')
            ->assertSeeInOrder(['Oktober', 'Rp 111.000', 'November', 'Rp 19.980']);
    }

    public function test_grafik_dan_navigasi_periode(): void
    {
        $this->get(route('laporan.show', ['bulanan', 'bulan' => 11, 'tahun' => 2026]))->assertOk()
            ->assertSee('Pendapatan per Tanggal')
            ->assertSee('Tertinggi:')
            // Tombol bulan sebelumnya ada; bulan berikutnya belum terjadi (waktu tes = November 2026) jadi tidak ditautkan.
            ->assertSee(route('laporan.show', ['jenis' => 'bulanan', 'bulan' => 10, 'tahun' => 2026]))
            ->assertDontSee(route('laporan.show', ['jenis' => 'bulanan', 'bulan' => 12, 'tahun' => 2026]));

        // Periode tanpa penjualan menampilkan pesan ramah, bukan grafik kosong.
        $this->get(route('laporan.show', ['harian', 'tanggal' => '2025-01-01']))->assertOk()
            ->assertSee('Belum ada penjualan pada periode ini')
            ->assertSee('Rp 0');

        $data = app(\App\Services\LaporanService::class)->buat('tahunan', request()->merge(['tahun' => 2026]));
        $this->assertSame(12, $data['grafik']->count());
        $this->assertEquals(111000, $data['grafik'][9]['total_pendapatan']); // Oktober
    }

    public function test_export_pdf_dan_excel(): void
    {
        $pdf = $this->get(route('laporan.export', ['bulanan', 'pdf', 'bulan' => 10, 'tahun' => 2026]));
        $pdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-1.4', $pdf->getContent());
        $this->assertStringContainsString('TRX-20261024-0001', $pdf->getContent());

        $xls = $this->get(route('laporan.export', ['tahunan', 'excel', 'tahun' => 2026]));
        $xls->assertOk()->assertHeader('Content-Type', 'application/vnd.ms-excel; charset=utf-8');
        $this->assertStringContainsString('attachment; filename="laporan-tahunan-', $xls->headers->get('Content-Disposition'));
        $this->assertStringContainsString('TRX-20261102-0001', $xls->getContent());
    }

    public function test_dashboard_menampilkan_angka_hari_ini(): void
    {
        Carbon::setTestNow('2026-10-24 15:00:00');
        $this->get(route('dashboard'))->assertOk()->assertSee('Rp 111.000');
    }
}
