@extends('layouts.app')

@section('title', 'Riwayat Transaksi')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h3 mb-0">Riwayat Transaksi</h1>
        @unless (auth()->user()->isOwner())
            <a href="{{ route('transaksi.create') }}" class="btn btn-coffee"><i class="bi bi-cart-plus"></i> Transaksi Baru</a>
        @endunless
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-3"><input type="search" name="search" class="form-control" placeholder="Cari No Bon" value="{{ $search }}"></div>
                <div class="col-sm-4 col-md-2">
                    <select name="sumber" class="form-select" title="Sumber pesanan">
                        <option value="">Semua sumber</option>
                        <option value="kasir" @selected($sumber === 'kasir')>Kasir (POS)</option>
                        <option value="online" @selected($sumber === 'online')>Online</option>
                    </select>
                </div>
                <div class="col-sm-4 col-md-2"><input type="date" name="mulai" class="form-control" value="{{ $mulai }}" title="Dari tanggal"></div>
                <div class="col-sm-4 col-md-2"><input type="date" name="sampai" class="form-control" value="{{ $sampai }}" title="Sampai tanggal"></div>
                <div class="col-auto">
                    <button class="btn btn-outline-secondary"><i class="bi bi-funnel"></i> Filter</button>
                    @if ($search || $sumber || $mulai || $sampai)<a href="{{ route('transaksi.index') }}" class="btn btn-link">Reset</a>@endif
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-striped align-middle mb-0">
                    <thead class="table-light">
                    <tr><th>No Bon</th><th>Waktu</th><th>Kasir</th><th>Pembeli</th><th>Pembayaran</th><th>Status</th><th class="text-end">Total</th><th class="text-end">Aksi</th></tr>
                    </thead>
                    <tbody>
                    @forelse ($transaksi as $t)
                        <tr>
                            <td class="fw-semibold">{{ $t->no_bon }}</td>
                            <td>{{ $t->tanggal_waktu->format('d/m/Y H:i') }}</td>
                            <td>{{ $t->namaKasir() }}</td>
                            <td>{{ $t->isOnline() ? $t->namaPelanggan() : ($t->member?->nama_member ?? 'Non-Member') }}</td>
                            <td>{{ $t->labelMetode() }}</td>
                            <td><span class="badge text-bg-{{ $t->warnaStatus() }}">{{ $t->labelStatus() }}</span></td>
                            <td class="text-end">{{ rupiah($t->total_bayar) }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('transaksi.show', $t) }}" class="btn btn-sm btn-outline-primary">Detail</a>
                                <a href="{{ route('transaksi.struk', $t) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer"></i> Struk</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">Belum ada transaksi.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $transaksi->links() }}</div>
        </div>
    </div>
@endsection
