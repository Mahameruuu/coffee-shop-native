@extends('layouts.app')

@section('title', 'Profil Saya')

@section('content')
    @php
        $gold = $member->tipe() === 'gold';
        $persen = $gold ? 100 : min(100, round($member->total_poin / max($poinGold, 1) * 100));
    @endphp

    <div class="mb-3">
        <h1 class="h3 mb-0">Profil Saya</h1>
        <div class="text-muted small">Identitas akun dan status member kamu.</div>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            {{-- Kartu member --}}
            <div class="kartu-member kartu-{{ $member->tipe() }} mb-4">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="small opacity-75">{{ config('coffeeshop.toko.nama') }}</div>
                        <div class="fw-bold fs-5">Member {{ $member->labelTipe() }}</div>
                    </div>
                    <i class="bi {{ $gold ? 'bi-trophy-fill' : 'bi-award-fill' }} kartu-ikon"></i>
                </div>
                <div class="mt-4">
                    <div class="small opacity-75">Nama</div>
                    <div class="fs-4 fw-semibold text-truncate">{{ $user->name }}</div>
                </div>
                <div class="d-flex justify-content-between align-items-end mt-3">
                    <div>
                        <div class="small opacity-75">Total Poin</div>
                        <div class="fs-3 fw-bold lh-1">{{ number_format($member->total_poin, 0, ',', '.') }}</div>
                    </div>
                    <div class="text-end small opacity-75">
                        No. Member<br><span class="fw-semibold">M-{{ str_pad($member->id_member, 5, '0', STR_PAD_LEFT) }}</span>
                    </div>
                </div>
            </div>

            {{-- Progres menuju Gold --}}
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    @if ($gold)
                        <div class="d-flex align-items-center gap-3">
                            <span class="peringkat peringkat-1"><i class="bi bi-star-fill"></i></span>
                            <div>
                                <div class="fw-semibold">Kamu sudah Member Gold!</div>
                                <div class="small text-muted">Terima kasih sudah jadi pelanggan setia kami.</div>
                            </div>
                        </div>
                    @else
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="fw-semibold">Menuju Member Gold</span>
                            <span>{{ $member->total_poin }} / {{ $poinGold }} poin</span>
                        </div>
                        <div class="progress progress-coffee mb-2" style="height: 10px" role="progressbar" aria-label="Progres menuju Member Gold" aria-valuenow="{{ $member->total_poin }}" aria-valuemin="0" aria-valuemax="{{ $poinGold }}">
                            <div class="progress-bar" style="width: {{ $persen }}%"></div>
                        </div>
                        <div class="small text-muted">
                            Kumpulkan <strong class="text-body">{{ $member->poinMenujuGold() }} poin lagi</strong> untuk naik ke Gold.
                        </div>
                    @endif
                    <hr>
                    <div class="small text-muted">
                        <i class="bi bi-info-circle"></i>
                        Dapat 1 poin setiap belanja {{ rupiah($rupiahPerPoin) }} (dihitung setelah pesanan dibayar).
                        Member <strong>Gold</strong> mulai dari {{ $poinGold }} poin.
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            {{-- Data akun --}}
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white"><h2 class="h6 mb-0"><i class="bi bi-person-vcard text-coffee me-1"></i> Data Akun</h2></div>
                <ul class="list-group list-group-flush">
                    <li class="list-group-item d-flex justify-content-between gap-3"><span class="text-muted">Nama</span><span class="fw-semibold text-end">{{ $user->name }}</span></li>
                    <li class="list-group-item d-flex justify-content-between gap-3"><span class="text-muted">Email</span><span class="text-end text-break">{{ $user->email }}</span></li>
                    <li class="list-group-item d-flex justify-content-between gap-3 align-items-center">
                        <span class="text-muted">Tipe Member</span>
                        <span class="badge-tipe badge-{{ $member->tipe() }}"><i class="bi {{ $gold ? 'bi-trophy-fill' : 'bi-award-fill' }}"></i> {{ $member->labelTipe() }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between gap-3"><span class="text-muted">Bergabung sejak</span><span class="text-end">{{ $user->created_at?->translatedFormat('d F Y') ?? '-' }}</span></li>
                </ul>
            </div>

            {{-- Ringkasan belanja --}}
            <div class="row g-3">
                <div class="col-6">
                    <div class="card stat-card shadow-sm h-100">
                        <div class="card-body">
                            <span class="icon bg-primary-subtle text-primary mb-2"><i class="bi bi-bag-check"></i></span>
                            <div class="text-muted small">Pesanan Dibayar</div>
                            <div class="fs-4 fw-bold">{{ $jumlahPesanan }}</div>
                        </div>
                    </div>
                </div>
                <div class="col-6">
                    <div class="card stat-card shadow-sm h-100">
                        <div class="card-body">
                            <span class="icon bg-success-subtle text-success mb-2"><i class="bi bi-wallet2"></i></span>
                            <div class="text-muted small">Total Belanja</div>
                            <div class="fs-5 fw-bold">{{ rupiah($totalBelanja) }}</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2 mt-4">
                <a href="{{ route('pesan.index') }}" class="btn btn-coffee"><i class="bi bi-cup-hot"></i> Pesan Menu</a>
                <a href="{{ route('pesanan.index') }}" class="btn btn-outline-secondary"><i class="bi bi-bag-check"></i> Pesanan Saya</a>
            </div>
        </div>
    </div>
@endsection
