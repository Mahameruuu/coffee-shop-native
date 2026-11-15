@extends('layouts.app')

@section('title', 'Data Member')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h3 mb-0">Master Member</h1>
        <a href="{{ route('member.create') }}" class="btn btn-coffee"><i class="bi bi-plus-lg"></i> Tambah Member</a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            @include('partials.pencarian', ['placeholder' => 'Cari nama member'])
            <div class="table-responsive">
                <table class="table table-striped align-middle mb-0">
                    <thead class="table-light">
                    <tr><th>Nama Member</th><th class="text-center">Total Poin</th><th class="text-center">Jumlah Transaksi</th><th class="text-end">Aksi</th></tr>
                    </thead>
                    <tbody>
                    @forelse ($members as $member)
                        <tr>
                            <td>{{ $member->nama_member }}</td>
                            <td class="text-center">{{ number_format($member->total_poin, 0, ',', '.') }}</td>
                            <td class="text-center">{{ $member->transaksi_count }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('member.edit', $member) }}" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                                @include('partials.tombol-hapus', ['action' => route('member.destroy', $member), 'pesan' => 'Hapus member ini?'])
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-4">Data belum tersedia.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $members->links() }}</div>
        </div>
    </div>
@endsection
