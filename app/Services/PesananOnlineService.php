<?php

namespace App\Services;

use App\Models\Keranjang;
use App\Models\Member;
use App\Models\Menu;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Alur pesanan online (pelanggan memesan sendiri dari HP):
 *  1. buat()       : isi keranjang -> transaksi "menunggu_pembayaran" (stok belum berkurang).
 *  2. bayar()      : pembayaran VA/QRIS diterima -> stok berkurang, poin member bertambah, status "diproses".
 *  3. selesaikan() : kasir/owner klik "Pesanan Selesai" -> status "selesai", siap diambil.
 *  Selama belum dibayar, pelanggan boleh batalkan().
 *
 * Pembayaran di sini adalah SIMULASI: tombol "Saya Sudah Bayar" menggantikan
 * konfirmasi otomatis yang biasanya dikirim bank / penyedia QRIS.
 */
class PesananOnlineService
{
    public function __construct(
        private TransaksiService $transaksiService,
        private StokService $stokService,
    ) {}

    /** Langkah 1 – pelanggan klik "Ya" pada konfirmasi pesanan. */
    public function buat(User $pelanggan, string $metode): Transaksi
    {
        if (! in_array($metode, Transaksi::METODE_ONLINE, true)) {
            $this->gagal('Pilih metode pembayaran VA atau QRIS.', 'metode_bayar');
        }

        return $this->transaksiService->denganNomorBonUnik(function () use ($pelanggan, $metode) {
            $keranjang = Keranjang::with('menu')->where('id_user', $pelanggan->id)->lockForUpdate()->get();

            if ($keranjang->isEmpty()) {
                $this->gagal('Keranjang masih kosong. Pilih menu terlebih dahulu.');
            }

            // Harga diambil dari database, bukan dari browser.
            $subtotal = 0.0;
            foreach ($keranjang as $item) {
                if ($masalah = $item->masalah()) {
                    $this->gagal("{$item->menu->nama_menu}: {$masalah}");
                }
                $subtotal += $item->subtotal();
            }

            // Pesanan online: tanpa voucher & diskon. Pelanggan otomatis member, jadi mendapat poin
            // (poin baru ditambahkan ke member saat pembayaran diterima).
            $member = $pelanggan->pastikanMember();
            $ringkasan = TransaksiService::hitungRingkasan($subtotal, 0, 0, true);
            $waktu = now();
            $noBon = $this->transaksiService->nomorBonBerikutnya($waktu);

            $pesanan = Transaksi::create([
                'no_bon' => $noBon,
                'tanggal_waktu' => $waktu,
                'id_member' => $member->id_member,
                'id_user' => $pelanggan->id,
                'sumber' => Transaksi::SUMBER_ONLINE,
                'metode_bayar' => $metode,
                'status' => Transaksi::STATUS_MENUNGGU,
                'kode_bayar' => $this->kodeBayar($metode, $noBon, $ringkasan['total_bayar']),
                'subtotal' => $ringkasan['subtotal'],
                'voucher' => 0,
                'ppn' => $ringkasan['ppn'],
                'total_bayar' => $ringkasan['total_bayar'],
                'uang_tunai' => 0,
                'kembalian' => 0,
                'poin_transaksi' => $ringkasan['poin'],
            ]);

            foreach ($keranjang as $item) {
                $pesanan->details()->create([
                    'id_menu' => $item->id_menu,
                    'qty' => $item->qty,
                    'harga_satuan' => $item->menu->harga,
                    'diskon' => 0,
                    'subtotal' => $item->subtotal(),
                ]);
            }

            // Keranjang dikosongkan karena isinya sudah menjadi pesanan.
            Keranjang::where('id_user', $pelanggan->id)->delete();

            return $pesanan;
        });
    }

    /** Langkah 2 – pembayaran diterima (simulasi). */
    public function bayar(Transaksi $pesanan): Transaksi
    {
        return DB::transaction(function () use ($pesanan) {
            $pesanan = Transaksi::with('details')->whereKey($pesanan->getKey())->lockForUpdate()->firstOrFail();

            if ($pesanan->status !== Transaksi::STATUS_MENUNGGU) {
                $this->gagal('Pesanan ini sudah dibayar atau sudah dibatalkan.', 'pesanan');
            }

            // Stok dicek ulang & dikurangi saat pembayaran diterima (sama seperti POS).
            $menus = Menu::whereIn('id_menu', $pesanan->details->pluck('id_menu'))->lockForUpdate()->get()->keyBy('id_menu');

            foreach ($pesanan->details as $detail) {
                $menu = $menus->get($detail->id_menu);

                if (! $menu || ! $menu->aktif || $detail->qty > $menu->stok) {
                    $nama = $menu?->nama_menu ?? 'menu';
                    $this->gagal("Maaf, stok {$nama} tidak mencukupi. Batalkan pesanan ini lalu pesan ulang.", 'pesanan');
                }
            }

            foreach ($pesanan->details as $detail) {
                $this->stokService->catat($menus->get($detail->id_menu), 'penjualan', -$detail->qty, $pesanan->user, $pesanan, $pesanan->no_bon);
            }

            if ($pesanan->id_member && $pesanan->poin_transaksi > 0) {
                Member::whereKey($pesanan->id_member)->increment('total_poin', $pesanan->poin_transaksi);
            }

            $pesanan->update([
                'status' => Transaksi::STATUS_DIPROSES,
                'dibayar_pada' => now(),
                // Dibayar pas lewat VA/QRIS, jadi tidak ada kembalian.
                'uang_tunai' => $pesanan->total_bayar,
                'kembalian' => 0,
            ]);

            return $pesanan;
        });
    }

    /** Pelanggan membatalkan pesanan yang belum dibayar. */
    public function batalkan(Transaksi $pesanan): void
    {
        DB::transaction(function () use ($pesanan) {
            $pesanan = Transaksi::whereKey($pesanan->getKey())->lockForUpdate()->firstOrFail();

            if ($pesanan->status !== Transaksi::STATUS_MENUNGGU) {
                $this->gagal('Pesanan yang sudah dibayar tidak dapat dibatalkan.', 'pesanan');
            }

            $pesanan->update(['status' => Transaksi::STATUS_DIBATALKAN]);
        });
    }

    /** Langkah 3 – kasir/owner menandai pesanan sudah siap diambil pelanggan. */
    public function selesaikan(Transaksi $pesanan): Transaksi
    {
        return DB::transaction(function () use ($pesanan) {
            $pesanan = Transaksi::whereKey($pesanan->getKey())->lockForUpdate()->firstOrFail();

            if (! $pesanan->isOnline() || $pesanan->status !== Transaksi::STATUS_DIPROSES) {
                $this->gagal("Pesanan {$pesanan->no_bon} tidak sedang diproses.", 'pesanan');
            }

            $pesanan->update(['status' => Transaksi::STATUS_SELESAI, 'selesai_pada' => now()]);

            return $pesanan;
        });
    }

    /**
     * Kode pembayaran (simulasi).
     * - VA   : prefix + angka nomor bon, contoh TRX-20261106-0001 -> 8808202611060001
     * - QRIS : teks yang dijadikan gambar QR di halaman pembayaran.
     */
    private function kodeBayar(string $metode, string $noBon, float $total): string
    {
        if ($metode === 'va') {
            return config('coffeeshop.pembayaran.va_prefix').preg_replace('/\D/', '', $noBon);
        }

        return 'QRIS-SIMULASI;'.$noBon.';'.(int) $total;
    }

    private function gagal(string $pesan, string $field = 'items'): never
    {
        throw ValidationException::withMessages([$field => $pesan]);
    }
}
