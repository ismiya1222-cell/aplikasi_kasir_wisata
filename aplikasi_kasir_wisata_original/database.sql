-- DATABASE APLIKASI KASIR WISATA
CREATE DATABASE IF NOT EXISTS kasir_wisata;
USE kasir_wisata;

-- 1. Tabel akun pengguna dan petugas
CREATE TABLE `user` (
    UserID INT AUTO_INCREMENT PRIMARY KEY,
    NamaUser VARCHAR(100) NOT NULL,
    Username VARCHAR(50) NOT NULL,
    Password VARCHAR(255) NOT NULL,
    Level ENUM('petugas', 'wisatawan') NOT NULL
);

-- 2. Tabel data wisatawan/pelanggan
CREATE TABLE pelanggan (
    PelangganID INT AUTO_INCREMENT PRIMARY KEY,
    NamaPelanggan VARCHAR(100) NOT NULL,
    Alamat TEXT,
    NomorTelepon VARCHAR(20),
    Email VARCHAR(100)
);

-- 3. Tabel destinasi dan stok tiket
CREATE TABLE produk (
    ProdukID INT AUTO_INCREMENT PRIMARY KEY,
    NamaProduk VARCHAR(100) NOT NULL,
    Jenis VARCHAR(50),
    Lokasi VARCHAR(150),
    Harga DECIMAL(12,2) NOT NULL,
    Stok INT NOT NULL DEFAULT 0
);

-- 4. Tabel transaksi penjualan
CREATE TABLE penjualan (
    PenjualanID INT AUTO_INCREMENT PRIMARY KEY,
    TanggalPenjualan DATETIME NOT NULL,
    TotalHarga DECIMAL(12,2) NOT NULL,
    PelangganID INT,
    MetodePembayaran VARCHAR(50),
    UserID INT,
    FOREIGN KEY (PelangganID) REFERENCES pelanggan(PelangganID),
    FOREIGN KEY (UserID) REFERENCES `user`(UserID)
);

-- 5. Tabel rincian tiket dalam setiap transaksi
CREATE TABLE detailpenjualan (
    DetailID INT AUTO_INCREMENT PRIMARY KEY,
    PenjualanID INT NOT NULL,
    ProdukID INT NOT NULL,
    JumlahProduk INT NOT NULL,
    HargaSatuan DECIMAL(12,2) NOT NULL,
    Subtotal DECIMAL(12,2) NOT NULL,
    FOREIGN KEY (PenjualanID) REFERENCES penjualan(PenjualanID),
    FOREIGN KEY (ProdukID) REFERENCES produk(ProdukID)
);
