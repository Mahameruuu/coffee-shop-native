<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaksi', function (Blueprint $table) {
            $table->id('id_transaksi');
            $table->string('no_bon', 50)->unique();
            $table->dateTime('tanggal_waktu')->index();
            $table->foreignId('id_kasir')->constrained('kasir', 'id_kasir')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('id_member')->nullable()->constrained('member', 'id_member')->cascadeOnUpdate()->restrictOnDelete();
            // Akun yang sedang login saat transaksi dibuat (jejak penginput).
            $table->foreignId('id_user')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('voucher', 12, 2)->default(0);
            $table->decimal('ppn', 12, 2)->default(0);
            $table->decimal('total_bayar', 12, 2)->default(0);
            $table->decimal('uang_tunai', 12, 2)->default(0);
            $table->decimal('kembalian', 12, 2)->default(0);
            $table->unsignedInteger('poin_transaksi')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksi');
    }
};
