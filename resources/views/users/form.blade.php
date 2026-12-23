@extends('layouts.app')

@section('title', $user->exists ? 'Edit Akun Kasir' : 'Tambah Akun Kasir')

@section('content')
    <h1 class="h3 mb-3">{{ $user->exists ? 'Edit Akun Kasir' : 'Tambah Akun Kasir' }}</h1>

    <div class="card border-0 shadow-sm form-card">
        <div class="card-body">
            <form method="POST" action="{{ $user->exists ? route('akun-kasir.update', $user) : route('akun-kasir.store') }}">
                @csrf
                @if ($user->exists) @method('PUT') @endif

                <div class="mb-3">
                    <label for="name" class="form-label">Nama</label>
                    <input type="text" id="name" name="name" class="form-control @error('name') is-invalid @enderror"
                           value="{{ old('name', $user->name) }}" required maxlength="100">
                    @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" id="email" name="email" class="form-control @error('email') is-invalid @enderror"
                           value="{{ old('email', $user->email) }}" required maxlength="100">
                    @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">{{ $user->exists ? 'Password Baru' : 'Password' }}</label>
                    <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror"
                           {{ $user->exists ? '' : 'required' }} minlength="6" autocomplete="new-password">
                    @if ($user->exists)<div class="form-text">Kosongkan jika password tidak diubah.</div>@endif
                    @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="mb-3">
                    <label for="password_confirmation" class="form-label">Konfirmasi Password</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" autocomplete="new-password">
                </div>

                <button class="btn btn-coffee">Simpan</button>
                <a href="{{ route('akun-kasir.index') }}" class="btn btn-outline-secondary">Kembali</a>
            </form>
        </div>
    </div>
@endsection
