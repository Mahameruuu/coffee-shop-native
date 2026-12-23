@php
    // Satu tampilan untuk dua halaman login: pelanggan (/login) dan owner & kasir (/admin/login).
    $staf = $mode === \App\Http\Controllers\AuthController::LOGIN_STAF;

    $teks = $staf
        ? [
            'sambutan' => 'Welcome Back!',
            'sambutanSub' => 'Silakan masuk untuk mengelola operasional Coffee Shop.',
            'judul' => 'Login Pengelola',
            'judulSub' => 'Masukkan username/email dan password untuk melanjutkan.',
            'tombol' => 'Login',
            'catatan' => 'Akun kasir dibuat dan dikelola oleh Owner.',
            'ikon' => 'bi-person-badge-fill',
        ]
        : [
            'sambutan' => 'Good Coffee, Good Mood!',
            'sambutanSub' => 'Nikmati kopi favoritmu dan temukan berbagai pilihan minuman terbaik kami.',
            'judul' => 'Welcome to Our Coffee Shop',
            'judulSub' => 'Jelajahi menu dan pesan favoritmu sekarang.',
            'tombol' => 'Mulai Pesan Sekarang',
            'catatan' => null,
            'ikon' => 'bi-cup-hot-fill',
        ];
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login | {{ config('coffeeshop.toko.nama') }}</title>
    <link href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
</head>
<body class="login-page {{ $staf ? 'login-staf' : '' }}">
<div class="container">
    <div class="row justify-content-center align-items-center min-vh-100 py-4">
        <div class="col-lg-10 col-xl-9">
            <div class="card login-card shadow border-0 overflow-hidden">
                <div class="row g-0">
                    {{-- Sambutan --}}
                    <div class="col-md-6 login-sambutan d-flex flex-column justify-content-between">
                        <div class="d-flex align-items-center gap-2 fw-semibold">
                            <i class="bi {{ $teks['ikon'] }} fs-4"></i> {{ config('coffeeshop.toko.nama') }}
                        </div>
                        <div class="my-4 my-md-0">
                            <h1 class="display-6 fw-bold mb-3">{{ $teks['sambutan'] }}</h1>
                            <p class="mb-0 opacity-75">{{ $teks['sambutanSub'] }}</p>
                        </div>
                        <i class="bi bi-cup-hot login-hiasan d-none d-md-block" aria-hidden="true"></i>
                    </div>

                    {{-- Form login --}}
                    <div class="col-md-6">
                        <div class="p-4 p-lg-5">
                            <h2 class="h4 fw-bold mb-1">{{ $teks['judul'] }}</h2>
                            <p class="text-muted small mb-4">{{ $teks['judulSub'] }}</p>

                            @if (session('success'))
                                <div class="alert alert-success py-2">{{ session('success') }}</div>
                            @endif
                            @if ($errors->any())
                                <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                            @endif

                            <form method="POST" action="{{ route($staf ? 'admin.login.attempt' : 'login.attempt') }}">
                                @csrf
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white"><i class="bi bi-envelope"></i></span>
                                        <input type="email" id="email" name="email" class="form-control border-start-0" value="{{ old('email') }}" required autofocus>
                                    </div>
                                </div>
                                <div class="mb-4">
                                    <label for="password" class="form-label">Password</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white"><i class="bi bi-lock"></i></span>
                                        <input type="password" id="password" name="password" class="form-control border-start-0" required>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-coffee btn-lg w-100">{{ $teks['tombol'] }}</button>
                            </form>

                            @if ($teks['catatan'])
                                <p class="text-muted small text-center mt-3 mb-0"><i class="bi bi-info-circle"></i> {{ $teks['catatan'] }}</p>
                            @endif

                            @unless ($staf)
                                {{-- Hanya pelanggan yang bisa membuat akun sendiri. --}}
                                <div class="text-center small mt-3">
                                    Pelanggan baru? <a href="{{ route('register') }}">Daftar untuk pesan dari HP</a>
                                </div>
                            @endunless
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
