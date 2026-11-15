/**
 * Halaman Pesan (pelanggan): cari menu, ingat metode bayar, dan konfirmasi sebelum memesan.
 * Keranjang sendiri disimpan di server (tabel keranjang), bukan di browser.
 */
(function () {
    const el = (id) => document.getElementById(id);

    // ---------- Cari menu ----------
    el('cari-menu')?.addEventListener('input', (e) => {
        const q = e.target.value.toLowerCase().trim();
        document.querySelectorAll('.menu-col').forEach((col) => {
            col.classList.toggle('d-none', !col.dataset.nama.includes(q));
        });
    });

    // ---------- Cegah klik ganda pada tombol tambah / ubah / hapus ----------
    document.querySelectorAll('form[data-cegah-ganda]').forEach((form) => {
        form.addEventListener('submit', () => {
            form.querySelectorAll('button').forEach((b) => { b.disabled = true; });
        });
    });

    const form = el('form-pesan');
    if (!form) return;

    const radios = form.querySelectorAll('input[name="metode_bayar"]');
    const dipilih = () => form.querySelector('input[name="metode_bayar"]:checked');

    // Metode bayar diingat selama tab terbuka, karena halaman dimuat ulang
    // setiap kali isi keranjang berubah.
    const KUNCI = 'coffeeshop.metode_bayar';
    if (!dipilih()) {
        radios.forEach((r) => { if (r.value === sessionStorage.getItem(KUNCI)) r.checked = true; });
    }
    radios.forEach((r) => r.addEventListener('change', () => {
        sessionStorage.setItem(KUNCI, r.value);
        el('pesan-metode').textContent = '';
    }));

    // ---------- Tombol "Pesan" -> tampilkan konfirmasi ----------
    el('tombol-pesan').addEventListener('click', () => {
        const metode = dipilih();
        if (!metode) {
            el('pesan-metode').textContent = 'Pilih metode pembayaran terlebih dahulu.';
            return;
        }
        el('konfirmasi-metode').textContent = metode.dataset.label;
        bootstrap.Modal.getOrCreateInstance(el('modal-konfirmasi')).show();
    });

    // Tombol "Ya" mengirim form; cegah terkirim dua kali.
    form.addEventListener('submit', () => {
        el('tombol-ya').disabled = true;
        el('tombol-ya').textContent = 'Memproses...';
    });
})();
