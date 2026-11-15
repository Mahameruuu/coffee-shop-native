<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Struk {{ $transaksi->no_bon }}</title>
    <link href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
</head>
<body class="bg-light struk-page">
<div class="container py-4">
    <div class="no-print text-center mb-3">
        @if (session('success'))
            <div class="alert alert-success d-inline-block py-2"><i class="bi bi-check-circle"></i> {{ session('success') }}</div><br>
        @endif
        <button type="button" onclick="window.print()" class="btn btn-coffee"><i class="bi bi-printer"></i> Print Struk</button>
        <button type="button" class="btn btn-outline-secondary" data-unduh-struk="#struk" data-nama-file="struk-{{ $transaksi->no_bon }}.png"><i class="bi bi-image"></i> Download Gambar</button>
        @unless (auth()->user()->isOwner())
            <a href="{{ route('transaksi.create') }}" class="btn btn-success"><i class="bi bi-cart-plus"></i> Transaksi Baru</a>
        @endunless
        <a href="{{ route('transaksi.show', $transaksi) }}" class="btn btn-outline-secondary">Detail</a>
    </div>

    @include('transaksi._isi-struk')
</div>
<script src="{{ asset('js/struk-gambar.js') }}"></script>
</body>
</html>
