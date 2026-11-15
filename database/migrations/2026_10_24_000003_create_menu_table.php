<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu', function (Blueprint $table) {
            $table->id('id_menu');
            $table->string('nama_menu', 150)->index();
            $table->decimal('harga', 12, 2)->default(0);
            // Stok dikelola owner lewat menu Stok, berkurang otomatis saat transaksi.
            $table->unsignedInteger('stok')->default(0);
            // Menu nonaktif tidak tampil di POS, tetapi riwayat transaksinya tetap aman.
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu');
    }
};
