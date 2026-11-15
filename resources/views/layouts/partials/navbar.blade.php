<nav class="navbar navbar-dark topbar shadow-sm">
    <div class="container-fluid">
        <button class="btn btn-outline-light d-lg-none me-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu" aria-label="Buka menu">
            <i class="bi bi-list"></i>
        </button>
        <a href="{{ route('dashboard') }}" class="navbar-brand fw-semibold me-auto">
            <i class="bi bi-cup-hot-fill me-1"></i> {{ config('coffeeshop.toko.nama') }}
        </a>
        <div class="d-flex align-items-center gap-2 gap-sm-3 text-white">
            <div class="text-end small lh-sm">
                <div class="fw-semibold d-none d-sm-block">{{ auth()->user()->name }}</div>
                <span class="badge {{ auth()->user()->isOwner() ? 'text-bg-warning' : (auth()->user()->isPelanggan() ? 'text-bg-success' : 'text-bg-light') }}">{{ strtoupper(auth()->user()->role) }}</span>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-outline-light btn-sm" title="Logout"><i class="bi bi-box-arrow-right"></i><span class="d-none d-sm-inline"> Logout</span></button>
            </form>
        </div>
    </div>
</nav>
