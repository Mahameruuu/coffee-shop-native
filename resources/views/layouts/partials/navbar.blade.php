<nav class="navbar navbar-dark topbar shadow-sm">
    <div class="container-fluid">
        <button class="btn btn-outline-light d-lg-none me-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu" aria-label="Buka menu">
            <i class="bi bi-list"></i>
        </button>
        <a href="{{ route('dashboard') }}" class="navbar-brand fw-semibold me-auto">
            <i class="bi bi-cup-hot-fill me-1"></i> {{ config('coffeeshop.toko.nama') }}
        </a>
        <div class="d-flex align-items-center gap-2 gap-sm-3 text-white">
            @if (auth()->user()->isPelanggan())
                {{-- Pelanggan: nama + tipe member, klik untuk membuka profil. --}}
                @php $memberSaya = auth()->user()->member; @endphp
                <a href="{{ route('profil') }}" class="text-end small lh-sm text-white text-decoration-none" title="Profil Saya">
                    <div class="fw-semibold d-none d-sm-block">{{ auth()->user()->name }}</div>
                    @if ($memberSaya)
                        <span class="badge-tipe badge-{{ $memberSaya->tipe() }} py-0">
                            <i class="bi {{ $memberSaya->tipe() === 'gold' ? 'bi-trophy-fill' : 'bi-award-fill' }}"></i> {{ strtoupper($memberSaya->labelTipe()) }}
                        </span>
                    @else
                        <span class="badge text-bg-success">PELANGGAN</span>
                    @endif
                </a>
            @else
                <div class="text-end small lh-sm">
                    <div class="fw-semibold d-none d-sm-block">{{ auth()->user()->name }}</div>
                    <span class="badge {{ auth()->user()->isOwner() ? 'text-bg-warning' : 'text-bg-light' }}">{{ strtoupper(auth()->user()->role) }}</span>
                </div>
            @endif
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-outline-light btn-sm" title="Logout"><i class="bi bi-box-arrow-right"></i><span class="d-none d-sm-inline"> Logout</span></button>
            </form>
        </div>
    </div>
</nav>
