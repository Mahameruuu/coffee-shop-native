@extends('layouts.app')

@section('title', 'Data Kasir')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h3 mb-0">Master Kasir</h1>
        <a href="{{ route('kasir.create') }}" class="btn btn-coffee"><i class="bi bi-plus-lg"></i> Tambah Kasir</a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            @include('partials.pencarian', ['placeholder' => 'Cari nama kasir'])
            <div class="table-responsive">
                <table class="table table-striped align-middle mb-0">
                    <thead class="table-light">
                    <tr><th>Nama Kasir</th><th>ID Cabang</th><th class="text-center">Jumlah Transaksi</th><th class="text-end">Aksi</th></tr>
                    </thead>
                    <tbody>
                    @forelse ($kasirs as $kasir)
                        <tr>
                            <td>{{ $kasir->nama_kasir }}</td>
                            <td>{{ $kasir->id_cabang ?? '-' }}</td>
                            <td class="text-center">{{ $kasir->transaksi_count }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('kasir.edit', $kasir) }}" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                                @include('partials.tombol-hapus', ['action' => route('kasir.destroy', $kasir), 'pesan' => 'Hapus kasir ini?'])
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-4">Data belum tersedia.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $kasirs->links() }}</div>
        </div>
    </div>
@endsection
