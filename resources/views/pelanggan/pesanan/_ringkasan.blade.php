<div class="card border-0 shadow-sm">
    <div class="card-header bg-white"><h2 class="h6 mb-0">Ringkasan Pesanan</h2></div>
    <ul class="list-group list-group-flush">
        @foreach ($transaksi->details as $d)
            <li class="list-group-item d-flex justify-content-between">
                <span>{{ $d->qty }} × {{ $d->menu->nama_menu }}</span>
                <span>{{ rupiah($d->subtotal) }}</span>
            </li>
        @endforeach
    </ul>
    <div class="card-body">
        <div class="d-flex justify-content-between small"><span>Subtotal</span><span>{{ rupiah($transaksi->subtotal) }}</span></div>
        <div class="d-flex justify-content-between small"><span>PPN {{ config('coffeeshop.ppn') * 100 }}%</span><span>{{ rupiah($transaksi->ppn) }}</span></div>
        <div class="d-flex justify-content-between fw-bold mt-1"><span>Total</span><span>{{ rupiah($transaksi->total_bayar) }}</span></div>
        <div class="d-flex justify-content-between small mt-2"><span>Metode</span><span>{{ $transaksi->labelMetode() }}</span></div>
        <div class="d-flex justify-content-between small"><span>Pengambilan</span><span>Di kasir</span></div>
    </div>
</div>
