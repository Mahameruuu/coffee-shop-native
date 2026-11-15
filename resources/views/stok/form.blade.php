@extends('layouts.app')

@section('title', 'Ubah Stok')

@section('content')
    <h1 class="h3 mb-3">Ubah Stok: {{ $menu->nama_menu }}</h1>

    <div class="card border-0 shadow-sm form-card">
        <div class="card-body">
            <div class="alert alert-light border d-flex justify-content-between align-items-center">
                <span>Stok saat ini</span>
                <span class="fs-4 fw-bold">{{ $menu->stok }}</span>
            </div>

            <form method="POST" action="{{ route('stok.store', $menu) }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label">Jenis Perubahan</label>
                    @foreach ($jenisManual as $kode => $label)
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="jenis" id="jenis-{{ $kode }}" value="{{ $kode }}" @checked(old('jenis', 'masuk') === $kode)>
                            <label class="form-check-label" for="jenis-{{ $kode }}">{{ $label }}</label>
                        </div>
                    @endforeach
                    <div class="form-text">
                        <b>Masuk</b> menambah stok, <b>Keluar</b> mengurangi stok,
                        <b>Penyesuaian</b> mengganti stok menjadi jumlah hasil hitung fisik.
                    </div>
                    @error('jenis') <div class="text-danger small">{{ $message }}</div> @enderror
                </div>
                <div class="mb-3">
                    <label for="jumlah" class="form-label">Jumlah</label>
                    <input type="number" min="0" id="jumlah" name="jumlah" class="form-control @error('jumlah') is-invalid @enderror" value="{{ old('jumlah') }}" required>
                    @error('jumlah') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="mb-3">
                    <label for="keterangan" class="form-label">Keterangan <span class="text-muted">(opsional)</span></label>
                    <input type="text" id="keterangan" name="keterangan" class="form-control" value="{{ old('keterangan') }}" maxlength="255" placeholder="Contoh: Belanja bahan, tumpah, hasil stock opname">
                </div>

                <button class="btn btn-coffee">Simpan</button>
                <a href="{{ route('stok.index') }}" class="btn btn-outline-secondary">Kembali</a>
            </form>
        </div>
    </div>
@endsection
