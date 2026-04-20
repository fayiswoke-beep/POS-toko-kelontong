-- ============================================
-- UPDATE DATABASE - TAMBAH KOLOM DISKON
-- ============================================

-- 1. Tambah kolom diskon di tabel transaksi
ALTER TABLE transaksi ADD COLUMN IF NOT EXISTS diskon INT DEFAULT 0 AFTER total_belanja;

-- 2. Tambah kolom total_setelah_diskon di tabel transaksi
ALTER TABLE transaksi ADD COLUMN IF NOT EXISTS total_setelah_diskon INT DEFAULT 0 AFTER diskon;

-- 3. Tambah kolom diskon_item di tabel detail_transaksi
ALTER TABLE detail_transaksi ADD COLUMN IF NOT EXISTS diskon_item INT DEFAULT 0 AFTER harga_jual;

-- 4. Tambah kolom subtotal_setelah_diskon di tabel detail_transaksi
ALTER TABLE detail_transaksi ADD COLUMN IF NOT EXISTS subtotal_setelah_diskon INT DEFAULT 0 AFTER subtotal;

-- 5. Tambah kolom minimal_stok di tabel barang
ALTER TABLE barang ADD COLUMN IF NOT EXISTS minimal_stok INT DEFAULT 5;

-- 6. Buat tabel log_stok (jika belum ada)
CREATE TABLE IF NOT EXISTS log_stok (
    id INT AUTO_INCREMENT PRIMARY KEY,
    barang_id INT NOT NULL,
    stok_sebelum INT NOT NULL,
    stok_sesudah INT NOT NULL,
    perubahan INT NOT NULL,
    keterangan VARCHAR(100),
    tanggal TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 7. Update data lama (set diskon = 0 untuk transaksi lama)
UPDATE transaksi SET diskon = 0 WHERE diskon IS NULL;
UPDATE transaksi SET total_setelah_diskon = total_belanja WHERE total_setelah_diskon IS NULL;
UPDATE detail_transaksi SET diskon_item = 0 WHERE diskon_item IS NULL;
UPDATE detail_transaksi SET subtotal_setelah_diskon = subtotal WHERE subtotal_setelah_diskon IS NULL;
UPDATE barang SET minimal_stok = 5 WHERE minimal_stok IS NULL;