<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Item di keranjang pelanggan. Pelanggan bisa menambah, mengubah jumlah,
 * dan menghapus item sebelum menekan tombol "Pesan".
 */
class Keranjang extends Model
{
    protected $table = 'keranjang';

    protected $primaryKey = 'id_keranjang';

    protected $fillable = ['id_user', 'id_menu', 'qty'];

    protected function casts(): array
    {
        return ['qty' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class, 'id_menu');
    }

    public function subtotal(): float
    {
        return (float) $this->menu->harga * $this->qty;
    }

    /** Pesan jika item ini tidak bisa dipesan (menu nonaktif / stok kurang), null jika aman. */
    public function masalah(): ?string
    {
        if (! $this->menu->aktif) {
            return 'Menu sedang tidak tersedia. Hapus dari keranjang.';
        }

        if ($this->qty > $this->menu->stok) {
            return $this->menu->stok === 0 ? 'Stok habis. Hapus dari keranjang.' : "Stok tersisa {$this->menu->stok}. Kurangi jumlahnya.";
        }

        return null;
    }
}
