@extends('layouts.app')

@section('title', 'Akun Kasir')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h1 class="h3 mb-0">Akun Kasir</h1>
            <div class="text-muted small">Akun login untuk kasir (anak buah owner).</div>
        </div>
        <a href="{{ route('akun-kasir.create') }}" class="btn btn-coffee"><i class="bi bi-plus-lg"></i> Tambah Kasir</a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            @include('partials.pencarian', ['placeholder' => 'Cari nama atau email'])
            <div class="table-responsive">
                <table class="table table-striped align-middle mb-0">
                    <thead class="table-light">
                    <tr><th>Nama</th><th>Email</th><th class="text-end">Aksi</th></tr>
                    </thead>
                    <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td>{{ $user->name }}</td>
                            <td>{{ $user->email }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('akun-kasir.edit', $user) }}" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                                @include('partials.tombol-hapus', ['action' => route('akun-kasir.destroy', $user), 'pesan' => 'Hapus akun kasir ini?'])
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-muted py-4">Belum ada akun kasir.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $users->links() }}</div>
        </div>
    </div>
@endsection
