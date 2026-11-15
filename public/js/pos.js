/**
 * Halaman POS: keranjang pesanan dan hitung pembayaran di browser.
 * Rumus sama dengan TransaksiService (server), yang tetap menjadi penentu akhir.
 */
(function () {
    const data = window.POS;
    const keranjang = new Map(); // id_menu -> { qty, diskon }

    const el = (id) => document.getElementById(id);
    const rupiah = (n) => 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(n);
    const angka = (v) => Math.max(parseFloat(v) || 0, 0);

    // ---------- Keranjang ----------
    function tambahMenu(id) {
        const menu = data.menus[id];
        const item = keranjang.get(id) || { qty: 0, diskon: 0 };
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

    function render() {
        const wadah = el('keranjang');
        wadah.innerHTML = '';
        el('keranjang-kosong').classList.toggle('d-none', keranjang.size > 0);

        keranjang.forEach((item, id) => {
            const menu = data.menus[id];
            const node = el('template-item').content.firstElementChild.cloneNode(true);
            node.dataset.id = id;
            node.querySelector('.item-nama').textContent = menu.nama;
            node.querySelector('.item-harga').textContent = rupiah(menu.harga) + ' / item';
            node.querySelector('.item-qty').value = item.qty;
            node.querySelector('.item-diskon').value = item.diskon || '';
            node.querySelector('.item-subtotal').textContent = rupiah(subtotalItem(id, item));
            wadah.appendChild(node);
        });

        hitung();
    }

    function subtotalItem(id, item) {
        return Math.max(data.menus[id].harga * item.qty - item.diskon, 0);
    }

    // ---------- Pembayaran ----------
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
        const total = subtotal + ppn - voucher;
        const tunai = angka(el('uang_tunai').value);
        const kembalian = tunai - total;
        const isMember = el('id_member').value !== '';
        const poin = isMember ? Math.floor(Math.max(total, 0) / data.rupiahPerPoin) : 0;

        el('ringkas-subtotal').textContent = rupiah(subtotal);
        el('ringkas-ppn').textContent = rupiah(ppn);
        el('ringkas-total').textContent = rupiah(Math.max(total, 0));
        el('ringkas-kembalian').textContent = rupiah(Math.max(kembalian, 0));
        el('ringkas-poin').textContent = poin;
        el('baris-poin').classList.toggle('d-none', !isMember);

        if (keranjang.size > 0 && !pesan) {
            if (voucher > subtotal) pesan = 'Voucher tidak boleh melebihi subtotal.';
            else if (el('id_kasir').value === '') pesan = 'Pilih kasir terlebih dahulu.';
            else if (el('uang_tunai').value !== '' && tunai < total) pesan = `Uang tunai kurang ${rupiah(total - tunai)}.`;
        }

        el('pesan-pos').textContent = pesan;
        el('tombol-bayar').disabled = keranjang.size === 0 || pesan !== '' || tunai < total;
        el('form-pos').dataset.total = Math.max(total, 0);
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
        document.querySelectorAll('.menu-col').forEach((col) => {
            col.classList.toggle('d-none', !col.dataset.nama.includes(q));
        });
    });

    el('keranjang').addEventListener('click', (e) => {
        const node = e.target.closest('.cart-item');
        if (!node) return;
        const id = Number(node.dataset.id);
        if (e.target.closest('.item-tambah')) ubahQty(id, keranjang.get(id).qty + 1);
        if (e.target.closest('.item-kurang')) ubahQty(id, keranjang.get(id).qty - 1);
        if (e.target.closest('.item-hapus')) { keranjang.delete(id); render(); }
    });

    el('keranjang').addEventListener('change', (e) => {
        const node = e.target.closest('.cart-item');
        if (!node) return;
        const id = Number(node.dataset.id);
        if (e.target.classList.contains('item-qty')) ubahQty(id, angka(e.target.value));
        if (e.target.classList.contains('item-diskon')) { keranjang.get(id).diskon = angka(e.target.value); render(); }
    });

    ['voucher', 'uang_tunai'].forEach((id) => el(id).addEventListener('input', hitung));
    ['id_member', 'id_kasir'].forEach((id) => el(id).addEventListener('change', hitung));

    el('uang-cepat').addEventListener('click', (e) => {
        const btn = e.target.closest('[data-uang]');
        if (!btn) return;
        el('uang_tunai').value = btn.dataset.uang === 'pas' ? el('form-pos').dataset.total : btn.dataset.uang;
        hitung();
    });

    // Cegah klik ganda saat menyimpan.
    el('form-pos').addEventListener('submit', () => {
        el('tombol-bayar').disabled = true;
        el('tombol-bayar').innerHTML = 'Menyimpan...';
    });

    // Kembalikan isi keranjang jika server menolak (validasi gagal).
    (data.itemLama || []).forEach((item) => {
        const id = Number(item.id_menu);
        if (!data.menus[id]) return;
        keranjang.set(id, { qty: Math.min(Math.max(parseInt(item.qty) || 1, 1), data.menus[id].stok), diskon: angka(item.diskon) });
    });

    render();
})();
