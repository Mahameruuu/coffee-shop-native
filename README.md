# Coffee Shop — Aplikasi Kasir (POS)

Aplikasi kasir untuk coffee shop: kasir melayani pesanan sampai mencetak struk, pelanggan bisa memesan sendiri dari HP lalu mengambil pesanan di kasir, sedangkan owner mengelola menu, stok, member, kasir, user, dan melihat laporan penjualan.

## Peran Pengguna

| Role | Hak akses |
|---|---|
| **Pelanggan** | Pesan Menu (keranjang: tambah/ubah/hapus item), bayar via **Virtual Account** atau **QRIS** (simulasi), struk online (download gambar), pantau status pesanan, Pesanan Saya |
| **Kasir** | Dashboard harian, Transaksi POS, **Pesanan Online** (klik *Pesanan Selesai*), Riwayat Transaksi, Detail & Cetak Struk, Master **Menu**, **Stok**, dan **Member** |
| **Owner** | Dashboard (pendapatan & stok menipis), Riwayat Transaksi, Master **Menu**, **Stok**, **Kasir**, **User**, Laporan (harian/bulanan/tahunan + export PDF/Excel) |

Pelanggan bisa memesan dengan **dua cara**:
1. **Pesan sendiri** dari HP lewat akun pelanggan, lalu ambil pesanan di kasir.
2. **Pesan langsung di kasir** seperti biasa (kasir memakai halaman Transaksi POS).

## Kebutuhan

- PHP 8.3 atau lebih baru (ekstensi: pdo_mysql, mbstring, openssl, intl)
- Composer
- MySQL / MariaDB (misalnya dari XAMPP atau Laragon)

Tampilan memakai Bootstrap 5, Bootstrap Icons, dan library kode QR yang sudah disimpan di `public/vendor`, jadi **tidak perlu internet** dan tidak perlu `npm`. Pembayaran VA/QRIS hanya simulasi, jadi **tidak perlu akun atau API key payment gateway** (Midtrans, Xendit, dan sejenisnya).

## Instalasi

```bash
# 1. Pasang dependensi
composer install

# 2. Salin konfigurasi dan buat application key
cp .env.example .env          # Windows: copy .env.example .env
php artisan key:generate
```

3. Buat database kosong bernama `coffeeshop_db` (misalnya lewat phpMyAdmin).
4. Sesuaikan koneksi di file `.env` jika perlu:
   ```env
   DB_DATABASE=coffeeshop_db
   DB_USERNAME=root
   DB_PASSWORD=
   ```
5. Buat tabel dan data awal:
   ```bash
   php artisan migrate --seed
   ```
   Untuk mengulang dari awal (**semua data dihapus**): `php artisan migrate:fresh --seed`

   **Sudah pernah instal sebelum ada role pelanggan?** Cukup jalankan `php artisan migrate`. Data lama tetap aman: transaksi lama otomatis tercatat sebagai *Kasir · Tunai · Selesai*. Akun pelanggan bisa dibuat lewat halaman **Daftar** atau menu **User**.

## Menjalankan

```bash
php artisan serve
```

Buka http://localhost:8000.

Jika memakai Apache (XAMPP/Laragon), arahkan document root ke folder **`public/`**, misalnya `http://localhost/coffeeshop/public`.

### Akun Default

| Role | Email | Password |
|---|---|---|
| Owner | owner@coffee.com | owner123 |
| Kasir | kasir@coffee.com | kasir123 |
| Pelanggan | pelanggan@coffee.com | pelanggan123 |

Pelanggan baru bisa mendaftar sendiri lewat link **Daftar** di halaman login (`/daftar`). Owner juga bisa membuat akun pelanggan di menu **User**.

Daftar akun demo tampil di halaman login hanya saat `APP_ENV=local`.

## Alur Kasir (untuk demonstrasi)

1. Kasir login → klik **Mulai Transaksi**.
2. **Pilih Menu**: klik kartu menu sesuai pesanan pembeli (klik lagi untuk menambah jumlah). Stok tampil di setiap kartu, dan menu yang habis tidak bisa dipilih.
3. **Pesanan**: pilih nama kasir yang bertugas. Tanyakan ke pembeli apakah member; jika ya, pilih namanya, jika tidak biarkan **Non-Member**. Jumlah dan diskon per item bisa diubah di keranjang.
4. **Pembayaran**: isi voucher (jika ada) dan uang tunai (atau klik *Uang Pas* / nominal cepat). Kembalian dan poin dihitung otomatis.
5. Klik **Bayar & Cetak Struk** → transaksi tersimpan → halaman struk terbuka → **Print Struk**.

## Alur Pelanggan (Pesan Sendiri dari HP)

