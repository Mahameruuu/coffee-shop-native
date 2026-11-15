<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Petugas kasir yang dipilih saat transaksi (misalnya Kasir Pagi / Kasir Sore).
 */
class Kasir extends Model
{
    protected $table = 'kasir';

    protected $primaryKey = 'id_kasir';

    protected $fillable = ['nama_kasir', 'id_cabang'];

    public function transaksi(): HasMany
    {
        return $this->hasMany(Transaksi::class, 'id_kasir');
    }
}
