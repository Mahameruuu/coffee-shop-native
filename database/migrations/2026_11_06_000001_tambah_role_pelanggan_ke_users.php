<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Role baru "pelanggan": memesan sendiri dari HP lalu mengambil pesanan di kasir.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['owner', 'kasir', 'pelanggan'])->default('kasir')->change();
        });
    }

    public function down(): void
    {
        DB::table('users')->where('role', 'pelanggan')->delete();

        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['owner', 'kasir'])->default('kasir')->change();
        });
    }
};
