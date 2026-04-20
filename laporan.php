<?php
require_once 'config.php';
session_start();

// Ambil parameter filter
$tanggal_awal = isset($_GET['tanggal_awal']) ? $_GET['tanggal_awal'] : date('Y-m-01');
$tanggal_akhir = isset($_GET['tanggal_akhir']) ? $_GET['tanggal_akhir'] : date('Y-m-d');

// Cek kolom yang tersedia di database
$columns = $conn->query("SHOW COLUMNS FROM transaksi");
$has_diskon = false;
$has_total_setelah_diskon = false;

while ($col = $columns->fetch_assoc()) {
    if ($col['Field'] == 'diskon') $has_diskon = true;
    if ($col['Field'] == 'total_setelah_diskon') $has_total_setelah_diskon = true;
}

// Tentukan kolom yang dipakai
$kolom_total = $has_total_setelah_diskon ? 'total_setelah_diskon' : 'total_belanja';
$kolom_diskon = $has_diskon ? 'diskon' : '0 as diskon';

// Query laporan harian
$query_harian = "SELECT 
                    DATE(tanggal) as tgl,
                    COUNT(*) as jml_transaksi,
                    SUM(total_belanja) as total_kotor,
                    SUM($kolom_diskon) as total_diskon,
                    SUM($kolom_total) as total_bersih
                  FROM transaksi 
                  WHERE DATE(tanggal) BETWEEN '$tanggal_awal' AND '$tanggal_akhir'
                  GROUP BY DATE(tanggal)
                  ORDER BY tgl DESC";

$result_harian = $conn->query($query_harian);
$laporan_harian = [];
$total_kotor_all = 0;
$total_diskon_all = 0;
$total_bersih_all = 0;
$total_transaksi_all = 0;

while ($row = $result_harian->fetch_assoc()) {
    $laporan_harian[] = $row;
    $total_kotor_all += $row['total_kotor'];
    $total_diskon_all += $row['total_diskon'];
    $total_bersih_all += $row['total_bersih'];
    $total_transaksi_all += $row['jml_transaksi'];
}

// Query laporan per produk
$query_produk = "SELECT 
                    nama_barang,
                    SUM(qty) as total_terjual,
                    SUM(subtotal) as total_penjualan,
                    COUNT(DISTINCT no_invoice) as jml_transaksi
                  FROM detail_transaksi d
                  JOIN transaksi t ON d.no_invoice = t.no_invoice
                  WHERE DATE(t.tanggal) BETWEEN '$tanggal_awal' AND '$tanggal_akhir'
                  GROUP BY nama_barang
                  ORDER BY total_terjual DESC
                  LIMIT 10";

$result_produk = $conn->query($query_produk);
$laporan_produk = [];
while ($row = $result_produk->fetch_assoc()) {
    $laporan_produk[] = $row;
}

