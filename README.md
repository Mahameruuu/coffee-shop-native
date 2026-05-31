# Coffee Shop PHP Native

Project ini sudah direfactor dari Laravel menjadi aplikasi **PHP Native + MySQL** yang bisa dijalankan langsung di **XAMPP** atau **Laragon** tanpa Composer, Artisan, Eloquent, migration Laravel, atau SQLite.

## Teknologi

- PHP 8.2+
- MySQL / MariaDB
- HTML5
- CSS3
- Bootstrap 5
- JavaScript
- jQuery
- Apache (XAMPP/Laragon)

## Struktur Project

```text
project/
├── assets/
│   ├── css/
│   ├── images/
│   └── js/
├── config/
│   └── database.php
├── database/
│   └── coffeeshop.sql
├── includes/
│   ├── auth.php
│   ├── footer.php
│   ├── header.php
│   ├── navbar.php
│   └── sidebar.php
├── modules/
│   ├── dashboard/
│   ├── kasir/
│   ├── laporan/
│   ├── member/
│   ├── menu/
│   ├── transaksi/
│   └── users/
├── 403.php
├── index.php
├── login.php
├── logout.php
└── README.md
```

## Cara Menjalankan

1. Pindahkan folder project ke `htdocs` XAMPP atau `www` Laragon.
2. Import file `database/coffeeshop.sql` melalui phpMyAdmin atau client MySQL Anda.
3. Sesuaikan koneksi database di `config/database.php` jika username/password MySQL berbeda.
4. Jalankan Apache dan MySQL.
5. Buka project melalui browser, misalnya `http://localhost/Coffee%20Shop/login.php`.

## Akun Default

- Admin
  - Email: `admin@coffee.com`
  - Password: `admin123`
- Kasir
  - Email: `kasir@coffee.com`
  - Password: `kasir123`

## Fitur

- Login & logout berbasis `$_SESSION`
- Otorisasi role sederhana `admin` dan `kasir`
- Dashboard ringkas
- CRUD master `kasir`, `member`, `menu`, `users`
- Transaksi POS dengan nomor bon otomatis `TRX-YYYYMMDD-0001`
- Riwayat transaksi, detail transaksi, dan cetak struk `window.print()`
- Laporan harian, bulanan, dan tahunan

## Catatan

- Project ini menggunakan `mysqli`, `htmlspecialchars()`, `mysqli_real_escape_string()`, `password_hash()`, dan `password_verify()` untuk keamanan dasar.
- Folder lama Laravel perlu dihapus jika tidak lagi digunakan di deployment akhir.
