<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Transaksi sekarang punya dua sumber:
     * - kasir  : dibuat kasir di POS, dibayar tunai, langsung selesai.
     * - online : dibuat pelanggan dari HP, dibayar lewat VA/QRIS, lalu diproses
     *            dan ditandai selesai oleh kasir/owner saat siap diambil.
     *
     * Untuk pesanan online, id_user = akun pelanggan yang memesan.
     */
    public function up(): void
    {
        // Pesanan online tidak memilih kasir, jadi id_kasir boleh kosong.
        // Foreign key dilepas dulu agar kolom bisa diubah (aman untuk MySQL & SQLite).
        Schema::table('transaksi', function (Blueprint $table) {
            $table->dropForeign(['id_kasir']);
        });

        Schema::table('transaksi', function (Blueprint $table) {
            $table->unsignedBigInteger('id_kasir')->nullable()->change();
            $table->foreign('id_kasir')->references('id_kasir')->on('kasir')->cascadeOnUpdate()->restrictOnDelete();

            $table->enum('sumber', ['kasir', 'online'])->default('kasir')->after('id_user')->index();
            $table->enum('metode_bayar', ['tunai', 'va', 'qris'])->default('tunai')->after('sumber');
            // menunggu_pembayaran -> diproses -> selesai, atau dibatalkan sebelum dibayar.
            $table->enum('status', ['menunggu_pembayaran', 'diproses', 'selesai', 'dibatalkan'])
                ->default('selesai')->after('metode_bayar')->index();
            // Nomor Virtual Account atau isi kode QRIS (simulasi).
            $table->string('kode_bayar', 100)->nullable()->after('status');
            $table->dateTime('dibayar_pada')->nullable()->after('kode_bayar');
            $table->dateTime('selesai_pada')->nullable()->after('dibayar_pada');
        });

        // Transaksi POS lama dianggap sudah dibayar & selesai pada waktu transaksinya.
        DB::table('transaksi')->update([
            'dibayar_pada' => DB::raw('tanggal_waktu'),
            'selesai_pada' => DB::raw('tanggal_waktu'),
        ]);
    }

    public function down(): void
    {
        // Pesanan online tidak punya kasir, jadi dihapus agar id_kasir bisa wajib lagi.
        DB::table('transaksi')->where('sumber', 'online')->delete();

        Schema::table('transaksi', function (Blueprint $table) {
            $table->dropIndex(['sumber']);
            $table->dropIndex(['status']);
            $table->dropColumn(['sumber', 'metode_bayar', 'status', 'kode_bayar', 'dibayar_pada', 'selesai_pada']);
            $table->dropForeign(['id_kasir']);
        });

        Schema::table('transaksi', function (Blueprint $table) {
            $table->unsignedBigInteger('id_kasir')->nullable(false)->change();
            $table->foreign('id_kasir')->references('id_kasir')->on('kasir')->cascadeOnUpdate()->restrictOnDelete();
        });
    }
};
