@extends('layouts.app')

@section('title', 'Stok Menu')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h3 mb-0">Stok Menu</h1>
        <a href="{{ route('stok.riwayat') }}" class="btn btn-outline-secondary"><i class="bi bi-clock-history"></i> Riwayat Stok</a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            @include('partials.pencarian', ['placeholder' => 'Cari nama menu'])
            <div class="table-responsive">
                <table class="table table-striped align-middle mb-0">
                    <thead class="table-light">
                    <tr><th>Menu</th><th class="text-center">Status</th><th class="text-center">Stok</th><th class="text-end">Aksi</th></tr>
                    </thead>
                    <tbody>
                    @forelse ($menus as $menu)
                        <tr>
                            <td>{{ $menu->nama_menu }}</td>
                            <td class="text-center">{!! $menu->aktif ? '<span class="badge text-bg-success">Aktif</span>' : '<span class="badge text-bg-secondary">Nonaktif</span>' !!}</td>
                            <td class="text-center">
                                <span class="badge fs-6 {{ $menu->stok === 0 ? 'text-bg-danger' : ($menu->stokMenipis() ? 'text-bg-warning' : 'text-bg-success') }}">{{ $menu->stok }}</span>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('stok.create', $menu) }}" class="btn btn-sm btn-coffee"><i class="bi bi-plus-slash-minus"></i> Ubah Stok</a>
                                <a href="{{ route('stok.riwayat', ['menu' => $menu->id_menu]) }}" class="btn btn-sm btn-outline-secondary" title="Riwayat"><i class="bi bi-clock-history"></i></a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-4">Belum ada menu.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $menus->links() }}</div>
        </div>
    </div>
@endsection
