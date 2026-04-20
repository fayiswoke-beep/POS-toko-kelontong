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

// Ambil semua barang untuk grafik
$queryAll = "SELECT * FROM barang ORDER BY kategori, nama_barang";
$resultAll = $conn->query($queryAll);
$allBarang = $resultAll->fetch_all(MYSQLI_ASSOC);

// Data untuk grafik stok per kategori
$stok_display = 0;
$stok_simpanan = 0;
foreach ($allBarang as $barang) {
    if (($barang['kategori'] ?? 'display') == 'display') {
        $stok_display += $barang['stok'];
    } else {
        $stok_simpanan += $barang['stok'];
    }
}

// Data untuk grafik 5 barang dengan stok paling sedikit
usort($allBarang, function($a, $b) {
    return $a['stok'] - $b['stok'];
});
$top5_stok_menipis = array_slice($allBarang, 0, 5);

// Data untuk grafik stok per produk
$stok_produk_labels = array_column($allBarang, 'nama_barang');
$stok_produk_data = array_column($allBarang, 'stok');

// Hitung total stok keseluruhan
$total_stok = array_sum(array_column($allBarang, 'stok'));
$total_produk = count($allBarang);
$rata_stok = $total_produk > 0 ? $total_stok / $total_produk : 0;

// Barang dengan stok menipis (stok <= 5 atau <= minimal_stok)
$barangMenipis = [];
foreach ($allBarang as $barang) {
    $minimal = $barang['minimal_stok'] ?? 5;
    if ($barang['stok'] <= $minimal) {
        $barangMenipis[] = $barang;
    }
}

// Ambil log stok (jika tabel ada)
$logStok = [];
$queryLog = "SELECT ls.*, b.nama_barang 
             FROM log_stok ls 
             JOIN barang b ON ls.barang_id = b.id 
             ORDER BY ls.tanggal DESC 
             LIMIT 30";
