<?php

namespace Tests\Unit;

use App\Services\TransaksiService;
use Tests\TestCase;

class HitungRingkasanTest extends TestCase
{
    public function test_ppn_dihitung_sebelum_voucher(): void
    {
        $r = TransaksiService::hitungRingkasan(subtotal: 100000, voucher: 10000, uangTunai: 120000, member: true);

        $this->assertEquals(11000, $r['ppn']);           // 11% x 100.000 (bukan dari 90.000)
        $this->assertEquals(101000, $r['total_bayar']);  // 100.000 + 11.000 - 10.000
        $this->assertEquals(19000, $r['kembalian']);
        $this->assertSame(10, $r['poin']);               // floor(101.000 / 10.000)
    }

    public function test_non_member_poin_nol(): void
    {
        $this->assertSame(0, TransaksiService::hitungRingkasan(100000, 0, 200000, false)['poin']);
    }

    public function test_ppn_dibulatkan_ke_rupiah(): void
    {
        $this->assertEquals(1980, TransaksiService::hitungRingkasan(18000, 0, 20000, false)['ppn']);
        $this->assertEquals(2, TransaksiService::hitungRingkasan(15, 0, 20, false)['ppn']); // 1,65 -> 2
    }
}
