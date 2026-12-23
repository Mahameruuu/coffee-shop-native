@php
    // [route, label, ikon, pola route aktif, parameter route, badge]
    $user = auth()->user();

    $riwayat = ['transaksi.index', 'Riwayat Transaksi', 'bi-receipt', ['transaksi.index', 'transaksi.show', 'transaksi.struk']];

    if ($user->isPelanggan()) {
        $grupMenu = [
            'Pesanan' => [
                ['pesan.index', 'Pesan Menu', 'bi-cup-hot', 'pesan.*'],
                ['pesanan.index', 'Pesanan Saya', 'bi-bag-check', 'pesanan.*'],
            ],
            'Akun' => [
                ['profil', 'Profil Saya', 'bi-person-circle', 'profil'],
            ],
        ];
    } elseif ($user->isOwner()) {
        // Owner: memantau (dashboard, riwayat, laporan, daftar member) dan mengelola akun kasir.
        $grupMenu = [
            '' => [['dashboard', 'Dashboard', 'bi-speedometer2', 'dashboard']],
            'Penjualan' => [
                $riwayat,
                ['laporan.show', 'Laporan Penjualan', 'bi-bar-chart', 'laporan.*', ['jenis' => 'harian']],
            ],
            'Pelanggan' => [
                ['member.index', 'Member', 'bi-people', 'member.*'],
            ],
            'Kasir' => [
                ['akun-kasir.index', 'Akun Kasir', 'bi-person-badge', 'akun-kasir.*'],
            ],
        ];
    } else {
        // Kasir: melayani pembeli + master menu, stok, member.
        $grupMenu = [
            '' => [['dashboard', 'Dashboard', 'bi-speedometer2', 'dashboard']],
            'Penjualan' => [
                ['transaksi.create', 'Transaksi', 'bi-cart-plus', 'transaksi.create'],
                ['pesanan-online.index', 'Pesanan Online', 'bi-phone', 'pesanan-online.*', [], $jumlahPesananOnline ?? 0],
                $riwayat,
            ],
            'Produk' => [
                ['menu.index', 'Menu', 'bi-cup-hot', 'menu.*'],
                ['stok.index', 'Stok', 'bi-box-seam', 'stok.*'],
            ],
            'Pelanggan' => [
                ['member.index', 'Member', 'bi-people', 'member.*'],
            ],
        ];
    }
@endphp

<div class="offcanvas-lg offcanvas-start sidebar" tabindex="-1" id="sidebarMenu">
    <div class="offcanvas-header border-bottom">
        <h5 class="offcanvas-title">Menu</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#sidebarMenu"></button>
    </div>
    <div class="offcanvas-body p-0 d-block">
        <div class="list-group list-group-flush py-2">
            @foreach ($grupMenu as $grup => $items)
                @if ($grup !== '')
                    <div class="sidebar-heading">{{ $grup }}</div>
                @endif
                @foreach ($items as $item)
                    <a href="{{ route($item[0], $item[4] ?? []) }}" class="list-group-item list-group-item-action d-flex align-items-center {{ request()->routeIs($item[3]) ? 'active' : '' }}">
                        <i class="bi {{ $item[2] }} me-2"></i>{{ $item[1] }}
                        @if (! empty($item[5]))
                            <span class="badge rounded-pill text-bg-danger ms-auto" title="Pesanan online yang perlu diproses">{{ $item[5] }}</span>
                        @endif
                    </a>
                @endforeach
            @endforeach
        </div>
    </div>
</div>
