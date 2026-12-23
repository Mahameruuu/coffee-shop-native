@extends('layouts.app')

@section('title', 'Transaksi')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 class="h3 mb-0">Transaksi</h1>
            <div class="text-muted small">Klik menu yang dipesan pembeli, terima uangnya, lalu cetak struk.</div>
        </div>
        <a href="{{ route('transaksi.index') }}" class="btn btn-outline-secondary"><i class="bi bi-receipt"></i> Riwayat Transaksi</a>
    </div>

    <div class="row g-4">
        {{-- ===== LANGKAH 1: pilih menu ===== --}}
        <div class="col-lg-7 col-xl-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
                    <h2 class="h6 mb-0"><span class="step">1</span> Pilih Menu</h2>
                    <div class="input-group input-group-sm cari-menu">
                        <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                        <input type="search" id="cari-menu" class="form-control border-start-0" placeholder="Cari menu..." aria-label="Cari menu">
                    </div>
                </div>
                <div class="card-body">
                    <div class="row g-3" id="daftar-menu">
                        @forelse ($menus as $menu)
                            <div class="col-6 col-md-4 col-xl-3 menu-col" data-nama="{{ strtolower($menu->nama_menu) }}">
                                <button type="button" class="menu-card w-100" data-id="{{ $menu->id_menu }}" @disabled($menu->stok === 0)>
                                    <span class="menu-qty d-none" aria-hidden="true"></span>
                                    <span class="menu-avatar">{{ mb_strtoupper(mb_substr($menu->nama_menu, 0, 1)) }}</span>
                                    <span class="menu-nama">{{ $menu->nama_menu }}</span>
                                    <span class="menu-harga">{{ rupiah($menu->harga) }}</span>
                                    <span class="menu-stok {{ $menu->stok === 0 ? 'text-danger' : ($menu->stokMenipis() ? 'text-warning-emphasis' : 'text-muted') }}">
                                        @if ($menu->stok === 0)
                                            <i class="bi bi-x-circle"></i> Habis
                                        @else
                                            <i class="bi bi-box-seam"></i> Sisa {{ $menu->stok }}
                                        @endif
                                    </span>
                                </button>
                            </div>
                        @empty
                            <div class="col-12 text-center text-muted py-5">
                                <i class="bi bi-cup-hot fs-1 d-block mb-2"></i>
                                Belum ada menu aktif. Tambahkan dulu di menu <a href="{{ route('menu.index') }}">Menu</a>.
                            </div>
                        @endforelse
                        <div class="col-12 text-center text-muted py-4 d-none" id="menu-tidak-ketemu">
                            <i class="bi bi-search fs-3 d-block mb-1"></i> Menu tidak ditemukan.
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ===== LANGKAH 2 & 3: pesanan dan pembayaran ===== --}}
        <div class="col-lg-5 col-xl-4">
            <form method="POST" action="{{ route('transaksi.store') }}" id="form-pos" class="card border-0 shadow-sm pos-panel">
                @csrf
                <div class="card-header bg-white py-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <h2 class="h6 mb-0"><span class="step">2</span> Pesanan <span class="badge rounded-pill text-bg-light border ms-1" id="jumlah-item">0 item</span></h2>
                        <button type="button" class="btn btn-sm btn-link text-danger text-decoration-none p-0 d-none" id="kosongkan"><i class="bi bi-trash3"></i> Kosongkan</button>
                    </div>
                    <div class="small text-muted mt-1"><i class="bi bi-person-badge"></i> Kasir: <span class="fw-semibold text-body">{{ auth()->user()->name }}</span></div>
                </div>

                <div class="card-body">
                    <label for="id_member" class="form-label small text-muted mb-1">Pembeli</label>
                    <div class="input-group mb-3">
                        <span class="input-group-text bg-white"><i class="bi bi-person"></i></span>
                        <select name="id_member" id="id_member" class="form-select">
                            <option value="">Non-Member</option>
                            @foreach ($members as $member)
                                <option value="{{ $member->id_member }}" @selected((string) old('id_member') === (string) $member->id_member)>{{ $member->nama_member }} · {{ $member->labelTipe() }} · {{ $member->total_poin }} poin</option>
                            @endforeach
                        </select>
                    </div>

                    <div id="keranjang-kosong" class="keranjang-kosong text-center text-muted">
                        <i class="bi bi-cart3"></i>
                        <div class="fw-semibold text-body">Belum ada pesanan</div>
                        <div class="small">Klik menu di sebelah kiri untuk menambahkan.</div>
                    </div>
                    <div id="keranjang" class="list-keranjang"></div>
                    <div id="input-item"></div>{{-- input tersembunyi items[...] diisi oleh pos.js --}}
                </div>

                <div class="card-body border-top bg-body-tertiary" id="bagian-bayar">
                    <h2 class="h6 mb-3"><span class="step">3</span> Pembayaran</h2>

                    <div class="ringkasan small">
                        <div><span>Subtotal</span><span id="ringkas-subtotal">Rp 0</span></div>
                        <div><span>PPN {{ config('coffeeshop.ppn') * 100 }}%</span><span id="ringkas-ppn">Rp 0</span></div>
                        <div class="align-items-center">
                            <label for="voucher" class="mb-0">Voucher</label>
                            <div class="input-group input-group-sm voucher-group">
                                <span class="input-group-text">− Rp</span>
                                <input type="number" min="0" step="500" name="voucher" id="voucher" class="form-control text-end" value="{{ old('voucher') ?: '' }}" placeholder="0">
                            </div>
                        </div>
                    </div>

                    <div class="total-box d-flex justify-content-between align-items-center my-3">
                        <span>Total Bayar</span><span id="ringkas-total">Rp 0</span>
                    </div>

                    <label for="uang_tunai" class="form-label small text-muted mb-1">Uang diterima (tunai)</label>
                    <div class="input-group input-group-lg mb-2">
                        <span class="input-group-text">Rp</span>
                        <input type="number" min="0" step="500" name="uang_tunai" id="uang_tunai" class="form-control text-end fw-semibold" value="{{ old('uang_tunai') }}" placeholder="0" required inputmode="numeric">
                    </div>
                    <div class="d-flex flex-wrap gap-1 mb-3" id="uang-cepat">{{-- tombol nominal cepat diisi pos.js --}}</div>

                    <div class="status-bayar mb-2" id="status-bayar"></div>
                    <div class="d-flex justify-content-between small mb-2 d-none" id="baris-poin">
                        <span><i class="bi bi-star-fill text-warning"></i> Poin member didapat</span><span id="ringkas-poin" class="fw-semibold">0</span>
                    </div>
                    <div id="pesan-pos" class="small text-danger mb-2" role="alert"></div>

                    <button type="submit" id="tombol-bayar" class="btn btn-success btn-lg w-100" disabled>
                        <i class="bi bi-printer"></i> Bayar &amp; Cetak Struk
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Bar ringkas di HP: total & lompat ke pesanan --}}
    <a href="#form-pos" class="bar-keranjang d-lg-none d-none" id="bar-pos">
        <span><i class="bi bi-cart3"></i> <span id="bar-jumlah">0 item</span></span>
        <span class="fw-bold"><span id="bar-total">Rp 0</span> <i class="bi bi-chevron-right"></i></span>
    </a>

    <template id="template-item">
        <div class="cart-item">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div class="min-w-0">
                    <div class="fw-semibold text-truncate item-nama"></div>
                    <div class="small text-muted item-harga"></div>
                </div>
                <div class="fw-semibold text-nowrap item-subtotal"></div>
            </div>
            <div class="d-flex align-items-center gap-2 mt-2">
                <div class="stepper">
                    <button type="button" class="btn btn-sm item-kurang" aria-label="Kurangi"><i class="bi bi-dash"></i></button>
                    <input type="number" min="1" class="item-qty" aria-label="Jumlah">
                    <button type="button" class="btn btn-sm item-tambah" aria-label="Tambah"><i class="bi bi-plus"></i></button>
                </div>
                <button type="button" class="btn btn-sm btn-link text-coffee text-decoration-none p-0 item-buka-diskon"><i class="bi bi-tag"></i> Diskon</button>
                <div class="input-group input-group-sm diskon-group d-none">
                    <span class="input-group-text">Diskon Rp</span>
                    <input type="number" min="0" step="500" class="form-control item-diskon" aria-label="Diskon">
                </div>
                <button type="button" class="btn btn-sm btn-link text-danger p-0 ms-auto item-hapus" title="Hapus item" aria-label="Hapus item"><i class="bi bi-trash3"></i></button>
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
