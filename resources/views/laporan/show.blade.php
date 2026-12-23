@extends('layouts.app')

@section('title', $judul)

@section('content')
    @php
        $filter = match ($jenis) {
            'harian' => ['tanggal' => $tanggal],
            'bulanan' => ['bulan' => $bulan, 'tahun' => $tahun],
            'tahunan' => ['tahun' => $tahun],
        };
        $periodeIni = ['harian' => 'Hari Ini', 'bulanan' => 'Bulan Ini', 'tahunan' => 'Tahun Ini'][$jenis];
        $satuanGrafik = ['harian' => 'per Jam', 'bulanan' => 'per Tanggal', 'tahunan' => 'per Bulan'][$jenis];

        $adaPenjualan = $ringkasan->jumlah_transaksi > 0;
        $rataRata = $adaPenjualan ? $ringkasan->total_pendapatan / $ringkasan->jumlah_transaksi : 0;
        $tertinggi = $grafik->sortByDesc('total_pendapatan')->first();
        $maksGrafik = max(1, $grafik->max('total_pendapatan'));
        $maksTerjual = max(1, $menuTerlaris->max('jumlah_terjual'));
        $tampilAwal = 10; // baris transaksi yang langsung tampil; sisanya lewat tombol "Tampilkan semua".
    @endphp

    {{-- ===== Judul + pilihan jenis laporan ===== --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div>
            <h1 class="h3 mb-0">Laporan Penjualan</h1>
            <div class="text-muted small">Pantau pendapatan, menu favorit, dan semua transaksi yang sudah dibayar.</div>
        </div>
        <ul class="nav nav-pills laporan-tab">
            @foreach (['harian' => ['Harian', 'bi-calendar-event'], 'bulanan' => ['Bulanan', 'bi-calendar-range'], 'tahunan' => ['Tahunan', 'bi-calendar3']] as $kode => [$nama, $ikon])
                <li class="nav-item">
                    <a class="nav-link {{ $jenis === $kode ? 'active' : '' }}" href="{{ route('laporan.show', $kode) }}"><i class="bi {{ $ikon }} me-1"></i>{{ $nama }}</a>
                </li>
            @endforeach
        </ul>
    </div>

    {{-- ===== Periode: geser sebelumnya/berikutnya, pilih manual, export ===== --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body d-flex flex-wrap align-items-center gap-3">
            <div class="d-flex align-items-center gap-2 me-auto">
                @if ($periodeSebelumnya)
                    <a href="{{ route('laporan.show', ['jenis' => $jenis, ...$periodeSebelumnya]) }}" class="btn btn-light btn-periode" title="Periode sebelumnya" aria-label="Periode sebelumnya"><i class="bi bi-chevron-left"></i></a>
                @endif
                <div class="text-center px-1">
                    <div class="text-muted small lh-1">{{ $judul }}</div>
                    <div class="fs-5 fw-bold text-coffee">{{ $label }}</div>
                </div>
                @if ($periodeBerikutnya)
                    <a href="{{ route('laporan.show', ['jenis' => $jenis, ...$periodeBerikutnya]) }}" class="btn btn-light btn-periode" title="Periode berikutnya" aria-label="Periode berikutnya"><i class="bi bi-chevron-right"></i></a>
                @else
                    <span class="btn btn-light btn-periode disabled" aria-hidden="true"><i class="bi bi-chevron-right"></i></span>
                @endif
            </div>

            <form method="GET" class="d-flex flex-wrap align-items-center gap-2">
                @if ($jenis === 'harian')
                    <input type="date" name="tanggal" class="form-control form-control-sm w-auto" value="{{ $tanggal }}" max="{{ today()->toDateString() }}" aria-label="Tanggal" onchange="this.form.submit()">
                @endif
                @if ($jenis === 'bulanan')
                    <select name="bulan" class="form-select form-select-sm w-auto" aria-label="Bulan" onchange="this.form.submit()">
                        @foreach (range(1, 12) as $b)
                            <option value="{{ $b }}" @selected($bulan === $b)>{{ \Illuminate\Support\Carbon::create(null, $b, 1)->translatedFormat('F') }}</option>
                        @endforeach
                    </select>
                @endif
                @if ($jenis !== 'harian')
                    <select name="tahun" class="form-select form-select-sm w-auto" aria-label="Tahun" onchange="this.form.submit()">
                        @foreach (range(now()->year, now()->year - 5) as $th)
                            <option value="{{ $th }}" @selected($tahun === $th)>{{ $th }}</option>
                        @endforeach
                        @if ($tahun > now()->year || $tahun < now()->year - 5)
                            <option value="{{ $tahun }}" selected>{{ $tahun }}</option>
                        @endif
                    </select>
                @endif
                <noscript><button class="btn btn-sm btn-coffee">Tampilkan</button></noscript>
                <a href="{{ route('laporan.show', $jenis) }}" class="btn btn-sm btn-outline-secondary">{{ $periodeIni }}</a>
            </form>

            <div class="d-flex gap-2">
                <a href="{{ route('laporan.export', ['jenis' => $jenis, 'format' => 'pdf', ...$filter]) }}" class="btn btn-sm btn-outline-danger"><i class="bi bi-file-earmark-pdf"></i> PDF</a>
                <a href="{{ route('laporan.export', ['jenis' => $jenis, 'format' => 'excel', ...$filter]) }}" class="btn btn-sm btn-outline-success"><i class="bi bi-file-earmark-excel"></i> Excel</a>
            </div>
        </div>
    </div>

    {{-- ===== Ringkasan ===== --}}
    <div class="row g-3 mb-4">
        <div class="col-lg-6">
            <div class="card hero-pendapatan h-100">
                <div class="card-body d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="small opacity-75">Total Pendapatan</div>
                            <div class="display-6 fw-bold">{{ rupiah($ringkasan->total_pendapatan) }}</div>
                        </div>
                        <span class="ikon"><i class="bi bi-wallet2"></i></span>
                    </div>
                    <div class="rincian mt-auto pt-3">
                        <div><span>Subtotal penjualan</span><span>{{ rupiah($ringkasan->total_subtotal) }}</span></div>
                        <div><span>+ PPN</span><span>{{ rupiah($ringkasan->total_ppn) }}</span></div>
                        <div><span>− Voucher</span><span>{{ rupiah($ringkasan->total_voucher) }}</span></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card stat-card shadow-sm h-100">
                <div class="card-body">
                    <span class="icon bg-primary-subtle text-primary mb-3"><i class="bi bi-receipt"></i></span>
                    <div class="text-muted small">Jumlah Transaksi</div>
                    <div class="fs-3 fw-bold">{{ number_format($ringkasan->jumlah_transaksi, 0, ',', '.') }}</div>
                    <div class="small text-muted">transaksi sudah dibayar</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card stat-card shadow-sm h-100">
                <div class="card-body">
                    <span class="icon bg-warning-subtle text-warning-emphasis mb-3"><i class="bi bi-basket"></i></span>
                    <div class="text-muted small">Rata-rata per Transaksi</div>
                    <div class="fs-3 fw-bold">{{ rupiah($rataRata) }}</div>
                    <div class="small text-muted">uang diterima per pembeli</div>
                </div>
            </div>
        </div>
    </div>

    {{-- ===== Grafik + menu terlaris ===== --}}
    <div class="row g-4 mb-4">
        <div class="col-xl-8">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h2 class="h6 mb-0"><i class="bi bi-bar-chart text-coffee me-1"></i> Pendapatan {{ $satuanGrafik }}</h2>
                    @if ($adaPenjualan)
                        <span class="small text-muted">Tertinggi: <strong class="text-body">{{ $tertinggi['keterangan'] }}</strong> ({{ rupiah($tertinggi['total_pendapatan']) }})</span>
                    @endif
                </div>
                <div class="card-body d-flex flex-column">
                    @if ($adaPenjualan)
                        <div class="grafik grafik-{{ $jenis }}" role="img" aria-label="Grafik pendapatan {{ strtolower($satuanGrafik) }} periode {{ $label }}">
                            <div class="grafik-skala"><span>{{ rupiah($maksGrafik) }}</span><span>Rp 0</span></div>
                            <div class="grafik-area">
                                @foreach ($grafik as $g)
                                    <div class="grafik-kolom {{ $g['total_pendapatan'] == 0 ? 'kosong' : '' }}" tabindex="0">
                                        <div class="grafik-batang" style="height: {{ round($g['total_pendapatan'] / $maksGrafik * 100, 2) }}%"></div>
                                        <div class="grafik-tooltip">
                                            <div class="fw-semibold">{{ $g['keterangan'] }}</div>
                                            <div>{{ rupiah($g['total_pendapatan']) }}</div>
                                            <div class="opacity-75">{{ $g['jumlah_transaksi'] }} transaksi</div>
                                        </div>
                                        <div class="grafik-label">{{ $g['label'] }}</div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        <div class="small text-muted mt-2"><i class="bi bi-hand-index"></i> Arahkan kursor (atau ketuk) batang untuk melihat detailnya.</div>
                    @else
                        <div class="kosong-state">
                            <i class="bi bi-cup-hot"></i>
                            <div class="fw-semibold">Belum ada penjualan pada periode ini</div>
                            <div class="small text-muted">Coba pilih periode lain dengan tombol panah di atas.</div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white"><h2 class="h6 mb-0"><i class="bi bi-trophy text-coffee me-1"></i> Menu Terlaris</h2></div>
                <ul class="list-group list-group-flush">
                    @forelse ($menuTerlaris as $m)
                        <li class="list-group-item py-3">
                            <div class="d-flex align-items-center gap-3">
                                <span class="peringkat peringkat-{{ $loop->iteration }}">{{ $loop->iteration }}</span>
                                <div class="flex-grow-1 min-w-0">
                                    <div class="d-flex justify-content-between gap-2">
                                        <span class="fw-semibold text-truncate">{{ $m->nama_menu }}</span>
                                        <span class="text-nowrap small">{{ $m->jumlah_terjual }} porsi</span>
                                    </div>
                                    <div class="progress progress-coffee my-1" role="progressbar" aria-label="Porsi terjual {{ $m->nama_menu }}" aria-valuenow="{{ $m->jumlah_terjual }}" aria-valuemin="0" aria-valuemax="{{ $maksTerjual }}">
                                        <div class="progress-bar" style="width: {{ round($m->jumlah_terjual / $maksTerjual * 100, 2) }}%"></div>
                                    </div>
                                    <div class="small text-muted">{{ rupiah($m->total_penjualan) }}</div>
                                </div>
                            </div>
                        </li>
                    @empty
                        <li class="list-group-item text-center text-muted py-5">Belum ada menu yang terjual.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>

    @if ($jenis === 'tahunan')
        {{-- Tabel rekap (versi tabel dari grafik di atas). --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white"><h2 class="h6 mb-0"><i class="bi bi-table text-coffee me-1"></i> Rekap per Bulan</h2></div>
            <div class="table-responsive">
                <table class="table table-hover table-sm align-middle mb-0">
                    <thead class="table-light"><tr><th class="ps-3">Bulan</th><th class="text-center">Transaksi</th><th class="text-end pe-3">Pendapatan</th></tr></thead>
                    <tbody>
                    @foreach ($rekapBulanan as $b)
                        <tr class="{{ $b['jumlah_transaksi'] === 0 ? 'text-muted' : '' }}">
                            <td class="ps-3">{{ $b['bulan'] }}</td>
                            <td class="text-center">{{ $b['jumlah_transaksi'] ?: '-' }}</td>
                            <td class="text-end pe-3 {{ $b['jumlah_transaksi'] ? 'fw-semibold' : '' }}">{{ rupiah($b['total_pendapatan']) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- ===== Daftar transaksi ===== --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h2 class="h6 mb-0"><i class="bi bi-list-ul text-coffee me-1"></i> Daftar Transaksi</h2>
            <span class="badge rounded-pill text-bg-light border">{{ $transaksi->count() }} transaksi</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                <tr>
                    <th class="ps-3">No Bon</th>
                    <th>{{ $jenis === 'harian' ? 'Jam' : 'Waktu' }}</th>
                    <th>Pembeli</th>
                    <th>Kasir</th>
                    <th>Pembayaran</th>
                    <th class="text-end pe-3">Total</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($transaksi as $t)
                    <tr class="{{ $loop->index >= $tampilAwal ? 'baris-lainnya d-none' : '' }}">
                        <td class="ps-3"><a href="{{ route('transaksi.show', $t) }}" class="fw-semibold text-decoration-none">{{ $t->no_bon }}</a></td>
                        <td class="text-nowrap">{{ $t->tanggal_waktu->format($jenis === 'harian' ? 'H:i' : 'd/m/Y H:i') }}</td>
                        <td>
                            @if ($t->isOnline())
                                {{ $t->namaPelanggan() }} <span class="badge text-bg-info-subtle text-info-emphasis border border-info-subtle"><i class="bi bi-phone"></i> Online</span>
                            @else
                                {{ $t->member?->nama_member ?? 'Non-Member' }}
                                @if ($t->member)<span class="badge text-bg-warning-subtle text-warning-emphasis border border-warning-subtle"><i class="bi bi-star-fill"></i> Member</span>@endif
                            @endif
                        </td>
                        <td>{{ $t->namaKasir() }}</td>
                        <td>{{ $t->labelMetode() }}</td>
                        <td class="text-end pe-3">
                            <span class="fw-semibold">{{ rupiah($t->total_bayar) }}</span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-5"><i class="bi bi-inbox fs-3 d-block mb-1"></i>Tidak ada transaksi pada periode ini.</td></tr>
                @endforelse
                </tbody>
                @if ($transaksi->isNotEmpty())
                    <tfoot>
                    <tr class="table-light fw-bold">
                        <td colspan="5" class="ps-3">Total Pendapatan</td>
                        <td class="text-end pe-3">{{ rupiah($ringkasan->total_pendapatan) }}</td>
                    </tr>
                    </tfoot>
                @endif
            </table>
        </div>
        @if ($transaksi->count() > $tampilAwal)
            <div class="card-footer bg-white text-center">
                <button type="button" class="btn btn-sm btn-outline-secondary" id="tombol-semua-transaksi">
                    <i class="bi bi-chevron-down"></i> Tampilkan semua {{ $transaksi->count() }} transaksi
                </button>
            </div>
        @endif
    </div>
@endsection

@push('scripts')
<script>
    // Tampilkan/sembunyikan transaksi setelah 10 baris pertama.
    document.getElementById('tombol-semua-transaksi')?.addEventListener('click', function () {
        const baris = document.querySelectorAll('.baris-lainnya');
        const buka = baris[0].classList.contains('d-none');
        baris.forEach((tr) => tr.classList.toggle('d-none', !buka));
        this.innerHTML = buka
            ? '<i class="bi bi-chevron-up"></i> Tampilkan lebih sedikit'
            : '<i class="bi bi-chevron-down"></i> Tampilkan semua {{ $transaksi->count() }} transaksi';
    });
</script>
@endpush
