<?php
require_once 'config.php';
session_start();

// Ambil data barang dengan stok menipis
$query = "SELECT * FROM barang WHERE stok <= minimal_stok ORDER BY stok ASC";
$result = $conn->query($query);
$barangMenipis = $result->fetch_all(MYSQLI_ASSOC);

// Ambil semua barang
$queryAll = "SELECT * FROM barang ORDER BY kategori, stok ASC";
$resultAll = $conn->query($queryAll);
$allBarang = $resultAll->fetch_all(MYSQLI_ASSOC);

// Ambil log stok
$queryLog = "SELECT ls.*, b.nama_barang FROM log_stok ls JOIN barang b ON ls.barang_id = b.id ORDER BY ls.tanggal DESC LIMIT 50";
$resultLog = $conn->query($queryLog);
$logStok = $resultLog->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monitoring Stok - POS Toko</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .alert-card {
            background: #fff3cd;
            border-left: 5px solid #ffc107;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .alert-danger {
            background: #f8d7da;
            border-left-color: #dc3545;
        }
        .stock-badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 20px;
            font-size: 0.8rem;
        }
        .stock-low {
            background: #dc3545;
            color: white;
        }
        .stock-warning {
            background: #ffc107;
            color: #333;
        }
        .stock-normal {
            background: #28a745;
            color: white;
        }
    </style>
</head>
<body>
<div class="dashboard">
    <div class="header">
        <div class="logo">
            <h1>📦 Monitoring Stok Barang</h1>
            <p>Pantau stok barang dan riwayat perubahan</p>
        </div>
        <div class="nav-buttons">
            <a href="index.php" class="btn-nav">🛒 Kasir</a>
            <a href="jurnal_penjualan.php" class="btn-nav">📋 Jurnal</a>
            <a href="monitoring_stock.php" class="btn-nav">📦 Monitoring</a>
            <a href="manajemen_barang.php" class="btn-nav">🔧 Kelola</a>
            <a href="laporan.php" class="btn-nav">📊 Laporan</a>
        </div>
    </div>

    <!-- Alert Stok Menipis -->
    <?php if (count($barangMenipis) > 0): ?>
    <div class="alert-card alert-danger">
        <h3>⚠️ Peringatan Stok Menipis!</h3>
        <p>Berikut barang dengan stok ≤ minimal stok:</p>
        <ul>
            <?php foreach ($barangMenipis as $barang): ?>
            <li><strong><?= htmlspecialchars($barang['nama_barang']) ?></strong> - Stok: <?= $barang['stok'] ?> (Minimal: <?= $barang['minimal_stok'] ?>)</li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>

    <!-- Tabel Semua Barang -->
    <div class="table-container">
        <h3>📋 Daftar Semua Barang</h3>
         <table>
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Barang</th>
                    <th>Kategori</th>
                    <th>Harga Jual</th>
                    <th>Stok</th>
                    <th>Minimal Stok</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($allBarang as $barang): ?>
                <?php 
                    $status = '';
                    $statusClass = '';
                    if ($barang['stok'] <= 0) {
                        $status = 'Habis';
                        $statusClass = 'stock-low';
                    } elseif ($barang['stok'] <= $barang['minimal_stok']) {
                        $status = 'Menipis';
                        $statusClass = 'stock-warning';
                    } else {
                        $status = 'Normal';
                        $statusClass = 'stock-normal';
                    }
                ?>
                <tr>
                    <td><?= htmlspecialchars($barang['kode_barang']) ?></td>
                    <td><?= htmlspecialchars($barang['nama_barang']) ?></td>
                    <td><?= $barang['kategori'] == 'display' ? '🏪 Display' : '📦 Simpanan' ?></td>
                    <td><?= number_format($barang['harga_jual'], 0, ',', '.') ?></td>
                    <td><strong><?= $barang['stok'] ?></strong></td>
                    <td><?= $barang['minimal_stok'] ?></td>
                    <td><span class="stock-badge <?= $statusClass ?>"><?= $status ?></span></td>
                    <td>
                        <a href="manajemen_barang.php?edit=<?= $barang['id'] ?>" style="color:#3498db;">Edit Stok</a>
                     </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Log Perubahan Stok -->
    <div class="table-container" style="margin-top: 20px;">
        <h3>📜 Riwayat Perubahan Stok (Log)</h3>
         <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Nama Barang</th>
                    <th>Stok Sebelum</th>
                    <th>Stok Sesudah</th>
                    <th>Perubahan</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($logStok as $log): ?>
                <tr>
                    <td><?= date('d/m/Y H:i', strtotime($log['tanggal'])) ?></td>
                    <td><?= htmlspecialchars($log['nama_barang']) ?></td>
                    <td><?= $log['stok_sebelum'] ?></td>
                    <td><?= $log['stok_sesudah'] ?></td>
                    <td style="<?= $log['perubahan'] < 0 ? 'color:red;' : 'color:green;' ?>">
                        <?= $log['perubahan'] > 0 ? '+' : '' ?><?= $log['perubahan'] ?>
                    </td>
                    <td><?= htmlspecialchars($log['keterangan']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>