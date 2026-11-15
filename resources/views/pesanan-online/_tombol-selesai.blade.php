{{-- Tombol kasir untuk menandai pesanan online sudah selesai (siap diambil). --}}
{{-- @js() dipakai karena nama pelanggan diisi bebas saat daftar (aman dari XSS). --}}
<form method="POST" action="{{ route('pesanan-online.selesai', $transaksi) }}" class="{{ $kelasForm ?? 'd-inline' }}"
      onsubmit="return confirm(@js('Tandai pesanan '.$transaksi->no_bon.' atas nama '.$transaksi->namaPelanggan().' sudah selesai?'))">
    @csrf
    @method('PATCH')
    <button type="submit" class="btn btn-success {{ $kelasTombol ?? '' }}"><i class="bi bi-check2-circle"></i> Pesanan Selesai</button>
</form>
