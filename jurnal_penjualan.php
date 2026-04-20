<?php
require_once 'config.php';
session_start();

$tanggal_awal = isset($_GET['tanggal_awal']) ? $_GET['tanggal_awal'] : date('Y-m-01');
$tanggal_akhir = isset($_GET['tanggal_akhir']) ? $_GET['tanggal_akhir'] : date('Y-m-d');

$query = "SELECT t.*, COUNT(d.id) as total_item 
          FROM transaksi t 
          LEFT JOIN detail_transaksi d ON t.no_invoice = d.no_invoice 
          WHERE DATE(t.tanggal) BETWEEN '$tanggal_awal' AND '$tanggal_akhir'
          GROUP BY t.id 
          ORDER BY t.tanggal DESC";
$result = $conn->query($query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jurnal Penjualan - POS Toko</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            font-family: 'Segoe UI', sans-serif;
            min-height: 100vh;
        }
        .dashboard-container { padding: 20px; max-width: 1400px; margin: 0 auto; }
        .dashboard-header {
            background: rgba(255,255,255,0.95);
            border-radius: 20px;
            padding: 20px 30px;
            margin-bottom: 30px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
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
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .filter-box {
            background: white;
            border-radius: 20px;
            padding: 20px;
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
            font-size: 12px;
            margin-bottom: 5px;
            color: #7f8c8d;
        }
        .filter-group input {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 10px;
        }
        .table-card {
            background: white;
            border-radius: 20px;
            padding: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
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
        .invoice-row {
            cursor: pointer;
            transition: 0.3s;
        }
        .invoice-row:hover {
            background: #f8f9fa;
        }
        .detail-row {
            background: #fef9e8;
        }
        .detail-items {
            padding: 15px;
        }
        .btn-filter {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
        }
        @media (max-width: 768px) {
            .filter-box { flex-direction: column; align-items: stretch; }
        }
    </style>
</head>
<body>
<div class="dashboard-container">
    <div class="dashboard-header">
        <h1><i class="fas fa-book"></i> Jurnal Penjualan Super Keren</h1>
        <p>Riwayat transaksi lengkap dengan detail item</p>
        <div class="nav-buttons">
            <a href="dashboard.php" class="btn-nav"><i class="fas fa-chart-line"></i> Dashboard</a>
            <a href="index.php" class="btn-nav"><i class="fas fa-cash-register"></i> Kasir</a>
            <a href="jurnal_penjualan.php" class="btn-nav"><i class="fas fa-book"></i> Jurnal</a>
            <a href="monitoring_stock.php" class="btn-nav"><i class="fas fa-boxes"></i> Monitoring</a>
            <a href="manajemen_barang.php" class="btn-nav"><i class="fas fa-edit"></i> Kelola</a>
            <a href="laporan.php" class="btn-nav"><i class="fas fa-file-alt"></i> Laporan</a>
        </div>
    </div>

    <div class="filter-box">
        <div class="filter-group">
            <label><i class="fas fa-calendar"></i> Tanggal Awal</label>
            <input type="date" id="tgl_awal" value="<?= $tanggal_awal ?>">
        </div>
        <div class="filter-group">
            <label><i class="fas fa-calendar"></i> Tanggal Akhir</label>
            <input type="date" id="tgl_akhir" value="<?= $tanggal_akhir ?>">
        </div>
        <button class="btn-filter" onclick="filterData()"><i class="fas fa-search"></i> Tampilkan</button>
        <button class="btn-filter" onclick="window.print()" style="background: linear-gradient(135deg, #27ae60, #219a52);"><i class="fas fa-print"></i> Cetak</button>
    </div>

    <div class="table-card">
        <h3><i class="fas fa-list"></i> Daftar Transaksi</h3>
        <div style="overflow-x: auto;">
        <table>
            <thead>
                <tr>
                    <th>No. Invoice</th>
                    <th>Tanggal</th>
                    <th>Total Item</th>
                    <th>Subtotal</th>
                    <th>Diskon</th>
                    <th>Total Bayar</th>
                    <th>Bayar</th>
                    <th>Kembali</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                <tr class="invoice-row" data-invoice="<?= $row['no_invoice'] ?>" onclick="toggleDetail('<?= $row['no_invoice'] ?>')">
                    <td><strong><i class="fas fa-receipt"></i> <?= $row['no_invoice'] ?></strong></td>
                    <td><i class="far fa-calendar-alt"></i> <?= date('d/m/Y H:i', strtotime($row['tanggal'])) ?></td>
                    <td><?= $row['total_item'] ?? 0 ?> item</td>
                    <td><?= formatRupiah($row['total_belanja']) ?></td>
                    <td style="color:green;"><?= formatRupiah($row['diskon'] ?? 0) ?></td>
                    <td><strong><?= formatRupiah($row['total_setelah_diskon'] ?? $row['total_belanja']) ?></strong></td>
                    <td><?= formatRupiah($row['bayar']) ?></td>
                    <td><?= formatRupiah($row['kembali']) ?></td>
                </tr>
                <tr class="detail-row" id="detail-<?= $row['no_invoice'] ?>" style="display:none;">
                    <td colspan="8">
                        <div class="detail-items" id="items-<?= $row['no_invoice'] ?>">
                            <i class="fas fa-spinner fa-spin"></i> Loading detail...
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>

<script>
function toggleDetail(invoice) {
    const detailRow = document.getElementById(`detail-${invoice}`);
    const itemsDiv = document.getElementById(`items-${invoice}`);
    
    if (detailRow.style.display === 'none') {
        if (itemsDiv.innerHTML.includes('Loading')) {
            fetch(`proses.php?action=get_detail_items&invoice=${invoice}`)
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        itemsDiv.innerHTML = `
                            <h4><i class="fas fa-box"></i> Detail Item:</h4>
                            ${data.items.map(item => `
                                <div style="display:flex; justify-content:space-between; padding:8px; border-bottom:1px solid #eee;">
                                    <span><strong>${item.nama_barang}</strong></span>
                                    <span>${item.qty} x ${formatNumber(item.harga_jual)}</span>
                                    <span><strong>${formatNumber(item.subtotal_setelah_diskon || item.subtotal)}</strong></span>
                                </div>
                            `).join('')}
                        `;
                    }
                });
        }
        detailRow.style.display = 'table-row';
    } else {
        detailRow.style.display = 'none';
    }
}

function formatNumber(num) {
    return 'Rp ' + num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
}

function filterData() {
    const tglAwal = document.getElementById('tgl_awal').value;
    const tglAkhir = document.getElementById('tgl_akhir').value;
    window.location.href = `jurnal_penjualan.php?tanggal_awal=${tglAwal}&tanggal_akhir=${tglAkhir}`;
}
</script>
</body>
</html>