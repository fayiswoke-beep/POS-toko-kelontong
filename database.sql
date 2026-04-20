-- ============================================
-- DATABASE POS TOKO KELONTONG - VERSI LENGKAP
-- Menggabungkan semua tabel dan fitur terbaru
-- ============================================

-- Hapus database jika ada (HATI-HATI! Ini akan menghapus data lama)
-- DROP DATABASE IF EXISTS db_pos_kelontong;

-- Buat database baru
CREATE DATABASE IF NOT EXISTS db_pos_kelontong;
USE db_pos_kelontong;

-- ============================================
-- 1. TABEL BARANG (dengan fitur minimal_stok)
-- ============================================
CREATE TABLE IF NOT EXISTS barang (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_barang VARCHAR(50) UNIQUE NOT NULL,
    nama_barang VARCHAR(100) NOT NULL,
    kategori ENUM('display', 'simpanan') DEFAULT 'display',
    harga_beli INT DEFAULT 0,
    harga_jual INT NOT NULL,
    stok INT NOT NULL DEFAULT 0,
    minimal_stok INT DEFAULT 5,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================
-- 2. TABEL TRANSAKSI (dengan fitur diskon)
-- ============================================
CREATE TABLE IF NOT EXISTS transaksi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    no_invoice VARCHAR(50) UNIQUE NOT NULL,
    tanggal DATETIME DEFAULT CURRENT_TIMESTAMP,
    total_belanja INT NOT NULL,
    diskon INT DEFAULT 0,
    total_setelah_diskon INT DEFAULT 0,
    bayar INT NOT NULL,
    kembali INT NOT NULL,
    kasir VARCHAR(50) DEFAULT 'Admin'
);

-- ============================================
-- 3. TABEL DETAIL TRANSAKSI (dengan diskon per item)
-- ============================================
CREATE TABLE IF NOT EXISTS detail_transaksi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    no_invoice VARCHAR(50) NOT NULL,
    barang_id INT NOT NULL,
    nama_barang VARCHAR(100),
    harga_jual INT NOT NULL,
    diskon_item INT DEFAULT 0,
    qty INT NOT NULL,
    subtotal INT NOT NULL,
    subtotal_setelah_diskon INT DEFAULT 0,
    FOREIGN KEY (no_invoice) REFERENCES transaksi(no_invoice) ON DELETE CASCADE,
    FOREIGN KEY (barang_id) REFERENCES barang(id) ON DELETE CASCADE
);

-- ============================================
-- 4. TABEL LOG STOK (riwayat perubahan stok)
-- ============================================
CREATE TABLE IF NOT EXISTS log_stok (
    id INT AUTO_INCREMENT PRIMARY KEY,
    barang_id INT NOT NULL,
    stok_sebelum INT NOT NULL,
    stok_sesudah INT NOT NULL,
    perubahan INT NOT NULL,
    keterangan VARCHAR(100),
    tanggal TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (barang_id) REFERENCES barang(id) ON DELETE CASCADE
);

-- ============================================
-- 5. INDEX UNTUK OPTIMASI QUERY
-- ============================================
ALTER TABLE transaksi ADD INDEX idx_tanggal (tanggal);
ALTER TABLE transaksi ADD INDEX idx_invoice (no_invoice);
ALTER TABLE log_stok ADD INDEX idx_barang (barang_id);
ALTER TABLE log_stok ADD INDEX idx_tanggal (tanggal);
ALTER TABLE barang ADD INDEX idx_kategori (kategori);

-- ============================================
-- 6. DATA CONTOH (SAMPLE DATA)
-- ============================================

-- Barang Display (eceran)
INSERT INTO barang (kode_barang, nama_barang, kategori, harga_jual, stok, minimal_stok) VALUES
('BRG001', 'Indomie Goreng', 'display', 3500, 20, 5),
('BRG002', 'Telur (butir)', 'display', 3000, 30, 10),
('BRG003', 'Gula Pasir 1kg', 'display', 15000, 12, 3),
('BRG004', 'Minyak Goreng 1L', 'display', 18000, 8, 3),
('BRG005', 'Sabun Cuci Piring', 'display', 7500, 15, 5),
('BRG006', 'Roti Tawar', 'display', 12000, 6, 2),
('BRG007', 'Kopi Sachet', 'display', 2500, 40, 10),
('BRG008', 'Susu Kental Manis', 'display', 12000, 10, 3),
('BRG009', 'Biskuit', 'display', 8000, 18, 5),
('BRG010', 'Shampoo Sachet', 'display', 2000, 50, 10);

-- Barang Simpanan (grosir)
INSERT INTO barang (kode_barang, nama_barang, kategori, harga_jual, stok, minimal_stok) VALUES
('BRG011', 'Beras 10kg', 'simpanan', 135000, 10, 2),
('BRG012', 'Gula 5kg', 'simpanan', 70000, 5, 2),
('BRG013', 'Telur 1 Papan (30 butir)', 'simpanan', 48000, 8, 2),
('BRG014', 'Mie Instan 1 Dus', 'simpanan', 88000, 4, 1),
('BRG015', 'Sabun deterjen 4kg', 'simpanan', 55000, 6, 2),
('BRG016', 'Minyak Goreng 5L', 'simpanan', 85000, 7, 2),
('BRG017', 'Tepung Terigu 25kg', 'simpanan', 250000, 3, 1);

