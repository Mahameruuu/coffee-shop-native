/**
 * Halaman Transaksi (POS): keranjang pesanan dan hitung pembayaran di browser.
 * Rumus sama dengan TransaksiService (server), yang tetap menjadi penentu akhir.
 */
(function () {
    const data = window.POS;
    const keranjang = new Map(); // id_menu -> { qty, diskon, bukaDiskon }

    const el = (id) => document.getElementById(id);
    const rupiah = (n) => 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(n);
    const angka = (v) => Math.max(parseFloat(v) || 0, 0);
    const jumlahPorsi = () => [...keranjang.values()].reduce((n, item) => n + item.qty, 0);

    // ---------- Keranjang ----------
    function tambahMenu(id) {
        const menu = data.menus[id];
        const item = keranjang.get(id) || { qty: 0, diskon: 0, bukaDiskon: false };
        if (item.qty + 1 > menu.stok) {
            return tampilPesan(`Stok ${menu.nama} hanya ${menu.stok}.`);
        }
        item.qty += 1;
        keranjang.set(id, item);
        render();
    }

    function ubahQty(id, qty) {
        const menu = data.menus[id];
        qty = Math.floor(qty);
        if (qty < 1) {
            keranjang.delete(id);
        } else {
            keranjang.get(id).qty = Math.min(qty, menu.stok);
            if (qty > menu.stok) tampilPesan(`Stok ${menu.nama} hanya ${menu.stok}.`);
        }
        render();
    }

    function subtotalItem(id, item) {
        return Math.max(data.menus[id].harga * item.qty - item.diskon, 0);
    }

    function render() {
        const wadah = el('keranjang');
        wadah.innerHTML = '';
        el('keranjang-kosong').classList.toggle('d-none', keranjang.size > 0);
        el('kosongkan').classList.toggle('d-none', keranjang.size === 0);

        keranjang.forEach((item, id) => {
            const menu = data.menus[id];
            const node = el('template-item').content.firstElementChild.cloneNode(true);
            node.dataset.id = id;
            node.querySelector('.item-nama').textContent = menu.nama;
            node.querySelector('.item-harga').textContent = `${rupiah(menu.harga)} × ${item.qty}`
                + (item.diskon > 0 ? ` − diskon ${rupiah(item.diskon)}` : '');
            node.querySelector('.item-qty').value = item.qty;
            node.querySelector('.item-diskon').value = item.diskon || '';
            node.querySelector('.item-subtotal').textContent = rupiah(subtotalItem(id, item));
            const tampilDiskon = item.bukaDiskon || item.diskon > 0;
            node.querySelector('.diskon-group').classList.toggle('d-none', !tampilDiskon);
            node.querySelector('.item-buka-diskon').classList.toggle('d-none', tampilDiskon);
            wadah.appendChild(node);
        });

        // Tandai kartu menu yang sudah ada di pesanan beserta jumlahnya.
        document.querySelectorAll('.menu-card').forEach((btn) => {
            const item = keranjang.get(Number(btn.dataset.id));
            btn.classList.toggle('dipilih', !!item);
            const badge = btn.querySelector('.menu-qty');
            badge.textContent = item ? item.qty : '';
            badge.classList.toggle('d-none', !item);
        });

        const teksItem = `${jumlahPorsi()} item`;
        el('jumlah-item').textContent = teksItem;
        el('bar-jumlah').textContent = teksItem;
        el('bar-pos').classList.toggle('d-none', keranjang.size === 0);

        hitung();
    }

    // ---------- Pembayaran ----------
    let totalSebelumnya = null;

    function hitung() {
        let subtotal = 0;
        let pesan = '';
        const inputs = [];
        let i = 0;

        keranjang.forEach((item, id) => {
            const kotor = data.menus[id].harga * item.qty;
            if (item.diskon > kotor) pesan = `Diskon ${data.menus[id].nama} melebihi harga item.`;
            subtotal += subtotalItem(id, item);
            inputs.push(
                `<input type="hidden" name="items[${i}][id_menu]" value="${id}">`,
                `<input type="hidden" name="items[${i}][qty]" value="${item.qty}">`,
                `<input type="hidden" name="items[${i}][diskon]" value="${item.diskon}">`
            );
            i++;
        });
        el('input-item').innerHTML = inputs.join('');

        const ppn = Math.round(subtotal * data.ppn);          // PPN dari subtotal, sebelum voucher
        const voucher = angka(el('voucher').value);
        const total = Math.max(subtotal + ppn - voucher, 0);
        const adaTunai = el('uang_tunai').value !== '';
        const tunai = angka(el('uang_tunai').value);
        const isMember = el('id_member').value !== '';
        const poin = isMember ? Math.floor(total / data.rupiahPerPoin) : 0;

        el('ringkas-subtotal').textContent = rupiah(subtotal);
        el('ringkas-ppn').textContent = rupiah(ppn);
        el('ringkas-total').textContent = rupiah(total);
        el('bar-total').textContent = rupiah(total);
        el('ringkas-poin').textContent = poin;
        el('baris-poin').classList.toggle('d-none', !isMember || keranjang.size === 0);

        if (keranjang.size > 0 && !pesan && voucher > subtotal) {
            pesan = 'Voucher tidak boleh melebihi subtotal.';
        }

        // Kotak status: kembalian (hijau), kurang (merah), atau petunjuk.
        const status = el('status-bayar');
        if (keranjang.size === 0) {
            status.className = 'status-bayar mb-2 netral';
            status.innerHTML = '<span>Tambahkan menu terlebih dahulu</span>';
        } else if (!adaTunai) {
            status.className = 'status-bayar mb-2 netral';
            status.innerHTML = '<span><i class="bi bi-cash-coin"></i> Masukkan uang yang diterima</span>';
        } else if (tunai < total) {
            status.className = 'status-bayar mb-2 kurang';
            status.innerHTML = `<span><i class="bi bi-exclamation-circle"></i> Uang kurang</span><strong>${rupiah(total - tunai)}</strong>`;
        } else {
            status.className = 'status-bayar mb-2 cukup';
            status.innerHTML = `<span><i class="bi bi-check-circle"></i> Kembalian</span><strong>${rupiah(tunai - total)}</strong>`;
        }

        if (total !== totalSebelumnya) {
            totalSebelumnya = total;
            renderUangCepat(total);
        }

        el('pesan-pos').textContent = pesan;
        el('tombol-bayar').disabled = keranjang.size === 0 || pesan !== '' || !adaTunai || tunai < total;
        el('form-pos').dataset.total = total;
    }

    /** Tombol nominal cepat: Uang Pas + pecahan pembulatan ke atas yang masuk akal. */
    function renderUangCepat(total) {
        const wadah = el('uang-cepat');
        if (total <= 0) {
            wadah.innerHTML = '';
            return;
        }
        const saran = [5000, 10000, 20000, 50000, 100000]
            .map((pecahan) => Math.ceil(total / pecahan) * pecahan)
            .filter((n, idx, arr) => n > total && arr.indexOf(n) === idx)
            .slice(0, 3);

        wadah.innerHTML = [
            `<button type="button" class="btn btn-sm btn-outline-success" data-uang="${total}"><i class="bi bi-check2"></i> Uang Pas</button>`,
            ...saran.map((n) => `<button type="button" class="btn btn-sm btn-outline-secondary" data-uang="${n}">${rupiah(n)}</button>`),
        ].join('');
    }

    let timerPesan;
    function tampilPesan(teks) {
        el('pesan-pos').textContent = teks;
        clearTimeout(timerPesan);
        timerPesan = setTimeout(hitung, 2500);
    }

    // ---------- Event ----------
    document.querySelectorAll('.menu-card').forEach((btn) => {
        btn.addEventListener('click', () => tambahMenu(Number(btn.dataset.id)));
    });

    el('cari-menu').addEventListener('input', (e) => {
        const q = e.target.value.toLowerCase().trim();
        let tampil = 0;
        document.querySelectorAll('.menu-col').forEach((col) => {
            const cocok = col.dataset.nama.includes(q);
            col.classList.toggle('d-none', !cocok);
            if (cocok) tampil++;
        });
        el('menu-tidak-ketemu').classList.toggle('d-none', tampil > 0 || q === '');
    });

    // Enter di kolom cari: tambahkan menu bila hasilnya tinggal satu.
    el('cari-menu').addEventListener('keydown', (e) => {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        const hasil = [...document.querySelectorAll('.menu-col:not(.d-none) .menu-card:not(:disabled)')];
        if (hasil.length === 1) hasil[0].click();
    });

    el('keranjang').addEventListener('click', (e) => {
        const node = e.target.closest('.cart-item');
        if (!node) return;
        const id = Number(node.dataset.id);
        if (e.target.closest('.item-tambah')) ubahQty(id, keranjang.get(id).qty + 1);
        if (e.target.closest('.item-kurang')) ubahQty(id, keranjang.get(id).qty - 1);
        if (e.target.closest('.item-hapus')) { keranjang.delete(id); render(); }
        if (e.target.closest('.item-buka-diskon')) {
            keranjang.get(id).bukaDiskon = true;
            render();
            el('keranjang').querySelector(`.cart-item[data-id="${id}"] .item-diskon`).focus();
        }
    });

    el('keranjang').addEventListener('change', (e) => {
        const node = e.target.closest('.cart-item');
        if (!node) return;
        const id = Number(node.dataset.id);
        if (e.target.classList.contains('item-qty')) ubahQty(id, angka(e.target.value));
        if (e.target.classList.contains('item-diskon')) { keranjang.get(id).diskon = angka(e.target.value); render(); }
    });

    el('kosongkan').addEventListener('click', () => {
        if (confirm('Kosongkan semua pesanan?')) {
            keranjang.clear();
            el('uang_tunai').value = '';
            render();
        }
    });

    ['voucher', 'uang_tunai'].forEach((id) => el(id).addEventListener('input', hitung));
    el('id_member').addEventListener('change', hitung);

    el('uang-cepat').addEventListener('click', (e) => {
        const btn = e.target.closest('[data-uang]');
        if (!btn) return;
        el('uang_tunai').value = btn.dataset.uang;
        hitung();
    });

    // Cegah klik ganda saat menyimpan.
    el('form-pos').addEventListener('submit', () => {
        el('tombol-bayar').disabled = true;
        el('tombol-bayar').innerHTML = '<span class="spinner-border spinner-border-sm"></span> Menyimpan...';
    });

    // Kembalikan isi keranjang jika server menolak (validasi gagal).
    (data.itemLama || []).forEach((item) => {
        const id = Number(item.id_menu);
        if (!data.menus[id]) return;
        keranjang.set(id, {
            qty: Math.min(Math.max(parseInt(item.qty) || 1, 1), data.menus[id].stok),
            diskon: angka(item.diskon),
            bukaDiskon: false,
        });
    });

    render();
})();
