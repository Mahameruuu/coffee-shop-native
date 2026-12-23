@extends('layouts.app')

@section('title', 'Member')

@section('content')
    @php
        $bolehKelola = ! auth()->user()->isOwner(); // owner hanya melihat daftar
        $poinGold = \App\Models\Member::poinGold();
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 class="h3 mb-0">Member</h1>
            <div class="text-muted small">
                Tipe member otomatis dari poin: <strong>Gold</strong> jika poin ≥ {{ $poinGold }}, di bawahnya <strong>Silver</strong>.
            </div>
        </div>
        @if ($bolehKelola)
            <a href="{{ route('member.create') }}" class="btn btn-coffee"><i class="bi bi-plus-lg"></i> Tambah Member</a>
        @endif
    </div>

    {{-- Filter tipe member: hanya Gold dan Silver --}}
    <ul class="nav nav-pills laporan-tab mb-3">
        @foreach (\App\Models\Member::TIPE as $kode => $label)
            <li class="nav-item">
                <a class="nav-link {{ $tipe === $kode ? 'active' : '' }}" href="{{ route('member.index', array_filter(['tipe' => $kode, 'search' => $search])) }}">
                    <i class="bi {{ $kode === 'gold' ? 'bi-trophy-fill' : 'bi-award-fill' }} me-1"></i>Member {{ $label }}
                    <span class="badge rounded-pill {{ $tipe === $kode ? 'text-bg-light' : 'text-bg-secondary' }} ms-1">{{ $jumlah[$kode] }}</span>
                </a>
            </li>
        @endforeach
    </ul>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <input type="hidden" name="tipe" value="{{ $tipe }}">
                <div class="col-sm-8 col-md-5">
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                        <input type="search" name="search" class="form-control border-start-0" placeholder="Cari nama member {{ \App\Models\Member::TIPE[$tipe] }}" value="{{ $search }}">
                    </div>
                </div>
                <div class="col-auto">
                    <button class="btn btn-outline-secondary">Cari</button>
                    @if ($search !== '')
                        <a href="{{ route('member.index', ['tipe' => $tipe]) }}" class="btn btn-link">Reset</a>
                    @endif
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                    <tr>
                        <th>Nama Member</th>
                        <th>Tipe</th>
                        <th class="text-center">Total Poin</th>
                        <th class="text-center">Jumlah Transaksi</th>
                        @if ($bolehKelola)<th class="text-end">Aksi</th>@endif
                    </tr>
                    </thead>
                    <tbody>
                    @forelse ($members as $member)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $member->nama_member }}</div>
                                @if ($member->user)
                                    <div class="small text-muted"><i class="bi bi-phone"></i> Akun online · {{ $member->user->email }}</div>
                                @endif
                            </td>
                            <td>
                                <span class="badge-tipe badge-{{ $member->tipe() }}">
                                    <i class="bi {{ $member->tipe() === 'gold' ? 'bi-trophy-fill' : 'bi-award-fill' }}"></i> {{ $member->labelTipe() }}
                                </span>
                            </td>
                            <td class="text-center">
                                <div class="fw-semibold">{{ number_format($member->total_poin, 0, ',', '.') }}</div>
                                @if ($member->tipe() === 'silver')
                                    <div class="small text-muted">{{ $member->poinMenujuGold() }} poin lagi ke Gold</div>
                                @endif
                            </td>
                            <td class="text-center">{{ $member->transaksi_count }}</td>
                            @if ($bolehKelola)
                                <td class="text-end text-nowrap">
                                    <a href="{{ route('member.edit', $member) }}" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                                    @unless ($member->user)
                                        @include('partials.tombol-hapus', ['action' => route('member.destroy', $member), 'pesan' => 'Hapus member ini?'])
                                    @endunless
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $bolehKelola ? 5 : 4 }}" class="text-center text-muted py-5">
                                <i class="bi bi-people fs-3 d-block mb-1"></i>
                                {{ $search !== '' ? 'Member tidak ditemukan.' : 'Belum ada member '.\App\Models\Member::TIPE[$tipe].'.' }}
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $members->links() }}</div>
        </div>
    </div>
@endsection
