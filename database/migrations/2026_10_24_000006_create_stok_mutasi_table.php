<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Riwayat setiap perubahan stok menu.
     * jenis: masuk (stok datang), keluar (rusak/terbuang),
     *        penyesuaian (hasil hitung ulang), penjualan (otomatis dari transaksi).
     */
    public function up(): void
    {
        Schema::create('stok_mutasi', function (Blueprint $table) {
            $table->id('id_mutasi');
            $table->foreignId('id_menu')->constrained('menu', 'id_menu')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('id_transaksi')->nullable()->constrained('transaksi', 'id_transaksi')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('id_user')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->enum('jenis', ['masuk', 'keluar', 'penyesuaian', 'penjualan']);
            // Perubahan stok: positif = bertambah, negatif = berkurang.
            $table->integer('jumlah');
            $table->unsignedInteger('stok_sebelum');
            $table->unsignedInteger('stok_sesudah');
            $table->string('keterangan', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stok_mutasi');
    }
};
