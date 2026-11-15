<?php

namespace App\Http\Controllers;

use App\Services\LaporanService;
use App\Support\SimplePdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class LaporanController extends Controller
{
    public function __construct(private LaporanService $laporan) {}

    public function show(Request $request, string $jenis): View
    {
        return view('laporan.show', $this->laporan->buat($jenis, $request));
    }

    public function export(Request $request, string $jenis, string $format): Response
    {
        $data = $this->laporan->buat($jenis, $request);
        $namaFile = 'laporan-'.$jenis.'-'.now()->format('Ymd-His');

        if ($format === 'excel') {
            return response(view('laporan.excel', $data)->render(), 200, [
                'Content-Type' => 'application/vnd.ms-excel; charset=utf-8',
                'Content-Disposition' => 'attachment; filename="'.$namaFile.'.xls"',
            ]);
        }

        return response(SimplePdf::render($this->barisPdf($data)), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$namaFile.'.pdf"',
        ]);
    }

    /** Menyusun isi PDF baris per baris (teks rata kolom). */
    private function barisPdf(array $data): array
    {
        $r = $data['ringkasan'];
        $garis = str_repeat('-', 112);
        $format = '%-19s %-16s %-16s %-16s %10s %9s %9s %12s';
        $angka = fn ($n) => number_format((float) $n, 0, ',', '.');
        $potong = fn ($t, $n) => mb_strimwidth((string) $t, 0, $n, '..');

        $lines = [
            config('coffeeshop.toko.nama').' - '.$data['judul'],
            'Periode: '.$data['label'],
            'Dicetak: '.now()->translatedFormat('d F Y H:i'),
            '',
            'Jumlah Transaksi : '.$r->jumlah_transaksi,
            'Total Subtotal   : '.rupiah($r->total_subtotal),
            'Total Voucher    : '.rupiah($r->total_voucher),
            'Total PPN        : '.rupiah($r->total_ppn),
            'Total Pendapatan : '.rupiah($r->total_pendapatan),
            '',
        ];

        if ($data['menuTerlaris']->isNotEmpty()) {
            $lines[] = 'Menu Terlaris:';
            foreach ($data['menuTerlaris'] as $i => $m) {
                $lines[] = sprintf('  %d. %-30s %5d porsi  %s', $i + 1, $potong($m->nama_menu, 30), $m->jumlah_terjual, rupiah($m->total_penjualan));
            }
            $lines[] = '';
        }

        if ($data['rekapBulanan']->isNotEmpty()) {
            $lines[] = 'Rekap per Bulan:';
            foreach ($data['rekapBulanan'] as $b) {
                $lines[] = sprintf('  %-12s %5d transaksi  %s', $b['bulan'], $b['jumlah_transaksi'], rupiah($b['total_pendapatan']));
            }
            $lines[] = '';
        }

        $lines[] = $garis;
        $lines[] = sprintf($format, 'No Bon', 'Tanggal', 'Kasir', 'Member', 'Subtotal', 'Voucher', 'PPN', 'Total');
        $lines[] = $garis;

        foreach ($data['transaksi'] as $t) {
            $lines[] = sprintf(
                $format,
                $t->no_bon,
                $t->tanggal_waktu->format('d/m/Y H:i'),
                $potong($t->namaKasir(), 16),
                $potong($t->member?->nama_member ?? '-', 16),
                $angka($t->subtotal),
                $angka($t->voucher),
                $angka($t->ppn),
                $angka($t->total_bayar),
            );
        }

        if ($data['transaksi']->isEmpty()) {
            $lines[] = 'Tidak ada transaksi pada periode ini.';
        }

        return $lines;
    }
}
