<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detail_transaksi', function (Blueprint $table) {
            $table->id('id_detail');
            $table->foreignId('id_transaksi')->constrained('transaksi', 'id_transaksi')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('id_menu')->constrained('menu', 'id_menu')->cascadeOnUpdate()->restrictOnDelete();
            $table->unsignedInteger('qty')->default(1);
            // Harga disimpan per transaksi agar riwayat tidak berubah saat harga menu diubah.
            $table->decimal('harga_satuan', 12, 2)->default(0);
            $table->decimal('diskon', 12, 2)->default(0);
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_transaksi');
    }
};
