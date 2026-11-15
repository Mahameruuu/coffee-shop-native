# Laporan Brainstorming & Pengembangan — Aplikasi Coffee Shop

*Diperbarui 6 November 2026: hasil audit awal, status perbaikan, dan pengembangan role pelanggan.*

## 1. Ringkasan Eksekutif

Aplikasi Coffee Shop adalah **sistem kasir (POS) berbasis web**. Brainstorming dilakukan dalam dua tahap:

1. **Audit awal** versi PHP native (peran Admin dan Kasir). Ditemukan masalah validasi angka negatif, nomor bon yang bisa bentrok, menu master tersembunyi, serta belum ada stok dan perlindungan CSRF.
2. **Pengembangan**: aplikasi dibangun ulang dengan **Laravel**, semua temuan audit diperbaiki, fitur **stok** ditambahkan, lalu ditambah role baru **pelanggan** yang dapat memesan sendiri dari HP.

Kondisi sekarang:

- **Semua temuan audit sudah diperbaiki** (lihat Bagian 3).
- Tiga peran: **owner**, **kasir**, dan **pelanggan**.
- Pelanggan bisa memesan dengan **dua cara**: lewat akun pelanggan (pesan sendiri, ambil di kasir) atau langsung di kasir.
- Pembayaran VA/QRIS pada pesanan online adalah **simulasi**, tanpa payment gateway, karena aplikasi ini untuk tugas kuliah.

## 2. Gambaran Umum Aplikasi

| Aspek | Keterangan |
|---|---|
| Pengguna | **Owner**: semua menu, master data, stok, laporan. **Kasir**: dashboard, POS, pesanan online, riwayat. **Pelanggan**: pesan menu, bayar VA/QRIS, struk online, status pesanan. |
| Teknologi | Laravel 13, MySQL, Bootstrap 5 dan library QR disimpan lokal (tanpa internet, tanpa npm) |
| Aturan bisnis | PPN 11% dari subtotal (sebelum voucher); 1 poin per Rp10.000 khusus member; No. bon `TRX-YYYYMMDD-NNNN` |
| Pesanan online | Tanpa voucher, diskon, dan poin; status Menunggu Pembayaran → Sedang Diproses → Selesai (atau Dibatalkan) |

## 3. Hasil Audit Awal dan Status Perbaikan

### 3.1 Perubahan Struktur Project

| Versi PHP native (audit) | Versi sekarang (Laravel) | Catatan |
|---|---|---|
| `index.php` + `includes/` (router, session, role) | `routes/web.php` + middleware `role` | Akses dibatasi per role di satu file rute |
| `config/database.php` (query campuran) | Model Eloquent + migration | Semua query aman dari SQL injection |
| `modules/` (list/tambah/edit/hapus) | Controller + view Blade | Pola CRUD seragam |
| Rumus PPN/poin di PHP dan JS | `TransaksiService` + `config/coffeeshop.php` | Server selalu menghitung ulang dari database |

### 3.2 Temuan Masalah dan Penyelesaiannya

| Prioritas | Temuan audit | Status | Penyelesaian |
|---|---|---|---|
| **Tinggi** | Voucher dan diskon negatif diterima server | **Selesai** | Validasi `min:0`, diskon ≤ harga item, voucher ≤ subtotal |
| **Tinggi** | Nomor bon bentrok, zona waktu tidak selaras | **Selesai** | Zona waktu Asia/Jakarta; nomor bon dibuat dalam transaksi database dengan penguncian dan dicoba ulang jika bentrok |
| **Tinggi** | Parameter `action` tidak dibatasi | **Selesai** | Diganti sistem rute Laravel |
| Sedang | Link master data di-comment; Riwayat tidak ada di sidebar | **Selesai** | Sidebar lengkap sesuai role |
| Sedang | Item menu tidak valid dilewati diam-diam | **Selesai** | Transaksi ditolak dengan pesan error |
| Sedang | Poin dihitung untuk non-member | **Selesai** | Poin hanya untuk member |
| Sedang | Hapus data lewat link GET tanpa CSRF | **Selesai** | Hapus lewat form DELETE + token CSRF |
| Sedang | Menghapus member mengubah transaksi lama | **Selesai** | Member/kasir/menu yang sudah bertransaksi tidak bisa dihapus |
| Rendah | Kredensial demo tampil; library dari CDN | **Selesai** | Akun demo hanya tampil di mode lokal; library disimpan di `public/vendor` |

## 4. Inventarisasi Fitur

