@extends('layouts.app')

@section('title', $member->exists ? 'Edit Member' : 'Tambah Member')

@section('content')
    <h1 class="h3 mb-3">{{ $member->exists ? 'Edit Member' : 'Tambah Member' }}</h1>

    <div class="card border-0 shadow-sm form-card">
        <div class="card-body">
            <form method="POST" action="{{ $member->exists ? route('member.update', $member) : route('member.store') }}">
                @csrf
                @if ($member->exists) @method('PUT') @endif

                <div class="mb-3">
                    <label for="nama_member" class="form-label">Nama Member</label>
                    <input type="text" id="nama_member" name="nama_member" class="form-control @error('nama_member') is-invalid @enderror"
                           value="{{ old('nama_member', $member->nama_member) }}" required maxlength="100">
                    @error('nama_member') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="mb-3">
                    <label for="total_poin" class="form-label">Total Poin</label>
                    <input type="number" min="0" id="total_poin" name="total_poin" class="form-control @error('total_poin') is-invalid @enderror"
                           value="{{ old('total_poin', $member->total_poin) }}" required>
                    <div class="form-text">
                        Poin bertambah otomatis: 1 poin setiap {{ rupiah(config('coffeeshop.rupiah_per_poin')) }} total belanja.
                        Tipe member otomatis: <strong>Gold</strong> jika poin ≥ {{ \App\Models\Member::poinGold() }}, selain itu <strong>Silver</strong>.
                    </div>
                    @error('total_poin') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <button class="btn btn-coffee">Simpan</button>
                <a href="{{ route('member.index') }}" class="btn btn-outline-secondary">Kembali</a>
            </form>
        </div>
    </div>
@endsection
