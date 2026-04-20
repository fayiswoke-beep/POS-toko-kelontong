<?php
require_once 'config.php';
session_start();

// Ambil data transaksi
$query = "SELECT t.*, COUNT(d.id) as total_item FROM transaksi t 
          LEFT JOIN detail_transaksi d ON t.no_invoice = d.no_invoice 
          GROUP BY t.id ORDER BY t.tanggal DESC";
$result = $conn->query($query);

// Hitung total keseluruhan
$totalKeseluruhan = 0;
$totalTransaksi = 0;
$queryTotal = $conn->query("SELECT SUM(total_belanja) as total, COUNT(*) as count FROM transaksi");
$totalData = $queryTotal->fetch_assoc();
$totalKeseluruhan = $totalData['total'] ?? 0;
$totalTransaksi = $totalData['count'] ?? 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Penjualan - POS Toko</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="dashboard">
    <div class="header">
        <div class="logo">
            <h1>📊 Laporan Penjualan</h1>
            <p>Rekap Transaksi Toko Kelontong</p>
        </div>
        <div class="nav-buttons">
            <a href="index.php" class="btn-nav">🛒 Kasir</a>
            <a href="manajemen_barang.php" class="btn-nav">📦 Manajemen Barang</a>
            <a href="laporan.php" class="btn-nav">📊 Laporan</a>
        </div>
    </div>

    <!-- Ringkasan -->
    <div style="display: flex; gap: 20px; margin-bottom: 20px;">
        <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; border-radius: 15px; flex: 1;">
            <h3>💰 Total Pendapatan</h3>
            <p style="font-size: 2rem; font-weight: bold;"><?= formatRupiah($totalKeseluruhan) ?></p>
        </div>
        <div style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white; padding: 20px; border-radius: 15px; flex: 1;">
            <h3>📝 Total Transaksi</h3>
            <p style="font-size: 2rem; font-weight: bold;"><?= $totalTransaksi ?>x</p>
        </div>
    </div>

    <!-- Tabel Laporan -->
    <div class="table-container">
        <h3>Detail Transaksi</h3>
        <table>
            <thead>
                <tr>
                    <th>No. Invoice</th>
                    <th>Tanggal</th>
                    <th>Total Item</th>
                    <th>Total Belanja</th>
                    <th>Bayar</th>
                    <th>Kembali</th>
                    <th>Kasir</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result->num_rows > 0): ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?= $row['no_invoice'] ?></strong></td>
                            <td><?= date('d/m/Y H:i', strtotime($row['tanggal'])) ?></td>
                            <td><?= $row['total_item'] ?? 0 ?> item</td>
                            <td><?= formatRupiah($row['total_belanja']) ?></td>
                            <td><?= formatRupiah($row['bayar']) ?></td>
                            <td><?= formatRupiah($row['kembali']) ?></td>
                            <td><?= htmlspecialchars($row['kasir']) ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" style="text-align: center;">Belum ada transaksi</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Tombol Cetak -->
    <div style="margin-top: 20px; text-align: center;">
        <button onclick="window.print()" style="background: #3498db; padding: 10px 30px;">🖨️ Cetak Laporan</button>
    </div>

    <div class="footer">
        <p>© 2024 Warung Kelontong POS - Laporan Penjualan</p>
    </div>
</div>
</body>
</html>