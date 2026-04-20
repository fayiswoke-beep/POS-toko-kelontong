-- Membuat database
CREATE DATABASE IF NOT EXISTS db_pos_kelontong;
USE db_pos_kelontong;

-- Tabel barang (display dan simpanan)
CREATE TABLE IF NOT EXISTS barang (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_barang VARCHAR(50) UNIQUE NOT NULL,
    nama_barang VARCHAR(100) NOT NULL,
    kategori ENUM('display', 'simpanan') DEFAULT 'display',
    harga_beli INT DEFAULT 0,
    harga_jual INT NOT NULL,
    stok INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel transaksi (header)
CREATE TABLE IF NOT EXISTS transaksi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    no_invoice VARCHAR(50) UNIQUE NOT NULL,
    tanggal DATETIME DEFAULT CURRENT_TIMESTAMP,
    total_belanja INT NOT NULL,
    bayar INT NOT NULL,
    kembali INT NOT NULL,
    kasir VARCHAR(50) DEFAULT 'Admin'
);

-- Tabel detail transaksi
CREATE TABLE IF NOT EXISTS detail_transaksi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    no_invoice VARCHAR(50) NOT NULL,
    barang_id INT NOT NULL,
    nama_barang VARCHAR(100),
    harga_jual INT NOT NULL,
    qty INT NOT NULL,
    subtotal INT NOT NULL,
    FOREIGN KEY (no_invoice) REFERENCES transaksi(no_invoice) ON DELETE CASCADE,
    FOREIGN KEY (barang_id) REFERENCES barang(id)
);

-- Data contoh
INSERT INTO barang (kode_barang, nama_barang, kategori, harga_jual, stok) VALUES
('BRG001', 'Indomie Goreng', 'display', 3500, 20),
('BRG002', 'Telur (butir)', 'display', 3000, 30),
('BRG003', 'Gula Pasir 1kg', 'display', 15000, 12),
('BRG004', 'Minyak Goreng 1L', 'display', 18000, 8),
('BRG005', 'Beras 10kg', 'simpanan', 135000, 10),
('BRG006', 'Gula 5kg', 'simpanan', 70000, 5),
('BRG007', 'Telur 1 Papan', 'simpanan', 48000, 8),
('BRG008', 'Mie Instan 1 Dus', 'simpanan', 88000, 4);