$rata_transaksi = $total_transaksi_all > 0 ? $total_bersih_all / $total_transaksi_all : 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Penjualan - POS Toko</title>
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

        .filter-box {
            background: white;
            border-radius: 20px;
            padding: 20px;
            margin-bottom: 30px;
            display: flex;
            gap: 15px;
            align-items: flex-end;
            flex-wrap: wrap;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
        }

        .filter-group {
            display: flex;
            flex-direction: column;
        }

        .filter-group label {
            font-size: 12px;
            margin-bottom: 5px;
            color: #7f8c8d;
        }

        .filter-group input {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 10px;
        }

        .btn-filter {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
        }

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
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            transition: transform 0.3s;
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
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            transition: all 0.3s;
        }

        .chart-card:hover {
            box-shadow: 0 15px 50px rgba(0,0,0,0.15);
        }

        .chart-card h3 {
            margin-bottom: 20px;
            color: #2c3e4e;
            font-size: 18px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .chart-container {
            position: relative;
            height: 280px;
        }

        canvas {
            max-height: 260px;
            width: 100%;
        }

        .table-card {
            background: white;
            border-radius: 20px;
            padding: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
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

        tfoot {
            background: #f8f9fa;
            font-weight: bold;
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
            .filter-box {
                flex-direction: column;
                align-items: stretch;
            }
        }
    </style>
</head>
<body>
<div class="dashboard-container">
    <div class="dashboard-header">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap;">
            <div>
                <h1><i class="fas fa-chart-line"></i> Laporan Penjualan Super Keren</h1>
                <p>Analisis lengkap penjualan toko kelontong Anda</p>
            </div>
            <button class="btn-filter" onclick="window.print()" style="background: linear-gradient(135deg, #27ae60, #219a52);">
                <i class="fas fa-print"></i> Cetak Laporan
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

    <!-- Filter Tanggal -->
    <div class="filter-box">
        <div class="filter-group">
            <label><i class="fas fa-calendar"></i> Tanggal Awal</label>
            <input type="date" id="tanggal_awal" value="<?= $tanggal_awal ?>">
        </div>
        <div class="filter-group">
            <label><i class="fas fa-calendar"></i> Tanggal Akhir</label>
            <input type="date" id="tanggal_akhir" value="<?= $tanggal_akhir ?>">
        </div>
        <button class="btn-filter" onclick="filterLaporan()">
            <i class="fas fa-search"></i> Tampilkan
        </button>
    </div>

    <!-- Stats Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-info">
                <h3><i class="fas fa-money-bill-wave"></i> Total Pendapatan</h3>
                <div class="value"><?= formatRupiah($total_bersih_all) ?></div>
            </div>
            <div class="stat-icon">
                <i class="fas fa-chart-line"></i>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <h3><i class="fas fa-receipt"></i> Total Transaksi</h3>
                <div class="value"><?= number_format($total_transaksi_all) ?>x</div>
            </div>
            <div class="stat-icon">
                <i class="fas fa-shopping-cart"></i>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <h3><i class="fas fa-tag"></i> Total Diskon</h3>
                <div class="value"><?= formatRupiah($total_diskon_all) ?></div>
            </div>
            <div class="stat-icon">
                <i class="fas fa-percent"></i>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <h3><i class="fas fa-chart-simple"></i> Rata-rata Transaksi</h3>
                <div class="value"><?= formatRupiah($rata_transaksi) ?></div>
            </div>
            <div class="stat-icon">
                <i class="fas fa-calculator"></i>
            </div>
        </div>
    </div>

    <!-- Charts Grid -->
    <div class="chart-grid">
        <div class="chart-card">
            <h3><i class="fas fa-chart-line"></i> 📈 Tren Penjualan Harian</h3>
            <div class="chart-container">
                <canvas id="trendChart"></canvas>
            </div>
        </div>
        <div class="chart-card">
            <h3><i class="fas fa-chart-bar"></i> 📊 Penjualan per Hari</h3>
            <div class="chart-container">
                <canvas id="dailyChart"></canvas>
            </div>
        </div>
    </div>

    <div class="chart-grid">
        <div class="chart-card">
            <h3><i class="fas fa-pizza-slice"></i> 🏆 Top 5 Produk Terlaris</h3>
            <div class="chart-container">
                <canvas id="topProductsChart"></canvas>
            </div>
        </div>
        <div class="chart-card">
            <h3><i class="fas fa-chart-pie"></i> 🥧 Kontribusi Penjualan</h3>
            <div class="chart-container">
                <canvas id="contributionChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Tabel Laporan Harian -->
    <div class="table-card">
        <h3><i class="fas fa-calendar-week"></i> 📅 Laporan Penjualan Harian</h3>
        <?php if (count($laporan_harian) > 0): ?>
        <div style="overflow-x: auto;">
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Jumlah Transaksi</th>
                    <th>Total Kotor</th>
                    <th>Diskon</th>
                    <th>Total Bersih</th>
                    <th>Rata-rata</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($laporan_harian as $row): ?>
                <tr>
                    <td><strong><i class="far fa-calendar-alt"></i> <?= date('d/m/Y', strtotime($row['tgl'])) ?></strong></td>
                    <td><?= number_format($row['jml_transaksi']) ?>x</span></td>
                    <td><?= formatRupiah($row['total_kotor']) ?></span></td>
                    <td style="color: #e67e22;"><?= formatRupiah($row['total_diskon']) ?></span></td>
                    <td><strong><?= formatRupiah($row['total_bersih']) ?></strong></td>
                    <td><?= formatRupiah($row['total_bersih'] / $row['jml_transaksi']) ?></span></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th>Total</th>
                    <th><?= number_format($total_transaksi_all) ?>x</th>
                    <th><?= formatRupiah($total_kotor_all) ?></th>
                    <th><?= formatRupiah($total_diskon_all) ?></th>
                    <th><?= formatRupiah($total_bersih_all) ?></th>
                    <th><?= formatRupiah($rata_transaksi) ?></th>
                </tr>
            </tfoot>
        </table>
        </div>
        <?php else: ?>
        <p style="text-align:center; padding:40px;">
            <i class="fas fa-inbox" style="font-size:48px; color:#bdc3c7;"></i><br>
            Belum ada data transaksi pada periode <?= date('d/m/Y', strtotime($tanggal_awal)) ?> - <?= date('d/m/Y', strtotime($tanggal_akhir)) ?>
        </p>
        <?php endif; ?>
    </div>

    <!-- Tabel Laporan Per Produk -->
    <div class="table-card">
        <h3><i class="fas fa-box"></i> 🏷️ Laporan Penjualan per Produk</h3>
        <?php if (count($laporan_produk) > 0): ?>
        <div style="overflow-x: auto;">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Nama Produk</th>
                    <th>Terjual</th>
                    <th>Jumlah Transaksi</th>
                    <th>Total Penjualan</th>
                    <th>Kontribusi</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $no = 1;
                foreach ($laporan_produk as $row): 
                    $kontribusi = $total_bersih_all > 0 ? ($row['total_penjualan'] / $total_bersih_all) * 100 : 0;
                ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><strong><?= htmlspecialchars($row['nama_barang']) ?></strong></td>
                    <td><i class="fas fa-box"></i> <?= number_format($row['total_terjual']) ?> pcs</span></td>
                    <td><i class="fas fa-receipt"></i> <?= number_format($row['jml_transaksi']) ?>x</span></td>
                    <td><?= formatRupiah($row['total_penjualan']) ?></span></td>
                    <td>
                        <div style="background:#ecf0f1; border-radius:10px; overflow:hidden;">
                            <div style="background: linear-gradient(90deg, #667eea, #764ba2); width: <?= $kontribusi ?>%; padding: 5px; text-align:center; color:white; font-size:12px;">
                                <?= number_format($kontribusi, 1) ?>%
                            </div>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php else: ?>
        <p style="text-align:center; padding:40px;">
            <i class="fas fa-inbox" style="font-size:48px; color:#bdc3c7;"></i><br>
            Belum ada data penjualan produk
        </p>
        <?php endif; ?>
    </div>

    <div class="footer">
        <p><i class="fas fa-chart-line"></i> Laporan Penjualan Real-time | Dicetak: <?= date('d/m/Y H:i:s') ?></p>
        <p>© Warung Kelontong POS - Sistem Kasir Lengkap</p>
    </div>
</div>

<script>
// Data untuk grafik
const labels = <?= json_encode(array_reverse(array_column($laporan_harian, 'tgl'))) ?>;
const dataPenjualan = <?= json_encode(array_reverse(array_column($laporan_harian, 'total_bersih'))) ?>;
const dataTransaksi = <?= json_encode(array_reverse(array_column($laporan_harian, 'jml_transaksi'))) ?>;

// Format tanggal untuk label
const formattedLabels = labels.map(date => {
    const d = new Date(date);
    return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });
});

