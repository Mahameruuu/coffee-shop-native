<?php

namespace App\Services;

use App\Models\Member;
use App\Models\Menu;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Alur penyimpanan transaksi POS:
 *  1. Kunci data menu dan cek menu aktif + stok cukup.
 *  2. Hitung subtotal item (harga diambil dari database, bukan dari browser).
 *  3. Hitung PPN (dari subtotal, sebelum voucher), total, kembalian, dan poin.
 *  4. Simpan header transaksi + detail, kurangi stok, tambah poin member.
 * Semua langkah berada dalam satu transaksi database: gagal satu, batal semua.
 */
class TransaksiService
{
    public function __construct(private StokService $stokService) {}

    /**
     * @param  array{id_kasir:int, id_member:?int, voucher:float|int|string, uang_tunai:float|int|string, items:array<int, array{id_menu:int, qty:int, diskon:float|int|string|null}>}  $data
     */
    public function simpan(array $data, User $user): Transaksi
    {
        return $this->denganNomorBonUnik(fn () => $this->prosesSimpan($data, $user));
    }

    /**
     * Menjalankan $proses di dalam transaksi database. Nomor bon dibuat di dalamnya;
     * jika dua transaksi tersimpan di detik yang sama dan nomornya bentrok,
     * proses diulang (maks. 3 kali). Dipakai juga oleh PesananOnlineService.
     *
     * @param  callable(): Transaksi  $proses
     */
    public function denganNomorBonUnik(callable $proses): Transaksi
    {
        for ($percobaan = 1; ; $percobaan++) {
            try {
                return DB::transaction($proses);
            } catch (UniqueConstraintViolationException $e) {
                if ($percobaan >= 3) {
                    throw ValidationException::withMessages([
                        'items' => 'Nomor bon sedang dipakai transaksi lain. Silakan simpan ulang.',
                    ]);
                }
            }
        }
    }

    /**
     * Rumus ringkasan pembayaran. Dipisah agar mudah dijelaskan & diuji.
     *
     * @return array{subtotal:float, ppn:float, voucher:float, total_bayar:float, kembalian:float, poin:int}
     */
    public static function hitungRingkasan(float $subtotal, float $voucher, float $uangTunai, bool $member): array
    {
        $ppn = round($subtotal * config('coffeeshop.ppn'));
        $total = $subtotal + $ppn - $voucher;
        $poin = $member ? (int) floor($total / config('coffeeshop.rupiah_per_poin')) : 0;

        return [
            'subtotal' => $subtotal,
            'ppn' => $ppn,
            'voucher' => $voucher,
            'total_bayar' => $total,
            'kembalian' => $uangTunai - $total,
            'poin' => $poin,
        ];
    }

