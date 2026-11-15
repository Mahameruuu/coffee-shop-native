<?php

namespace App\Providers;

use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Nama hari/bulan berbahasa Indonesia (misalnya "Oktober 2026").
        Carbon::setLocale(config('app.locale'));

        // Tampilan paginasi memakai Bootstrap 5.
        Paginator::useBootstrapFive();

        // Badge jumlah pesanan online yang perlu diproses di sidebar kasir.
        View::composer('layouts.partials.sidebar', function ($view) {
            $user = auth()->user();

            $view->with('jumlahPesananOnline', $user?->role === User::ROLE_KASIR
                ? Transaksi::online()->where('status', Transaksi::STATUS_DIPROSES)->count()
                : 0);
        });
    }
}
