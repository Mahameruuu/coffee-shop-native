@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h3 mb-0">Dashboard</h1>
            <div class="text-muted small">{{ now()->translatedFormat('l, d F Y') }}</div>
        </div>
        @unless (auth()->user()->isOwner())
            <a href="{{ route('transaksi.create') }}" class="btn btn-coffee btn-lg"><i class="bi bi-cart-plus me-1"></i> Mulai Transaksi</a>
        @endunless
    </div>

    @php
        $cards = [
            ['Transaksi Hari Ini', $transaksiHariIni, 'bi-receipt', 'primary'],
            ['Pendapatan Hari Ini', rupiah($pendapatanHariIni), 'bi-cash-coin', 'success'],
        ];
        if (auth()->user()->isOwner()) {
            $cards[] = ['Pendapatan Bulan Ini', rupiah($pendapatanBulanIni), 'bi-calendar-check', 'info'];
        } else {
            $cards[] = ['Pesanan Online Diproses', $pesananOnlineDiproses, 'bi-phone', 'warning', route('pesanan-online.index')];
            $cards[] = ['Menu Stok Menipis', $stokMenipis->count(), 'bi-box-seam', 'danger', route('stok.index')];
        }
    @endphp

    <div class="row g-3 mb-4">
        @foreach ($cards as $card)
            @php [$judul, $nilai, $icon, $warna] = $card; @endphp
            <div class="col-sm-6 col-xl">
                <div class="card stat-card shadow-sm h-100 position-relative">
                    <div class="card-body d-flex justify-content-between align-items-start">
                        <div>
                            <div class="text-muted small">{{ $judul }}</div>
                            <div class="fs-4 fw-bold mt-1">{{ $nilai }}</div>
                        </div>
                        <span class="icon bg-{{ $warna }}-subtle text-{{ $warna }}"><i class="bi {{ $icon }}"></i></span>
                    </div>
                    @isset($card[4])<a href="{{ $card[4] }}" class="stretched-link" aria-label="Buka {{ $judul }}"></a>@endisset
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-4">
        <div class="{{ isset($stokMenipis) ? 'col-xl-8' : 'col-12' }}">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h2 class="h6 mb-0">Transaksi Terbaru</h2>
                    <a href="{{ route('transaksi.index') }}" class="small">Lihat semua</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                        <tr><th>No Bon</th><th>Waktu</th><th>Kasir</th><th>Pembeli</th><th class="text-end">Total</th></tr>
                        </thead>
                        <tbody>
                        @forelse ($transaksiTerbaru as $t)
                            <tr>
                                <td><a href="{{ route('transaksi.show', $t) }}">{{ $t->no_bon }}</a></td>
                                <td>{{ $t->tanggal_waktu->format('d/m/Y H:i') }}</td>
                                <td>{{ $t->namaKasir() }}</td>
                                <td>{{ $t->isOnline() ? $t->namaPelanggan() : ($t->member?->nama_member ?? 'Non-Member') }}</td>
                                <td class="text-end">{{ rupiah($t->total_bayar) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">Belum ada transaksi.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        @isset($stokMenipis)
        <div class="col-xl-4">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h2 class="h6 mb-0">Stok Menipis (≤ {{ config('coffeeshop.stok_minimum') }})</h2>
                    <a href="{{ route('stok.index') }}" class="small">Kelola stok</a>
                </div>
                <ul class="list-group list-group-flush">
                    @forelse ($stokMenipis as $menu)
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            {{ $menu->nama_menu }}
                            <span class="badge {{ $menu->stok === 0 ? 'text-bg-danger' : 'text-bg-warning' }}">{{ $menu->stok }}</span>
                        </li>
                    @empty
                        <li class="list-group-item text-muted">Semua stok aman.</li>
                    @endforelse
                </ul>
            </div>
        </div>
        @endisset
    </div>
@endsection
