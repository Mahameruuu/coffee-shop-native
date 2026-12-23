<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Akun login aplikasi. Role:
 * - owner     : melihat dashboard, riwayat transaksi, laporan, daftar member; mengelola akun kasir.
 * - kasir     : melayani transaksi POS & pesanan online; mengelola menu, stok, dan member.
 * - pelanggan : memesan sendiri dari HP, membayar via VA/QRIS, lalu mengambil di kasir.
 *               Setiap pelanggan otomatis menjadi member (Silver/Gold) dan mengumpulkan poin.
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

    /** Data member milik akun pelanggan ini. */
    public function member(): HasOne
    {
        return $this->hasOne(Member::class, 'id_user');
    }

    /** Ambil data member pelanggan; dibuat (0 poin) bila belum ada. */
    public function pastikanMember(): Member
    {
        return $this->member()->firstOrCreate([], ['nama_member' => mb_substr($this->name, 0, 100), 'total_poin' => 0]);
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
