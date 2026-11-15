<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi dasar data transaksi dari form POS.
 * Aturan yang butuh data database (stok, diskon vs harga, voucher vs subtotal,
 * uang tunai vs total) dicek lagi di TransaksiService.
 */
class StoreTransaksiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'id_kasir' => ['required', 'integer', 'exists:kasir,id_kasir'],
            'id_member' => ['nullable', 'integer', 'exists:member,id_member'],
            'voucher' => ['nullable', 'numeric', 'min:0'],
            'uang_tunai' => ['required', 'numeric', 'min:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id_menu' => ['required', 'integer', 'exists:menu,id_menu'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:1000'],
            'items.*.diskon' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
