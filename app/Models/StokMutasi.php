<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StokMutasi extends Model
{
    public const JENIS = [
        'masuk' => 'Stok Masuk',
        'keluar' => 'Stok Keluar (rusak/terbuang)',
        'penyesuaian' => 'Penyesuaian (hitung ulang)',
        'penjualan' => 'Penjualan',
    ];

    protected $table = 'stok_mutasi';

    protected $primaryKey = 'id_mutasi';

    protected $fillable = [
        'id_menu', 'id_transaksi', 'id_user', 'jenis', 'jumlah', 'stok_sebelum', 'stok_sesudah', 'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'stok_sebelum' => 'integer',
            'stok_sesudah' => 'integer',
        ];
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class, 'id_menu');
    }

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(Transaksi::class, 'id_transaksi');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    public function labelJenis(): string
    {
        return self::JENIS[$this->jenis] ?? $this->jenis;
    }
}
