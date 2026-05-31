DROP DATABASE IF EXISTS coffeeshop_db;
CREATE DATABASE coffeeshop_db;
USE coffeeshop_db;

DROP TABLE IF EXISTS detail_transaksi;
DROP TABLE IF EXISTS transaksi;
DROP TABLE IF EXISTS menu;
DROP TABLE IF EXISTS member;
DROP TABLE IF EXISTS kasir;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'kasir') NOT NULL DEFAULT 'kasir',
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_users_role (role)
);

CREATE TABLE kasir (
    id_kasir INT AUTO_INCREMENT PRIMARY KEY,
    nama_kasir VARCHAR(100) NOT NULL,
    id_cabang INT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_kasir_nama (nama_kasir)
);

CREATE TABLE member (
    id_member INT AUTO_INCREMENT PRIMARY KEY,
    nama_member VARCHAR(100) NOT NULL,
    total_poin INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_member_nama (nama_member)
);

CREATE TABLE menu (
    id_menu INT AUTO_INCREMENT PRIMARY KEY,
    nama_menu VARCHAR(150) NOT NULL,
    harga DECIMAL(12,2) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_menu_nama (nama_menu)
);

CREATE TABLE transaksi (
    id_transaksi INT AUTO_INCREMENT PRIMARY KEY,
    no_bon VARCHAR(50) NOT NULL UNIQUE,
    tanggal_waktu DATETIME NOT NULL,
    id_kasir INT NOT NULL,
    id_member INT NULL,
    voucher DECIMAL(12,2) NOT NULL DEFAULT 0,
    ppn DECIMAL(12,2) NOT NULL DEFAULT 0,
    total_bayar DECIMAL(12,2) NOT NULL DEFAULT 0,
    uang_tunai DECIMAL(12,2) NOT NULL DEFAULT 0,
    kembalian DECIMAL(12,2) NOT NULL DEFAULT 0,
    poin_transaksi INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_transaksi_tanggal (tanggal_waktu),
    INDEX idx_transaksi_kasir (id_kasir),
    INDEX idx_transaksi_member (id_member),
    CONSTRAINT fk_transaksi_kasir FOREIGN KEY (id_kasir) REFERENCES kasir(id_kasir) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_transaksi_member FOREIGN KEY (id_member) REFERENCES member(id_member) ON UPDATE CASCADE ON DELETE SET NULL
);

CREATE TABLE detail_transaksi (
    id_detail INT AUTO_INCREMENT PRIMARY KEY,
    id_transaksi INT NOT NULL,
    id_menu INT NOT NULL,
    qty INT NOT NULL DEFAULT 1,
    harga_satuan DECIMAL(12,2) NOT NULL DEFAULT 0,
    subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
    diskon DECIMAL(12,2) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_detail_transaksi (id_transaksi),
    INDEX idx_detail_menu (id_menu),
    CONSTRAINT fk_detail_transaksi FOREIGN KEY (id_transaksi) REFERENCES transaksi(id_transaksi) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_detail_menu FOREIGN KEY (id_menu) REFERENCES menu(id_menu) ON UPDATE CASCADE ON DELETE RESTRICT
);

INSERT INTO users (name, email, password, role) VALUES
('Administrator', 'admin@coffee.com', '$2y$10$6ZN3ChD5YFEFK5rjS6q2N.hfZOxE1ims.VWLh0fnuzsRQl.NuJTDi', 'admin'),
('Kasir Coffee', 'kasir@coffee.com', '$2y$10$p9.dZpwTYhB4IOjtjaBEl.mH5L.YICvohrFoYdwnkA4MlERll3LVu', 'kasir');

INSERT INTO kasir (nama_kasir, id_cabang) VALUES
('Kasir Pagi', 1),
('Kasir Sore', 1);

INSERT INTO member (nama_member, total_poin) VALUES
('Member Umum', 10),
('Member Gold', 100);

INSERT INTO menu (nama_menu, harga) VALUES
('Espresso', 18000),
('Cappuccino', 25000),
('Cafe Latte', 28000),
('Americano', 22000),
('Croissant', 20000);
