<?php
require_once 'config.php';
session_start();

// Ambil parameter filter
$tanggal_awal = $_GET['tanggal_awal'] ?? date('Y-m-01');
$tanggal_akhir = $_GET['tanggal_akhir'] ?? date('Y-m-d');

// Query dengan filter tanggal
$query = "SELECT t.*, COUNT(d.id) as total_item 
          FROM transaksi t 
          LEFT JOIN detail_transaksi d ON t.no_invoice = d.no_invoice 
          WHERE DATE(t.tanggal) BETWEEN ? AND ?
          GROUP BY t.id 
          ORDER BY t.tanggal DESC";

$stmt = $conn->prepare($query);
$stmt->bind_param("ss", $tanggal_awal, $tanggal_akhir);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jurnal Penjualan - POS Toko</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .filter-form {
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
        .detail-row {
            background: #f9f9f9;
            padding: 10px;
            margin: 5px 0;
            border-radius: 8px;
        }
        .invoice-row {
            cursor: pointer;
        }
        .invoice-row:hover {
            background: #ecf0f1;
        }
        .detail-items {
            display: none;
            padding: 10px;
            background: #fff8e7;
            margin: 5px 0;
            border-radius: 8px;
        }
        .detail-items.show {
            display: block;
        }
    </style>
</head>
<body>
<div class="dashboard">
    <div class="header">
        <div class="logo">
            <h1>📋 Jurnal Penjualan</h1>
            <p>Riwayat Transaksi Lengkap dengan Detail Item</p>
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
    <div class="filter-form">
        <div class="filter-group">
            <label>Tanggal Awal</label>
            <input type="date" id="tanggal_awal" value="<?= $tanggal_awal ?>">
        </div>
        <div class="filter-group">
            <label>Tanggal Akhir</label>
            <input type="date" id="tanggal_akhir" value="<?= $tanggal_akhir ?>">
        </div>
        <div class="filter-group">
            <button id="filterBtn" style="background:#3498db;">🔍 Tampilkan</button>
        </div>
        <div class="filter-group">
            <button id="cetakPdfBtn" style="background:#e74c3c;">📄 Cetak PDF</button>
        </div>
    </div>

    <!-- Tabel Jurnal -->
    <div class="table-container">
        <h3>Daftar Transaksi</h3>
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
            <tbody id="jurnalBody">
                <?php while ($row = $result->fetch_assoc()): ?>
                <tr class="invoice-row" data-invoice="<?= $row['no_invoice'] ?>">
                    <td><strong><?= $row['no_invoice'] ?></strong></td>
                    <td><?= date('d/m/Y H:i', strtotime($row['tanggal'])) ?></td>
                    <td><?= $row['total_item'] ?? 0 ?> item</td>
                    <td><?= number_format($row['total_belanja'], 0, ',', '.') ?></td>
                    <td style="color:green;"><?= number_format($row['diskon'], 0, ',', '.') ?></td>
                    <td><strong><?= number_format($row['total_setelah_diskon'], 0, ',', '.') ?></strong></td>
                    <td><?= number_format($row['bayar'], 0, ',', '.') ?></td>
                    <td><?= number_format($row['kembali'], 0, ',', '.') ?></td>
                </tr>
                <tr class="detail-row" id="detail-<?= $row['no_invoice'] ?>" style="display:none;">
                    <td colspan="8">
                        <div class="detail-items">
                            <strong>Detail Item:</strong>
                            <div id="items-<?= $row['no_invoice'] ?>">Loading...</div>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
// Toggle detail transaksi
document.querySelectorAll('.invoice-row').forEach(row => {
    row.addEventListener('click', async function() {
        const invoice = this.dataset.invoice;
        const detailRow = document.getElementById(`detail-${invoice}`);
        const itemsDiv = document.getElementById(`items-${invoice}`);
        
        if (detailRow.style.display === 'none') {
            // Load detail items via AJAX
            if (itemsDiv.innerHTML === 'Loading...') {
                const response = await fetch(`proses.php?action=get_detail_items&invoice=${invoice}`);
                const data = await response.json();
                if (data.success) {
                    itemsDiv.innerHTML = data.items.map(item => `
                        <div style="display:flex; justify-content:space-between; margin:5px 0;">
                            <span>${item.nama_barang}</span>
                            <span>${item.qty} x ${formatNumber(item.harga_jual)}</span>
                            <span>${formatNumber(item.subtotal_setelah_diskon)}</span>
                            ${item.diskon_item > 0 ? `<span style="color:green;">diskon ${item.diskon_item}%</span>` : ''}
                        </div>
                    `).join('');
                }
            }
            detailRow.style.display = 'table-row';
        } else {
            detailRow.style.display = 'none';
        }
    });
});

function formatNumber(num) {
    return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
}

// Filter
document.getElementById('filterBtn')?.addEventListener('click', () => {
    const tglAwal = document.getElementById('tanggal_awal').value;
    const tglAkhir = document.getElementById('tanggal_akhir').value;
    window.location.href = `jurnal_penjualan.php?tanggal_awal=${tglAwal}&tanggal_akhir=${tglAkhir}`;
});

// Cetak PDF
document.getElementById('cetakPdfBtn')?.addEventListener('click', () => {
    const tglAwal = document.getElementById('tanggal_awal').value;
    const tglAkhir = document.getElementById('tanggal_akhir').value;
    window.open(`cetak_laporan.php?type=jurnal&tgl_awal=${tglAwal}&tgl_akhir=${tglAkhir}`, '_blank');
});
</script>
</body>
</html>