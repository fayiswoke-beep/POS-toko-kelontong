<?php
require_once 'config.php';
session_start();

// Ambil data untuk dashboard
$hari_ini = date('Y-m-d');
$bulan_ini = date('Y-m-01');
$tahun_ini = date('Y-01-01');

// Cek kolom yang tersedia di database
$columns = $conn->query("SHOW COLUMNS FROM transaksi");
$has_total_setelah_diskon = false;
$has_diskon = false;

while ($col = $columns->fetch_assoc()) {
    if ($col['Field'] == 'total_setelah_diskon') {
        $has_total_setelah_diskon = true;
    }
    if ($col['Field'] == 'diskon') {
        $has_diskon = true;
    }
}

// Tentukan kolom yang dipakai
$kolom_total = $has_total_setelah_diskon ? 'total_setelah_diskon' : 'total_belanja';
$kolom_diskon = $has_diskon ? 'diskon' : '0 as diskon';

// Total hari ini
$query_hari_ini = "SELECT 
                    COALESCE(SUM($kolom_total), 0) as total,
                    COUNT(*) as transaksi
                  FROM transaksi 
                  WHERE DATE(tanggal) = '$hari_ini'";
$result = $conn->query($query_hari_ini);
$data_hari_ini = $result->fetch_assoc();

// Total bulan ini
$query_bulan_ini = "SELECT 
                    COALESCE(SUM($kolom_total), 0) as total,
                    COUNT(*) as transaksi
                  FROM transaksi 
                  WHERE DATE(tanggal) BETWEEN '$bulan_ini' AND '$hari_ini'";
$result = $conn->query($query_bulan_ini);
$data_bulan_ini = $result->fetch_assoc();

// Total tahun ini
$query_tahun_ini = "SELECT 
                    COALESCE(SUM($kolom_total), 0) as total,
                    COUNT(*) as transaksi
                  FROM transaksi 
                  WHERE DATE(tanggal) BETWEEN '$tahun_ini' AND '$hari_ini'";
$result = $conn->query($query_tahun_ini);
$data_tahun_ini = $result->fetch_assoc();

// Total semua waktu
$query_semua = "SELECT 
                COALESCE(SUM($kolom_total), 0) as total,
                COUNT(*) as transaksi
              FROM transaksi";
$result = $conn->query($query_semua);
$data_semua = $result->fetch_assoc();

// Data untuk grafik 7 hari terakhir
$query_7_hari = "SELECT 
                    DATE(tanggal) as tgl,
                    COALESCE(SUM($kolom_total), 0) as total
                  FROM transaksi 
                  WHERE tanggal >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                  GROUP BY DATE(tanggal)
                  ORDER BY tgl ASC";
$result = $conn->query($query_7_hari);
$chart_7_hari = [];
while ($row = $result->fetch_assoc()) {
    $chart_7_hari[] = $row;
}

// Data untuk grafik 12 bulan
$query_12_bulan = "SELECT 
                    MONTH(tanggal) as bulan,
                    YEAR(tanggal) as tahun,
                    COALESCE(SUM($kolom_total), 0) as total
                  FROM transaksi 
                  WHERE tanggal >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
                  GROUP BY YEAR(tanggal), MONTH(tanggal)
                  ORDER BY tahun ASC, bulan ASC";
$result = $conn->query($query_12_bulan);
$chart_12_bulan = [];
while ($row = $result->fetch_assoc()) {
    $chart_12_bulan[] = $row;
}

// Top 5 produk terlaris (pakai subtotal karena kolom subtotal_setelah_diskon mungkin tidak ada)
$query_top_produk = "SELECT 
                        nama_barang,
                        SUM(qty) as terjual,
                        SUM(subtotal) as total
                      FROM detail_transaksi
                      GROUP BY nama_barang
                      ORDER BY terjual DESC
                      LIMIT 5";
$result = $conn->query($query_top_produk);
$top_produk = [];
while ($row = $result->fetch_assoc()) {
    $top_produk[] = $row;
}

// Kategori penjualan (display vs simpanan)
$query_kategori = "SELECT 
                      b.kategori,
                      COALESCE(SUM(d.subtotal), 0) as total
                    FROM detail_transaksi d
                    JOIN barang b ON d.barang_id = b.id
                    GROUP BY b.kategori";
$result = $conn->query($query_kategori);
$kategori_data = [];
while ($row = $result->fetch_assoc()) {
    $kategori_data[] = $row;
}

// Jam sibuk transaksi
$query_jam_sibuk = "SELECT 
                      HOUR(tanggal) as jam,
                      COUNT(*) as transaksi
                    FROM transaksi
                    GROUP BY HOUR(tanggal)
                    ORDER BY jam ASC";
