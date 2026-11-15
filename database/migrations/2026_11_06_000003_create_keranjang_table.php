<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keranjang belanja pelanggan sebelum menekan tombol "Pesan".
     * Satu menu hanya satu baris per pelanggan (jumlahnya di kolom qty).
     */
    public function up(): void
    {
        Schema::create('keranjang', function (Blueprint $table) {
            $table->id('id_keranjang');
            $table->foreignId('id_user')->constrained('users')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('id_menu')->constrained('menu', 'id_menu')->cascadeOnUpdate()->cascadeOnDelete();
            $table->unsignedInteger('qty')->default(1);
            $table->timestamps();

            $table->unique(['id_user', 'id_menu']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('keranjang');
    }
};
