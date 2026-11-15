@extends('layouts.app')

@section('title', 'Riwayat Stok')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h3 mb-0">Riwayat Stok</h1>
        <a href="{{ route('stok.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Kembali ke Stok</a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-sm-5 col-md-4">
                    <select name="menu" class="form-select">
                        <option value="">Semua menu</option>
                        @foreach ($menus as $m)
                            <option value="{{ $m->id_menu }}" @selected($idMenu === $m->id_menu)>{{ $m->nama_menu }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-4 col-md-3">
                    <select name="jenis" class="form-select">
                        <option value="">Semua jenis</option>
                        @foreach (\App\Models\StokMutasi::JENIS as $kode => $label)
                            <option value="{{ $kode }}" @selected($jenis === $kode)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto"><button class="btn btn-outline-secondary"><i class="bi bi-funnel"></i> Filter</button></div>
            </form>

            <div class="table-responsive">
                <table class="table table-striped align-middle mb-0">
                    <thead class="table-light">
                    <tr><th>Waktu</th><th>Menu</th><th>Jenis</th><th class="text-center">Perubahan</th><th class="text-center">Stok</th><th>Keterangan</th><th>Oleh</th></tr>
                    </thead>
                    <tbody>
                    @forelse ($mutasi as $m)
                        <tr>
                            <td class="text-nowrap">{{ $m->created_at->format('d/m/Y H:i') }}</td>
                            <td>{{ $m->menu->nama_menu }}</td>
                            <td>{{ $m->labelJenis() }}</td>
                            <td class="text-center fw-semibold {{ $m->jumlah < 0 ? 'text-danger' : 'text-success' }}">{{ $m->jumlah > 0 ? '+' : '' }}{{ $m->jumlah }}</td>
                            <td class="text-center text-nowrap">{{ $m->stok_sebelum }} → {{ $m->stok_sesudah }}</td>
                            <td>
                                @if ($m->transaksi)
                                    <a href="{{ route('transaksi.show', $m->transaksi) }}">{{ $m->transaksi->no_bon }}</a>
                                @else
                                    {{ $m->keterangan ?? '-' }}
                                @endif
                            </td>
                            <td>{{ $m->user?->name ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada riwayat stok.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $mutasi->links() }}</div>
        </div>
    </div>
@endsection
