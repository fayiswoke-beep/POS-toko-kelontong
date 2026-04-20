db_pos_kelontong/
├── barang                      (tabel utama barang)
│   ├── id (PK)
│   ├── kode_barang
│   ├── nama_barang
│   ├── kategori (display/simpanan)
│   ├── harga_beli
│   ├── harga_jual
│   ├── stok
│   ├── minimal_stok ✨ BARU
│   └── created_at
│
├── transaksi                   (tabel transaksi)
│   ├── id (PK)
│   ├── no_invoice
│   ├── tanggal
│   ├── total_belanja
│   ├── diskon ✨ BARU
│   ├── total_setelah_diskon ✨ BARU
│   ├── bayar
│   ├── kembali
│   └── kasir
│
├── detail_transaksi            (detail item transaksi)
│   ├── id (PK)
│   ├── no_invoice (FK)
│   ├── barang_id (FK)
│   ├── nama_barang
│   ├── harga_jual
│   ├── diskon_item ✨ BARU
│   ├── qty
│   ├── subtotal
│   └── subtotal_setelah_diskon ✨ BARU
│
├── log_stok ✨ TABEL BARU       (riwayat perubahan stok)
│   ├── id (PK)
│   ├── barang_id (FK)
│   ├── stok_sebelum
│   ├── stok_sesudah
│   ├── perubahan
│   ├── keterangan
│   └── tanggal
│
└── views (opsional)
    ├── v_laporan_harian        (laporan penjualan per hari)
    └── v_stok_menipis          (daftar barang stok menipis)