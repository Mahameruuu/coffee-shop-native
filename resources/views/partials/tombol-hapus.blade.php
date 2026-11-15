{{-- Tombol hapus memakai form DELETE + token CSRF (bukan link biasa). --}}
<form method="POST" action="{{ $action }}" class="d-inline" onsubmit="return confirm('{{ $pesan ?? 'Hapus data ini?' }}')">
    @csrf
    @method('DELETE')
    <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
</form>
