<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\Pelanggan\KeranjangController;
use App\Http\Controllers\Pelanggan\PesananController;
use App\Http\Controllers\Pelanggan\PesanController;
use App\Http\Controllers\Pelanggan\ProfilController;
use App\Http\Controllers\PesananOnlineController;
use App\Http\Controllers\StokController;
use App\Http\Controllers\TransaksiController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// ---------- Login pelanggan + Daftar, dan login owner & kasir (halaman terpisah) ----------
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.attempt');
    Route::get('/admin/login', [AuthController::class, 'showLoginStaf'])->name('admin.login');
    Route::post('/admin/login', [AuthController::class, 'loginStaf'])->middleware('throttle:5,1')->name('admin.login.attempt');
    Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Owner & kasir melihat dashboard; pelanggan diarahkan ke halaman Pesan.
    Route::get('/', DashboardController::class)->name('dashboard');

    // ---------- Pelanggan (pesan sendiri dari HP, ambil di kasir) ----------
    Route::middleware('role:pelanggan')->group(function () {
        Route::get('/pesan', [PesanController::class, 'index'])->name('pesan.index');
        Route::get('/profil', [ProfilController::class, 'show'])->name('profil');

        Route::post('/keranjang', [KeranjangController::class, 'store'])->name('keranjang.store');
        Route::patch('/keranjang/{keranjang}', [KeranjangController::class, 'update'])->name('keranjang.update');
        Route::delete('/keranjang/{keranjang}', [KeranjangController::class, 'destroy'])->name('keranjang.destroy');

        Route::get('/pesanan', [PesananController::class, 'index'])->name('pesanan.index');
        Route::post('/pesanan', [PesananController::class, 'store'])->name('pesanan.store');
        Route::get('/pesanan/{transaksi}', [PesananController::class, 'show'])->name('pesanan.show');
        Route::get('/pesanan/{transaksi}/status', [PesananController::class, 'status'])->name('pesanan.status');
        Route::post('/pesanan/{transaksi}/bayar', [PesananController::class, 'bayar'])->name('pesanan.bayar');
        Route::post('/pesanan/{transaksi}/batal', [PesananController::class, 'batal'])->name('pesanan.batal');
    });

    // ---------- Owner & Kasir: riwayat transaksi, daftar member ----------
    Route::middleware('role:owner,kasir')->group(function () {
        Route::get('/transaksi', [TransaksiController::class, 'index'])->name('transaksi.index');
        Route::get('/transaksi/{transaksi}', [TransaksiController::class, 'show'])
            ->whereNumber('transaksi')->name('transaksi.show');
        Route::get('/transaksi/{transaksi}/struk', [TransaksiController::class, 'struk'])->name('transaksi.struk');

        // Daftar member Gold/Silver: owner hanya melihat, kasir juga mengelola.
        Route::get('/member', [MemberController::class, 'index'])->name('member.index');
    });

    // ---------- Khusus Kasir: melayani pembeli, menu, stok, member ----------
    Route::middleware('role:kasir')->group(function () {
        Route::resource('menu', MenuController::class)->except('show');
        Route::patch('/menu/{menu}/status', [MenuController::class, 'toggleAktif'])->name('menu.status');

        Route::get('/stok', [StokController::class, 'index'])->name('stok.index');
        Route::get('/stok/riwayat', [StokController::class, 'riwayat'])->name('stok.riwayat');
        Route::get('/stok/{menu}/ubah', [StokController::class, 'create'])->name('stok.create');
        Route::post('/stok/{menu}', [StokController::class, 'store'])->name('stok.store');

        Route::get('/transaksi/baru', [TransaksiController::class, 'create'])->name('transaksi.create');
        Route::post('/transaksi', [TransaksiController::class, 'store'])->name('transaksi.store');

        Route::get('/pesanan-online', [PesananOnlineController::class, 'index'])->name('pesanan-online.index');
        Route::patch('/pesanan-online/{transaksi}/selesai', [PesananOnlineController::class, 'selesai'])->name('pesanan-online.selesai');

        Route::resource('member', MemberController::class)->except(['index', 'show']);
    });

    // ---------- Khusus Owner: akun kasir (anak buah), laporan ----------
    Route::middleware('role:owner')->group(function () {
        Route::resource('akun-kasir', UserController::class)->except('show')
            ->parameters(['akun-kasir' => 'user']);

        Route::get('/laporan/{jenis}', [LaporanController::class, 'show'])
            ->whereIn('jenis', ['harian', 'bulanan', 'tahunan'])->name('laporan.show');
        Route::get('/laporan/{jenis}/export/{format}', [LaporanController::class, 'export'])
            ->whereIn('jenis', ['harian', 'bulanan', 'tahunan'])
            ->whereIn('format', ['pdf', 'excel'])->name('laporan.export');
    });
});
