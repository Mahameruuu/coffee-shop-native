<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Satu transaksi penjualan. Ada dua sumber:
 * - kasir  : dibuat di POS, dibayar tunai, langsung berstatus selesai.
 * - online : dibuat pelanggan dari HP. Alurnya:
 *            menunggu_pembayaran -> (bayar VA/QRIS) -> diproses -> (kasir klik selesai) -> selesai
 *            atau dibatalkan selama belum dibayar.
 */
class Transaksi extends Model
{
    public const SUMBER_KASIR = 'kasir';

    public const SUMBER_ONLINE = 'online';

    public const STATUS_MENUNGGU = 'menunggu_pembayaran';

    public const STATUS_DIPROSES = 'diproses';

    public const STATUS_SELESAI = 'selesai';

    public const STATUS_DIBATALKAN = 'dibatalkan';

    /** Status => [label, warna badge Bootstrap]. */
    public const STATUS = [
        self::STATUS_MENUNGGU => ['Menunggu Pembayaran', 'warning'],
        self::STATUS_DIPROSES => ['Sedang Diproses', 'info'],
        self::STATUS_SELESAI => ['Selesai', 'success'],
        self::STATUS_DIBATALKAN => ['Dibatalkan', 'secondary'],
    ];

    public const METODE = [
        'tunai' => 'Tunai',
        'va' => 'Virtual Account',
        'qris' => 'QRIS',
    ];

    /** Metode yang bisa dipilih pelanggan saat memesan sendiri. */
    public const METODE_ONLINE = ['va', 'qris'];

    protected $table = 'transaksi';

    protected $primaryKey = 'id_transaksi';

    protected $fillable = [
        'no_bon', 'tanggal_waktu', 'id_kasir', 'id_member', 'id_user',
        'sumber', 'metode_bayar', 'status', 'kode_bayar', 'dibayar_pada', 'selesai_pada',
        'subtotal', 'voucher', 'ppn', 'total_bayar', 'uang_tunai', 'kembalian', 'poin_transaksi',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_waktu' => 'datetime',
            'dibayar_pada' => 'datetime',
            'selesai_pada' => 'datetime',
            'subtotal' => 'decimal:2',
            'voucher' => 'decimal:2',
            'ppn' => 'decimal:2',
            'total_bayar' => 'decimal:2',
            'uang_tunai' => 'decimal:2',
            'kembalian' => 'decimal:2',
            'poin_transaksi' => 'integer',
        ];
    }

    /**
     * Transaksi yang sudah dibayar. Hanya transaksi ini yang dihitung
     * di dashboard, riwayat, dan laporan penjualan.
     */
    public function scopeTerbayar(Builder $query): void
    {
        $query->whereIn($this->qualifyColumn('status'), [self::STATUS_DIPROSES, self::STATUS_SELESAI]);
    }

    public function scopeOnline(Builder $query): void
    {
        $query->where($this->qualifyColumn('sumber'), self::SUMBER_ONLINE);
    }

    public function kasir(): BelongsTo
    {
        return $this->belongsTo(Kasir::class, 'id_kasir');
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'id_member');
    }

    /** Akun yang membuat transaksi: kasir/owner (POS) atau pelanggan (online). */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    public function details(): HasMany
    {
        return $this->hasMany(DetailTransaksi::class, 'id_transaksi');
    }

    public function isOnline(): bool
    {
        return $this->sumber === self::SUMBER_ONLINE;
    }

    public function sudahDibayar(): bool
    {
        return in_array($this->status, [self::STATUS_DIPROSES, self::STATUS_SELESAI], true);
    }

    public function labelStatus(): string
    {
        return self::STATUS[$this->status][0] ?? $this->status;
    }

    public function warnaStatus(): string
    {
        return self::STATUS[$this->status][1] ?? 'secondary';
    }

    public function labelMetode(): string
    {
        return self::METODE[$this->metode_bayar] ?? $this->metode_bayar;
    }

    /** Nama kasir untuk tampilan; pesanan online tidak memilih kasir. */
    public function namaKasir(): string
    {
        return $this->kasir?->nama_kasir ?? ($this->isOnline() ? 'Pesanan Online' : '-');
    }

    public function namaPelanggan(): string
    {
        return $this->user?->name ?? 'Pelanggan';
    }
}
