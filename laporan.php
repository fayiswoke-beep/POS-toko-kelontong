<?php
require_once 'config.php';
session_start();

// Ambil parameter filter
$tanggal_awal = isset($_GET['tanggal_awal']) ? $_GET['tanggal_awal'] : date('Y-m-01');
$tanggal_akhir = isset($_GET['tanggal_akhir']) ? $_GET['tanggal_akhir'] : date('Y-m-d');

// Query laporan penjualan per hari
$query_harian = "SELECT 
                    DATE(tanggal) as tgl,
                    COUNT(*) as jumlah_transaksi,
                    SUM(total_belanja) as total_kotor,
                    SUM(diskon) as total_diskon,
                    SUM(total_setelah_diskon) as total_bersih,
                    SUM(bayar) as total_bayar,
                    SUM(kembali) as total_kembali
                  FROM transaksi 
                  WHERE DATE(tanggal) BETWEEN '$tanggal_awal' AND '$tanggal_akhir'
                  GROUP BY DATE(tanggal)
                  ORDER BY tgl DESC";

$result_harian = $conn->query($query_harian);
$laporan_harian = [];
$total_kotor = 0;
$total_diskon = 0;
$total_bersih = 0;
$total_transaksi = 0;

while ($row = $result_harian->fetch_assoc()) {
    $laporan_harian[] = $row;
    $total_kotor += $row['total_kotor'];
    $total_diskon += $row['total_diskon'];
    $total_bersih += $row['total_bersih'];
    $total_transaksi += $row['jumlah_transaksi'];
}

$rata_transaksi = $total_transaksi > 0 ? $total_bersih / $total_transaksi : 0;

// Query laporan penjualan per produk
$query_produk = "SELECT 
                    d.nama_barang,
                    d.barang_id,
                    SUM(d.qty) as total_terjual,
                    SUM(d.subtotal_setelah_diskon) as total_penjualan,
                    COUNT(DISTINCT d.no_invoice) as jumlah_transaksi,
                    AVG(d.harga_jual) as rata_harga
                 FROM detail_transaksi d
                 JOIN transaksi t ON d.no_invoice = t.no_invoice
                 WHERE DATE(t.tanggal) BETWEEN '$tanggal_awal' AND '$tanggal_akhir'
                 GROUP BY d.barang_id, d.nama_barang
                 ORDER BY total_terjual DESC
                 LIMIT 20";

$result_produk = $conn->query($query_produk);
$laporan_produk = [];
while ($row = $result_produk->fetch_assoc()) {
    $laporan_produk[] = $row;
}

// Hitung total item terjual
$total_item_terjual = 0;
foreach ($laporan_produk as $item) {
    $total_item_terjual += $item['total_terjual'];
}