$result = $conn->query($query_jam_sibuk);
$jam_sibuk = [];
while ($row = $result->fetch_assoc()) {
    $jam_sibuk[] = $row;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - POS Toko Kelontong</title>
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
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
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
            font-size: 32px;
            font-weight: bold;
            color: #2c3e4e;
        }

        .stat-info .sub {
            font-size: 12px;
            color: #27ae60;
            margin-top: 5px;
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 28px;
        }

        /* Chart Grid */
        .chart-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(500px, 1fr));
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
            height: 300px;
        }

        canvas {
            max-height: 280px;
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
            background: #f8f9fa;
            color: #2c3e4e;
            font-weight: 600;
        }

        tr:hover {
            background: #f8f9fa;
        }

        /* Animation */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .stat-card, .chart-card, .table-card {
            animation: fadeInUp 0.5s ease-out;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .chart-grid {
                grid-template-columns: 1fr;
            }
            .stat-info .value {
                font-size: 24px;
            }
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
    </style>
</head>
<body>
<div class="dashboard-container">
    <div class="dashboard-header">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap;">
            <div>
                <h1><i class="fas fa-chart-line"></i> Dashboard Super Keren</h1>
                <p>Analisis penjualan real-time toko kelontong Anda</p>
            </div>
            <button class="refresh-btn" onclick="location.reload()">
                <i class="fas fa-sync-alt"></i> Refresh Data
            </button>
        </div>
        <div class="nav-buttons">
            <a href="index.php" class="btn-nav"><i class="fas fa-cash-register"></i> Kasir</a>
            <a href="jurnal_penjualan.php" class="btn-nav"><i class="fas fa-book"></i> Jurnal</a>
            <a href="monitoring_stock.php" class="btn-nav"><i class="fas fa-boxes"></i> Monitoring Stok</a>
            <a href="manajemen_barang.php" class="btn-nav"><i class="fas fa-edit"></i> Kelola Barang</a>
            <a href="laporan.php" class="btn-nav"><i class="fas fa-file-alt"></i> Laporan</a>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-info">
                <h3><i class="fas fa-chart-line"></i> Penjualan Hari Ini</h3>
                <div class="value"><?= formatRupiah($data_hari_ini['total']) ?></div>
                <div class="sub"><?= $data_hari_ini['transaksi'] ?> transaksi</div>
            </div>
            <div class="stat-icon">
                <i class="fas fa-sun"></i>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <h3><i class="fas fa-calendar-week"></i> Penjualan Bulan Ini</h3>
                <div class="value"><?= formatRupiah($data_bulan_ini['total']) ?></div>
                <div class="sub"><?= $data_bulan_ini['transaksi'] ?> transaksi</div>
            </div>
            <div class="stat-icon">
                <i class="fas fa-calendar"></i>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <h3><i class="fas fa-calendar-year"></i> Penjualan Tahun Ini</h3>
                <div class="value"><?= formatRupiah($data_tahun_ini['total']) ?></div>
                <div class="sub"><?= $data_tahun_ini['transaksi'] ?> transaksi</div>
            </div>
            <div class="stat-icon">
                <i class="fas fa-chart-bar"></i>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <h3><i class="fas fa-trophy"></i> Total Keseluruhan</h3>
                <div class="value"><?= formatRupiah($data_semua['total']) ?></div>
                <div class="sub"><?= $data_semua['transaksi'] ?> transaksi</div>
            </div>
            <div class="stat-icon">
                <i class="fas fa-crown"></i>
            </div>
        </div>
    </div>

    <!-- Charts Grid -->
    <div class="chart-grid">
        <div class="chart-card">
            <h3><i class="fas fa-chart-line"></i> 📈 Tren Penjualan 7 Hari Terakhir</h3>
            <div class="chart-container">
                <canvas id="trendChart"></canvas>
            </div>
        </div>
        <div class="chart-card">
            <h3><i class="fas fa-chart-bar"></i> 📊 Penjualan per Bulan</h3>
            <div class="chart-container">
                <canvas id="monthlyChart"></canvas>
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
            <h3><i class="fas fa-chart-pie"></i> 🥧 Perbandingan Kategori Penjualan</h3>
            <div class="chart-container">
                <canvas id="categoryChart"></canvas>
            </div>
        </div>
    </div>

    <div class="chart-grid">
        <div class="chart-card">
            <h3><i class="fas fa-clock"></i> ⏰ Jam Sibuk Transaksi</h3>
            <div class="chart-container">
                <canvas id="hourlyChart"></canvas>
            </div>
        </div>
        <div class="table-card">
            <h3><i class="fas fa-fire"></i> 🔥 Produk Paling Laris</h3>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Nama Produk</th>
                        <th>Terjual</th>
                        <th>Total Penjualan</th>
                        <th>Kontribusi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $total_semua_produk = array_sum(array_column($top_produk, 'total'));
                    $no = 1;
                    foreach ($top_produk as $produk): 
                        $persen = $total_semua_produk > 0 ? ($produk['total'] / $total_semua_produk) * 100 : 0;
                    ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><strong><?= htmlspecialchars($produk['nama_barang']) ?></strong></td>
                        <td><?= number_format($produk['terjual']) ?> pcs</td>
                        <td><?= formatRupiah($produk['total']) ?></td>
                        <td>
                            <div style="background:#ecf0f1; border-radius:10px; overflow:hidden;">
                                <div style="background: linear-gradient(90deg, #667eea, #764ba2); width: <?= $persen ?>%; padding: 5px; color:white; text-align:center; font-size:12px;">
                                    <?= number_format($persen, 1) ?>%
                                </div>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($top_produk)): ?>
                    <tr>
                        <td colspan="5" style="text-align:center;">Belum ada data penjualan</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
