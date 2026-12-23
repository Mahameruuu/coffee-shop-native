<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Coffee shop tidak punya cabang lagi, jadi daftar "nama petugas" (Kasir Pagi/Sore + id_cabang) tidak dipakai.
 * Kasir sebuah transaksi sekarang = akun kasir yang login (kolom transaksi.id_user).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaksi', function (Blueprint $table) {
            $table->dropForeign(['id_kasir']);
            $table->dropColumn('id_kasir');
        });

        Schema::dropIfExists('kasir');
    }

    public function down(): void
    {
        Schema::create('kasir', function (Blueprint $table) {
            $table->id('id_kasir');
            $table->string('nama_kasir', 100)->index();
            $table->unsignedInteger('id_cabang')->nullable();
            $table->timestamps();
        });

        Schema::table('transaksi', function (Blueprint $table) {
            $table->foreignId('id_kasir')->nullable()->after('tanggal_waktu')
                ->constrained('kasir', 'id_kasir')->cascadeOnUpdate()->restrictOnDelete();
        });
    }
};
