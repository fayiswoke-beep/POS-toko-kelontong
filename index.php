<?php
require_once 'config.php';
session_start();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POS Toko Kelontong</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="dashboard">
    <div class="header">
        <div class="logo">
            <h1>🏪 Warung Kelontong POS</h1>
            <p>Barang Display | Barang Simpanan | Kasir</p>
        </div>
        <div class="nav-buttons">
            <a href="index.php" class="btn-nav">🛒 Kasir</a>
            <a href="manajemen_barang.php" class="btn-nav">📦 Manajemen Barang</a>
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
            <div class="total-section">
                <div><strong>Total Belanja:</strong> <span id="totalAmount">Rp 0</span></div>
                <div class="payment-area">
                    <input type="number" id="payInput" placeholder="Jumlah bayar (Rp)">
                    <button id="checkoutBtn">💵 Bayar</button>
                </div>
                <div id="changeInfo" class="kembalian"></div>
            </div>
            <div class="info-note" style="font-size:0.8rem; background:#fef5e7; padding:10px; border-radius:10px;">
                ⚡ Klik produk untuk menambah ke keranjang. Stok otomatis berkurang setelah transaksi.
            </div>
        </div>
    </div>
    <div class="footer">
        <p>© 2024 Warung Kelontong POS</p>
    </div>
</div>

<script src="script.js"></script>
</body>
</html>