<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Setiap akun pelanggan otomatis menjadi member (Silver/Gold dihitung dari poin).
 * member.id_user menghubungkan data member dengan akun pelanggan; member yang dibuat kasir tetap boleh tanpa akun.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('member', function (Blueprint $table) {
            $table->foreignId('id_user')->nullable()->unique()->after('id_member')
                ->constrained('users')->cascadeOnUpdate()->nullOnDelete();
        });

        // Akun pelanggan yang sudah ada dibuatkan data member. Pesanan online lamanya dihubungkan ke member itu,
        // dan poin dari pesanan yang sudah dibayar langsung dihitung supaya tipe Silver/Gold-nya sesuai.
        $rupiahPerPoin = (int) config('coffeeshop.rupiah_per_poin');
        $pelanggan = DB::table('users')->where('role', 'pelanggan')->get(['id', 'name']);

        foreach ($pelanggan as $user) {
            $idMember = DB::table('member')->insertGetId([
                'id_user' => $user->id,
                'nama_member' => mb_substr($user->name, 0, 100),
                'total_poin' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ], 'id_member');

            $totalPoin = 0;
            $pesanan = DB::table('transaksi')->where('sumber', 'online')->where('id_user', $user->id)
                ->where('status', '!=', 'dibatalkan')->get(['id_transaksi', 'status', 'total_bayar']);

            foreach ($pesanan as $p) {
                $poin = (int) floor($p->total_bayar / $rupiahPerPoin);
                DB::table('transaksi')->where('id_transaksi', $p->id_transaksi)
                    ->update(['id_member' => $idMember, 'poin_transaksi' => $poin]);

                // Pesanan yang belum dibayar mendapat poinnya nanti saat dibayar.
                if (in_array($p->status, ['diproses', 'selesai'], true)) {
                    $totalPoin += $poin;
                }
            }

            DB::table('member')->where('id_member', $idMember)->update(['total_poin' => $totalPoin]);
        }
    }

    public function down(): void
    {
        DB::table('transaksi')->where('sumber', 'online')->update(['id_member' => null, 'poin_transaksi' => 0]);

        Schema::table('member', function (Blueprint $table) {
            $table->dropForeign(['id_user']);
            $table->dropUnique(['id_user']);
            $table->dropColumn('id_user');
        });
    }
};