// Grafik Tren Penjualan
<?php if (count($laporan_harian) > 0): ?>
const ctx1 = document.getElementById('trendChart').getContext('2d');
new Chart(ctx1, {
    type: 'line',
    data: {
        labels: formattedLabels,
        datasets: [{
            label: 'Penjualan (Rp)',
            data: dataPenjualan,
            borderColor: '#667eea',
            backgroundColor: 'rgba(102, 126, 234, 0.1)',
            borderWidth: 3,
            fill: true,
            tension: 0.4,
            pointBackgroundColor: '#764ba2',
            pointBorderColor: '#fff',
            pointBorderWidth: 2,
            pointRadius: 5,
            pointHoverRadius: 7
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: { position: 'top' },
            tooltip: { 
                callbacks: {
                    label: function(context) {
                        return 'Rp ' + context.raw.toLocaleString('id-ID');
                    }
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return 'Rp ' + value.toLocaleString('id-ID');
                    }
                }
            }
        }
    }
});

// Grafik Penjualan per Hari (Bar Chart)
const ctx2 = document.getElementById('dailyChart').getContext('2d');
new Chart(ctx2, {
    type: 'bar',
    data: {
        labels: formattedLabels,
        datasets: [
            {
                label: 'Penjualan (Rp)',
                data: dataPenjualan,
                backgroundColor: 'rgba(102, 126, 234, 0.8)',
                borderRadius: 8,
                yAxisID: 'y',
            },
            {
                label: 'Jumlah Transaksi',
                data: dataTransaksi,
                backgroundColor: 'rgba(240, 147, 251, 0.8)',
                borderRadius: 8,
                yAxisID: 'y1',
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: { position: 'top' },
            tooltip: { 
                callbacks: {
                    label: function(context) {
                        if (context.dataset.label === 'Penjualan (Rp)') {
                            return 'Rp ' + context.raw.toLocaleString('id-ID');
                        }
                        return context.raw.toLocaleString() + ' transaksi';
                    }
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                title: { display: true, text: 'Penjualan (Rp)' },
                ticks: { callback: (v) => 'Rp ' + v.toLocaleString('id-ID') }
            },
            y1: {
                beginAtZero: true,
                position: 'right',
                title: { display: true, text: 'Jumlah Transaksi' },
                grid: { drawOnChartArea: false }
            }
        }
    }
});
<?php endif; ?>

// Top 5 Produk Terlaris
const productNames = <?= json_encode(array_column(array_slice($laporan_produk, 0, 5), 'nama_barang')) ?>;
const productSales = <?= json_encode(array_column(array_slice($laporan_produk, 0, 5), 'total_terjual')) ?>;

<?php if (count($laporan_produk) > 0): ?>
const ctx3 = document.getElementById('topProductsChart').getContext('2d');
new Chart(ctx3, {
    type: 'doughnut',
    data: {
        labels: productNames,
        datasets: [{
            data: productSales,
            backgroundColor: ['#667eea', '#764ba2', '#f093fb', '#4facfe', '#43e97b'],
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

// Grafik Kontribusi Penjualan per Produk
const productContributions = <?= json_encode(array_map(function($item) use ($total_bersih_all) {
    return $total_bersih_all > 0 ? ($item['total_penjualan'] / $total_bersih_all) * 100 : 0;
}, array_slice($laporan_produk, 0, 5))) ?>;

const ctx4 = document.getElementById('contributionChart').getContext('2d');
new Chart(ctx4, {
    type: 'pie',
    data: {
        labels: productNames,
        datasets: [{
            data: productContributions,
            backgroundColor: ['#667eea', '#764ba2', '#f093fb', '#4facfe', '#43e97b'],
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
                        return context.label + ': ' + context.raw.toFixed(1) + '%';
                    }
                }
            }
        }
    }
});
<?php endif; ?>

// Filter function
function filterLaporan() {
    const tglAwal = document.getElementById('tanggal_awal').value;
    const tglAkhir = document.getElementById('tanggal_akhir').value;
    window.location.href = `laporan.php?tanggal_awal=${tglAwal}&tanggal_akhir=${tglAkhir}`;
}
</script>
</body>
</html>