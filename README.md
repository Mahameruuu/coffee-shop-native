# Coffee Shop — Aplikasi Kasir (POS)

Aplikasi kasir untuk coffee shop: kasir melayani pesanan sampai mencetak struk, pelanggan bisa memesan sendiri dari HP lalu mengambil pesanan di kasir, sedangkan owner memantau dashboard, riwayat transaksi, dan laporan penjualan, serta menambahkan akun kasir (anak buahnya).

## Peran Pengguna

| Role | Hak akses |
|---|---|
| **Pelanggan** | Pesan Menu (keranjang: tambah/ubah/hapus item), bayar via **Virtual Account** atau **QRIS** (simulasi), struk online (download gambar), pantau status pesanan, Pesanan Saya, **Profil Saya** (nama, kartu member Silver/Gold, poin) |
| **Kasir** | Dashboard harian, **Transaksi** (POS), **Pesanan Online** (klik *Pesanan Selesai*), Riwayat Transaksi, Detail & Cetak Struk, Master **Menu**, **Stok**, dan **Member** (filter Gold/Silver) |
| **Owner** | Dashboard (pendapatan), Riwayat Transaksi, Laporan (harian/bulanan/tahunan + export PDF/Excel), **Member** (lihat daftar Gold/Silver, tanpa ubah), **Akun Kasir** (tambah/ubah/hapus akun login kasir) |

Pelanggan bisa memesan dengan **dua cara**:
1. **Pesan sendiri** dari HP lewat akun pelanggan, lalu ambil pesanan di kasir.
2. **Pesan langsung di kasir** seperti biasa (kasir memakai halaman **Transaksi**).

## Cara Menjalankan (dari File ZIP sampai Aplikasi Jalan)

Panduan ini memakai **Windows + XAMPP**. Perintah untuk macOS/Linux ditulis di bawahnya jika berbeda.
Laporan penjelasan setiap fitur ada di [`LAPORAN_FITUR.pdf`](LAPORAN_FITUR.pdf).

### Langkah 0: Siapkan Program

| Program | Kegunaan | Catatan |
|---|---|---|
| **XAMPP** | Menjalankan database **MySQL** (dan phpMyAdmin) | Unduh di https://www.apachefriends.org |
| **PHP 8.4 atau lebih baru** | Menjalankan Laravel | Lihat Langkah 4. PHP bawaan XAMPP bisa jadi masih versi lama. |
| **Composer** | Memasang library Laravel (folder `vendor`) | Unduh di https://getcomposer.org. Tidak wajib jika folder `vendor` sudah ada di ZIP. |
| Browser | Membuka aplikasi | Chrome, Edge, atau Firefox |

Tampilan memakai Bootstrap 5, Bootstrap Icons, dan library kode QR yang sudah disimpan di `public/vendor`, jadi **tidak perlu internet** saat aplikasi berjalan dan tidak perlu `npm`. Pembayaran VA/QRIS hanya simulasi, jadi **tidak perlu akun atau API key payment gateway** (Midtrans, Xendit, dan sejenisnya).

### Langkah 1: Ekstrak File ZIP

1. Klik kanan file ZIP proyek, pilih **Extract All...** (atau *Extract Here* di WinRAR/7-Zip).
2. Simpan hasilnya di lokasi yang mudah, misalnya `C:\Projects\coffeeshop`.
3. Pastikan di dalam folder tersebut **langsung** ada file `artisan`, `composer.json`, dan folder `app`, `public`, `routes`.
   Jika isinya masih satu folder lagi (misalnya `coffeeshop\coffeeshop\artisan`), pakai folder yang di dalam.

> Folder proyek **tidak perlu** ditaruh di `C:\xampp\htdocs`, karena aplikasi dijalankan dengan `php artisan serve`, bukan lewat Apache.

### Langkah 2: Hidupkan MySQL di XAMPP

1. Buka **XAMPP Control Panel** (di Windows, klik kanan lalu *Run as administrator* agar tidak terkena masalah izin).
2. Klik **Start** pada baris **MySQL**. Tunggu sampai namanya berwarna hijau dan port **3306** tampil.
3. Klik **Start** pada baris **Apache** juga, khusus agar phpMyAdmin bisa dibuka. Aplikasi ini sendiri tidak butuh Apache.