// Top 5 produk untuk grafik
$top_produk = array_slice($laporan_produk, 0, 5);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Penjualan - POS Toko Kelontong</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .summary-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .card {
            background: white;
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }
        .card h3 {
            color: #7f8c8d;
            font-size: 0.9rem;
            margin-bottom: 10px;
        }
        .card .value {
            font-size: 1.8rem;
            font-weight: bold;
            color: #2c3e4e;
        }
        .card .value.income {
            color: #27ae60;
        }
        .card .value.discount {
            color: #e67e22;
        }
        .chart-container {
            background: white;
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .chart-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }
        .filter-section {
            background: white;
            padding: 15px;
            border-radius: 15px;
            margin-bottom: 20px;
            display: flex;
            gap: 15px;
            align-items: flex-end;
            flex-wrap: wrap;
        }
        .filter-group {
            display: flex;
            flex-direction: column;
        }
        .filter-group label {
            font-size: 0.8rem;
            margin-bottom: 5px;
        }
        .filter-group input {
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 8px;
        }
        .export-buttons {
            display: flex;
            gap: 10px;
            margin-left: auto;
        }
        .btn-export {
            background: #27ae60;
            padding: 8px 15px;
            font-size: 0.9rem;
            border: none;
            border-radius: 8px;
            color: white;
            cursor: pointer;
        }
        .btn-print {
            background: #3498db;
        }
        .btn-pdf {
            background: #e74c3c;
        }
        .btn-filter {
            background: #3498db;
            padding: 8px 15px;
            border: none;
            border-radius: 8px;
            color: white;
            cursor: pointer;
        }
        tfoot {
            background: #f8f9fa;
            font-weight: bold;
        }
        @media print {
            .filter-section, .export-buttons, .nav-buttons, .footer, .no-print {
                display: none;
            }
            .card, .chart-container, .table-container {
                break-inside: avoid;
                box-shadow: none;
                border: 1px solid #ddd;
            }
        }
        @media (max-width: 768px) {
            .chart-row {
                grid-template-columns: 1fr;
            }
            .filter-section {
                flex-direction: column;
                align-items: stretch;
            }
            .export-buttons {
                margin-left: 0;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
<div class="dashboard">
    <div class="header">
        <div class="logo">
            <h1>📊 Laporan Penjualan</h1>
            <p>Analisis & Rekap Penjualan Toko Kelontong</p>
        </div>
        <div class="nav-buttons">
            <a href="index.php" class="btn-nav">🛒 Kasir</a>
            <a href="jurnal_penjualan.php" class="btn-nav">📋 Jurnal</a>
            <a href="monitoring_stock.php" class="btn-nav">📦 Monitoring</a>
            <a href="manajemen_barang.php" class="btn-nav">🔧 Kelola</a>
            <a href="laporan.php" class="btn-nav">📊 Laporan</a>
        </div>
    </div>

    <!-- Filter Tanggal -->
    <div class="filter-section">
        <div class="filter-group">
            <label>📅 Tanggal Awal</label>
            <input type="date" id="tanggal_awal" value="<?= $tanggal_awal ?>">
        </div>
        <div class="filter-group">
            <label>📅 Tanggal Akhir</label>
            <input type="date" id="tanggal_akhir" value="<?= $tanggal_akhir ?>">
        </div>
        <div class="filter-group">
            <button id="filterBtn" class="btn-filter">🔍 Tampilkan</button>
        </div>
        <div class="export-buttons no-print">
            <button id="printBtn" class="btn-export btn-print">🖨️ Print</button>
            <button id="pdfBtn" class="btn-export btn-pdf">📄 Export PDF</button>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="summary-cards">
        <div class="card">
            <h3>💰 Total Pendapatan</h3>
            <div class="value income"><?= formatRupiah($total_bersih) ?></div>
        </div>
        <div class="card">
            <h3>📝 Total Transaksi</h3>
            <div class="value"><?= number_format($total_transaksi) ?>x</div>
        </div>
        <div class="card">
            <h3>💸 Total Diskon</h3>
            <div class="value discount"><?= formatRupiah($total_diskon) ?></div>
        </div>
        <div class="card">
            <h3>📊 Rata-rata Transaksi</h3>
            <div class="value"><?= formatRupiah($rata_transaksi) ?></div>
        </div>
        <div class="card">
            <h3>🏪 Total Item Terjual</h3>
            <div class="value"><?= number_format($total_item_terjual) ?> pcs</div>
        </div>
    </div>

    <!-- Grafik -->
    <div class="chart-row">
        <div class="chart-container">
            <h3>📈 Tren Penjualan Harian</h3>
            <canvas id="salesChart" height="200"></canvas>
        </div>
        <div class="chart-container">
            <h3>🏆 Top 5 Produk Terlaris</h3>
            <canvas id="topProductsChart" height="200"></canvas>
        </div>
    </div>

    <!-- Tabel Laporan Harian -->
    <div class="table-container">
        <h3>📅 Laporan Penjualan Harian</h3>
        <?php if (count($laporan_harian) > 0): ?>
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
                    <td><strong><?= date('d/m/Y', strtotime($row['tgl'])) ?></strong></td>
                    <td><?= number_format($row['jumlah_transaksi']) ?>x</td>
                    <td><?= formatRupiah($row['total_kotor']) ?></td>
                    <td style="color:green;"><?= formatRupiah($row['total_diskon']) ?></td>
                    <td><strong><?= formatRupiah($row['total_bersih']) ?></strong></td>
                    <td><?= formatRupiah($row['total_bersih'] / $row['jumlah_transaksi']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th>Total</th>
                    <th><?= number_format($total_transaksi) ?>x</th>
                    <th><?= formatRupiah($total_kotor) ?></th>
                    <th><?= formatRupiah($total_diskon) ?></th>
                    <th><?= formatRupiah($total_bersih) ?></th>
                    <th><?= formatRupiah($rata_transaksi) ?></th>
                </tr>
            </tfoot>
        </table>
        <?php else: ?>
            <p style="text-align:center; padding:20px;">Tidak ada data transaksi pada periode ini</p>
        <?php endif; ?>
    </div>

    <!-- Tabel Laporan Produk -->
    <div class="table-container" style="margin-top: 20px;">
        <h3>🏷️ Laporan Penjualan per Produk</h3>
        <?php if (count($laporan_produk) > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Nama Produk</th>
                    <th>Terjual</th>
                    <th>Jumlah Transaksi</th>
                    <th>Rata-rata Harga</th>
                    <th>Total Penjualan</th>
                    <th>Kontribusi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($laporan_produk as $row): ?>
                <?php $kontribusi = $total_bersih > 0 ? ($row['total_penjualan'] / $total_bersih) * 100 : 0; ?>
                <tr>
                    <td><strong><?= htmlspecialchars($row['nama_barang']) ?></strong></td>
                    <td><?= number_format($row['total_terjual']) ?> pcs</td>
                    <td><?= number_format($row['jumlah_transaksi']) ?>x</td>
                    <td><?= formatRupiah($row['rata_harga']) ?></td>
                    <td><?= formatRupiah($row['total_penjualan']) ?></td>
                    <td><?= number_format($kontribusi, 1) ?>%</td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
            <p style="text-align:center; padding:20px;">Tidak ada data penjualan pada periode ini</p>
        <?php endif; ?>
    </div>

    <div class="footer">
        <p>© 2024 Warung Kelontong POS - Laporan Penjualan</p>
        <p>Dicetak: <?= date('d/m/Y H:i:s') ?></p>
    </div>
</div>

<script>
// Grafik Penjualan Harian
<?php if (count($laporan_harian) > 0): ?>
const ctx1 = document.getElementById('salesChart').getContext('2d');
const labels = <?= json_encode(array_reverse(array_column($laporan_harian, 'tgl'))) ?>;
const dataPenjualan = <?= json_encode(array_reverse(array_column($laporan_harian, 'total_bersih'))) ?>;

new Chart(ctx1, {
    type: 'line',
    data: {
        labels: labels.map(function(d) {
            var date = new Date(d);
            return date.toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });
        }),
        datasets: [{
            label: 'Penjualan (Rp)',
            data: dataPenjualan,
            borderColor: '#27ae60',
            backgroundColor: 'rgba(39, 174, 96, 0.1)',
            fill: true,
            tension: 0.4
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { position: 'top' },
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

// Grafik Top 5 Produk
<?php if (count($top_produk) > 0): ?>
const ctx2 = document.getElementById('topProductsChart').getContext('2d');
const productNames = <?= json_encode(array_column($top_produk, 'nama_barang')) ?>;
const productSales = <?= json_encode(array_column($top_produk, 'total_terjual')) ?>;

new Chart(ctx2, {
    type: 'bar',
    data: {
        labels: productNames,
        datasets: [{
            label: 'Jumlah Terjual (pcs)',
            data: productSales,
            backgroundColor: '#3498db',
            borderRadius: 8
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { position: 'top' }
        }
    }
});
<?php endif; ?>

// Filter
document.getElementById('filterBtn')?.addEventListener('click', function() {
    var tglAwal = document.getElementById('tanggal_awal').value;
    var tglAkhir = document.getElementById('tanggal_akhir').value;
    window.location.href = 'laporan.php?tanggal_awal=' + tglAwal + '&tanggal_akhir=' + tglAkhir;
});

// Print
document.getElementById('printBtn')?.addEventListener('click', function() {
    window.print();
});

// Export PDF
document.getElementById('pdfBtn')?.addEventListener('click', function() {
    window.print();
});
</script>
</body>
</html>