1. Pelanggan login → halaman **Pesan Menu**.
2. Klik **Tambah** pada menu. Di keranjang, jumlah bisa diubah (− / +) atau item dihapus.
3. Pilih metode pembayaran: **Virtual Account** atau **QRIS**.
4. Klik **Pesan** → muncul konfirmasi *"Cek kembali pesanan Anda. Apakah sudah sesuai?"*
   - **Tidak** → kembali mengubah keranjang.
   - **Ya** → pesanan dibuat dengan status *Menunggu Pembayaran*.
5. Halaman pembayaran menampilkan **nomor VA** atau **kode QR QRIS** beserta total. Klik **Saya Sudah Bayar** (simulasi, lihat [Pembayaran VA & QRIS](#pembayaran-va--qris-simulasi)).
6. Muncul kartu **terima kasih**, status pesanan (*Sedang Diproses*), dan **struk online** yang bisa di-**download sebagai gambar (PNG)**.
7. Kasir membuka menu **Pesanan Online** → klik **Pesanan Selesai** saat pesanan siap.
8. Di HP pelanggan status berubah otomatis menjadi **Selesai, siap diambil di kasir** (halaman mengecek status setiap 5 detik).

| Status pesanan online | Arti |
|---|---|
| Menunggu Pembayaran | Pesanan dibuat, belum dibayar. Stok belum berkurang. Pelanggan masih bisa membatalkan. |
| Sedang Diproses | Sudah dibayar. Stok berkurang dan pesanan muncul di menu **Pesanan Online** kasir. |
| Selesai | Kasir sudah klik *Pesanan Selesai*; pelanggan mengambil pesanan di kasir. |
| Dibatalkan | Dibatalkan pelanggan sebelum membayar. |

Pesanan online tidak memakai voucher, diskon, atau poin member. Dashboard, riwayat, dan laporan **hanya menghitung transaksi yang sudah dibayar**; di laporan, kolom kasirnya tertulis *Pesanan Online*.

### Pembayaran VA & QRIS (Simulasi)

Karena aplikasi ini untuk tugas kuliah, pembayaran **hanya ditampilkan, tidak sungguhan**:

- **Tidak memakai payment gateway** (Midtrans, Xendit, dan sejenisnya). Tidak ada API key, tidak ada koneksi ke bank, dan tidak ada uang yang berpindah.
- **Nomor Virtual Account** dibuat dari nomor bon, contoh `TRX-20261106-0001` → `8808 2026 1106 0001`. Nomor ini tidak terdaftar di bank mana pun.
- **QRIS** berupa gambar QR yang isinya teks biasa, contoh `QRIS-SIMULASI;TRX-20261106-0001;77700`. Jika di-scan dengan e-wallet sungguhan, hasilnya tidak valid.
- Tombol **Saya Sudah Bayar** menggantikan konfirmasi otomatis yang biasanya dikirim penyedia pembayaran. Setelah diklik, pesanan dianggap lunas.
- Di halaman pembayaran tampil keterangan **"Mode simulasi"** agar jelas saat demonstrasi.

Prefix nomor VA dan nama bank yang tampil bisa diubah di [`config/coffeeshop.php`](config/coffeeshop.php) (bagian `pembayaran`) atau lewat `.env`:

```env
VA_BANK=BCA
VA_PREFIX=8808
```

### Tips Demonstrasi

Untuk memperlihatkan alur pelanggan dan kasir sekaligus, buka **dua jendela browser terpisah** (misalnya satu jendela biasa dan satu jendela *incognito*), karena satu browser hanya bisa login dengan satu akun:

1. Jendela 1 (bisa memakai mode HP di DevTools): login **pelanggan** → pesan → bayar.
2. Jendela 2: login **kasir** → menu **Pesanan Online** → klik **Pesanan Selesai**.
3. Kembali ke jendela 1: status otomatis berubah menjadi **Selesai** dalam ±5 detik.

### Aturan Perhitungan

| Komponen | Rumus |
|---|---|
| Subtotal item | harga × qty − diskon item |
| PPN | 11% × subtotal (**sebelum** voucher), dibulatkan ke rupiah |
| Total bayar | subtotal + PPN − voucher |
| Kembalian | uang tunai − total bayar |
| Poin | 1 poin per Rp10.000 total bayar, **hanya untuk member** |
| No. bon | `TRX-YYYYMMDD-0001`, nomor urut ulang setiap hari |

Nilai PPN, aturan poin, batas stok menipis, identitas toko di struk, dan pengaturan simulasi VA diatur di [`config/coffeeshop.php`](config/coffeeshop.php).

Server selalu menghitung ulang semua angka dari database, sehingga nilai dari browser tidak dipercaya begitu saja. Transaksi **ditolak** jika:
- voucher, diskon, atau uang bernilai negatif;
- diskon melebihi harga item atau voucher melebihi subtotal;
- uang tunai kurang dari total;
- stok tidak cukup atau menu nonaktif.

### Stok

- Stok berkurang otomatis saat transaksi kasir tersimpan, atau saat pesanan online **dibayar** (bukan saat klik *Ya*).
- Owner atau kasir mengubah stok lewat menu **Stok**:
  - **Masuk**: stok bertambah.
  - **Keluar**: barang rusak atau terbuang.
  - **Penyesuaian**: stok diganti dengan hasil hitung fisik.
- Setiap perubahan stok tercatat di **Riwayat Stok** (siapa, kapan, sebelum → sesudah).
- Menu yang sudah pernah terjual tidak bisa dihapus. Cukup **nonaktifkan** menu tersebut agar tidak tampil di POS.

## Struktur Folder Penting

```text
app/
├── Http/
│   ├── Controllers/
│   │   ├── AuthController.php        login, logout, daftar pelanggan
│   │   ├── DashboardController.php
│   │   ├── TransaksiController.php   POS, riwayat, detail, struk
│   │   ├── PesananOnlineController.php   kasir: daftar pesanan online + tombol Pesanan Selesai
│   │   ├── Pelanggan/                halaman pesan, CRUD keranjang, pesanan & pembayaran pelanggan
│   │   ├── MenuController.php        master menu (+ aktif/nonaktif)
│   │   ├── StokController.php        stok masuk/keluar/penyesuaian + riwayat
│   │   ├── MemberController.php, KasirController.php, UserController.php
│   │   └── LaporanController.php     laporan + export PDF/Excel
│   ├── Middleware/EnsureRole.php     pembatasan halaman per role (role:owner, role:pelanggan)
│   └── Requests/StoreTransaksiRequest.php   validasi form POS
├── Models/                           User, Kasir, Member, Menu, Keranjang, Transaksi, DetailTransaksi, StokMutasi
├── Services/
│   ├── TransaksiService.php          ★ inti proses transaksi (hitung, stok, poin, no bon)
│   ├── PesananOnlineService.php      ★ alur pesanan online: buat, bayar, batal, selesai
│   ├── StokService.php               semua perubahan stok + pencatatan riwayat
│   └── LaporanService.php            data laporan harian/bulanan/tahunan
└── Support/                          helper rupiah() & pembuat PDF sederhana
config/coffeeshop.php                 pengaturan toko, PPN, poin, stok minimum, simulasi VA
database/migrations/                  struktur tabel
database/seeders/DatabaseSeeder.php   data awal
resources/views/                      tampilan Blade (transaksi/create = POS, pelanggan/ = halaman pelanggan,
                                      pesanan-online/ = halaman kasir untuk pesanan online)
public/js/pos.js                      keranjang & hitung otomatis di halaman POS
public/js/pesan.js                    konfirmasi Ya/Tidak di halaman Pesan pelanggan
public/js/pesanan.js                  kode QRIS, salin nomor VA, cek status otomatis
public/js/struk-gambar.js             download struk sebagai gambar PNG (tanpa library)
public/vendor/qrcode-generator/       library pembuat kode QR (MIT)
public/css/app.css                    tema tampilan
routes/web.php                        daftar URL dan pembagian akses
tests/                                pengujian otomatis
```

## Struktur Database

| Tabel | Isi |
|---|---|
| `users` | Akun login (`role`: owner / kasir / pelanggan) |
| `kasir` | Petugas kasir yang dipilih saat transaksi |
| `member` | Pelanggan member dan total poin |
| `menu` | Nama, harga, **stok**, status **aktif** |
| `keranjang` | Item pilihan pelanggan sebelum menekan **Pesan** (pelanggan, menu, qty) |
| `transaksi` | Header transaksi: no bon, kasir, member, user penginput (untuk pesanan online = pelanggan), **sumber** (kasir/online), **metode bayar** (tunai/VA/QRIS), **status**, kode bayar, waktu dibayar & selesai, subtotal, voucher, PPN, total, tunai, kembalian, poin |
| `detail_transaksi` | Item per transaksi (harga disimpan saat transaksi) |
| `stok_mutasi` | Riwayat perubahan stok (masuk, keluar, penyesuaian, penjualan) |

## Pengujian Otomatis

```bash
php artisan test
```

Pengujian memakai database SQLite di memori, sehingga database MySQL tidak tersentuh. Yang diuji antara lain:
- login, daftar pelanggan, dan pembagian akses role;
- alur pesanan online: CRUD keranjang, pesan, bayar VA/QRIS (simulasi), batal, kasir menandai selesai, status pelanggan berubah;
- pelanggan tidak bisa membuka halaman kasir/owner maupun pesanan milik pelanggan lain;
- alur transaksi lengkap: perhitungan, stok, poin, nomor bon;
- penolakan data tidak valid;
- pengelolaan stok;
- master data;
- laporan dan export.
