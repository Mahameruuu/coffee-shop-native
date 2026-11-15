@extends('layouts.app')

@section('title', 'Detail Transaksi')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h3 mb-0">Detail Transaksi {{ $transaksi->no_bon }}</h1>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('transaksi.index') }}" class="btn btn-outline-secondary">Kembali</a>
            @if ($transaksi->isOnline() && $transaksi->status === \App\Models\Transaksi::STATUS_DIPROSES && ! auth()->user()->isOwner())
                @include('pesanan-online._tombol-selesai')
            @endif
            @if ($transaksi->sudahDibayar())
                <a href="{{ route('transaksi.struk', $transaksi) }}" class="btn btn-coffee"><i class="bi bi-printer"></i> Cetak Struk</a>
            @endif
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <dl class="row mb-0 small-dl">
                        <dt class="col-5">No Bon</dt><dd class="col-7">{{ $transaksi->no_bon }}</dd>
                        <dt class="col-5">Waktu</dt><dd class="col-7">{{ $transaksi->tanggal_waktu->format('d/m/Y H:i') }}</dd>
                        <dt class="col-5">Sumber</dt><dd class="col-7">{{ $transaksi->isOnline() ? 'Pesanan Online (pelanggan)' : 'Kasir (POS)' }}</dd>
                        <dt class="col-5">Status</dt><dd class="col-7"><span class="badge text-bg-{{ $transaksi->warnaStatus() }}">{{ $transaksi->labelStatus() }}</span></dd>
                        <dt class="col-5">Pembayaran</dt><dd class="col-7">{{ $transaksi->labelMetode() }}</dd>
                        @if ($transaksi->isOnline())
                            <dt class="col-5">Pelanggan</dt><dd class="col-7">{{ $transaksi->namaPelanggan() }}</dd>
                            <dt class="col-5">Dibayar</dt><dd class="col-7">{{ $transaksi->dibayar_pada?->format('d/m/Y H:i') ?? '-' }}</dd>
                            <dt class="col-5">Selesai</dt><dd class="col-7">{{ $transaksi->selesai_pada?->format('d/m/Y H:i') ?? '-' }}</dd>
                        @else
                            <dt class="col-5">Kasir</dt><dd class="col-7">{{ $transaksi->namaKasir() }}</dd>
                            <dt class="col-5">Member</dt><dd class="col-7">{{ $transaksi->member?->nama_member ?? 'Non-Member' }}</dd>
                            <dt class="col-5">Diinput oleh</dt><dd class="col-7">{{ $transaksi->user?->name ?? '-' }}</dd>
                        @endif
                    </dl>
                    <hr>
                    <dl class="row mb-0">
                        <dt class="col-6 fw-normal">Subtotal</dt><dd class="col-6 text-end">{{ rupiah($transaksi->subtotal) }}</dd>
                        <dt class="col-6 fw-normal">PPN {{ config('coffeeshop.ppn') * 100 }}%</dt><dd class="col-6 text-end">{{ rupiah($transaksi->ppn) }}</dd>
                        <dt class="col-6 fw-normal">Voucher</dt><dd class="col-6 text-end">- {{ rupiah($transaksi->voucher) }}</dd>
                        <dt class="col-6">Total Bayar</dt><dd class="col-6 text-end fw-bold">{{ rupiah($transaksi->total_bayar) }}</dd>
                        <dt class="col-6 fw-normal">{{ $transaksi->isOnline() ? 'Dibayar' : 'Uang Tunai' }}</dt><dd class="col-6 text-end">{{ rupiah($transaksi->uang_tunai) }}</dd>
                        <dt class="col-6 fw-normal">Kembalian</dt><dd class="col-6 text-end">{{ rupiah($transaksi->kembalian) }}</dd>
                        @if ($transaksi->member)
                            <dt class="col-6 fw-normal">Poin Didapat</dt><dd class="col-6 text-end">{{ $transaksi->poin_transaksi }}</dd>
                        @endif
                    </dl>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white"><h2 class="h6 mb-0">Item Pesanan</h2></div>
                <div class="table-responsive">
                    <table class="table table-striped align-middle mb-0">
                        <thead class="table-light">
                        <tr><th>Menu</th><th class="text-center">Qty</th><th class="text-end">Harga</th><th class="text-end">Diskon</th><th class="text-end">Subtotal</th></tr>
                        </thead>
                        <tbody>
                        @foreach ($transaksi->details as $d)
                            <tr>
                                <td>{{ $d->menu->nama_menu }}</td>
                                <td class="text-center">{{ $d->qty }}</td>
                                <td class="text-end">{{ rupiah($d->harga_satuan) }}</td>
                                <td class="text-end">{{ rupiah($d->diskon) }}</td>
                                <td class="text-end">{{ rupiah($d->subtotal) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
