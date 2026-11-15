@extends('layouts.app')

@section('title', $kasir->exists ? 'Edit Kasir' : 'Tambah Kasir')

@section('content')
    <h1 class="h3 mb-3">{{ $kasir->exists ? 'Edit Kasir' : 'Tambah Kasir' }}</h1>

    <div class="card border-0 shadow-sm form-card">
        <div class="card-body">
            <form method="POST" action="{{ $kasir->exists ? route('kasir.update', $kasir) : route('kasir.store') }}">
                @csrf
                @if ($kasir->exists) @method('PUT') @endif

                <div class="mb-3">
                    <label for="nama_kasir" class="form-label">Nama Kasir</label>
                    <input type="text" id="nama_kasir" name="nama_kasir" class="form-control @error('nama_kasir') is-invalid @enderror"
                           value="{{ old('nama_kasir', $kasir->nama_kasir) }}" placeholder="Contoh: Kasir Pagi" required maxlength="100">
                    @error('nama_kasir') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="mb-3">
                    <label for="id_cabang" class="form-label">ID Cabang <span class="text-muted">(opsional)</span></label>
                    <input type="number" min="1" id="id_cabang" name="id_cabang" class="form-control @error('id_cabang') is-invalid @enderror"
                           value="{{ old('id_cabang', $kasir->id_cabang) }}">
                    @error('id_cabang') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <button class="btn btn-coffee">Simpan</button>
                <a href="{{ route('kasir.index') }}" class="btn btn-outline-secondary">Kembali</a>
            </form>
        </div>
    </div>
@endsection
