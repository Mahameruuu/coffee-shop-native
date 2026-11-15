<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Akun login aplikasi. Role:
 * - owner     : mengelola menu, stok, kasir, user; melihat riwayat transaksi dan laporan.
 * - kasir     : melayani transaksi POS & pesanan online; mengelola menu, stok, dan member.
 * - pelanggan : memesan sendiri dari HP, membayar via VA/QRIS, lalu mengambil di kasir.
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_OWNER = 'owner';

    public const ROLE_KASIR = 'kasir';

    public const ROLE_PELANGGAN = 'pelanggan';

    public const ROLES = [self::ROLE_OWNER, self::ROLE_KASIR, self::ROLE_PELANGGAN];

    protected $fillable = ['name', 'email', 'password', 'role'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isOwner(): bool
    {
        return $this->role === self::ROLE_OWNER;
    }

    public function isPelanggan(): bool
    {
        return $this->role === self::ROLE_PELANGGAN;
    }

    /** Isi keranjang pelanggan (sebelum menekan tombol Pesan). */
    public function keranjang(): HasMany
    {
        return $this->hasMany(Keranjang::class, 'id_user');
    }

    /** Pesanan online yang dibuat pelanggan ini. */
    public function pesananOnline(): HasMany
    {
        return $this->hasMany(Transaksi::class, 'id_user')->where('sumber', Transaksi::SUMBER_ONLINE);
    }
}
