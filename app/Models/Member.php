<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Member extends Model
{
    protected $table = 'member';

    protected $primaryKey = 'id_member';

    /** Tipe member, otomatis dari total poin (lihat config coffeeshop.poin_member_gold). */
    public const TIPE_GOLD = 'gold';

    public const TIPE_SILVER = 'silver';

    public const TIPE = [self::TIPE_GOLD => 'Gold', self::TIPE_SILVER => 'Silver'];

    protected $fillable = ['nama_member', 'total_poin', 'id_user'];

    protected function casts(): array
    {
        return ['total_poin' => 'integer'];
    }

    public static function poinGold(): int
    {
        return (int) config('coffeeshop.poin_member_gold');
    }

    public function tipe(): string
    {
        return $this->total_poin >= self::poinGold() ? self::TIPE_GOLD : self::TIPE_SILVER;
    }

    public function labelTipe(): string
    {
        return self::TIPE[$this->tipe()];
    }

    /** Sisa poin yang dibutuhkan member Silver untuk naik ke Gold. */
    public function poinMenujuGold(): int
    {
        return max(self::poinGold() - $this->total_poin, 0);
    }

    /** Filter member berdasarkan tipe: Member::filterTipe('gold')->get(). */
    public function scopeFilterTipe(Builder $query, string $tipe): void
    {
        $tipe === self::TIPE_GOLD
            ? $query->where('total_poin', '>=', self::poinGold())
            : $query->where('total_poin', '<', self::poinGold());
    }

    /** Akun pelanggan pemilik member ini (kosong untuk member yang didaftarkan kasir). */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    public function transaksi(): HasMany
    {
        return $this->hasMany(Transaksi::class, 'id_member');
    }
}
