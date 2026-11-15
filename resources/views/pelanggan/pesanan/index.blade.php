@extends('layouts.app')

@section('title', 'Pesanan Saya')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h3 mb-0">Pesanan Saya</h1>
        <a href="{{ route('pesan.index') }}" class="btn btn-coffee"><i class="bi bi-cup-hot"></i> Pesan Menu</a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="list-group list-group-flush">
            @forelse ($pesanan as $p)
                <a href="{{ route('pesanan.show', $p) }}" class="list-group-item list-group-item-action py-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <div class="fw-semibold">{{ $p->no_bon }}</div>
                            <div class="small text-muted">{{ $p->tanggal_waktu->format('d/m/Y H:i') }} · {{ $p->details_count }} menu · {{ $p->labelMetode() }}</div>
                        </div>
                        <div class="text-end">
                            <div class="fw-semibold">{{ rupiah($p->total_bayar) }}</div>
                            <span class="badge text-bg-{{ $p->warnaStatus() }}">{{ $p->labelStatus() }}</span>
                        </div>
                    </div>
                </a>
            @empty
                <div class="list-group-item text-center text-muted py-5">
                    <i class="bi bi-bag fs-2 d-block mb-1"></i>
                    Belum ada pesanan. <a href="{{ route('pesan.index') }}">Pesan sekarang</a>
                </div>
            @endforelse
        </div>
    </div>
    <div class="mt-3">{{ $pesanan->links() }}</div>
@endsection
