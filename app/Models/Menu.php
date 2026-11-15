<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Menu extends Model
{
    protected $table = 'menu';

    protected $primaryKey = 'id_menu';

    protected $fillable = ['nama_menu', 'harga', 'stok', 'aktif'];

    protected function casts(): array
    {
        return [
            'harga' => 'decimal:2',
            'stok' => 'integer',
            'aktif' => 'boolean',
        ];
    }

    /** Hanya menu yang aktif (tampil di POS). */
    public function scopeAktif(Builder $query): void
    {
        $query->where('aktif', true);
    }

    public function stokMenipis(): bool
    {
        return $this->stok <= config('coffeeshop.stok_minimum');
    }

    public function detailTransaksi(): HasMany
    {
        return $this->hasMany(DetailTransaksi::class, 'id_menu');
    }

    public function stokMutasi(): HasMany
    {
        return $this->hasMany(StokMutasi::class, 'id_menu');
    }
}
