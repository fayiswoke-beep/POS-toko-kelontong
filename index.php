<?php
require_once 'config.php';
session_start();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POS Toko Kelontong - Kasir</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="dashboard">
    <div class="header">
        <div class="logo">
            <h1>🏪 Warung Kelontong POS</h1>
            <p>Kasir | Diskon | Cetak PDF</p>
        </div>
        <div class="nav-buttons">
            <a href="index.php" class="btn-nav">🛒 Kasir</a>
            <a href="jurnal_penjualan.php" class="btn-nav">📋 Jurnal Penjualan</a>
            <a href="monitoring_stock.php" class="btn-nav">📦 Monitoring Stok</a>
            <a href="manajemen_barang.php" class="btn-nav">🔧 Kelola Barang</a>
            <a href="laporan.php" class="btn-nav">📊 Laporan</a>
        </div>
    </div>

    <div class="pos-container">
        <!-- Panel Produk -->
        <div class="product-panel">
            <h3>📦 Daftar Produk</h3>
            <div class="tab-buttons">
                <button class="tab-btn active" data-tab="display">🛍️ Barang Display</button>
                <button class="tab-btn" data-tab="simpanan">📦 Barang Simpanan</button>
            </div>
            <div id="productGrid" class="product-grid">
                <p>Loading...</p>
            </div>
        </div>

        <!-- Panel Keranjang -->
        <div class="cart-panel">
            <div class="cart-header">
                <h3>🧾 Keranjang Belanja</h3>
                <button id="clearCartBtn" class="danger">Kosongkan</button>
            </div>
            <div id="cartItems" class="cart-items">
                <p style="text-align:center; color:gray;">Keranjang kosong</p>
            </div>
            
            <!-- Form Diskon -->
            <div class="discount-section">
                <label>💸 Diskon:</label>
                <select id="diskonTipe">
                    <option value="nominal">Rp (Nominal)</option>
                    <option value="persen">% (Persen)</option>
                </select>
                <input type="number" id="diskonValue" placeholder="0" value="0">
                <button id="applyDiskonBtn" class="btn-small">Terapkan</button>
            </div>
            
            <div class="total-section">
                <div><strong>Subtotal:</strong> <span id="subtotalAmount">Rp 0</span></div>
                <div><strong>Diskon:</strong> <span id="diskonAmount">Rp 0</span></div>
                <div><strong style="font-size:1.2rem;">Total Bayar:</strong> <span id="totalAmount" style="font-size:1.2rem;color:#e67e22;">Rp 0</span></div>
                <div class="payment-area">
                    <input type="number" id="payInput" placeholder="Jumlah bayar (Rp)">
                    <button id="checkoutBtn">💵 Bayar & Cetak</button>
                </div>
                <div id="changeInfo" class="kembalian"></div>
            </div>
            <div class="info-note">
                ⚡ Klik produk untuk menambah ke keranjang. Stok otomatis berkurang setelah transaksi.
            </div>
        </div>
    </div>
    <div class="footer">
        <p>© 2024 Warung Kelontong POS - Sistem Kasir Lengkap</p>
    </div>
</div>

<script src="script.js"></script>
</body>
</html>