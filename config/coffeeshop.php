<?php

/*
|--------------------------------------------------------------------------
| Pengaturan Coffee Shop
|--------------------------------------------------------------------------
|
| Semua aturan bisnis yang bisa berubah dikumpulkan di sini supaya cukup
| diubah di satu tempat (dipakai di server, tampilan POS, dan struk).
|
*/

return [

    // Identitas toko yang tampil di struk.
    'toko' => [
        'nama' => env('TOKO_NAMA', 'Coffee Shop'),
        'alamat' => env('TOKO_ALAMAT', 'Jl. Contoh No. 123'),
        'telepon' => env('TOKO_TELEPON', '0812-3456-7890'),
    ],

    // PPN dihitung dari subtotal SEBELUM voucher. 0.11 = 11%.
    'ppn' => 0.11,

    // Setiap kelipatan nilai ini (dari total bayar) member mendapat 1 poin.
    'rupiah_per_poin' => 10000,

    // Tipe member ditentukan otomatis dari total poin: poin >= nilai ini = Gold, di bawahnya = Silver.
    'poin_member_gold' => 100,

    // Batas stok yang dianggap "menipis" (ditandai di halaman stok & POS).
    'stok_minimum' => 5,

    // Pembayaran pesanan online (SIMULASI, tidak terhubung ke bank / penyedia QRIS sungguhan).
    // Nomor VA = prefix + angka dari nomor bon, misalnya 8808 20261106 0001.
    'pembayaran' => [
        'va_bank' => env('VA_BANK', 'BCA'),
        'va_prefix' => env('VA_PREFIX', '8808'),
    ],

];
