-- Hapus data lama jika ada
TRUNCATE TABLE barang;

-- Insert data barang DISPLAY (eceran)
INSERT INTO barang (kode_barang, nama_barang, kategori, harga_beli, harga_jual, stok) VALUES
('BRG001', 'Indomie Goreng', 'display', 3000, 3500, 20),
('BRG002', 'Telur (butir)', 'display', 2500, 3000, 30),
('BRG003', 'Gula Pasir 1kg', 'display', 13000, 15000, 12),
('BRG004', 'Minyak Goreng 1L', 'display', 15000, 18000, 8),
('BRG005', 'Sabun Cuci Piring', 'display', 6000, 7500, 15),
('BRG006', 'Roti Tawar', 'display', 10000, 12000, 6),
('BRG007', 'Kopi Sachet', 'display', 2000, 2500, 40),
('BRG008', 'Susu Kental Manis', 'display', 10000, 12000, 10),
('BRG009', 'Biskuit', 'display', 6500, 8000, 18),
('BRG010', 'Shampoo Sachet', 'display', 1500, 2000, 50),
('BRG011', 'Sabun Mandi Batang', 'display', 3500, 5000, 25),
('BRG012', 'Pasta Gigi', 'display', 8000, 10000, 15),
('BRG013', 'Minyak Kayu Putih', 'display', 12000, 15000, 10),
('BRG014', 'Kecap Manis', 'display', 10000, 13000, 12),
('BRG015', 'Saos Sambal', 'display', 8000, 11000, 10);

-- Insert data barang SIMPANAN (grosir)
INSERT INTO barang (kode_barang, nama_barang, kategori, harga_beli, harga_jual, stok) VALUES
('BRG101', 'Beras 10kg', 'simpanan', 125000, 135000, 10),
('BRG102', 'Gula 5kg', 'simpanan', 65000, 70000, 5),
('BRG103', 'Telur 1 Papan (30 butir)', 'simpanan', 45000, 48000, 8),
('BRG104', 'Mie Instan 1 Dus', 'simpanan', 80000, 88000, 4),
('BRG105', 'Sabun Deterjen 4kg', 'simpanan', 50000, 55000, 6),
('BRG106', 'Minyak Goreng 5L', 'simpanan', 75000, 85000, 7),
('BRG107', 'Tepung Terigu 25kg', 'simpanan', 230000, 250000, 3),
('BRG108', 'Air Mineral Galon', 'simpanan', 15000, 20000, 15),
('BRG109', 'Susu Bubuk 1kg', 'simpanan', 85000, 95000, 5),
('BRG110', 'Biskuit Kotak Besar', 'simpanan', 40000, 50000, 6);

-- Cek hasil
SELECT COUNT(*) as Jumlah_Barang FROM barang;
SELECT * FROM barang;