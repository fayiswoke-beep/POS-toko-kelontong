<?php
require_once 'config.php';

// Ambil parameter filter
$tanggal_awal = isset($_GET['tanggal_awal']) ? $_GET['tanggal_awal'] : date('Y-m-01');
$tanggal_akhir = isset($_GET['tanggal_akhir']) ? $_GET['tanggal_akhir'] : date('Y-m-d');
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Penjualan - POS Toko</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .filter-box {
            background: white;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
            align-items: flex-end;
            flex-wrap: wrap;
        }
        .filter-group {
            display: flex;
            flex-direction: column;
        }
        .filter-group label {
            font-size: 12px;
            margin-bottom: 5px;
        }
        .filter-group input {
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        .btn-filter {
            background: #3498db;
            color: white;
            padding: 8px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        .summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        .summary-card {
            background: white;
            padding: 15px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .summary-card h3 {
            font-size: 14px;
            color: #666;
            margin-bottom: 10px;
        }
        .summary-card .value {
            font-size: 24px;
            font-weight: bold;
            color: #27ae60;
        }
        .table-container {
            background: white;
            border-radius: 10px;
            padding: 15px;
            overflow-x: auto;
            margin-bottom: 20px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 10px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background: #34495e;
            color: white;
        }
        tr:hover {
            background: #f5f5f5;
        }
        .footer {
            text-align: center;
            margin-top: 20px;
            color: #666;
            font-size: 12px;
        }
    </style>
</head>
<body>
<div class="dashboard">
    <div class="header">
        <div class="logo">
            <h1>📊 Laporan Penjualan</h1>
            <p>Rekap Penjualan Toko Kelontong</p>
        </div>
        <div class="nav-buttons">
            <a href="index.php" class="btn-nav">🛒 Kasir</a>
            <a href="jurnal_penjualan.php" class="btn-nav">📋 Jurnal</a>
            <a href="monitoring_stock.php" class="btn-nav">📦 Monitoring</a>
            <a href="manajemen_barang.php" class="btn-nav">🔧 Kelola</a>
            <a href="laporan.php" class="btn-nav">📊 Laporan</a>
        </div>
    </div>

    <!-- Filter -->
    <div class="filter-box">
        <div class="filter-group">
            <label>Tanggal Awal</label>
            <input type="date" id="tgl_awal" value="<?= $tanggal_awal ?>">
        </div>
        <div class="filter-group">
            <label>Tanggal Akhir</label>
            <input type="date" id="tgl_akhir" value="<?= $tanggal_akhir ?>">
        </div>
        <button class="btn-filter" onclick="filterLaporan()">Tampilkan</button>
        <button class="btn-filter" onclick="window.print()" style="background:#27ae60;">🖨️ Cetak</button>
    </div>

    <?php
    // Ambil data transaksi
    $query = "SELECT 
                DATE(tanggal) as tgl,
                COUNT(*) as jml_transaksi,
                SUM(total_belanja) as total_kotor,
                SUM(diskon) as total_diskon,
                SUM(total_setelah_diskon) as total_bersih
              FROM transaksi 
              WHERE DATE(tanggal) BETWEEN '$tanggal_awal' AND '$tanggal_akhir'
              GROUP BY DATE(tanggal)
              ORDER BY tgl DESC";
    
    $result = $conn->query($query);
    
    // Hitung total keseluruhan
    $total_keseluruhan = 0;
    $total_diskon_keseluruhan = 0;
    $total_transaksi = 0;
    
    while ($row = $result->fetch_assoc()) {
        $total_keseluruhan += $row['total_bersih'];
        $total_diskon_keseluruhan += $row['total_diskon'];
        $total_transaksi += $row['jml_transaksi'];
    }
    
    // Reset result pointer
    $result->data_seek(0);
    ?>

    <!-- Summary Cards -->
    <div class="summary">
        <div class="summary-card">
            <h3>💰 Total Pendapatan</h3>
            <div class="value"><?= formatRupiah($total_keseluruhan) ?></div>
        </div>
        <div class="summary-card">
            <h3>📝 Total Transaksi</h3>
            <div class="value"><?= number_format($total_transaksi) ?>x</div>
        </div>
        <div class="summary-card">
            <h3>💸 Total Diskon</h3>
            <div class="value"><?= formatRupiah($total_diskon_keseluruhan) ?></div>
        </div>
        <div class="summary-card">
            <h3>📊 Rata-rata Transaksi</h3>
            <div class="value"><?= $total_transaksi > 0 ? formatRupiah($total_keseluruhan / $total_transaksi) : 'Rp 0' ?></div>
        </div>
    </div>

    <!-- Tabel Laporan Harian -->
    <div class="table-container">
        <h3>Laporan Penjualan Harian</h3>
        <?php if ($result->num_rows > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Transaksi</th>
                    <th>Total Kotor</th>
                    <th>Diskon</th>
                    <th>Total Bersih</th>
                    <th>Rata-rata</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= date('d/m/Y', strtotime($row['tgl'])) ?></td>
                    <td><?= number_format($row['jml_transaksi']) ?>x</td>
                    <td><?= formatRupiah($row['total_kotor']) ?></td>
                    <td style="color:green;"><?= formatRupiah($row['total_diskon']) ?></td>
                    <td><strong><?= formatRupiah($row['total_bersih']) ?></strong></td>
                    <td><?= formatRupiah($row['total_bersih'] / $row['jml_transaksi']) ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        <?php else: ?>
        <p style="text-align:center; padding:20px;">Belum ada data transaksi pada periode <?= date('d/m/Y', strtotime($tanggal_awal)) ?> - <?= date('d/m/Y', strtotime($tanggal_akhir)) ?></p>
        <?php endif; ?>
    </div>

    <!-- Laporan Per Produk -->
    <div class="table-container">
        <h3>Laporan Penjualan Per Produk</h3>
        <?php
        $query_produk = "SELECT 
                            nama_barang,
                            SUM(qty) as total_terjual,
                            SUM(subtotal_setelah_diskon) as total_penjualan,
                            COUNT(DISTINCT no_invoice) as jml_transaksi
                          FROM detail_transaksi d
                          JOIN transaksi t ON d.no_invoice = t.no_invoice
                          WHERE DATE(t.tanggal) BETWEEN '$tanggal_awal' AND '$tanggal_akhir'
                          GROUP BY nama_barang
                          ORDER BY total_terjual DESC
                          LIMIT 20";
        
        $result_produk = $conn->query($query_produk);
        ?>
        
        <?php if ($result_produk->num_rows > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Nama Produk</th>
                    <th>Terjual</th>
                    <th>Transaksi</th>
                    <th>Total Penjualan</th>
                    <th>Kontribusi</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $result_produk->fetch_assoc()): ?>
                <?php $kontribusi = $total_keseluruhan > 0 ? ($row['total_penjualan'] / $total_keseluruhan) * 100 : 0; ?>
                <tr>
                    <td><strong><?= htmlspecialchars($row['nama_barang']) ?></strong></td>
                    <td><?= number_format($row['total_terjual']) ?> pcs</td>
                    <td><?= number_format($row['jml_transaksi']) ?>x</td>
                    <td><?= formatRupiah($row['total_penjualan']) ?></td>
                    <td><?= number_format($kontribusi, 1) ?>%</td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        <?php else: ?>
        <p style="text-align:center; padding:20px;">Belum ada data penjualan produk</p>
        <?php endif; ?>
    </div>

    <div class="footer">
        <p>Dicetak: <?= date('d/m/Y H:i:s') ?></p>
        <p>© Warung Kelontong POS</p>
    </div>
</div>

<script>
function filterLaporan() {
    var tglAwal = document.getElementById('tgl_awal').value;
    var tglAkhir = document.getElementById('tgl_akhir').value;
    window.location.href = 'laporan.php?tanggal_awal=' + tglAwal + '&tanggal_akhir=' + tglAkhir;
}
</script>
</body>
</html>