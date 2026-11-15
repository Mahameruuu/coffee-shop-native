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
<body class="login-page">
<div class="container">
    <div class="row justify-content-center align-items-center min-vh-100">
        <div class="col-sm-10 col-md-6 col-lg-4">
            <div class="card shadow border-0">
                <div class="card-body p-4">
                    <div class="text-center mb-4">
                        <div class="login-logo mb-2"><i class="bi bi-cup-hot-fill"></i></div>
                        <h1 class="h4 fw-bold mb-1">{{ config('coffeeshop.toko.nama') }}</h1>
                        <p class="text-muted small mb-0">Masuk menggunakan akun owner, kasir, atau pelanggan.</p>
                    </div>

                    @if (session('success'))
                        <div class="alert alert-success py-2">{{ session('success') }}</div>
                    @endif
                    @if ($errors->any())
                        <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                    @endif

                    <form method="POST" action="{{ route('login.attempt') }}">
                        @csrf
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" id="email" name="email" class="form-control" value="{{ old('email') }}" required autofocus>
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" id="password" name="password" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-coffee w-100">Login</button>
                    </form>

                    <div class="text-center small mt-3">
                        Pelanggan baru? <a href="{{ route('register') }}">Daftar untuk pesan dari HP</a>
                    </div>

                    @if (app()->environment('local'))
                        {{-- Hanya tampil saat APP_ENV=local (mode pengembangan/demo). --}}
                        <div class="mt-4 small text-muted border-top pt-3">
                            <div class="fw-semibold mb-1">Akun demo:</div>
                            <div>Owner: owner@coffee.com / owner123</div>
                            <div>Kasir: kasir@coffee.com / kasir123</div>
                            <div>Pelanggan: pelanggan@coffee.com / pelanggan123</div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