// Data untuk grafik
const labels7Hari = <?= json_encode(array_column($chart_7_hari, 'tgl')) ?>;
const data7Hari = <?= json_encode(array_column($chart_7_hari, 'total')) ?>;

// Format tanggal untuk label
const formattedLabels = labels7Hari.map(date => {
    const d = new Date(date);
    return d.toLocaleDateString('id-ID', { weekday: 'short', day: 'numeric', month: 'short' });
});

// Grafik 7 Hari
<?php if (!empty($chart_7_hari)): ?>
const ctx1 = document.getElementById('trendChart').getContext('2d');
new Chart(ctx1, {
    type: 'line',
    data: {
        labels: formattedLabels,
        datasets: [{
            label: 'Penjualan (Rp)',
            data: data7Hari,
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
<?php endif; ?>

// Grafik Bulanan
const labelsBulan = <?= json_encode(array_map(function($item) {
    $bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    return $bulan[$item['bulan'] - 1] . ' ' . $item['tahun'];
}, $chart_12_bulan)) ?>;
const dataBulan = <?= json_encode(array_column($chart_12_bulan, 'total')) ?>;

<?php if (!empty($chart_12_bulan)): ?>
const ctx2 = document.getElementById('monthlyChart').getContext('2d');
new Chart(ctx2, {
    type: 'bar',
    data: {
        labels: labelsBulan,
        datasets: [{
            label: 'Penjualan (Rp)',
            data: dataBulan,
            backgroundColor: 'rgba(102, 126, 234, 0.8)',
            borderRadius: 8,
            borderWidth: 0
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
<?php endif; ?>

// Top 5 Produk
const productNames = <?= json_encode(array_column($top_produk, 'nama_barang')) ?>;
const productSales = <?= json_encode(array_column($top_produk, 'terjual')) ?>;

<?php if (!empty($top_produk)): ?>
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
<?php endif; ?>

// Kategori Penjualan
const kategoriNama = <?= json_encode(array_map(function($item) {
    return $item['kategori'] == 'display' ? '🏪 Display' : '📦 Simpanan';
}, $kategori_data)) ?>;
const kategoriTotal = <?= json_encode(array_column($kategori_data, 'total')) ?>;

<?php if (!empty($kategori_data)): ?>
const ctx4 = document.getElementById('categoryChart').getContext('2d');
new Chart(ctx4, {
    type: 'pie',
    data: {
        labels: kategoriNama,
        datasets: [{
            data: kategoriTotal,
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
                        return 'Rp ' + context.raw.toLocaleString('id-ID');
                    }
                }
            }
        }
    }
});
<?php endif; ?>

// Jam Sibuk
const jamLabels = <?= json_encode(array_map(function($item) {
    return $item['jam'] . ':00';
}, $jam_sibuk)) ?>;
const jamData = <?= json_encode(array_column($jam_sibuk, 'transaksi')) ?>;

<?php if (!empty($jam_sibuk)): ?>
const ctx5 = document.getElementById('hourlyChart').getContext('2d');
new Chart(ctx5, {
    type: 'line',
    data: {
        labels: jamLabels,
        datasets: [{
            label: 'Jumlah Transaksi',
            data: jamData,
            borderColor: '#f093fb',
            backgroundColor: 'rgba(240, 147, 251, 0.1)',
            borderWidth: 3,
            fill: true,
            tension: 0.4,
            pointBackgroundColor: '#f5576c',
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
        }
    }
});
<?php endif; ?>
</script>
</body>
</html>