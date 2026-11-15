@extends('layouts.app')

@section('title', 'Data User')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h3 mb-0">Master User</h1>
        <a href="{{ route('users.create') }}" class="btn btn-coffee"><i class="bi bi-plus-lg"></i> Tambah User</a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            @include('partials.pencarian', ['placeholder' => 'Cari nama atau email'])
            <div class="table-responsive">
                <table class="table table-striped align-middle mb-0">
                    <thead class="table-light">
                    <tr><th>Nama</th><th>Email</th><th>Role</th><th class="text-end">Aksi</th></tr>
                    </thead>
                    <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td>{{ $user->name }} @if ($user->is(auth()->user())) <span class="badge text-bg-secondary">Anda</span> @endif</td>
                            <td>{{ $user->email }}</td>
                            <td><span class="badge {{ $user->isOwner() ? 'text-bg-warning' : ($user->isPelanggan() ? 'text-bg-success' : 'text-bg-info') }}">{{ ucfirst($user->role) }}</span></td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('users.edit', $user) }}" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                                @unless ($user->is(auth()->user()))
                                    @include('partials.tombol-hapus', ['action' => route('users.destroy', $user), 'pesan' => 'Hapus user ini?'])
                                @endunless
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-4">Data belum tersedia.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $users->links() }}</div>
        </div>
    </div>
@endsection
