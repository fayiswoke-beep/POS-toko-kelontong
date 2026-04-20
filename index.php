<?php
require_once 'config.php';
session_start();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kasir - POS Toko Kelontong</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
        }

        .dashboard-container {
            padding: 20px;
            max-width: 1400px;
            margin: 0 auto;
        }

        .dashboard-header {
            background: rgba(255,255,255,0.95);
            border-radius: 20px;
            padding: 20px 30px;
            margin-bottom: 30px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
        }

        .dashboard-header h1 {
            font-size: 28px;
            color: #2c3e4e;
        }

        .dashboard-header p {
            color: #7f8c8d;
        }

        .nav-buttons {
            margin-top: 15px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .btn-nav {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 10px;
            transition: 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-nav:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        .pos-container {
            display: flex;
            gap: 25px;
            flex-wrap: wrap;
        }

        .product-panel {
            flex: 2;
            background: white;
            border-radius: 20px;
            padding: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
        }

        .cart-panel {
            flex: 1.2;
            background: white;
            border-radius: 20px;
            padding: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            display: flex;
            flex-direction: column;
        }

        .tab-buttons {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            border-bottom: 2px solid #ecf0f1;
        }

        .tab-btn {
            background: none;
            border: none;
            padding: 10px 20px;
            font-size: 1rem;
            cursor: pointer;
            color: #7f8c8d;
            transition: 0.3s;
        }

        .tab-btn.active {
            color: #667eea;
            border-bottom: 3px solid #667eea;
            font-weight: bold;
        }

        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 15px;
            max-height: 500px;
            overflow-y: auto;
        }

        .product-card {
            background: linear-gradient(135deg, #fef9e8 0%, #fff5e6 100%);
            border-radius: 15px;
            padding: 15px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            border: 1px solid #fdebd0;
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.15);
        }

        .product-name {
            font-weight: bold;
            margin-bottom: 8px;
        }

        .product-price {
            color: #e67e22;
            font-weight: bold;
            font-size: 1.1rem;
        }

        .product-stock {
            font-size: 0.75rem;
            color: #7f8c8d;
        }

        .cart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .cart-items {
            max-height: 350px;
            overflow-y: auto;
            margin: 15px 0;
        }

        .cart-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px;
            border-bottom: 1px solid #ecf0f1;
        }

        .cart-item-qty {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .qty-btn {
            background: #ecf0f1;
            border: none;
            width: 25px;
            height: 25px;
            border-radius: 50%;
            cursor: pointer;
        }

        .discount-section {
            background: linear-gradient(135deg, #fef5e7 0%, #fff 100%);
            padding: 12px;
            border-radius: 12px;
            margin: 10px 0;
            display: flex;
            gap: 8px;
            align-items: center;
            flex-wrap: wrap;
        }

        .total-section {
            background: linear-gradient(135deg, #2c3e4e 0%, #34495e 100%);
            padding: 15px;
            border-radius: 15px;
            margin: 15px 0;
            color: white;
        }

        .payment-area {
            display: flex;
            gap: 10px;
            margin-top: 10px;
        }

        .payment-area input {
            flex: 1;
            padding: 10px;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
        }

        button {
            background: linear-gradient(135deg, #27ae60 0%, #219a52 100%);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 10px;
            cursor: pointer;
            font-weight: bold;
        }

        button.danger {
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
        }

        .btn-small {
            background: linear-gradient(135deg, #e67e22 0%, #d35400 100%);
            padding: 8px 15px;
            font-size: 0.8rem;
        }

        .kembalian {
            margin-top: 10px;
            color: #f1c40f;
            font-weight: bold;
        }

        .refresh-btn {
            background: #3498db;
            padding: 8px 15px;
            font-size: 12px;
            margin-left: 10px;
        }

        @media (max-width: 768px) {
            .pos-container {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
<div class="dashboard-container">
    <div class="dashboard-header">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap;">
            <div>
                <h1><i class="fas fa-cash-register"></i> Kasir Super Keren</h1>
                <p>Transaksi cepat & mudah dengan diskon</p>
            </div>
            <button class="refresh-btn" onclick="location.reload()">
                <i class="fas fa-sync-alt"></i> Refresh
            </button>
        </div>
        <div class="nav-buttons">
            <a href="dashboard.php" class="btn-nav"><i class="fas fa-chart-line"></i> Dashboard</a>
            <a href="index.php" class="btn-nav"><i class="fas fa-cash-register"></i> Kasir</a>
            <a href="jurnal_penjualan.php" class="btn-nav"><i class="fas fa-book"></i> Jurnal</a>
            <a href="monitoring_stock.php" class="btn-nav"><i class="fas fa-boxes"></i> Monitoring</a>
            <a href="manajemen_barang.php" class="btn-nav"><i class="fas fa-edit"></i> Kelola</a>
            <a href="laporan.php" class="btn-nav"><i class="fas fa-file-alt"></i> Laporan</a>
        </div>
    </div>

    <div class="pos-container">
        <div class="product-panel">
            <h3><i class="fas fa-box"></i> Daftar Produk</h3>
            <div class="tab-buttons">
                <button class="tab-btn active" data-tab="display">🛍️ Barang Display</button>
                <button class="tab-btn" data-tab="simpanan">📦 Barang Simpanan</button>
            </div>
            <div id="productGrid" class="product-grid">
                <p>Loading...</p>
            </div>
        </div>

        <div class="cart-panel">
            <div class="cart-header">
                <h3><i class="fas fa-shopping-cart"></i> Keranjang Belanja</h3>
                <button id="clearCartBtn" class="danger">Kosongkan</button>
            </div>
            <div id="cartItems" class="cart-items">
                <p style="text-align:center; color:gray;">Keranjang kosong</p>
            </div>
            
            <div class="discount-section">
                <i class="fas fa-tag"></i>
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
                <div style="font-size:1.3rem; margin-top:10px;">
                    <strong>Total Bayar:</strong> <span id="totalAmount">Rp 0</span>
                </div>
                <div class="payment-area">
                    <input type="number" id="payInput" placeholder="Jumlah bayar (Rp)">
                    <button id="checkoutBtn"><i class="fas fa-money-bill-wave"></i> Bayar</button>
                </div>
                <div id="changeInfo" class="kembalian"></div>
            </div>
        </div>
    </div>
</div>

<script src="script.js"></script>
</body>
</html>