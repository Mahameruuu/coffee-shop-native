<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Member extends Model
{
    protected $table = 'member';

    protected $primaryKey = 'id_member';

    protected $fillable = ['nama_member', 'total_poin'];

    protected function casts(): array
    {
        return ['total_poin' => 'integer'];
    }

    public function transaksi(): HasMany
    {
        return $this->hasMany(Transaksi::class, 'id_member');
    }
}
