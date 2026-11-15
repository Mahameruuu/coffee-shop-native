{{--
    Isi struk, dipakai oleh struk kasir (cetak) dan struk online pelanggan.
    Susunan baris sengaja sederhana karena juga dibaca oleh js/struk-gambar.js
    untuk membuat file gambar (PNG):
    - .text-center  : teks rata tengah (satu baris per div di dalamnya)
    - .garis        : garis putus-putus
    - .d-flex       : dua kolom (kiri & kanan)
    - div biasa     : teks rata kiri
--}}
<div class="struk shadow-sm" id="{{ $idStruk ?? 'struk' }}">
    <div class="text-center">
        <div class="fw-bold fs-5">{{ config('coffeeshop.toko.nama') }}</div>
        <div>{{ config('coffeeshop.toko.alamat') }}</div>
        <div>Telp: {{ config('coffeeshop.toko.telepon') }}</div>
    </div>
    <div class="garis"></div>
    <div class="d-flex justify-content-between"><span>No</span><span>{{ $transaksi->no_bon }}</span></div>
    <div class="d-flex justify-content-between"><span>Tanggal</span><span>{{ $transaksi->tanggal_waktu->format('d/m/Y H:i') }}</span></div>
    @if ($transaksi->isOnline())
        <div class="d-flex justify-content-between"><span>Pelanggan</span><span>{{ $transaksi->namaPelanggan() }}</span></div>
        <div class="d-flex justify-content-between"><span>Pesanan</span><span>Online, ambil di kasir</span></div>
    @else
        <div class="d-flex justify-content-between"><span>Kasir</span><span>{{ $transaksi->namaKasir() }}</span></div>
        <div class="d-flex justify-content-between"><span>Member</span><span>{{ $transaksi->member?->nama_member ?? 'Non-Member' }}</span></div>
    @endif
    <div class="garis"></div>

    @foreach ($transaksi->details as $d)
        <div>{{ $d->menu->nama_menu }}</div>
        <div class="d-flex justify-content-between">
            <span>{{ $d->qty }} x {{ number_format($d->harga_satuan, 0, ',', '.') }}</span>
            <span>{{ number_format($d->qty * $d->harga_satuan, 0, ',', '.') }}</span>
        </div>
        @if ($d->diskon > 0)
            <div class="d-flex justify-content-between"><span>&nbsp;&nbsp;Diskon</span><span>-{{ number_format($d->diskon, 0, ',', '.') }}</span></div>
        @endif
    @endforeach

    <div class="garis"></div>
    <div class="d-flex justify-content-between"><span>Subtotal</span><span>{{ rupiah($transaksi->subtotal) }}</span></div>
    <div class="d-flex justify-content-between"><span>PPN {{ config('coffeeshop.ppn') * 100 }}%</span><span>{{ rupiah($transaksi->ppn) }}</span></div>
    @if ($transaksi->voucher > 0)
        <div class="d-flex justify-content-between"><span>Voucher</span><span>-{{ rupiah($transaksi->voucher) }}</span></div>
    @endif
    <div class="d-flex justify-content-between fw-bold fs-6"><span>TOTAL</span><span>{{ rupiah($transaksi->total_bayar) }}</span></div>
    @if ($transaksi->isOnline())
        <div class="d-flex justify-content-between"><span>Bayar ({{ $transaksi->labelMetode() }})</span><span>{{ rupiah($transaksi->uang_tunai) }}</span></div>
        <div class="d-flex justify-content-between"><span>Dibayar</span><span>{{ $transaksi->dibayar_pada?->format('d/m/Y H:i') ?? '-' }}</span></div>
        <div class="d-flex justify-content-between fw-bold"><span>Status</span><span>LUNAS</span></div>
    @else
        <div class="d-flex justify-content-between"><span>Tunai</span><span>{{ rupiah($transaksi->uang_tunai) }}</span></div>
        <div class="d-flex justify-content-between"><span>Kembalian</span><span>{{ rupiah($transaksi->kembalian) }}</span></div>
    @endif
    @if ($transaksi->member)
        <div class="garis"></div>
        <div class="d-flex justify-content-between"><span>Poin didapat</span><span>{{ $transaksi->poin_transaksi }}</span></div>
        <div class="d-flex justify-content-between"><span>Total poin saat ini</span><span>{{ $transaksi->member->total_poin }}</span></div>
    @endif
    <div class="garis"></div>
    <div class="text-center">
        <div>Terima kasih atas kunjungan Anda</div>
        @if ($transaksi->isOnline())
            <div>Tunjukkan struk ini saat mengambil pesanan</div>
        @endif
    </div>
</div>