| Fitur | Status | Catatan |
|---|---|---|
| Login, logout, dashboard | Lengkap | Ringkasan per hari; login dikunci sementara setelah 5 kali gagal |
| Master menu, stok, member, kasir, user | Lengkap | Khusus owner; role user: owner/kasir/pelanggan |
| Transaksi POS + cetak struk | Lengkap | Validasi server, struk 80 mm, download struk sebagai gambar |
| Riwayat & detail transaksi | Lengkap | Filter No Bon, sumber (kasir/online), tanggal |
| Pengelolaan stok + riwayat stok | Lengkap | Berkurang otomatis saat terjual |
| Laporan + export PDF/Excel | Lengkap | Menu terlaris, rekap bulanan; hanya transaksi yang sudah dibayar |
| **Daftar akun pelanggan** | **Baru** | Halaman `/daftar`, otomatis ber-role pelanggan |
| **Pesan menu + keranjang (CRUD)** | **Baru** | Tambah, ubah jumlah, hapus item |
| **Pembayaran VA/QRIS** | **Baru** | Simulasi, tanpa payment gateway |
| **Struk online + status pesanan** | **Baru** | Download PNG; status berubah otomatis |
| **Pesanan Online (kasir/owner)** | **Baru** | Tombol *Pesanan Selesai* |

## 5. Brainstorming Pengembangan Role Pelanggan

### 5.1 Kebutuhan dan Solusi

| Kebutuhan | Solusi di sistem |
|---|---|
| Pelanggan memesan item dan bisa CRUD item | Halaman **Pesan Menu** + tabel `keranjang`: tambah, lihat, ubah jumlah, hapus |
| Memilih tipe pembayaran VA atau QRIS | Pilihan metode di bawah keranjang, wajib dipilih sebelum memesan |
| Tombol **Pesan** dengan konfirmasi *"Cek kembali pesanan Anda. Apakah sudah sesuai?"* | Jendela konfirmasi: **Ya** membuat pesanan, **Tidak** kembali mengubah keranjang |
| Setelah Ya, tampil pembayaran sesuai tipe | Halaman pembayaran: nomor VA atau kode QR QRIS + total |
| Struk online yang bisa diunduh sebagai gambar | Tombol **Download Gambar** (PNG), dibuat di browser tanpa library tambahan |
| Setelah bayar, tampil ucapan terima kasih dan proses pesanan | Kartu terima kasih + langkah status pesanan |
| Status berubah saat kasir/admin klik pesanan selesai | Menu **Pesanan Online** untuk kasir/owner; halaman pelanggan mengecek status setiap 5 detik |
| Pesan sendiri atau lewat kasir | Pesanan online dan transaksi POS memakai tabel `transaksi` yang sama, dibedakan kolom `sumber` |

### 5.2 Keputusan Desain

| Topik | Keputusan | Alasan |
|---|---|---|
| Pembayaran | **Simulasi**: tombol *Saya Sudah Bayar*, tanpa Midtrans/Xendit | Tugas kuliah; tidak perlu akun, API key, atau uang sungguhan |
| Nomor VA / kode QRIS | VA dari No Bon (`8808` + angka No Bon); QRIS berisi teks simulasi | Mudah dijelaskan dan selalu unik |
| Stok | Berkurang saat pesanan **dibayar**, bukan saat klik Ya | Pesanan yang tidak dibayar tidak menahan stok |
| Penyimpanan | Pesanan online disimpan di tabel `transaksi` (kolom `sumber`, `metode_bayar`, `status`) | Riwayat dan laporan tetap di satu tempat |
| Kasir pada pesanan online | `id_kasir` boleh kosong; tampil sebagai *Pesanan Online* | Pesanan online tidak melewati kasir saat dibuat |
| Laporan | Hanya menghitung transaksi yang sudah dibayar | Pesanan belum bayar/batal bukan pendapatan |
| Keamanan | Pelanggan hanya bisa melihat pesanannya sendiri; halaman kasir/owner ditolak (403) | Data pelanggan lain tidak bocor |

<div class="page-break"></div>

## 6. Gambaran Alur Bisnis dan Database

### 6.1 Alur Transaksi Kasir (Pesan Langsung di Kasir)

<p class="figure"><img src="docs/brainstorming/alur-transaksi-kasir.png" alt="Alur transaksi kasir" class="img-alur"></p>

**Penjelasan singkat:**

1. Kasir memilih menu, kasir yang bertugas, member (jika ada), lalu mengisi voucher dan uang tunai.
2. **Validasi server.** Jika gagal, halaman POS tampil lagi dengan pesan error dan isi keranjang tetap.
3. Jika lolos, dalam satu **transaksi database** sistem membuat No Bon, menyimpan `transaksi` dan `detail_transaksi`, mengurangi stok, dan menambah poin member. Jika ada error, semua dibatalkan.
4. Struk tampil dan siap dicetak; transaksi masuk riwayat dan laporan.

<div class="page-break"></div>

### 6.2 Alur Pesanan Online (Pelanggan Pesan Sendiri)

<p class="figure"><img src="docs/brainstorming/alur-pesanan-online.png" alt="Alur pesanan online" class="img-alur"></p>

**Penjelasan singkat:**