$resultLog = $conn->query($queryLog);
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
    <title>Monitoring Stok - POS Toko Kelontong</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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

        /* Header */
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
            margin-bottom: 5px;
        }

        .dashboard-header p {
            color: #7f8c8d;
            font-size: 14px;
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

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            transition: transform 0.3s;
            cursor: pointer;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-info h3 {
            font-size: 14px;
            color: #7f8c8d;
            margin-bottom: 10px;
        }

        .stat-info .value {
            font-size: 28px;
            font-weight: bold;
            color: #2c3e4e;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
        }

        /* Alert Card */
        .alert-card {
            background: white;
            border-radius: 20px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
        }

        .alert-danger {
            border-left: 5px solid #dc3545;
            background: linear-gradient(135deg, #fff5f5 0%, #fff 100%);
        }

        .alert-success {
            border-left: 5px solid #28a745;
            background: linear-gradient(135deg, #f0fff4 0%, #fff 100%);
        }

        .alert-warning {
            border-left: 5px solid #ffc107;
            background: linear-gradient(135deg, #fffbf0 0%, #fff 100%);
        }

        .alert-content h3 {
            color: #2c3e4e;
            margin-bottom: 8px;
        }

        .alert-content p {
            color: #7f8c8d;
        }

        .alert-count {
            font-size: 48px;
            font-weight: bold;
            color: #dc3545;
        }

        /* Chart Grid */
        .chart-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(450px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .chart-card {
            background: white;
            border-radius: 20px;
            padding: 20px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            transition: all 0.3s;
        }

        .chart-card:hover {
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        }

        .chart-card h3 {
            margin-bottom: 20px;
            color: #2c3e4e;
            font-size: 18px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .chart-card h3 i {
            color: #667eea;
        }

        .chart-container {
            position: relative;
            height: 280px;
        }

        canvas {
            max-height: 260px;
            width: 100%;
        }

        /* Table */
        .table-card {
            background: white;
            border-radius: 20px;
            padding: 20px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }

        .table-card h3 {
            margin-bottom: 20px;
            color: #2c3e4e;
            display: flex;
            align-items: center;
            gap: 10px;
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
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        tr:hover {
            background: #f8f9fa;
        }

        .stock-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: bold;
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

        .progress-bar {
            width: 100%;
            background: #ecf0f1;
            border-radius: 10px;
            overflow: hidden;
        }

        .progress-fill {
            background: linear-gradient(90deg, #667eea, #764ba2);
            color: white;
            padding: 5px;
            text-align: center;
            font-size: 11px;
            border-radius: 10px;
        }

        .refresh-btn {
            background: #3498db;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 8px;
            cursor: pointer;
            margin-left: 10px;
            font-size: 12px;
        }

        .refresh-btn:hover {
            background: #2980b9;
        }

        .footer {
            text-align: center;
            margin-top: 20px;
            color: rgba(255,255,255,0.8);
            font-size: 12px;
        }

        @media (max-width: 768px) {
            .chart-grid {
                grid-template-columns: 1fr;
            }
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>
<body>
<div class="dashboard-container">
    <div class="dashboard-header">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap;">
            <div>
                <h1><i class="fas fa-boxes"></i> Monitoring Stok Super Keren</h1>
                <p>Pantau stok barang dengan grafik interaktif</p>
            </div>
            <button class="refresh-btn" onclick="location.reload()">
                <i class="fas fa-sync-alt"></i> Refresh Data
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

    <!-- Stats Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-info">
                <h3><i class="fas fa-box"></i> Total Stok</h3>
                <div class="value"><?= number_format($total_stok) ?></div>
                <div class="sub"><?= $total_produk ?> jenis produk</div>
            </div>
            <div class="stat-icon">
                <i class="fas fa-boxes"></i>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <h3><i class="fas fa-chart-line"></i> Rata-rata Stok</h3>
                <div class="value"><?= number_format($rata_stok, 1) ?></div>
                <div class="sub">per produk</div>
            </div>
            <div class="stat-icon">
                <i class="fas fa-calculator"></i>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <h3><i class="fas fa-store"></i> Stok Display</h3>
                <div class="value"><?= number_format($stok_display) ?></div>
                <div class="sub">barang eceran</div>
            </div>
            <div class="stat-icon">
                <i class="fas fa-tshirt"></i>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <h3><i class="fas fa-warehouse"></i> Stok Simpanan</h3>
                <div class="value"><?= number_format($stok_simpanan) ?></div>
                <div class="sub">barang grosir</div>
            </div>
            <div class="stat-icon">
                <i class="fas fa-cubes"></i>
            </div>
        </div>
    </div>

    <!-- Alert Stok Menipis -->
    <?php if (count($barangMenipis) > 0): ?>
    <div class="alert-card alert-danger">
        <div class="alert-content">
            <h3><i class="fas fa-exclamation-triangle"></i> Peringatan Stok Menipis!</h3>
            <p>Ada <?= count($barangMenipis) ?> barang yang stoknya hampir habis. Segera lakukan pengadaan stok!</p>
        </div>
        <div class="alert-count">
            <?= count($barangMenipis) ?>
        </div>
    </div>
    <?php else: ?>
    <div class="alert-card alert-success">
        <div class="alert-content">
            <h3><i class="fas fa-check-circle"></i> Stok Aman!</h3>
            <p>Semua barang memiliki stok yang mencukupi.</p>
        </div>
        <div class="alert-count" style="color:#28a745;">
            <i class="fas fa-smile-wink"></i>
        </div>
    </div>
    <?php endif; ?>

    <!-- Charts Grid -->
    <div class="chart-grid">
        <div class="chart-card">
            <h3><i class="fas fa-chart-pie"></i> 🥧 Perbandingan Stok per Kategori</h3>
            <div class="chart-container">
                <canvas id="categoryStockChart"></canvas>
            </div>
        </div>
        <div class="chart-card">
            <h3><i class="fas fa-chart-bar"></i> 📊 5 Barang dengan Stok Paling Sedikit</h3>
            <div class="chart-container">
                <canvas id="lowStockChart"></canvas>
            </div>
        </div>
    </div>

    <div class="chart-grid">
        <div class="chart-card">
            <h3><i class="fas fa-chart-line"></i> 📈 Distribusi Stok per Produk</h3>
            <div class="chart-container">
                <canvas id="stockDistributionChart"></canvas>
            </div>
        </div>
        <div class="chart-card">
            <h3><i class="fas fa-gauge-high"></i> 🎯 Status Kesehatan Stok</h3>
            <div class="chart-container">
                <canvas id="stockHealthChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Tabel Semua Barang -->
    <div class="table-card">
        <h3><i class="fas fa-list"></i> 📋 Detail Stok Semua Barang</h3>
        <?php if (count($allBarang) > 0): ?>
        <div style="overflow-x: auto;">
        <table>
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Barang</th>
                    <th>Kategori</th>
                    <th>Harga Jual</th>
                    <th>Stok</th>
                    <th>Status</th>
                    <th>Progress Stok</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($allBarang as $barang): 
                    $minimal = $barang['minimal_stok'] ?? 5;
                    $max_stok = max($barang['stok'] * 2, 20);
                    $persen = min(100, ($barang['stok'] / $max_stok) * 100);
                    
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
                    <td><strong><?= htmlspecialchars($barang['nama_barang']) ?></strong></td>
                    <td><?= ($barang['kategori'] ?? 'display') == 'display' ? '🏪 Display' : '📦 Simpanan' ?></td>
                    <td><?= formatRupiah($barang['harga_jual']) ?></td>
                    <td><span style="font-size:18px; font-weight:bold;"><?= $barang['stok'] ?></span></td>
                    <td><span class="stock-badge <?= $statusClass ?>"><?= $status ?></span></td>
                    <td>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?= $persen ?>%;">
                                <?= number_format($persen, 0) ?>%
                            </div>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php else: ?>
        <p style="text-align:center; padding:20px;">Belum ada data barang. Silakan tambah barang di menu <a href="manajemen_barang.php">Kelola Barang</a></p>
        <?php endif; ?>
    </div>

    <!-- Log Perubahan Stok -->
    <?php if (count($logStok) > 0): ?>
    <div class="table-card">
        <h3><i class="fas fa-history"></i> 📜 Riwayat Perubahan Stok</h3>
        <div style="overflow-x: auto;">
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
                    <td><strong><?= htmlspecialchars($log['nama_barang']) ?></strong></td>
                    <td><?= $log['stok_sebelum'] ?></td>
                    <td><?= $log['stok_sesudah'] ?></td>
                    <td style="<?= $log['perubahan'] < 0 ? 'color:#dc3545; font-weight:bold;' : 'color:#28a745; font-weight:bold;' ?>">
                        <?= $log['perubahan'] > 0 ? '+' : '' ?><?= $log['perubahan'] ?>
                    </td>
                    <td><?= htmlspecialchars($log['keterangan'] ?? '-') ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>
    <?php endif; ?>

    <div class="footer">
        <p><i class="fas fa-chart-line"></i> Monitoring Stok Real-time | © Warung Kelontong POS</p>
    </div>
</div>

<script>
// Grafik Perbandingan Stok per Kategori
const ctx1 = document.getElementById('categoryStockChart').getContext('2d');
new Chart(ctx1, {
    type: 'doughnut',
    data: {
        labels: ['🏪 Barang Display', '📦 Barang Simpanan'],
        datasets: [{
            data: [<?= $stok_display ?>, <?= $stok_simpanan ?>],
            backgroundColor: ['#667eea', '#764ba2'],
            borderWidth: 0
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: { position: 'bottom' },
            tooltip: { 
                callbacks: {
                    label: function(context) {
                        return context.label + ': ' + context.raw.toLocaleString() + ' pcs';
                    }
                }
            }
        }
    }
});

// Grafik 5 Barang dengan Stok Paling Sedikit
const lowStockNames = <?= json_encode(array_column($top5_stok_menipis, 'nama_barang')) ?>;
const lowStockValues = <?= json_encode(array_column($top5_stok_menipis, 'stok')) ?>;

const ctx2 = document.getElementById('lowStockChart').getContext('2d');
new Chart(ctx2, {
    type: 'bar',
    data: {
        labels: lowStockNames,
        datasets: [{
            label: 'Stok Tersisa (pcs)',
            data: lowStockValues,
            backgroundColor: 'rgba(220, 53, 69, 0.8)',
            borderRadius: 8,
            borderWidth: 0
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        indexAxis: 'y',
        plugins: {
            legend: { position: 'top' },
            tooltip: { 
                callbacks: {
                    label: function(context) {
                        return context.raw.toLocaleString() + ' pcs tersisa';
                    }
                }
            }
        }
    }
});

// Grafik Distribusi Stok per Produk
const productNames = <?= json_encode($stok_produk_labels) ?>;
const productStocks = <?= json_encode($stok_produk_data) ?>;

const ctx3 = document.getElementById('stockDistributionChart').getContext('2d');
new Chart(ctx3, {
    type: 'line',
    data: {
        labels: productNames,
        datasets: [{
            label: 'Jumlah Stok',
            data: productStocks,
            borderColor: '#667eea',
            backgroundColor: 'rgba(102, 126, 234, 0.1)',
            borderWidth: 3,
            fill: true,
            tension: 0.4,
            pointBackgroundColor: '#764ba2',
            pointBorderColor: '#fff',
            pointBorderWidth: 2,
            pointRadius: 5
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: { position: 'top' }
        },
        scales: {
            y: {
                beginAtZero: true,
                title: {
                    display: true,
                    text: 'Jumlah Stok (pcs)'
                }
            }
        }
    }
});

// Grafik Status Kesehatan Stok
const sehat = <?= count(array_filter($allBarang, function($b) { 
    $minimal = $b['minimal_stok'] ?? 5;
    return $b['stok'] > $minimal; 
})) ?>;
const menipis = <?= count($barangMenipis) ?>;

const ctx4 = document.getElementById('stockHealthChart').getContext('2d');
new Chart(ctx4, {
    type: 'pie',
    data: {
        labels: ['✅ Stok Sehat', '⚠️ Stok Menipis'],
        datasets: [{
            data: [sehat, menipis],
            backgroundColor: ['#28a745', '#ffc107'],
            borderWidth: 0
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: { position: 'bottom' },
            tooltip: { 
                callbacks: {
                    label: function(context) {
                        const total = sehat + menipis;
                        const persen = (context.raw / total) * 100;
                        return context.label + ': ' + context.raw + ' produk (' + persen.toFixed(1) + '%)';
                    }
                }
            }
        }
    }
});
</script>
</body>
</html>