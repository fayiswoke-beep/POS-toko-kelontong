<?php
require_once 'config.php';

$type = $_GET['type'] ?? 'jurnal';
$tgl_awal = $_GET['tgl_awal'] ?? date('Y-m-01');
$tgl_akhir = $_GET['tgl_akhir'] ?? date('Y-m-d');

if ($type == 'jurnal') {
    $stmt = $conn->prepare("SELECT t.*, COUNT(d.id) as total_item FROM transaksi t LEFT JOIN detail_transaksi d ON t.no_invoice = d.no_invoice WHERE DATE(t.tanggal) BETWEEN ? AND ? GROUP BY t.id ORDER BY t.tanggal DESC");
    $stmt->bind_param("ss", $tgl_awal, $tgl_akhir);
    $stmt->execute();
    $transaksi = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    
    // Hitung total
    $totalPendapatan = array_sum(array_column($transaksi, 'total_setelah_diskon'));
    $totalDiskon = array_sum(array_column($transaksi, 'diskon'));
} else {
    // Laporan stok
    $stmt = $conn->prepare("SELECT * FROM barang ORDER BY kategori, nama_barang");
    $stmt->execute();
    $barang = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan <?= $type == 'jurnal' ? 'Penjualan' : 'Stok' ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        th {
            background: #34495e;
            color: white;
        }
        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 12px;
        }
        .total {
            margin-top: 20px;
            font-size: 14px;
            font-weight: bold;
        }
        @media print {
            body {
                margin: 0;
                padding: 10px;
            }
        }
    </style>
</head>
<body>
<div class="header">
    <h2>WARUNG KELONTONG POS</h2>
    <h3>Laporan <?= $type == 'jurnal' ? 'Penjualan' : 'Stok Barang' ?></h3>
    <p>Periode: <?= date('d/m/Y', strtotime($tgl_awal)) ?> - <?= date('d/m/Y', strtotime($tgl_akhir)) ?></p>
    <p>Tanggal Cetak: <?= date('d/m/Y H:i:s') ?></p>
</div>

<?php if ($type == 'jurnal'): ?>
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
            </tr>
        </thead>
        <tbody>
            <?php foreach ($transaksi as $trx): ?>
            <tr>
                <td><?= $trx['no_invoice'] ?></td>
                <td><?= date('d/m/Y H:i', strtotime($trx['tanggal'])) ?></td>
                <td><?= $trx['total_item'] ?? 0 ?> item</td>
                <td><?= number_format($trx['total_belanja'], 0, ',', '.') ?></td>
                <td><?= number_format($trx['diskon'], 0, ',', '.') ?></td>
                <td><strong><?= number_format($trx['total_setelah_diskon'], 0, ',', '.') ?></strong></td>
                <td><?= number_format($trx['bayar'], 0, ',', '.') ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <div class="total">
        <p>Total Pendapatan: Rp <?= number_format($totalPendapatan, 0, ',', '.') ?></p>
        <p>Total Diskon Diberikan: Rp <?= number_format($totalDiskon, 0, ',', '.') ?></p>
        <p>Jumlah Transaksi: <?= count($transaksi) ?>x</p>
    </div>
<?php else: ?>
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
            </tr>
        </thead>
        <tbody>
            <?php foreach ($barang as $item): ?>
            <?php 
                $status = '';
                if ($item['stok'] <= 0) $status = 'Habis';
                elseif ($item['stok'] <= $item['minimal_stok']) $status = 'Menipis';
                else $status = 'Normal';
            ?>
            <tr>
                <td><?= $item['kode_barang'] ?></td>
                <td><?= htmlspecialchars($item['nama_barang']) ?></td>
                <td><?= $item['kategori'] == 'display' ? 'Display' : 'Simpanan' ?></td>
                <td><?= number_format($item['harga_jual'], 0, ',', '.') ?></td>
                <td><?= $item['stok'] ?></td>
                <td><?= $item['minimal_stok'] ?></td>
                <td><?= $status ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<div class="footer">
    <p>Dicetak dari Sistem POS Warung Kelontong</p>
</div>

<script>
    window.onload = function() {
        window.print();
    }
</script>
</body>
</html>