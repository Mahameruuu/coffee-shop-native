@extends('layouts.app')

@section('title', 'Pesan Menu')

@section('content')
    <div class="mb-3">
        <h1 class="h3 mb-0">Pesan Menu</h1>
        <div class="text-muted small">Pilih menu, bayar lewat Virtual Account atau QRIS, lalu ambil pesanan di kasir.</div>
    </div>

    @foreach ($pesananBerjalan as $p)
        <div class="alert alert-{{ $p->warnaStatus() }} d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
            <span><i class="bi bi-bag-check me-1"></i> Pesanan <strong>{{ $p->no_bon }}</strong>: {{ $p->labelStatus() }}</span>
            <a href="{{ route('pesanan.show', $p) }}" class="btn btn-sm btn-light">{{ $p->status === \App\Models\Transaksi::STATUS_MENUNGGU ? 'Bayar Sekarang' : 'Lihat Status' }}</a>
        </div>
    @endforeach

    <div class="row g-4">
        {{-- LANGKAH 1: pilih menu --}}
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h2 class="h6 mb-0"><span class="step">1</span> Pilih Menu</h2>
                    <input type="search" id="cari-menu" class="form-control form-control-sm w-auto" placeholder="Cari menu...">
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        @forelse ($menus as $menu)
                            <div class="col-6 col-md-4 menu-col" id="menu-{{ $menu->id_menu }}" data-nama="{{ strtolower($menu->nama_menu) }}">
                                <div class="menu-card w-100">
                                    <span class="menu-nama">{{ $menu->nama_menu }}</span>
                                    <span class="menu-harga">{{ rupiah($menu->harga) }}</span>
                                    <span class="d-flex flex-wrap gap-1">
                                        <span class="badge {{ $menu->stok === 0 ? 'text-bg-danger' : ($menu->stokMenipis() ? 'text-bg-warning' : 'text-bg-light') }}">
                                            {{ $menu->stok === 0 ? 'Habis' : 'Stok '.$menu->stok }}
                                        </span>
                                        @if ($qtyDiKeranjang->has($menu->id_menu))
                                            <span class="badge text-bg-success"><i class="bi bi-cart-check"></i> {{ $qtyDiKeranjang[$menu->id_menu] }}</span>
                                        @endif
                                    </span>
                                    <form method="POST" action="{{ route('keranjang.store') }}" class="w-100 mt-auto pt-1" data-cegah-ganda>
                                        @csrf
                                        <input type="hidden" name="id_menu" value="{{ $menu->id_menu }}">
                                        <button type="submit" class="btn btn-sm btn-coffee w-100" @disabled($menu->stok === 0)>
                                            <i class="bi bi-plus-lg"></i> Tambah
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <div class="col-12 text-center text-muted py-5">Belum ada menu yang tersedia.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        {{-- LANGKAH 2 & 3: keranjang dan metode pembayaran --}}
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm keranjang-sticky" id="keranjang">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h2 class="h6 mb-0"><span class="step">2</span> Keranjang Anda</h2>
                    <span class="badge text-bg-light">{{ $keranjang->sum('qty') }} item</span>
                </div>
                <div class="card-body">
                    @if ($keranjang->isEmpty())
                        <div class="text-center text-muted border rounded-3 py-4">
                            <i class="bi bi-cart fs-3 d-block mb-1"></i>
                            Keranjang masih kosong. Klik <strong>Tambah</strong> pada menu.
                        </div>
                    @else
                        <div class="vstack gap-2">
                            @foreach ($keranjang as $item)
                                <div class="cart-item border rounded-3 p-2 {{ $item->masalah() ? 'border-danger' : '' }}">
                                    <div class="d-flex justify-content-between align-items-start gap-2">
                                        <div>
                                            <div class="fw-semibold">{{ $item->menu->nama_menu }}</div>
                                            <div class="small text-muted">{{ rupiah($item->menu->harga) }} / item</div>
                                            @if ($masalah = $item->masalah())
                                                <div class="small text-danger"><i class="bi bi-exclamation-circle"></i> {{ $masalah }}</div>
                                            @endif
                                        </div>
                                        <form method="POST" action="{{ route('keranjang.destroy', $item) }}" data-cegah-ganda>
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-link text-danger p-0" title="Hapus item"><i class="bi bi-trash fs-5"></i></button>
                                        </form>
                                    </div>
                                    <div class="d-flex align-items-center gap-2 mt-2">
                                        <div class="d-flex align-items-center gap-1" role="group" aria-label="Ubah jumlah {{ $item->menu->nama_menu }}">
                                            <form method="POST" action="{{ route('keranjang.update', $item) }}" data-cegah-ganda>
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="qty" value="{{ $item->qty - 1 }}">
                                                <button type="submit" class="btn btn-sm btn-outline-secondary qty-btn" title="Kurangi" @disabled($item->qty <= 1)>−</button>
                                            </form>
                                            <span class="qty-tampil">{{ $item->qty }}</span>
                                            <form method="POST" action="{{ route('keranjang.update', $item) }}" data-cegah-ganda>
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="qty" value="{{ $item->qty + 1 }}">
                                                <button type="submit" class="btn btn-sm btn-outline-secondary qty-btn" title="Tambah" @disabled($item->qty >= $item->menu->stok)>+</button>
                                            </form>
                                        </div>
                                        <div class="ms-auto fw-semibold">{{ rupiah($item->subtotal()) }}</div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="mt-3">
                            <div class="d-flex justify-content-between mb-1"><span>Subtotal</span><span>{{ rupiah($ringkasan['subtotal']) }}</span></div>
                            <div class="d-flex justify-content-between mb-2"><span>PPN {{ config('coffeeshop.ppn') * 100 }}%</span><span>{{ rupiah($ringkasan['ppn']) }}</span></div>
                            <div class="total-box d-flex justify-content-between align-items-center">
                                <span>Total</span><span>{{ rupiah($ringkasan['total_bayar']) }}</span>
                            </div>
                        </div>
                    @endif
                </div>

                <div class="card-header bg-white border-top"><h2 class="h6 mb-0"><span class="step">3</span> Metode Pembayaran</h2></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('pesanan.store') }}" id="form-pesan">
                        @csrf
                        <div class="row g-2 mb-3">
                            @foreach ([
                                'va' => ['Virtual Account', 'bi-bank', 'Transfer via m-banking / ATM '.config('coffeeshop.pembayaran.va_bank')],
                                'qris' => ['QRIS', 'bi-qr-code-scan', 'Scan pakai e-wallet / m-banking'],
                            ] as $kode => [$label, $ikon, $keterangan])
                                <div class="col-6">
                                    <input type="radio" class="btn-check" name="metode_bayar" id="metode-{{ $kode }}" value="{{ $kode }}"
                                           data-label="{{ $label }}" autocomplete="off" required @checked(old('metode_bayar') === $kode)>
                                    <label class="btn btn-outline-secondary metode-option w-100 h-100 text-start" for="metode-{{ $kode }}">
                                        <i class="bi {{ $ikon }} fs-4 d-block mb-1"></i>
                                        <span class="fw-semibold d-block">{{ $label }}</span>
                                        <span class="small d-block opacity-75">{{ $keterangan }}</span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                        <div id="pesan-metode" class="small text-danger mb-2"></div>

                        <button type="button" id="tombol-pesan" class="btn btn-success btn-lg w-100" @disabled($keranjang->isEmpty() || $adaMasalah)>
                            <i class="bi bi-bag-check"></i> Pesan
                        </button>
                        @if ($adaMasalah)
                            <div class="small text-danger mt-2">Perbaiki item bertanda merah di keranjang sebelum memesan.</div>
                        @endif
                        <div class="small text-muted mt-2"><i class="bi bi-info-circle"></i> Setelah dibayar, pesanan disiapkan dan bisa diambil di kasir saat statusnya <strong>Selesai</strong>.</div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Ringkasan keranjang yang menempel di bawah layar HP --}}
    @if ($keranjang->isNotEmpty())
        <a href="#keranjang" class="bar-keranjang d-lg-none">
            <span><i class="bi bi-cart3"></i> {{ $keranjang->sum('qty') }} item · <strong>{{ rupiah($ringkasan['total_bayar']) }}</strong></span>
            <span>Lihat Keranjang <i class="bi bi-chevron-down"></i></span>
        </a>
    @endif

    {{-- KONFIRMASI: "Ya" membuat pesanan, "Tidak" kembali mengubah keranjang --}}
    <div class="modal fade" id="modal-konfirmasi" tabindex="-1" aria-labelledby="judul-konfirmasi" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h5" id="judul-konfirmasi"><i class="bi bi-clipboard-check"></i> Konfirmasi Pesanan</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p class="fw-semibold">Cek kembali pesanan Anda. Apakah sudah sesuai?</p>
                    <ul class="list-group mb-3">
                        @foreach ($keranjang as $item)
                            <li class="list-group-item d-flex justify-content-between">
                                <span>{{ $item->qty }} × {{ $item->menu->nama_menu }}</span>
                                <span>{{ rupiah($item->subtotal()) }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <div class="d-flex justify-content-between small"><span>Subtotal</span><span>{{ rupiah($ringkasan['subtotal']) }}</span></div>
                    <div class="d-flex justify-content-between small"><span>PPN {{ config('coffeeshop.ppn') * 100 }}%</span><span>{{ rupiah($ringkasan['ppn']) }}</span></div>
                    <div class="d-flex justify-content-between fw-bold fs-5 mt-1"><span>Total</span><span>{{ rupiah($ringkasan['total_bayar']) }}</span></div>
                    <div class="d-flex justify-content-between mt-2"><span>Metode pembayaran</span><span class="fw-semibold" id="konfirmasi-metode">-</span></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><i class="bi bi-pencil"></i> Tidak, ubah pesanan</button>
                    <button type="submit" form="form-pesan" id="tombol-ya" class="btn btn-success"><i class="bi bi-check-lg"></i> Ya, sudah sesuai</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/pesan.js') }}"></script>
@endpush
