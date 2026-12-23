<?php

namespace Database\Seeders;

use App\Models\Keranjang;
use App\Models\Menu;
use App\Models\User;
use App\Services\PesananOnlineService;
use App\Services\TransaksiService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Data untuk presentasi: 3 kasir, 4 member (2 Gold, 2 Silver), 10 transaksi.
 *
 * Jalankan di database yang bersih (SEMUA DATA LAMA DIHAPUS):
 *   php artisan migrate:fresh --seed --seeder=PresentasiSeeder
 *
 * Semua akun memakai format email nama@gmail.com dan password nama123.
 * Transaksi dibuat lewat service yang sama dengan aplikasi (stok berkurang, poin bertambah,
 * nomor bon berurutan) dan tanggalnya relatif terhadap hari seeder dijalankan:
 * 3 hari lalu sampai hari ini, jadi laporan "hari ini" selalu berisi data.
 */
class PresentasiSeeder extends Seeder
{
    /** Kasir (akun login). */
    private const KASIR = ['Aji', 'Salsa', 'Zahra'];

    /** Member = akun pelanggan. Poin awal = poin dari kunjungan sebelumnya (sebelum 10 transaksi di bawah). */
    private const MEMBER = [
        'Raisa' => 110,   // Gold
        'Akbar' => 95,    // Gold setelah transaksi (95 + 5 + 9 = 109)
        'Ariska' => 30,   // Silver
        'Rangga' => 10,   // Silver
    ];

    public function __construct(
        private TransaksiService $transaksi,
        private PesananOnlineService $pesananOnline,
    ) {}

    public function run(): void
    {
        $this->call(DataDasarSeeder::class); // akun owner + 5 menu

        $kasir = collect(self::KASIR)->mapWithKeys(fn ($nama) => [$nama => $this->akun($nama, User::ROLE_KASIR)]);

        $member = collect(self::MEMBER)->mapWithKeys(function ($poin, $nama) {
            $user = $this->akun($nama, User::ROLE_PELANGGAN);
            $user->pastikanMember()->update(['total_poin' => $poin]);

            return [$nama => $user];
        });

        // ----- 10 transaksi: [hari lalu, jam, ...] -----
        // POS kasir : pos(hariLalu, jam, kasir, member|null, [menu => qty | [qty, diskon]], voucher, uangPas)
        // Online    : online(hariLalu, jam, pelanggan, [menu => qty], metode, selesai?)
        $this->pos(3, '08:15', $kasir['Aji'], null, ['Americano' => 2]);
        $this->pos(3, '13:40', $kasir['Salsa'], $member['Raisa'], ['Cafe Latte' => 2, 'Croissant' => 1], voucher: 5000);
        $this->pos(2, '09:05', $kasir['Zahra'], $member['Ariska'], ['Cappuccino' => 1, 'Croissant' => 1]);
        $this->online(2, '11:20', $member['Akbar'], ['Cafe Latte' => 1, 'Espresso' => 1], 'qris', selesai: true);
        $this->pos(2, '16:20', $kasir['Aji'], null, ['Espresso' => 3]);
        $this->pos(1, '10:10', $kasir['Salsa'], $member['Rangga'], ['Americano' => 1, 'Croissant' => [2, 5000]]);
        $this->online(1, '12:30', $member['Raisa'], ['Cappuccino' => 2, 'Croissant' => 1], 'va', selesai: true);
        $this->pos(1, '18:45', $kasir['Zahra'], $member['Akbar'], ['Cafe Latte' => 3]);
        $this->pos(0, '09:30', $kasir['Aji'], null, ['Cappuccino' => 1, 'Americano' => 1], uangPas: true);
        // Masih "diproses": bisa didemokan dengan tombol "Pesanan Selesai" di halaman Pesanan Online.
        $this->online(0, '10:15', $member['Ariska'], ['Cafe Latte' => 1, 'Croissant' => 1], 'qris', selesai: false);

        Carbon::setTestNow(); // kembalikan jam normal
    }

    /** Akun dengan format email nama@gmail.com dan password nama123. */
    private function akun(string $nama, string $role): User
    {
        $kode = strtolower($nama);

        return User::firstOrCreate(
            ['email' => "{$kode}@gmail.com"],
            ['name' => $nama, 'password' => "{$kode}123", 'role' => $role],
        );
    }

    /** Waktu transaksi: N hari lalu pada jam tertentu, tidak boleh melewati waktu sekarang. */
    private function waktu(int $hariLalu, string $jam, int $tambahMenit = 0): Carbon
    {
        Carbon::setTestNow(); // bandingkan dengan jam asli
        $waktu = today()->subDays($hariLalu)->setTimeFromTimeString($jam)->addMinutes($tambahMenit);

        // Jam transaksi "hari ini" yang belum terjadi digeser ke beberapa menit lalu.
        return $waktu->isFuture() ? now()->subMinutes(30 - $tambahMenit)->max(today()) : $waktu;
    }

    /** Transaksi di kasir (POS), dibayar tunai. */
    private function pos(int $hariLalu, string $jam, User $kasir, ?User $member, array $pesanan, int $voucher = 0, bool $uangPas = false): void
    {
        $items = [];
        $subtotal = 0;
        foreach ($pesanan as $namaMenu => $isi) {
            [$qty, $diskon] = is_array($isi) ? $isi : [$isi, 0];
            $menu = Menu::where('nama_menu', $namaMenu)->firstOrFail();
            $items[] = ['id_menu' => $menu->id_menu, 'qty' => $qty, 'diskon' => $diskon];
            $subtotal += $menu->harga * $qty - $diskon;
        }

        $total = TransaksiService::hitungRingkasan($subtotal, $voucher, 0, $member !== null)['total_bayar'];
        // Pembeli membayar uang pas atau dengan pecahan Rp 10.000 terdekat ke atas.
        $uangTunai = $uangPas ? $total : ceil($total / 10000) * 10000;

        Carbon::setTestNow($this->waktu($hariLalu, $jam));
        $this->transaksi->simpan([
            'id_member' => $member?->member->id_member,
            'voucher' => $voucher,
            'uang_tunai' => $uangTunai,
            'items' => $items,
        ], $kasir);
    }

    /** Pesanan online dari HP pelanggan: pesan -> bayar (3 menit kemudian) -> selesai (15 menit kemudian). */
    private function online(int $hariLalu, string $jam, User $pelanggan, array $pesanan, string $metode, bool $selesai): void
    {
        Carbon::setTestNow($this->waktu($hariLalu, $jam));
        foreach ($pesanan as $namaMenu => $qty) {
            Keranjang::create(['id_user' => $pelanggan->id, 'id_menu' => Menu::where('nama_menu', $namaMenu)->value('id_menu'), 'qty' => $qty]);
        }
        $transaksi = $this->pesananOnline->buat($pelanggan, $metode);

        Carbon::setTestNow($this->waktu($hariLalu, $jam, 3));
        $this->pesananOnline->bayar($transaksi);

        if ($selesai) {
            Carbon::setTestNow($this->waktu($hariLalu, $jam, 15));
            $this->pesananOnline->selesaikan($transaksi);
        }
    }
}
