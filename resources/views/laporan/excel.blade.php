{{-- Tabel HTML yang dibuka Microsoft Excel / LibreOffice sebagai file .xls --}}
<html>
<head><meta charset="utf-8"></head>
<body>
<h2>{{ config('coffeeshop.toko.nama') }} - {{ $judul }}</h2>
<p>Periode: {{ $label }}</p>

<table border="1" cellpadding="6" cellspacing="0">
    <tr><th align="left">Jumlah Transaksi</th><td>{{ $ringkasan->jumlah_transaksi }}</td></tr>
    <tr><th align="left">Subtotal Penjualan</th><td>{{ (float) $ringkasan->total_subtotal }}</td></tr>
    <tr><th align="left">Total Voucher</th><td>{{ (float) $ringkasan->total_voucher }}</td></tr>
    <tr><th align="left">Total PPN</th><td>{{ (float) $ringkasan->total_ppn }}</td></tr>
    <tr><th align="left">Total Pendapatan</th><td>{{ (float) $ringkasan->total_pendapatan }}</td></tr>
</table>
<br>

@if ($menuTerlaris->isNotEmpty())
    <table border="1" cellpadding="6" cellspacing="0">
        <tr><th colspan="3">Menu Terlaris</th></tr>
        <tr><th>Menu</th><th>Terjual</th><th>Penjualan</th></tr>
        @foreach ($menuTerlaris as $m)
            <tr><td>{{ $m->nama_menu }}</td><td>{{ $m->jumlah_terjual }}</td><td>{{ (float) $m->total_penjualan }}</td></tr>
        @endforeach
    </table>
    <br>
@endif

@if ($rekapBulanan->isNotEmpty())
    <table border="1" cellpadding="6" cellspacing="0">
        <tr><th colspan="3">Rekap per Bulan</th></tr>
        <tr><th>Bulan</th><th>Transaksi</th><th>Pendapatan</th></tr>
        @foreach ($rekapBulanan as $b)
            <tr><td>{{ $b['bulan'] }}</td><td>{{ $b['jumlah_transaksi'] }}</td><td>{{ $b['total_pendapatan'] }}</td></tr>
        @endforeach
    </table>
    <br>
@endif

<table border="1" cellpadding="6" cellspacing="0">
    <tr><th>No Bon</th><th>Tanggal</th><th>Kasir</th><th>Member</th><th>Subtotal</th><th>Voucher</th><th>PPN</th><th>Total</th></tr>
    @forelse ($transaksi as $t)
        <tr>
            <td>{{ $t->no_bon }}</td>
            <td>{{ $t->tanggal_waktu->format('d/m/Y H:i') }}</td>
            <td>{{ $t->namaKasir() }}</td>
            <td>{{ $t->member?->nama_member ?? 'Non-Member' }}</td>
            <td>{{ (float) $t->subtotal }}</td>
            <td>{{ (float) $t->voucher }}</td>
            <td>{{ (float) $t->ppn }}</td>
            <td>{{ (float) $t->total_bayar }}</td>
        </tr>
    @empty
        <tr><td colspan="8">Tidak ada transaksi pada periode ini.</td></tr>
    @endforelse
</table>
</body>
</html>
