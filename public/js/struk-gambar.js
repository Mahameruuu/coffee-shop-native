/**
 * Download struk sebagai gambar PNG, tanpa library tambahan.
 * Setiap baris struk (lihat resources/views/transaksi/_isi-struk.blade.php)
 * digambar ulang di <canvas>, lalu canvas disimpan menjadi file PNG.
 *
 * Pemakaian: <button data-unduh-struk="#struk" data-nama-file="struk.png">
 */
(function () {
    const SKALA = 2;        // resolusi 2x agar tulisan tajam
    const LEBAR = 360;      // lebar gambar (px)
    const PADDING = 20;
    const HURUF = 13;       // ukuran huruf dasar (px)
    const FONT = '"Courier New", Courier, monospace';

    const teks = (el) => el.textContent.replace(/\s+/g, ' ').trim();
    const ukuranDari = (el) => (el.classList.contains('fs-5') ? 1.35 : el.classList.contains('fs-6') ? 1.15 : 1);

    /** Membaca struk HTML menjadi daftar baris sederhana. */
    function bacaBaris(struk) {
        const baris = [];

        Array.from(struk.children).forEach((el) => {
            const gaya = { tebal: el.classList.contains('fw-bold'), besar: ukuranDari(el) };

            if (el.classList.contains('garis')) {
                baris.push({ jenis: 'garis' });
            } else if (el.classList.contains('text-center')) {
                const anak = el.children.length ? Array.from(el.children) : [el];
                anak.forEach((a) => baris.push({
                    jenis: 'tengah', teks: teks(a), tebal: a.classList.contains('fw-bold') || gaya.tebal, besar: ukuranDari(a),
                }));
            } else if (el.classList.contains('d-flex')) {
                const kolom = el.querySelectorAll('span');
                baris.push({ jenis: 'kiri-kanan', kiri: teks(kolom[0]), kanan: teks(kolom[kolom.length - 1]), ...gaya });
            } else {
                baris.push({ jenis: 'kiri', teks: teks(el), ...gaya });
            }
        });

        return baris;
    }

    const font = (b) => `${b.tebal ? 'bold ' : ''}${Math.round(HURUF * (b.besar || 1))}px ${FONT}`;

    /** Memecah teks panjang menjadi beberapa baris sesuai lebar. */
    function bungkus(ctx, isi, lebar) {
        const hasil = [];
        let baris = '';
        isi.split(' ').forEach((kata) => {
            const coba = baris ? `${baris} ${kata}` : kata;
            if (ctx.measureText(coba).width > lebar && baris) {
                hasil.push(baris);
                baris = kata;
            } else {
                baris = coba;
            }
        });
        hasil.push(baris);
        return hasil;
    }

    /** Memotong teks kiri bila bertabrakan dengan teks kanan. */
    function potong(ctx, isi, lebar) {
        if (ctx.measureText(isi).width <= lebar) return isi;
        while (isi.length > 1 && ctx.measureText(`${isi}…`).width > lebar) isi = isi.slice(0, -1);
        return `${isi}…`;
    }

    /** Menghitung posisi setiap baris dan tinggi total gambar. */
    function susun(ctx, daftar) {
        const lebarIsi = LEBAR - PADDING * 2;
        const hasil = [];
        let y = PADDING;

        daftar.forEach((b) => {
            if (b.jenis === 'garis') {
                hasil.push({ ...b, y: y + 7 });
                y += 14;
                return;
            }

            const tinggi = Math.round(HURUF * (b.besar || 1) * 1.5);
            ctx.font = font(b);

            if (b.jenis === 'kiri-kanan') {
                const lebarKanan = ctx.measureText(b.kanan).width;
                hasil.push({ ...b, kiri: potong(ctx, b.kiri, lebarIsi - lebarKanan - 8), y, tinggi });
                y += tinggi;
                return;
            }

            bungkus(ctx, b.teks, lebarIsi).forEach((isi) => {
                hasil.push({ ...b, teks: isi, y, tinggi });
                y += tinggi;
            });
        });

        return { hasil, tinggi: y + PADDING };
    }

    function gambar(ctx, b) {
        if (b.jenis === 'garis') {
            ctx.setLineDash([4, 3]);
            ctx.beginPath();
            ctx.moveTo(PADDING, b.y + 0.5);
            ctx.lineTo(LEBAR - PADDING, b.y + 0.5);
            ctx.stroke();
            return;
        }

        ctx.font = font(b);
        const y = b.y + (b.tinggi - HURUF * (b.besar || 1)) / 2;

        if (b.jenis === 'kiri-kanan') {
            ctx.textAlign = 'left';
            ctx.fillText(b.kiri, PADDING, y);
            ctx.textAlign = 'right';
            ctx.fillText(b.kanan, LEBAR - PADDING, y);
        } else if (b.jenis === 'tengah') {
            ctx.textAlign = 'center';
            ctx.fillText(b.teks, LEBAR / 2, y);
        } else {
            ctx.textAlign = 'left';
            ctx.fillText(b.teks, PADDING, y);
        }
    }

    function unduh(struk, namaFile) {
        const canvas = document.createElement('canvas');
        const ctx = canvas.getContext('2d');
        const { hasil, tinggi } = susun(ctx, bacaBaris(struk));

        // Mengubah ukuran canvas mereset pengaturan ctx, jadi diatur setelahnya.
        canvas.width = LEBAR * SKALA;
        canvas.height = tinggi * SKALA;
        ctx.scale(SKALA, SKALA);
        ctx.fillStyle = '#fff';
        ctx.fillRect(0, 0, LEBAR, tinggi);
        ctx.fillStyle = '#000';
        ctx.strokeStyle = '#000';
        ctx.textBaseline = 'top';
        hasil.forEach((b) => gambar(ctx, b));

        canvas.toBlob((blob) => {
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = namaFile;
            document.body.appendChild(a);
            a.click();
            a.remove();
            setTimeout(() => URL.revokeObjectURL(url), 1000);
        }, 'image/png');
    }

    document.querySelectorAll('[data-unduh-struk]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const struk = document.querySelector(btn.dataset.unduhStruk);
            if (struk) unduh(struk, btn.dataset.namaFile || 'struk.png');
        });
    });

    // Dipakai juga untuk pengujian / pratinjau: window.StrukGambar.unduh(elemen, 'nama.png')
    window.StrukGambar = { unduh };
})();
