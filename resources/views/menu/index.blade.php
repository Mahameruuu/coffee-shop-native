@extends('layouts.app')

@section('title', 'Data Menu')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h3 mb-0">Master Menu</h1>
        <a href="{{ route('menu.create') }}" class="btn btn-coffee"><i class="bi bi-plus-lg"></i> Tambah Menu</a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            @include('partials.pencarian', ['placeholder' => 'Cari nama menu'])
            <div class="table-responsive">
                <table class="table table-striped align-middle mb-0">
                    <thead class="table-light">
                    <tr><th>Nama Menu</th><th class="text-end">Harga</th><th class="text-center">Stok</th><th class="text-center">Status</th><th class="text-end">Aksi</th></tr>
                    </thead>
                    <tbody>
                    @forelse ($menus as $menu)
                        <tr class="{{ $menu->aktif ? '' : 'text-muted' }}">
                            <td>{{ $menu->nama_menu }}</td>
                            <td class="text-end">{{ rupiah($menu->harga) }}</td>
                            <td class="text-center">
                                <span class="badge {{ $menu->stok === 0 ? 'text-bg-danger' : ($menu->stokMenipis() ? 'text-bg-warning' : 'text-bg-success') }}">{{ $menu->stok }}</span>
                            </td>
                            <td class="text-center">
                                <form method="POST" action="{{ route('menu.status', $menu) }}" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button class="btn btn-sm {{ $menu->aktif ? 'btn-success' : 'btn-outline-secondary' }}" title="Klik untuk mengubah status">
                                        {{ $menu->aktif ? 'Aktif' : 'Nonaktif' }}
                                    </button>
                                </form>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('stok.create', $menu) }}" class="btn btn-sm btn-outline-secondary" title="Ubah stok"><i class="bi bi-box-seam"></i></a>
                                <a href="{{ route('menu.edit', $menu) }}" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                                @include('partials.tombol-hapus', ['action' => route('menu.destroy', $menu), 'pesan' => 'Hapus menu ini?'])
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">Data belum tersedia.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $menus->links() }}</div>
        </div>
    </div>
@endsection
