@extends('layouts.app')

@section('title', $judul)

@section('content')
    @php
        $filter = match ($jenis) {
            'harian' => ['tanggal' => $tanggal],
            'bulanan' => ['bulan' => $bulan, 'tahun' => $tahun],
            'tahunan' => ['tahun' => $tahun],
        };
    @endphp

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 class="h3 mb-0">{{ $judul }}</h1>
            <div class="text-muted">Periode: {{ $label }}</div>
        </div>
        <ul class="nav nav-pills">
            @foreach (['harian' => 'Harian', 'bulanan' => 'Bulanan', 'tahunan' => 'Tahunan'] as $kode => $nama)
                <li class="nav-item"><a class="nav-link {{ $jenis === $kode ? 'active' : '' }}" href="{{ route('laporan.show', $kode) }}">{{ $nama }}</a></li>
            @endforeach
        </ul>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                @if ($jenis === 'harian')
                    <div class="col-sm-4 col-md-3">
                        <label class="form-label small mb-1" for="tanggal">Tanggal</label>
                        <input type="date" id="tanggal" name="tanggal" class="form-control" value="{{ $tanggal }}">
                    </div>
                @endif
                @if ($jenis === 'bulanan')
                    <div class="col-sm-4 col-md-3">
                        <label class="form-label small mb-1" for="bulan">Bulan</label>
                        <select id="bulan" name="bulan" class="form-select">
                            @foreach (range(1, 12) as $b)
                                <option value="{{ $b }}" @selected($bulan === $b)>{{ \Illuminate\Support\Carbon::create(null, $b, 1)->translatedFormat('F') }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                @if ($jenis !== 'harian')
                    <div class="col-sm-3 col-md-2">
                        <label class="form-label small mb-1" for="tahun">Tahun</label>
                        <input type="number" id="tahun" name="tahun" min="2000" max="2100" class="form-control" value="{{ $tahun }}">
                    </div>
                @endif
                <div class="col-auto"><button class="btn btn-coffee">Tampilkan</button></div>
                <div class="col-auto ms-md-auto">
                    <a href="{{ route('laporan.export', ['jenis' => $jenis, 'format' => 'pdf', ...$filter]) }}" class="btn btn-outline-danger"><i class="bi bi-file-earmark-pdf"></i> Export PDF</a>
                    <a href="{{ route('laporan.export', ['jenis' => $jenis, 'format' => 'excel', ...$filter]) }}" class="btn btn-outline-success"><i class="bi bi-file-earmark-excel"></i> Export Excel</a>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-3 mb-4">
        @foreach ([
            ['Jumlah Transaksi', number_format($ringkasan->jumlah_transaksi, 0, ',', '.')],
            ['Subtotal Penjualan', rupiah($ringkasan->total_subtotal)],
            ['Total Voucher', rupiah($ringkasan->total_voucher)],
            ['Total PPN', rupiah($ringkasan->total_ppn)],
            ['Total Pendapatan', rupiah($ringkasan->total_pendapatan)],
        ] as [$judulKartu, $nilai])
            <div class="col-sm-6 col-xl">
                <div class="card border-0 shadow-sm h-100 {{ $loop->last ? 'border-start border-4 border-success' : '' }}">
                    <div class="card-body">
                        <div class="text-muted small">{{ $judulKartu }}</div>
                        <div class="fs-5 fw-bold">{{ $nilai }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    <p class="small text-muted mt-n2">Total Pendapatan = Subtotal + PPN − Voucher (jumlah uang yang diterima dari pembeli).</p>

    <div class="row g-4 mb-4">
        <div class="{{ $jenis === 'tahunan' ? 'col-lg-6' : 'col-lg-6' }}">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white"><h2 class="h6 mb-0">Menu Terlaris</h2></div>
                <div class="table-responsive">
                    <table class="table mb-0 align-middle">
                        <thead class="table-light"><tr><th>#</th><th>Menu</th><th class="text-center">Terjual</th><th class="text-end">Penjualan</th></tr></thead>
                        <tbody>
                        @forelse ($menuTerlaris as $m)
                            <tr><td>{{ $loop->iteration }}</td><td>{{ $m->nama_menu }}</td><td class="text-center">{{ $m->jumlah_terjual }}</td><td class="text-end">{{ rupiah($m->total_penjualan) }}</td></tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-3">Belum ada penjualan.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @if ($jenis === 'tahunan')
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-header bg-white"><h2 class="h6 mb-0">Rekap per Bulan</h2></div>
                    <div class="table-responsive">
                        <table class="table table-sm mb-0 align-middle">
                            <thead class="table-light"><tr><th>Bulan</th><th class="text-center">Transaksi</th><th class="text-end">Pendapatan</th></tr></thead>
                            <tbody>
                            @foreach ($rekapBulanan as $b)
                                <tr><td>{{ $b['bulan'] }}</td><td class="text-center">{{ $b['jumlah_transaksi'] }}</td><td class="text-end">{{ rupiah($b['total_pendapatan']) }}</td></tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white"><h2 class="h6 mb-0">Daftar Transaksi</h2></div>
        <div class="table-responsive">
            <table class="table table-striped align-middle mb-0">
                <thead class="table-light">
                <tr><th>No Bon</th><th>Waktu</th><th>Kasir</th><th>Member</th><th class="text-end">Subtotal</th><th class="text-end">Voucher</th><th class="text-end">PPN</th><th class="text-end">Total</th></tr>
                </thead>
                <tbody>
                @forelse ($transaksi as $t)
                    <tr>
                        <td><a href="{{ route('transaksi.show', $t) }}">{{ $t->no_bon }}</a></td>
                        <td>{{ $t->tanggal_waktu->format('d/m/Y H:i') }}</td>
                        <td>{{ $t->namaKasir() }}</td>
                        <td>{{ $t->member?->nama_member ?? 'Non-Member' }}</td>
                        <td class="text-end">{{ rupiah($t->subtotal) }}</td>
                        <td class="text-end">{{ rupiah($t->voucher) }}</td>
                        <td class="text-end">{{ rupiah($t->ppn) }}</td>
                        <td class="text-end fw-semibold">{{ rupiah($t->total_bayar) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-4">Tidak ada transaksi pada periode ini.</td></tr>
                @endforelse
                </tbody>
                @if ($transaksi->isNotEmpty())
                    <tfoot class="table-light fw-bold">
                    <tr>
                        <td colspan="4">Total</td>
                        <td class="text-end">{{ rupiah($ringkasan->total_subtotal) }}</td>
                        <td class="text-end">{{ rupiah($ringkasan->total_voucher) }}</td>
                        <td class="text-end">{{ rupiah($ringkasan->total_ppn) }}</td>
                        <td class="text-end">{{ rupiah($ringkasan->total_pendapatan) }}</td>
                    </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
@endsection
