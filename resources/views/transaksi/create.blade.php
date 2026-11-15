@extends('layouts.app')

@section('title', 'Transaksi POS')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h3 mb-0">Transaksi POS</h1>
        <a href="{{ route('transaksi.index') }}" class="btn btn-outline-secondary"><i class="bi bi-receipt"></i> Riwayat Transaksi</a>
    </div>

    <div class="row g-4">
        {{-- LANGKAH 1: pilih menu yang dipesan pembeli --}}
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h2 class="h6 mb-0"><span class="step">1</span> Pilih Menu</h2>
                    <input type="search" id="cari-menu" class="form-control form-control-sm w-auto" placeholder="Cari menu...">
                </div>
                <div class="card-body">
                    <div class="row g-3" id="daftar-menu">
                        @forelse ($menus as $menu)
                            <div class="col-6 col-md-4 menu-col" data-nama="{{ strtolower($menu->nama_menu) }}">
                                <button type="button" class="menu-card w-100" data-id="{{ $menu->id_menu }}" @disabled($menu->stok === 0)>
                                    <span class="menu-nama">{{ $menu->nama_menu }}</span>
                                    <span class="menu-harga">{{ rupiah($menu->harga) }}</span>
                                    <span class="menu-stok badge {{ $menu->stok === 0 ? 'text-bg-danger' : ($menu->stokMenipis() ? 'text-bg-warning' : 'text-bg-light') }}">
                                        {{ $menu->stok === 0 ? 'Habis' : 'Stok '.$menu->stok }}
                                    </span>
                                </button>
                            </div>
                        @empty
                            <div class="col-12 text-center text-muted py-5">Belum ada menu aktif. Tambahkan menu terlebih dahulu di Master Data → Menu.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        {{-- LANGKAH 2 & 3: pesanan dan pembayaran --}}
        <div class="col-lg-5">
            <form method="POST" action="{{ route('transaksi.store') }}" id="form-pos" class="card border-0 shadow-sm">
                @csrf
                <div class="card-header bg-white"><h2 class="h6 mb-0"><span class="step">2</span> Pesanan</h2></div>
                <div class="card-body">
                    <div class="row g-2 mb-3">
                        <div class="col-sm-6">
                            <label for="id_kasir" class="form-label small mb-1">Kasir</label>
                            <select name="id_kasir" id="id_kasir" class="form-select" required>
                                <option value="">- Pilih Kasir -</option>
                                @foreach ($kasirs as $kasir)
                                    <option value="{{ $kasir->id_kasir }}" @selected((string) old('id_kasir') === (string) $kasir->id_kasir)>{{ $kasir->nama_kasir }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-6">
                            <label for="id_member" class="form-label small mb-1">Member?</label>
                            <select name="id_member" id="id_member" class="form-select">
                                <option value="">Non-Member</option>
                                @foreach ($members as $member)
                                    <option value="{{ $member->id_member }}" @selected((string) old('id_member') === (string) $member->id_member)>{{ $member->nama_member }} ({{ $member->total_poin }} poin)</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div id="keranjang-kosong" class="text-center text-muted border rounded-3 py-4">
                        <i class="bi bi-cart fs-3 d-block mb-1"></i>
                        Belum ada pesanan. Klik menu untuk menambahkan.
                    </div>
                    <div id="keranjang" class="vstack gap-2"></div>
                    <div id="input-item"></div>{{-- input tersembunyi items[...] diisi oleh pos.js --}}
                </div>

                <div class="card-header bg-white border-top"><h2 class="h6 mb-0"><span class="step">3</span> Pembayaran</h2></div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-1"><span>Subtotal</span><span id="ringkas-subtotal">Rp 0</span></div>
                    <div class="d-flex justify-content-between mb-2"><span>PPN {{ config('coffeeshop.ppn') * 100 }}%</span><span id="ringkas-ppn">Rp 0</span></div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <label for="voucher" class="mb-0">Voucher</label>
                        <input type="number" min="0" step="500" name="voucher" id="voucher" class="form-control form-control-sm text-end w-50" value="{{ old('voucher', 0) }}">
                    </div>
                    <div class="total-box d-flex justify-content-between align-items-center mb-3">
                        <span>Total Bayar</span><span id="ringkas-total">Rp 0</span>
                    </div>

                    <label for="uang_tunai" class="form-label mb-1">Uang Tunai</label>
                    <input type="number" min="0" step="500" name="uang_tunai" id="uang_tunai" class="form-control form-control-lg text-end mb-2" value="{{ old('uang_tunai') }}" placeholder="0" required>
                    <div class="d-flex flex-wrap gap-1 mb-3" id="uang-cepat">
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-uang="pas">Uang Pas</button>
                        @foreach ([20000, 50000, 100000] as $nominal)
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-uang="{{ $nominal }}">{{ number_format($nominal, 0, ',', '.') }}</button>
                        @endforeach
                    </div>

                    <div class="d-flex justify-content-between mb-1"><span>Kembalian</span><span id="ringkas-kembalian" class="fw-bold">Rp 0</span></div>
                    <div class="d-flex justify-content-between mb-3 d-none" id="baris-poin"><span>Poin Member</span><span id="ringkas-poin">0</span></div>
                    <div id="pesan-pos" class="small text-danger mb-2"></div>

                    <button type="submit" id="tombol-bayar" class="btn btn-success btn-lg w-100" disabled>
                        <i class="bi bi-printer"></i> Bayar &amp; Cetak Struk
                    </button>
                </div>
            </form>
        </div>
    </div>

    <template id="template-item">
        <div class="cart-item border rounded-3 p-2">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                    <div class="fw-semibold item-nama"></div>
                    <div class="small text-muted item-harga"></div>
                </div>
                <button type="button" class="btn btn-sm btn-link text-danger p-0 item-hapus" title="Hapus item"><i class="bi bi-x-circle fs-5"></i></button>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                <div class="input-group input-group-sm qty-group">
                    <button type="button" class="btn btn-outline-secondary item-kurang">−</button>
                    <input type="number" min="1" class="form-control text-center item-qty" aria-label="Jumlah">
                    <button type="button" class="btn btn-outline-secondary item-tambah">+</button>
                </div>
                <div class="input-group input-group-sm diskon-group">
                    <span class="input-group-text">Diskon</span>
                    <input type="number" min="0" step="500" class="form-control item-diskon" aria-label="Diskon">
                </div>
                <div class="ms-auto fw-semibold item-subtotal"></div>
            </div>
        </div>
    </template>
@endsection

@push('scripts')
    <script>
        // Data untuk pos.js. Harga di sini hanya untuk tampilan;
        // server selalu menghitung ulang dari database saat disimpan.
        window.POS = {
            menus: @json($dataMenu),
            ppn: {{ config('coffeeshop.ppn') }},
            rupiahPerPoin: {{ config('coffeeshop.rupiah_per_poin') }},
            itemLama: @json(array_values(old('items', []))),
        };
    </script>
    <script src="{{ asset('js/pos.js') }}"></script>
@endpush