1. Pelanggan mengisi keranjang dan memilih VA atau QRIS, lalu klik **Pesan**.
2. Konfirmasi: **Tidak** kembali ke keranjang; **Ya** menyimpan pesanan berstatus *Menunggu Pembayaran*.
3. Pelanggan membayar (simulasi). Stok berkurang dan status menjadi *Sedang Diproses*; tampil ucapan terima kasih, status, dan struk online.
4. Kasir/owner klik **Pesanan Selesai**, status di HP pelanggan berubah menjadi *Selesai*, lalu pesanan diambil di kasir.

<div class="page-break"></div>

### 6.3 Entity Relationship Diagram (ERD)

<p class="figure"><img src="docs/erd-terbaru.png" alt="ERD Coffee Shop" class="img-erd"></p>

| Relasi | Entitas | Kardinalitas | Keterangan |
|---|---|---|---|
| **Membuat** | users — transaksi | 1 : N | Akun pembuat transaksi: kasir/owner (POS) atau pelanggan (online) |
| **Melayani** | kasir — transaksi | 1 : N | Boleh kosong untuk pesanan online |
| **Melakukan** | member — transaksi | 1 : N | Boleh kosong untuk non-member |
| **Mempunyai** | transaksi — detail_transaksi | 1 : N | Satu transaksi punya satu atau lebih item |
| **Muncul** | menu — detail_transaksi | 1 : N | Satu menu muncul di banyak item transaksi |
| **Mengisi** | users — keranjang | 1 : N | Keranjang milik pelanggan |
| **Dipilih** | menu — keranjang | 1 : N | Satu baris per menu per pelanggan |
| **Memiliki** | menu — stok_mutasi | 1 : N | Riwayat stok per menu |
| **Mengubah** | transaksi — stok_mutasi | 1 : N | Pengurangan stok karena penjualan |
| **Mencatat** | users — stok_mutasi | 1 : N | Pengguna yang mengubah stok |

**Catatan desain data:**

- `harga_satuan` disimpan di `detail_transaksi`, sehingga riwayat tetap benar walaupun harga menu berubah.
- `ppn`, `total_bayar`, `kembalian`, dan `poin_transaksi` disimpan di `transaksi`, sehingga laporan cukup menjumlahkan tabel ini.
- Kolom baru di `transaksi`: `sumber`, `metode_bayar`, `status`, `kode_bayar`, `dibayar_pada`, `selesai_pada`.
- Tabel `users` dan `stok_mutasi` kini digambarkan pada ERD, ditambah tabel baru `keranjang`.

## 7. Keputusan yang Sudah Dikonfirmasi

| Pertanyaan | Keputusan |
|---|---|
| Struktur project? | Laravel standar, fitur sama dengan versi PHP native |
| Peran pengguna? | Owner dan kasir, lalu ditambah **pelanggan** |
| Kasir dipilih manual atau otomatis? | Dipilih manual dari daftar di halaman POS |
| Apakah stok wajib, siapa pengelolanya? | Wajib, dikelola owner; berkurang otomatis saat terjual |
| Apakah PPN dihitung sebelum voucher? | Ya, PPN 11% dari subtotal sebelum voucher |
| Bagian yang didemonstrasikan? | Alur kasir dari pesanan sampai struk, dan alur pelanggan dari pesan sampai pesanan selesai |
| Cara pelanggan memesan? | Dua cara: pesan sendiri lewat akun pelanggan (ambil di kasir) atau langsung di kasir |
| Pembayaran VA/QRIS sungguhan? | **Tidak.** Cukup simulasi tampilan, tanpa Midtrans atau payment gateway lain |
| Format dokumen dari dosen? | Tidak ada ketentuan khusus |

## 8. Pengembangan Lanjutan (Opsional)

Di luar ruang lingkup tugas, tetapi bisa menjadi pengembangan berikutnya:

| Usulan | Manfaat |
|---|---|
| Batas waktu pembayaran otomatis | Pesanan yang tidak dibayar dalam waktu tertentu langsung dibatalkan |
| Catatan per item (misalnya *less sugar*) | Pesanan pelanggan lebih jelas bagi barista |
| Penukaran poin member | Poin bisa dipakai sebagai potongan harga |
| Grafik penjualan dan kategori menu | Laporan lebih mudah dibaca |
| Integrasi payment gateway sungguhan | Hanya jika aplikasi dipakai untuk usaha nyata |

## 9. Kesimpulan

Semua temuan audit awal sudah diperbaiki, fitur stok sudah tersedia, dan role **pelanggan** sudah berjalan: pelanggan memesan dan membayar (simulasi) dari HP, menerima struk online, lalu mengambil pesanan setelah kasir menandainya selesai. Alur kasir di POS tetap sama, sehingga pelanggan bisa memilih memesan sendiri atau langsung di kasir.

**Langkah berikutnya:** jalankan `php artisan migrate` pada database yang sudah ada, ikuti skenario demonstrasi di Laporan Alur Sistem, lalu siapkan presentasi.
