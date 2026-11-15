@extends('layouts.app')

@section('title', 'Pesanan '.$transaksi->no_bon)

@php
    use App\Models\Transaksi;

    $status = $transaksi->status;
    $selesai = $status === Transaksi::STATUS_SELESAI;
@endphp

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 class="h3 mb-0">Pesanan {{ $transaksi->no_bon }}</h1>
            <div class="text-muted small">{{ $transaksi->tanggal_waktu->translatedFormat('l, d F Y H:i') }}</div>
        </div>
        <a href="{{ route('pesanan.index') }}" class="btn btn-outline-secondary"><i class="bi bi-bag-check"></i> Pesanan Saya</a>
    </div>

    @if ($status === Transaksi::STATUS_MENUNGGU)
        {{-- LANGKAH 4: pembayaran sesuai metode yang dipilih --}}
        <div class="row g-4 justify-content-center">
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white"><h2 class="h6 mb-0"><span class="step">4</span> Pembayaran {{ $transaksi->labelMetode() }}</h2></div>
                    <div class="card-body text-center">
                        <div class="text-muted small">Total yang harus dibayar</div>
                        <div class="display-6 fw-bold text-coffee mb-3">{{ rupiah($transaksi->total_bayar) }}</div>

                        @if ($transaksi->metode_bayar === 'va')
                            <div class="small text-muted">Nomor Virtual Account {{ config('coffeeshop.pembayaran.va_bank') }}</div>
                            <div class="va-nomor my-1">{{ trim(chunk_split($transaksi->kode_bayar, 4, ' ')) }}</div>
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-salin="{{ $transaksi->kode_bayar }}">
                                <i class="bi bi-copy"></i> <span>Salin Nomor VA</span>
                            </button>
                            <ol class="text-start small text-muted mt-3 mb-0">
                                <li>Buka m-banking / ATM {{ config('coffeeshop.pembayaran.va_bank') }}.</li>
                                <li>Pilih menu <em>Transfer &gt; Virtual Account</em>.</li>
                                <li>Masukkan nomor VA di atas, pastikan nominal {{ rupiah($transaksi->total_bayar) }}.</li>
                                <li>Konfirmasi pembayaran.</li>
                            </ol>
                        @else
                            <div class="qris-box mx-auto">
                                <div class="qris-label">QRIS</div>
                                <div id="qris" data-kode="{{ $transaksi->kode_bayar }}" role="img" aria-label="Kode QRIS untuk pesanan {{ $transaksi->no_bon }}">
                                    <div class="text-muted small py-5">Memuat kode QR...</div>
                                </div>
                                <div class="small text-muted">{{ config('coffeeshop.toko.nama') }}</div>
                            </div>
                            <div class="small text-muted mt-2">Scan kode QR dengan aplikasi e-wallet atau m-banking yang mendukung QRIS.</div>
                        @endif

                        <div class="alert alert-warning small text-start mt-3 mb-3">
                            <i class="bi bi-info-circle"></i> <strong>Mode simulasi:</strong> aplikasi belum terhubung ke {{ $transaksi->metode_bayar === 'va' ? 'bank' : 'penyedia QRIS' }}.
                            Klik <strong>Saya Sudah Bayar</strong> untuk mensimulasikan pembayaran berhasil.
                        </div>

                        <form method="POST" action="{{ route('pesanan.bayar', $transaksi) }}" data-cegah-ganda>
                            @csrf
                            <button type="submit" class="btn btn-success btn-lg w-100"><i class="bi bi-check2-circle"></i> Saya Sudah Bayar</button>
                        </form>
                        <form method="POST" action="{{ route('pesanan.batal', $transaksi) }}" class="mt-2" onsubmit="return confirm('Batalkan pesanan ini?')">
                            @csrf
                            <button type="submit" class="btn btn-link text-danger btn-sm">Batalkan Pesanan</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                @include('pelanggan.pesanan._ringkasan')
            </div>
        </div>

    @elseif ($status === Transaksi::STATUS_DIBATALKAN)
        <div class="card border-0 shadow-sm mx-auto text-center" style="max-width: 520px;">
            <div class="card-body p-5">
                <i class="bi bi-x-circle text-secondary display-4"></i>
                <h2 class="h4 mt-3">Pesanan dibatalkan</h2>
                <p class="text-muted">Pesanan ini tidak diproses dan tidak ada pembayaran yang ditagihkan.</p>
                <a href="{{ route('pesan.index') }}" class="btn btn-coffee"><i class="bi bi-cup-hot"></i> Pesan Lagi</a>
            </div>
        </div>

    @else
        {{-- Sudah dibayar: ucapan terima kasih, status proses, dan struk online --}}
        <div class="row g-4">
            <div class="col-lg-7">
                <div class="card terima-kasih-card shadow-sm mb-4">
                    <div class="card-body text-center p-4">
                        <span class="ikon mb-2"><i class="bi bi-heart-fill"></i></span>
                        <h2 class="h4 fw-bold mb-1">Terima kasih, {{ $transaksi->namaPelanggan() }}!</h2>
                        <p class="mb-0 opacity-75">
                            Pembayaran {{ $transaksi->labelMetode() }} sebesar <strong>{{ rupiah($transaksi->total_bayar) }}</strong> berhasil.
                            {{ $selesai ? 'Pesanan Anda sudah siap.' : 'Pesanan Anda sedang kami siapkan.' }}
                        </p>
                    </div>
                </div>

                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h2 class="h6 mb-0">Status Pesanan</h2>
                        <span class="badge text-bg-{{ $transaksi->warnaStatus() }}">{{ $transaksi->labelStatus() }}</span>
                    </div>
                    <div class="card-body">
                        @php
                            // [judul, keterangan, kelas: selesai / aktif / '']
                            $langkah = [
                                ['Pesanan dibuat', $transaksi->tanggal_waktu->format('d/m/Y H:i'), 'selesai'],
                                ['Pembayaran berhasil', $transaksi->dibayar_pada?->format('d/m/Y H:i').' · '.$transaksi->labelMetode(), 'selesai'],
                                ['Pesanan sedang diproses', 'Barista sedang menyiapkan pesanan Anda', $selesai ? 'selesai' : 'aktif'],
                                ['Selesai, siap diambil di kasir', $selesai ? $transaksi->selesai_pada?->format('d/m/Y H:i') : 'Menunggu kasir menandai pesanan selesai', $selesai ? 'selesai' : ''],
                            ];
                        @endphp
                        <ol class="tracker">
                            @foreach ($langkah as [$judul, $keterangan, $kelas])
                                <li class="{{ $kelas }}">
                                    <span class="titik">@if ($kelas === 'selesai')<i class="bi bi-check-lg"></i>@endif</span>
                                    <div>{{ $judul }}</div>
                                    <div class="small text-muted fw-normal">{{ $keterangan }}</div>
                                </li>
                            @endforeach
                        </ol>

                        @if ($selesai)
                            <div class="alert alert-success mb-0">
                                <i class="bi bi-cup-hot-fill"></i> <strong>Pesanan Anda sudah selesai!</strong>
                                Silakan ambil di kasir dan tunjukkan No. Bon <strong>{{ $transaksi->no_bon }}</strong>.
                            </div>
                        @else
                            <div class="small text-muted d-flex align-items-center gap-2" id="info-pantau">
                                <span class="spinner-grow spinner-grow-sm text-info" aria-hidden="true"></span>
                                Status akan berubah otomatis saat kasir menandai pesanan selesai.
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h2 class="h6 mb-0">Struk Online</h2>
                        <button type="button" class="btn btn-sm btn-coffee" data-unduh-struk="#struk-online" data-nama-file="struk-{{ $transaksi->no_bon }}.png">
                            <i class="bi bi-download"></i> Download Gambar
                        </button>
                    </div>
                    <div class="card-body bg-light">
                        @include('transaksi._isi-struk', ['idStruk' => 'struk-online'])
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    <script>
        window.PESANAN = {
            status: @js($status),
            urlStatus: @js(route('pesanan.status', $transaksi)),
        };
    </script>
    @if ($status === Transaksi::STATUS_MENUNGGU && $transaksi->metode_bayar === 'qris')
        <script src="{{ asset('vendor/qrcode-generator/qrcode.js') }}"></script>
    @endif
    <script src="{{ asset('js/pesanan.js') }}"></script>
    <script src="{{ asset('js/struk-gambar.js') }}"></script>
@endpush
