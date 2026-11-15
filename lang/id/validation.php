<?php

// Pesan validasi berbahasa Indonesia untuk aturan yang dipakai aplikasi.
// Aturan lain yang tidak tercantum akan memakai pesan bawaan (bahasa Inggris).

return [
    'array' => ':attribute harus berupa daftar.',
    'boolean' => ':attribute harus bernilai ya atau tidak.',
    'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    'date' => ':attribute bukan tanggal yang valid.',
    'email' => ':attribute harus berupa alamat email yang valid.',
    'exists' => ':attribute yang dipilih tidak valid.',
    'in' => ':attribute yang dipilih tidak valid.',
    'integer' => ':attribute harus berupa bilangan bulat.',
    'max' => [
        'numeric' => ':attribute tidak boleh lebih dari :max.',
        'string' => ':attribute tidak boleh lebih dari :max karakter.',
        'array' => ':attribute tidak boleh lebih dari :max item.',
    ],
    'min' => [
        'numeric' => ':attribute minimal :min.',
        'string' => ':attribute minimal :min karakter.',
        'array' => ':attribute minimal berisi :min item.',
    ],
    'numeric' => ':attribute harus berupa angka.',
    'required' => ':attribute wajib diisi.',
    'string' => ':attribute harus berupa teks.',
    'unique' => ':attribute sudah digunakan.',

    'custom' => [
        'items' => [
            'required' => 'Pesanan masih kosong. Pilih minimal satu menu.',
            'min' => 'Pesanan masih kosong. Pilih minimal satu menu.',
        ],
    ],

    'attributes' => [
        'name' => 'nama',
        'email' => 'email',
        'password' => 'password',
        'role' => 'role',
        'nama_kasir' => 'nama kasir',
        'id_cabang' => 'ID cabang',
        'nama_member' => 'nama member',
        'total_poin' => 'total poin',
        'nama_menu' => 'nama menu',
        'harga' => 'harga',
        'stok_awal' => 'stok awal',
        'jenis' => 'jenis mutasi',
        'jumlah' => 'jumlah',
        'keterangan' => 'keterangan',
        'id_kasir' => 'kasir',
        'id_member' => 'member',
        'voucher' => 'voucher',
        'uang_tunai' => 'uang tunai',
        'items' => 'pesanan',
        'items.*.id_menu' => 'menu',
        'items.*.qty' => 'jumlah pesanan',
        'items.*.diskon' => 'diskon',
    ],
];