-- ============================================
-- 7. DATA TRANSAKSI CONTOH (untuk testing)
-- ============================================

-- Insert transaksi contoh
INSERT INTO transaksi (no_invoice, tanggal, total_belanja, diskon, total_setelah_diskon, bayar, kembali, kasir) VALUES
('202412010001', '2024-12-01 10:30:00', 50000, 0, 50000, 50000, 0, 'Admin'),
('202412010002', '2024-12-01 14:20:00', 135000, 5000, 130000, 150000, 20000, 'Admin'),
('202412020001', '2024-12-02 09:15:00', 88000, 0, 88000, 100000, 12000, 'Admin'),
('202412020002', '2024-12-02 16:45:00', 250000, 25000, 225000, 250000, 25000, 'Admin');

-- Insert detail transaksi contoh
INSERT INTO detail_transaksi (no_invoice, barang_id, nama_barang, harga_jual, diskon_item, qty, subtotal, subtotal_setelah_diskon) VALUES
('202412010001', 1, 'Indomie Goreng', 3500, 0, 5, 17500, 17500),
('202412010001', 2, 'Telur (butir)', 3000, 0, 5, 15000, 15000),
('202412010001', 7, 'Kopi Sachet', 2500, 0, 7, 17500, 17500),
('202412010002', 11, 'Beras 10kg', 135000, 0, 1, 135000, 135000),
('202412020001', 14, 'Mie Instan 1 Dus', 88000, 0, 1, 88000, 88000),
('202412020002', 16, 'Minyak Goreng 5L', 85000, 0, 2, 170000, 170000),
('202412020002', 15, 'Sabun deterjen 4kg', 55000, 0, 1, 55000, 55000),
('202412020002', 17, 'Tepung Terigu 25kg', 250000, 0, 1, 250000, 250000);

-- ============================================
-- 8. LOG STOK CONTOH (riwayat perubahan stok)
-- ============================================
INSERT INTO log_stok (barang_id, stok_sebelum, stok_sesudah, perubahan, keterangan) VALUES
(1, 25, 20, -5, 'Penjualan - Invoice: 202412010001'),
(2, 35, 30, -5, 'Penjualan - Invoice: 202412010001'),
(7, 47, 40, -7, 'Penjualan - Invoice: 202412010001'),
(11, 11, 10, -1, 'Penjualan - Invoice: 202412010002'),
(14, 5, 4, -1, 'Penjualan - Invoice: 202412020001');

-- ============================================
-- 9. UPDATE STOK BARANG SETELAH TRANSAKSI CONTOH
-- ============================================
UPDATE barang SET stok = 20 WHERE id = 1;
UPDATE barang SET stok = 30 WHERE id = 2;
UPDATE barang SET stok = 40 WHERE id = 7;
UPDATE barang SET stok = 10 WHERE id = 11;
UPDATE barang SET stok = 4 WHERE id = 14;

-- ============================================
-- 10. VIEW UNTUK LAPORAN (Opsional)
-- ============================================

-- View laporan penjualan harian
CREATE OR REPLACE VIEW v_laporan_harian AS
SELECT 
    DATE(tanggal) as tgl,
    COUNT(*) as jumlah_transaksi,
    SUM(total_belanja) as total_penjualan_kotor,
    SUM(diskon) as total_diskon,
    SUM(total_setelah_diskon) as total_bersih,
    SUM(bayar) as total_bayar,
    SUM(kembali) as total_kembali
FROM transaksi
GROUP BY DATE(tanggal)
ORDER BY tgl DESC;

-- View laporan stok menipis
CREATE OR REPLACE VIEW v_stok_menipis AS
SELECT 
    id,
    kode_barang,
    nama_barang,
    kategori,
    stok,
    minimal_stok,
    CASE 
        WHEN stok <= 0 THEN 'HABIS'
        WHEN stok <= minimal_stok THEN 'MENIPIS'
        ELSE 'NORMAL'
    END as status_stok
FROM barang
WHERE stok <= minimal_stok
ORDER BY stok ASC;

-- ============================================
-- 11. CEK HASIL (Tampilkan data untuk verifikasi)
-- ============================================
SELECT '=== DATABASE BERHASIL DIBUAT ===' as Info;
SELECT 'Jumlah barang:' as Keterangan, COUNT(*) as Jumlah FROM barang;
SELECT 'Jumlah transaksi:' as Keterangan, COUNT(*) as Jumlah FROM transaksi;
SELECT 'Jumlah detail transaksi:' as Keterangan, COUNT(*) as Jumlah FROM detail_transaksi;
SELECT 'Jumlah log stok:' as Keterangan, COUNT(*) as Jumlah FROM log_stok;

-- Tampilkan barang dengan stok menipis
SELECT * FROM v_stok_menipis;

-- Tampilkan laporan harian
SELECT * FROM v_laporan_harian;

-- ============================================
-- SELESAI
-- ============================================