    private function prosesSimpan(array $data, User $user): Transaksi
    {
        $items = $this->gabungItemSama($data['items']);

        // 1. Ambil & kunci menu yang dipesan.
        $menus = Menu::whereIn('id_menu', array_keys($items))->lockForUpdate()->get()->keyBy('id_menu');

        $baris = [];
        $subtotal = 0.0;

        foreach ($items as $idMenu => $item) {
            $menu = $menus->get($idMenu);

            if (! $menu || ! $menu->aktif) {
                $this->gagal('Ada menu yang tidak tersedia. Muat ulang halaman lalu ulangi pesanan.');
            }

            if ($item['qty'] > $menu->stok) {
                $this->gagal("Stok {$menu->nama_menu} tidak cukup (tersisa {$menu->stok}).");
            }

            // 2. Hitung subtotal item.
            $harga = (float) $menu->harga;
            $kotor = $harga * $item['qty'];

            if ($item['diskon'] > $kotor) {
                $this->gagal("Diskon {$menu->nama_menu} melebihi harga item.");
            }

            $subtotalItem = $kotor - $item['diskon'];
            $subtotal += $subtotalItem;

            $baris[] = [
                'menu' => $menu,
                'qty' => $item['qty'],
                'harga_satuan' => $harga,
                'diskon' => $item['diskon'],
                'subtotal' => $subtotalItem,
            ];
        }

        // 3. Hitung ringkasan pembayaran.
        $voucher = (float) ($data['voucher'] ?? 0);
        $uangTunai = (float) $data['uang_tunai'];
        $member = ! empty($data['id_member']) ? Member::whereKey($data['id_member'])->lockForUpdate()->first() : null;

        if ($voucher > $subtotal) {
            $this->gagal('Voucher tidak boleh melebihi subtotal.', 'voucher');
        }

        $ringkasan = self::hitungRingkasan($subtotal, $voucher, $uangTunai, $member !== null);

        if ($uangTunai < $ringkasan['total_bayar']) {
            $this->gagal('Uang tunai kurang dari total bayar.', 'uang_tunai');
        }

        // 4. Simpan transaksi.
        $waktu = now();

        $transaksi = Transaksi::create([
            'no_bon' => $this->nomorBonBerikutnya($waktu),
            'tanggal_waktu' => $waktu,
            'id_kasir' => $data['id_kasir'],
            'id_member' => $member?->id_member,
            'id_user' => $user->id,
            // Pesanan di kasir dibayar tunai dan langsung diserahkan ke pembeli.
            'sumber' => Transaksi::SUMBER_KASIR,
            'metode_bayar' => 'tunai',
            'status' => Transaksi::STATUS_SELESAI,
            'dibayar_pada' => $waktu,
            'selesai_pada' => $waktu,
            'subtotal' => $ringkasan['subtotal'],
            'voucher' => $ringkasan['voucher'],
            'ppn' => $ringkasan['ppn'],
            'total_bayar' => $ringkasan['total_bayar'],
            'uang_tunai' => $uangTunai,
            'kembalian' => $ringkasan['kembalian'],
            'poin_transaksi' => $ringkasan['poin'],
        ]);

        foreach ($baris as $row) {
            $transaksi->details()->create([
                'id_menu' => $row['menu']->id_menu,
                'qty' => $row['qty'],
                'harga_satuan' => $row['harga_satuan'],
                'diskon' => $row['diskon'],
                'subtotal' => $row['subtotal'],
            ]);

            $this->stokService->catat($row['menu'], 'penjualan', -$row['qty'], $user, $transaksi, $transaksi->no_bon);
        }

        if ($member && $ringkasan['poin'] > 0) {
            $member->increment('total_poin', $ringkasan['poin']);
        }

        return $transaksi;
    }

    /**
     * Format: TRX-YYYYMMDD-0001, nomor urut ulang setiap hari.
     * Tanggal pada nomor bon dan tanggal_waktu memakai waktu yang sama ($waktu).
     */
    public function nomorBonBerikutnya(Carbon $waktu): string
    {
        $prefix = 'TRX-'.$waktu->format('Ymd').'-';

        $terakhir = Transaksi::where('no_bon', 'like', $prefix.'%')
            ->lockForUpdate()
            ->orderByDesc('no_bon')
            ->value('no_bon');

        $urutan = $terakhir ? ((int) substr($terakhir, -4)) + 1 : 1;

        return $prefix.str_pad((string) $urutan, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Menu yang sama dipesan di beberapa baris digabung menjadi satu.
     *
     * @return array<int, array{qty:int, diskon:float}>
     */
    private function gabungItemSama(array $items): array
    {
        $hasil = [];

        foreach ($items as $item) {
            $id = (int) $item['id_menu'];
            $hasil[$id]['qty'] = ($hasil[$id]['qty'] ?? 0) + (int) $item['qty'];
            $hasil[$id]['diskon'] = ($hasil[$id]['diskon'] ?? 0) + (float) ($item['diskon'] ?? 0);
        }

        return $hasil;
    }

    private function gagal(string $pesan, string $field = 'items'): never
    {
        throw ValidationException::withMessages([$field => $pesan]);
    }
}
