<form method="GET" class="row g-2 mb-3">
    <div class="col-sm-8 col-md-5">
        <input type="search" name="search" class="form-control" placeholder="{{ $placeholder ?? 'Cari...' }}" value="{{ $search }}">
    </div>
    <div class="col-auto">
        <button class="btn btn-outline-secondary"><i class="bi bi-search"></i> Cari</button>
        @if ($search !== '')
            <a href="{{ url()->current() }}" class="btn btn-link">Reset</a>
        @endif
    </div>
</form>