> Jika MySQL langsung mati lagi, biasanya port 3306 sudah dipakai program MySQL lain. Lihat bagian [Masalah yang Sering Muncul](#masalah-yang-sering-muncul).

### Langkah 3: Buat Database `coffeeshop_db`

**Cara A, lewat phpMyAdmin:**
1. Buka http://localhost/phpmyadmin
2. Klik **New** (Baru) di panel kiri.
3. Isi nama database `coffeeshop_db`, pilih collation `utf8mb4_unicode_ci`, lalu klik **Create**.

**Cara B, lewat terminal:**
```bash
C:\xampp\mysql\bin\mysql -u root -e "CREATE DATABASE coffeeshop_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
```

Database cukup dibuat kosong. Tabelnya dibuat otomatis di Langkah 7.

### Langkah 4: Buka Terminal dan Cek Versi PHP

1. Buka folder proyek di File Explorer, klik address bar, ketik `cmd`, lalu tekan Enter. Terminal langsung terbuka di folder proyek.
   (Bisa juga memakai terminal di VS Code: menu **Terminal > New Terminal**.)
2. Cek versi PHP:
   ```bash
   php -v
   ```
3. Hasilnya harus **PHP 8.4.1 atau lebih baru**.

| Hasil `php -v` | Yang dilakukan |
|---|---|
| `PHP 8.4.x` atau lebih baru | Lanjut ke Langkah 5. |
| `'php' is not recognized...` | PHP belum ada di PATH. Jika PHP XAMPP sudah 8.4+, tambahkan `C:\xampp\php` ke **Environment Variables > Path**, lalu buka ulang terminal. |
| `PHP 8.2.x` / `8.3.x` (terlalu lama) | Pakai XAMPP **hanya untuk MySQL**, lalu pasang PHP 8.4 terpisah (lihat di bawah). |

**Memasang PHP 8.4 terpisah di Windows:**
1. Unduh PHP 8.4 **VS17 x64 Thread Safe** (ZIP) dari https://windows.php.net/download dan ekstrak ke `C:\php84`.
2. Di folder itu, salin `php.ini-development` menjadi `php.ini`.
3. Buka `php.ini`, cari baris berikut lalu hapus tanda `;` di depannya:
   ```ini
   extension_dir = "ext"
   extension=curl
   extension=fileinfo
   extension=mbstring
   extension=openssl
   extension=pdo_mysql
   extension=zip
   ```
4. Tambahkan `C:\php84` ke **Environment Variables > Path** dan letakkan **di atas** `C:\xampp\php` jika ada.
5. Tutup lalu buka ulang terminal, kemudian jalankan `php -v` lagi.

**macOS:** `brew install php` lalu cek `php -v`. MySQL tetap dari XAMPP (manager-osx) atau `brew install mysql`.

### Langkah 5: Pasang Library Laravel

Lewati langkah ini jika di folder proyek **sudah ada folder `vendor`**.

```bash
composer install
```

Tunggu sampai selesai (butuh internet, sekitar 1 sampai 3 menit). Setelah itu folder `vendor` akan muncul.

### Langkah 6: Siapkan File `.env`

File `.env` berisi pengaturan koneksi database. Lewati bagian **1** jika file `.env` sudah ada.

1. Salin file contoh, lalu buat kunci aplikasi:
   ```bash
   copy .env.example .env
   php artisan key:generate
   ```
   macOS/Linux: `cp .env.example .env`
2. Buka `.env` dan pastikan pengaturan database sesuai XAMPP (bawaan XAMPP: user `root`, tanpa password):
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=coffeeshop_db
   DB_USERNAME=root
   DB_PASSWORD=
   ```
3. Jika `.env` diubah setelah aplikasi pernah dijalankan, bersihkan cache pengaturan:
   ```bash
   php artisan config:clear
   ```

### Langkah 7: Buat Tabel dan Isi Data

Pilih **salah satu**:

```bash
# Pilihan A (disarankan untuk presentasi): 3 kasir, 4 member, 10 transaksi siap pakai
php artisan migrate:fresh --seed --seeder=PresentasiSeeder

# Pilihan B: data awal minimal (1 owner, 1 kasir, 1 pelanggan, 5 menu)
php artisan migrate --seed
```

Jika muncul pertanyaan *"The database 'coffeeshop_db' does not exist... Would you like to create it?"*, ketik `yes`.
Perintah `migrate:fresh` **menghapus semua data lama**, jadi jangan dipakai di database yang datanya ingin disimpan.

Hasil yang benar berakhir dengan baris-baris `DONE` dan tidak ada tulisan `ERROR`.

### Langkah 8: Jalankan Aplikasi

```bash
php artisan serve
```

Muncul tulisan `Server running on [http://127.0.0.1:8000]`. **Biarkan terminal ini tetap terbuka** selama aplikasi dipakai. Untuk menghentikan, tekan `Ctrl + C`.

### Langkah 9: Buka di Browser dan Login

Halaman login dibedakan menjadi dua:

| Halaman | Untuk | Alamat |
|---|---|---|
| Login Pelanggan | pelanggan (ada link **Daftar**) | http://localhost:8000/login |
| Login Owner & Kasir | owner dan kasir (tidak bisa daftar sendiri) | http://localhost:8000/admin/login |

Akun yang login di halaman yang salah akan ditolak dengan pesan yang menunjukkan halaman yang benar. Daftar akun ada di bagian [Akun Default](#akun-default) dan [Data Presentasi](#data-presentasi).

### Menjalankan Lagi di Hari Berikutnya

Langkah 1 sampai 7 cukup dilakukan sekali. Selanjutnya hanya perlu:

1. Buka XAMPP Control Panel, lalu **Start MySQL**.
2. Buka terminal di folder proyek, lalu jalankan `php artisan serve`.
3. Buka http://localhost:8000/admin/login atau http://localhost:8000/login

**Pagi hari presentasi**, jalankan ulang `php artisan migrate:fresh --seed --seeder=PresentasiSeeder` agar tanggal transaksi contoh mengikuti hari itu (laporan *Hari Ini* dan dashboard jadi berisi data).

### Masalah yang Sering Muncul

| Pesan / gejala | Penyebab | Solusi |
|---|---|---|
| MySQL di XAMPP langsung berhenti, atau *Port 3306 in use* | Ada MySQL lain yang berjalan | Matikan service MySQL lain (Windows: *Services* > MySQL > Stop), atau ganti port MySQL XAMPP (Config > `my.ini`, misalnya 3307) lalu ubah `DB_PORT` di `.env` |
| `'php' is not recognized` | PHP belum ada di PATH | Lihat Langkah 4 |
| `Your Composer dependencies require a PHP version ">= 8.4.1"` | Versi PHP terlalu lama | Pasang PHP 8.4 (Langkah 4) |
| `could not find driver` | Ekstensi `pdo_mysql` belum aktif | Aktifkan `extension=pdo_mysql` di `php.ini` (cek lokasinya dengan `php --ini`) |
| `SQLSTATE[HY000] [2002] ... connection refused` | MySQL belum dinyalakan | Start MySQL di XAMPP |
| `SQLSTATE[HY000] [1049] Unknown database 'coffeeshop_db'` | Database belum dibuat | Ulangi Langkah 3 |
| `SQLSTATE[HY000] [1045] Access denied for user 'root'` | User/password MySQL berbeda | Sesuaikan `DB_USERNAME` dan `DB_PASSWORD` di `.env`, lalu `php artisan config:clear` |
| `SQLSTATE[42S22] Column not found` / `Unknown column` | Ada migration yang belum dijalankan | `php artisan migrate` |
| `No application encryption key has been specified` | Kunci aplikasi belum dibuat | `php artisan key:generate` |
| `Failed to listen on 127.0.0.1:8000` | Port 8000 sudah dipakai | `php artisan serve --port=8080`, lalu buka http://localhost:8080 |
| *Too Many Attempts* saat login | Salah login 5 kali dalam 1 menit | Tunggu 1 menit, lalu coba lagi |
| Halaman `403 Akses Ditolak` | Membuka halaman yang bukan hak peran akun tersebut | Login dengan akun yang sesuai (lihat tabel Peran Pengguna) |

### Akun Default

| Role | Email | Password |
|---|---|---|
| Owner | owner@coffee.com | owner123 |
| Kasir | kasir@coffee.com | kasir123 |
| Pelanggan | pelanggan@coffee.com | pelanggan123 |

Hanya pelanggan yang bisa membuat akun sendiri, lewat link **Daftar** di halaman Login Pelanggan (`/daftar`). Akun kasir baru dibuat oleh owner di menu **Akun Kasir**.

Halaman login tidak menampilkan daftar akun; gunakan akun di atas untuk login pertama kali, lalu ganti passwordnya.

### Data Presentasi

Untuk presentasi, database bisa diisi data siap pakai: 3 kasir, 4 member (2 Gold, 2 Silver), dan 10 transaksi dari 3 hari lalu sampai hari ini.
**Semua data lama akan dihapus.**

```bash
php artisan migrate:fresh --seed --seeder=PresentasiSeeder
```

Semua akun memakai email `nama@gmail.com` dan password `nama123`:

| Role | Akun |
|---|---|
| Owner | owner@coffee.com / owner123 |
| Kasir | aji, salsa, zahra (contoh: aji@gmail.com / aji123) |
| Member Gold | raisa, akbar |
| Member Silver | ariska, rangga |

Satu pesanan online (Ariska) sengaja masih berstatus *Sedang Diproses* supaya tombol **Pesanan Selesai** bisa didemokan.

## Alur Kasir (untuk demonstrasi)

1. Kasir login → klik **Mulai Transaksi**.
2. **Pilih Menu**: klik kartu menu sesuai pesanan pembeli (klik lagi untuk menambah jumlah). Stok tampil di setiap kartu, dan menu yang habis tidak bisa dipilih.
3. **Pesanan**: nama kasir otomatis diambil dari akun yang sedang login. Tanyakan ke pembeli apakah member; jika ya, pilih namanya, jika tidak biarkan **Non-Member**. Jumlah dan diskon per item bisa diubah di keranjang.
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

Pesanan online tidak memakai voucher atau diskon, tetapi **tetap menambah poin member** (setiap akun pelanggan otomatis menjadi member). Poin bertambah saat pesanan dibayar. Dashboard, riwayat, dan laporan **hanya menghitung transaksi yang sudah dibayar**; di laporan, kolom kasirnya tertulis *Pesanan Online*.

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
- Kasir mengubah stok lewat menu **Stok**:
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
│   │   ├── MemberController.php, UserController.php (Akun Kasir)
│   │   └── LaporanController.php     laporan + export PDF/Excel
│   ├── Middleware/EnsureRole.php     pembatasan halaman per role (role:owner, role:pelanggan)
│   └── Requests/StoreTransaksiRequest.php   validasi form POS
├── Models/                           User, Member, Menu, Keranjang, Transaksi, DetailTransaksi, StokMutasi
├── Services/
│   ├── TransaksiService.php          ★ inti proses transaksi (hitung, stok, poin, no bon)
│   ├── PesananOnlineService.php      ★ alur pesanan online: buat, bayar, batal, selesai
│   ├── StokService.php               semua perubahan stok + pencatatan riwayat
│   └── LaporanService.php            data laporan harian/bulanan/tahunan
└── Support/                          helper rupiah() & pembuat PDF sederhana
config/coffeeshop.php                 pengaturan toko, PPN, poin, stok minimum, simulasi VA
database/migrations/                  struktur tabel
database/seeders/DatabaseSeeder.php   data awal (akun default)
database/seeders/PresentasiSeeder.php data presentasi (3 kasir, 4 member, 10 transaksi)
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
| `users` | Akun login (`role`: owner / kasir / pelanggan); kasir sebuah transaksi = akun yang menginputnya (`transaksi.id_user`) |
| `member` | Pelanggan member dan total poin. Akun pelanggan otomatis punya data member (`id_user`); pesanan online yang sudah dibayar menambah poin. Tipe dihitung otomatis: **Gold** jika poin ≥ `poin_member_gold` (default 100, di `config/coffeeshop.php`), selain itu **Silver** |
| `menu` | Nama, harga, **stok**, status **aktif** |
| `keranjang` | Item pilihan pelanggan sebelum menekan **Pesan** (pelanggan, menu, qty) |
| `transaksi` | Header transaksi: no bon, member, user penginput (kasir yang login; untuk pesanan online = pelanggan), **sumber** (kasir/online), **metode bayar** (tunai/VA/QRIS), **status**, kode bayar, waktu dibayar & selesai, subtotal, voucher, PPN, total, tunai, kembalian, poin |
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
