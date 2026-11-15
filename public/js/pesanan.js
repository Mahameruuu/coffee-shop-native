/**
 * Halaman pesanan pelanggan:
 * - menggambar kode QRIS (library qrcode-generator di public/vendor),
 * - tombol salin nomor Virtual Account,
 * - mengecek status setiap 5 detik; saat kasir klik "Pesanan Selesai", halaman dimuat ulang.
 */
(function () {
    const data = window.PESANAN || {};

    // ---------- QRIS ----------
    const kotakQr = document.getElementById('qris');
    if (kotakQr && typeof window.qrcode === 'function') {
        const qr = window.qrcode(0, 'M'); // 0 = ukuran otomatis, M = koreksi kesalahan sedang
        qr.addData(kotakQr.dataset.kode);
        qr.make();
        kotakQr.innerHTML = qr.createSvgTag({ cellSize: 6, margin: 2, scalable: true });
    }

    // ---------- Salin nomor VA ----------
    document.querySelectorAll('[data-salin]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const label = btn.querySelector('span');
            try {
                await navigator.clipboard.writeText(btn.dataset.salin);
                label.textContent = 'Tersalin!';
            } catch {
                label.textContent = btn.dataset.salin; // browser menolak akses clipboard
            }
            setTimeout(() => { label.textContent = 'Salin Nomor VA'; }, 2000);
        });
    });

    // ---------- Cegah tombol "Saya Sudah Bayar" terkirim dua kali ----------
    document.querySelectorAll('form[data-cegah-ganda]').forEach((form) => {
        form.addEventListener('submit', () => {
            form.querySelectorAll('button').forEach((b) => { b.disabled = true; });
        });
    });

    // ---------- Pantau status pesanan ----------
    if (data.status !== 'diproses' || !data.urlStatus) return;

    const cek = async () => {
        try {
            const res = await fetch(data.urlStatus, { headers: { Accept: 'application/json' } });
            if (res.ok && (await res.json()).status !== data.status) {
                location.reload();
                return;
            }
        } catch {
            // Koneksi terputus sebentar: coba lagi di putaran berikutnya.
        }
        setTimeout(cek, 5000);
    };
    setTimeout(cek, 5000);
})();
