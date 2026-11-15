<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\Transaksi;
use App\Services\PesananOnlineService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Pesanan online milik pelanggan: buat pesanan, bayar (simulasi VA/QRIS),
 * lihat struk online & status, atau batalkan sebelum dibayar.
 */
class PesananController extends Controller
{
    public function __construct(private PesananOnlineService $service) {}

    /** Riwayat "Pesanan Saya". */
    public function index(Request $request): View
    {
        $pesanan = $request->user()->pesananOnline()
            ->withCount('details')
            ->latest('tanggal_waktu')
            ->paginate(10);

        return view('pelanggan.pesanan.index', compact('pesanan'));
    }

    /** Dipanggil saat pelanggan klik "Ya" pada konfirmasi pesanan. */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'metode_bayar' => ['required', Rule::in(Transaksi::METODE_ONLINE)],
        ], [
            'metode_bayar.required' => 'Pilih metode pembayaran terlebih dahulu.',
        ]);

        $pesanan = $this->service->buat($request->user(), $data['metode_bayar']);

        return redirect()->route('pesanan.show', $pesanan)
            ->with('success', "Pesanan {$pesanan->no_bon} dibuat. Silakan selesaikan pembayaran.");
    }

    /** Halaman pembayaran / terima kasih + status + struk online (tergantung status). */
    public function show(Request $request, Transaksi $transaksi): View
    {
        $this->pastikanMilik($request, $transaksi);
        $transaksi->load(['user', 'details.menu']);

        return view('pelanggan.pesanan.show', compact('transaksi'));
    }

    /**
     * SIMULASI pembayaran. Di aplikasi nyata, langkah ini dipicu otomatis oleh
     * notifikasi dari bank / penyedia QRIS setelah pelanggan benar-benar membayar.
     */
    public function bayar(Request $request, Transaksi $transaksi): RedirectResponse
    {
        $this->pastikanMilik($request, $transaksi);

        $this->service->bayar($transaksi);

        return redirect()->route('pesanan.show', $transaksi)->with('success', 'Pembayaran berhasil diterima.');
    }

    public function batal(Request $request, Transaksi $transaksi): RedirectResponse
    {
        $this->pastikanMilik($request, $transaksi);

        $this->service->batalkan($transaksi);

        return redirect()->route('pesanan.show', $transaksi)->with('success', "Pesanan {$transaksi->no_bon} dibatalkan.");
    }

    /** Dipakai halaman pesanan untuk mengecek apakah kasir sudah menandai selesai. */
    public function status(Request $request, Transaksi $transaksi): JsonResponse
    {
        $this->pastikanMilik($request, $transaksi);

        return response()->json([
            'status' => $transaksi->status,
            'label' => $transaksi->labelStatus(),
        ]);
    }

    /** Pelanggan hanya boleh melihat pesanan online miliknya sendiri. */
    private function pastikanMilik(Request $request, Transaksi $transaksi): void
    {
        abort_unless($transaksi->isOnline() && (int) $transaksi->id_user === (int) $request->user()->id, 404);
    }
}
