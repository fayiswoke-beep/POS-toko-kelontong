<?php
require_once 'config.php';
session_start();

// Cek apakah kolom minimal_stok ada
$columns = $conn->query("SHOW COLUMNS FROM barang");
$has_minimal_stok = false;
$has_kategori = false;

while ($col = $columns->fetch_assoc()) {
    if ($col['Field'] == 'minimal_stok') {
        $has_minimal_stok = true;
    }
    if ($col['Field'] == 'kategori') {
        $has_kategori = true;
    }
}

// Ambil data barang dengan stok menipis (jika kolom minimal_stok ada)
if ($has_minimal_stok) {
    $query = "SELECT * FROM barang WHERE stok <= minimal_stok ORDER BY stok ASC";
    $result = $conn->query($query);
    $barangMenipis = $result->fetch_all(MYSQLI_ASSOC);
} else {
    // Jika tidak ada kolom minimal_stok, stok menipis = stok <= 5
    $query = "SELECT *, 5 as minimal_stok FROM barang WHERE stok <= 5 ORDER BY stok ASC";
    $result = $conn->query($query);
    $barangMenipis = $result->fetch_all(MYSQLI_ASSOC);
}

// Ambil semua barang
$queryAll = "SELECT * FROM barang ORDER BY stok ASC";
$resultAll = $conn->query($queryAll);
$allBarang = $resultAll->fetch_all(MYSQLI_ASSOC);

// Ambil log stok (jika tabel ada)
$queryLog = "SELECT ls.*, b.nama_barang 
             FROM log_stok ls 
             JOIN barang b ON ls.barang_id = b.id 
             ORDER BY ls.tanggal DESC 
             LIMIT 50";
$resultLog = $conn->query($queryLog);

$logStok = [];
if ($resultLog) {
    while ($row = $resultLog->fetch_assoc()) {
        $logStok[] = $row;
    }
}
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
        .table-container {
            background: white;
            border-radius: 20px;
            padding: 20px;
            overflow-x: auto;
            margin-top: 20px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ecf0f1;
        }
        th {
            background: #34495e;
            color: white;
        }
        tr:hover {
            background: #f9f9f9;
        }
        .btn-nav {
            background: #3498db;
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
            background: #2980b9;
        }
        .header {
            background: white;
            border-radius: 20px;
            padding: 20px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }
        .logo h1 {
            color: #2c3e4e;
            font-size: 1.8rem;
        }
        .nav-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .footer {
            text-align: center;
            margin-top: 20px;
            color: #7f8c8d;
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
            <a href="dashboard.php" class="btn-nav">📊 Dashboard</a>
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
        <p>Berikut barang dengan stok ≤ <?= $has_minimal_stok ? 'minimal stok' : '5' ?>:</p>
        <ul>
            <?php foreach ($barangMenipis as $barang): ?>
            <li><strong><?= htmlspecialchars($barang['nama_barang']) ?></strong> - Stok: <?= $barang['stok'] ?> (Minimal: <?= $barang['minimal_stok'] ?? 5 ?>)</li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php else: ?>
    <div class="alert-card" style="background:#d4edda; border-left-color:#28a745;">
        <h3>✅ Stok Aman!</h3>
        <p>Semua barang memiliki stok yang mencukupi.</p>
    </div>
    <?php endif; ?>

    <!-- Tabel Semua Barang -->
    <div class="table-container">
        <h3>📋 Daftar Semua Barang</h3>
        <?php if (count($allBarang) > 0): ?>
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
                <?php foreach ($allBarang as $barang): 
                    $minimal = $barang['minimal_stok'] ?? 5;
                    if ($barang['stok'] <= 0) {
                        $status = 'Habis';
                        $statusClass = 'stock-low';
                    } elseif ($barang['stok'] <= $minimal) {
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
                    <td><?= ($barang['kategori'] ?? 'display') == 'display' ? '🏪 Display' : '📦 Simpanan' ?></td>
                    <td><?= formatRupiah($barang['harga_jual']) ?></td>
                    <td><strong><?= $barang['stok'] ?></strong></td>
                    <td><?= $minimal ?></td>
                    <td><span class="stock-badge <?= $statusClass ?>"><?= $status ?></span></td>
                    <td>
                        <a href="manajemen_barang.php?edit=<?= $barang['id'] ?>" style="color:#3498db;">Edit Stok</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <p style="text-align:center; padding:20px;">Belum ada data barang. Silakan tambah barang di menu <a href="manajemen_barang.php">Kelola Barang</a></p>
        <?php endif; ?>
    </div>

    <!-- Log Perubahan Stok -->
    <div class="table-container">
        <h3>📜 Riwayat Perubahan Stok (Log)</h3>
        <?php if (count($logStok) > 0): ?>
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
                    <td><?= htmlspecialchars($log['keterangan'] ?? '-') ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <p style="text-align:center; padding:20px;">Belum ada riwayat perubahan stok.</p>
        <p style="text-align:center; font-size:12px;">Log stok akan muncul setelah ada transaksi penjualan.</p>
        <?php endif; ?>
    </div>

    <div class="footer">
        <p>© Warung Kelontong POS - Monitoring Stok</p>
    </div>
</div>
</body>
</html>