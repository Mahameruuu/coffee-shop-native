@extends('layouts.app')

@section('title', 'Pesanan Online')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
        <h1 class="h3 mb-0">Pesanan Online</h1>
        <a href="{{ route('pesanan-online.index', ['tab' => $tab]) }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-clockwise"></i> Muat Ulang</a>
    </div>
    <p class="text-muted">
        Pesanan yang dibuat pelanggan dari HP masing-masing dan <strong>sudah dibayar</strong> (VA/QRIS).
        Siapkan pesanannya, lalu klik <strong>Pesanan Selesai</strong> saat siap diambil di kasir.
    </p>

    <ul class="nav nav-pills mb-3">
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'diproses' ? 'active' : '' }}" href="{{ route('pesanan-online.index') }}">
                Perlu Diproses <span class="badge {{ $tab === 'diproses' ? 'text-bg-light' : 'text-bg-warning' }}">{{ $jumlahDiproses }}</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'selesai' ? 'active' : '' }}" href="{{ route('pesanan-online.index', ['tab' => 'selesai']) }}">Selesai Hari Ini</a>
        </li>
    </ul>

    <div class="row g-3">
        @forelse ($pesanan as $transaksi)
            <div class="col-md-6 col-xl-4">
                <div class="card border-0 shadow-sm h-100 pesanan-card">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-bold">{{ $transaksi->no_bon }}</div>
                            <div class="small text-muted"><i class="bi bi-person"></i> {{ $transaksi->namaPelanggan() }}</div>
                        </div>
                        <span class="badge text-bg-{{ $transaksi->warnaStatus() }}">{{ $transaksi->labelStatus() }}</span>
                    </div>
                    <ul class="list-group list-group-flush">
                        @foreach ($transaksi->details as $d)
                            <li class="list-group-item d-flex justify-content-between">
                                <span><strong>{{ $d->qty }}×</strong> {{ $d->menu->nama_menu }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <div class="card-body small">
                        <div class="d-flex justify-content-between"><span class="text-muted">Dibayar</span><span>{{ $transaksi->dibayar_pada?->format('d/m/Y H:i') }} · {{ $transaksi->labelMetode() }}</span></div>
                        @if ($transaksi->selesai_pada)
                            <div class="d-flex justify-content-between"><span class="text-muted">Selesai</span><span>{{ $transaksi->selesai_pada->format('d/m/Y H:i') }}</span></div>
                        @endif
                        <div class="d-flex justify-content-between fw-semibold mt-1"><span>Total</span><span>{{ rupiah($transaksi->total_bayar) }}</span></div>
                    </div>
                    <div class="card-footer bg-white d-flex gap-2">
                        <a href="{{ route('transaksi.show', $transaksi) }}" class="btn btn-outline-secondary">Detail</a>
                        @if ($transaksi->status === \App\Models\Transaksi::STATUS_DIPROSES)
                            @include('pesanan-online._tombol-selesai', ['kelasForm' => 'flex-grow-1', 'kelasTombol' => 'w-100'])
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="text-center text-muted border rounded-3 bg-white py-5">
                    <i class="bi bi-inbox fs-2 d-block mb-1"></i>
                    {{ $tab === 'diproses' ? 'Belum ada pesanan online yang perlu diproses.' : 'Belum ada pesanan online yang selesai hari ini.' }}
                </div>
            </div>
        @endforelse
    </div>
@endsection

@if ($tab === 'diproses')
    @push('scripts')
        <script>
            // Muat ulang otomatis setiap 30 detik agar pesanan baru langsung terlihat.
            setTimeout(() => location.reload(), 30000);
        </script>
    @endpush
@endif
