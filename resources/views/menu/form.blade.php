@extends('layouts.app')

@section('title', $menu->exists ? 'Edit Menu' : 'Tambah Menu')

@section('content')
    <h1 class="h3 mb-3">{{ $menu->exists ? 'Edit Menu' : 'Tambah Menu' }}</h1>

    <div class="card border-0 shadow-sm form-card">
        <div class="card-body">
            <form method="POST" action="{{ $menu->exists ? route('menu.update', $menu) : route('menu.store') }}">
                @csrf
                @if ($menu->exists) @method('PUT') @endif

                <div class="mb-3">
                    <label for="nama_menu" class="form-label">Nama Menu</label>
                    <input type="text" id="nama_menu" name="nama_menu" class="form-control @error('nama_menu') is-invalid @enderror"
                           value="{{ old('nama_menu', $menu->nama_menu) }}" required maxlength="150">
                    @error('nama_menu') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="mb-3">
                    <label for="harga" class="form-label">Harga (Rp)</label>
                    <input type="number" min="0" step="100" id="harga" name="harga" class="form-control @error('harga') is-invalid @enderror"
                           value="{{ old('harga', $menu->exists ? (int) $menu->harga : '') }}" required>
                    @error('harga') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                @if ($menu->exists)
                    <div class="mb-3">
                        <label class="form-label">Stok Saat Ini</label>
                        <div class="input-group">
                            <input type="text" class="form-control" value="{{ $menu->stok }}" disabled>
                            <a href="{{ route('stok.create', $menu) }}" class="btn btn-outline-secondary">Ubah lewat menu Stok</a>
                        </div>
                    </div>
                @else
                    <div class="mb-3">
                        <label for="stok_awal" class="form-label">Stok Awal</label>
                        <input type="number" min="0" id="stok_awal" name="stok_awal" class="form-control @error('stok_awal') is-invalid @enderror"
                               value="{{ old('stok_awal', 0) }}" required>
                        @error('stok_awal') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                @endif

                <div class="form-check form-switch mb-3">
                    <input type="hidden" name="aktif" value="0">
                    <input class="form-check-input" type="checkbox" role="switch" id="aktif" name="aktif" value="1" @checked(old('aktif', $menu->aktif))>
                    <label class="form-check-label" for="aktif">Aktif (tampil di halaman POS)</label>
                </div>

                <button class="btn btn-coffee">Simpan</button>
                <a href="{{ route('menu.index') }}" class="btn btn-outline-secondary">Kembali</a>
            </form>
        </div>
    </div>
@endsection
