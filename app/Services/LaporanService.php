<?php

namespace App\Services;

use App\Models\DetailTransaksi;
use App\Models\Transaksi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Menyusun data laporan harian, bulanan, dan tahunan.
 * Dipakai oleh halaman laporan dan file export (PDF/Excel) agar isinya sama.
 */
class LaporanService
{
    public const JENIS = ['harian', 'bulanan', 'tahunan'];

    /**
     * Membaca filter periode dari request lalu mengembalikan seluruh data laporan.
     */
    public function buat(string $jenis, Request $request): array
    {
        $periode = $this->periode($jenis, $request);

        // Hanya transaksi yang sudah dibayar (pesanan online yang belum dibayar / dibatalkan tidak dihitung).
        $query = fn (): Builder => Transaksi::query()
            ->terbayar()
            ->whereBetween('tanggal_waktu', [$periode['mulai'], $periode['selesai']]);

        $ringkasan = $query()->selectRaw('
            COUNT(*) AS jumlah_transaksi,
            COALESCE(SUM(subtotal), 0) AS total_subtotal,
            COALESCE(SUM(voucher), 0) AS total_voucher,
            COALESCE(SUM(ppn), 0) AS total_ppn,
            COALESCE(SUM(total_bayar), 0) AS total_pendapatan
        ')->first();

        return [
            'jenis' => $jenis,
            'judul' => 'Laporan '.ucfirst($jenis),
            ...$periode,
            'ringkasan' => $ringkasan,
            'transaksi' => $query()->with(['kasir', 'member'])->orderBy('tanggal_waktu')->get(),
            'menuTerlaris' => $this->menuTerlaris($periode['mulai'], $periode['selesai']),
            'rekapBulanan' => $jenis === 'tahunan' ? $this->rekapBulanan($query()) : collect(),
        ];
    }

    /**
     * @return array{mulai:Carbon, selesai:Carbon, label:string, tanggal:string, bulan:int, tahun:int}
     */
    private function periode(string $jenis, Request $request): array
    {
        $tanggal = $this->tanggalValid($request->query('tanggal'));
        $bulan = min(12, max(1, (int) $request->query('bulan', now()->month)));
        $tahun = min(2100, max(2000, (int) $request->query('tahun', now()->year)));

        [$mulai, $selesai, $label] = match ($jenis) {
            'harian' => [$tanggal->copy()->startOfDay(), $tanggal->copy()->endOfDay(), $tanggal->translatedFormat('d F Y')],
            'bulanan' => [
                Carbon::create($tahun, $bulan, 1)->startOfMonth(),
                Carbon::create($tahun, $bulan, 1)->endOfMonth(),
                Carbon::create($tahun, $bulan, 1)->translatedFormat('F Y'),
            ],
            'tahunan' => [Carbon::create($tahun, 1, 1)->startOfYear(), Carbon::create($tahun, 1, 1)->endOfYear(), (string) $tahun],
        };

        return [
            'mulai' => $mulai,
            'selesai' => $selesai,
            'label' => $label,
            'tanggal' => $tanggal->toDateString(),
            'bulan' => $bulan,
            'tahun' => $tahun,
        ];
    }

    private function tanggalValid(?string $tanggal): Carbon
    {
        try {
            return $tanggal ? Carbon::createFromFormat('!Y-m-d', $tanggal) : today();
        } catch (\Throwable) {
            return today();
        }
    }

    /** Lima menu dengan jumlah terjual terbanyak pada periode. */
    private function menuTerlaris(Carbon $mulai, Carbon $selesai): Collection
    {
        return DetailTransaksi::query()
            ->join('transaksi', 'transaksi.id_transaksi', '=', 'detail_transaksi.id_transaksi')
            ->join('menu', 'menu.id_menu', '=', 'detail_transaksi.id_menu')
            ->whereBetween('transaksi.tanggal_waktu', [$mulai, $selesai])
            ->whereIn('transaksi.status', [Transaksi::STATUS_DIPROSES, Transaksi::STATUS_SELESAI])
            ->groupBy('menu.id_menu', 'menu.nama_menu')
            ->selectRaw('menu.nama_menu, SUM(detail_transaksi.qty) AS jumlah_terjual, SUM(detail_transaksi.subtotal) AS total_penjualan')
            ->orderByDesc('jumlah_terjual')
            ->limit(5)
            ->get();
    }

    /** Rekap 12 bulan untuk laporan tahunan. */
    private function rekapBulanan(Builder $query): Collection
    {
        $perBulan = $query->get(['tanggal_waktu', 'total_bayar'])
            ->groupBy(fn (Transaksi $t) => $t->tanggal_waktu->month);

        return collect(range(1, 12))->map(fn (int $bulan) => [
            'bulan' => Carbon::create(null, $bulan, 1)->translatedFormat('F'),
            'jumlah_transaksi' => $perBulan->get($bulan)?->count() ?? 0,
            'total_pendapatan' => (float) ($perBulan->get($bulan)?->sum('total_bayar') ?? 0),
        ]);
    }
}
