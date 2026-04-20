<?php
require_once 'config.php';

$noInvoice = $_GET['invoice'] ?? '';
if (!$noInvoice) {
    die('No invoice tidak ditemukan');
}

// Ambil data transaksi
$stmt = $conn->prepare("SELECT * FROM transaksi WHERE no_invoice = ?");
$stmt->bind_param("s", $noInvoice);
$stmt->execute();
$transaksi = $stmt->get_result()->fetch_assoc();
$stmt->close();

$stmt = $conn->prepare("SELECT * FROM detail_transaksi WHERE no_invoice = ?");
$stmt->bind_param("s", $noInvoice);
$stmt->execute();
$details = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Gunakan HTML2PDF atau DOMPDF (sederhana pakai HTML + CSS print)
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Struk - <?= $noInvoice ?></title>
    <style>
        body {
            font-family: monospace;
            font-size: 12px;
            margin: 0;
            padding: 20px;
        }
        .struk {
            width: 80mm;
            margin: 0 auto;
            padding: 10px;
            border: 1px solid #ccc;
        }
        .header {
            text-align: center;
            border-bottom: 1px dashed #000;
            margin-bottom: 10px;
        }
        .item {
            margin: 5px 0;
        }
        .item-name {
            font-size: 11px;
        }
        .item-line {
            display: flex;
            justify-content: space-between;
        }
        .total {
            border-top: 1px dashed #000;
            margin-top: 10px;
            padding-top: 5px;
        }
        .footer {
            text-align: center;
            margin-top: 15px;
            font-size: 10px;
        }
        @media print {
            body {
                margin: 0;
                padding: 0;
            }
            .no-print {
                display: none;
            }
        }
        button {
            background: #27ae60;
            color: white;
            border: none;
            padding: 10px 20px;
            margin: 10px;
            cursor: pointer;
            border-radius: 5px;
        }
    </style>
</head>
<body>
<div class="struk">
    <div class="header">
        <h3>WARUNG KELONTONG POS</h3>
        <p><?= date('d/m/Y H:i', strtotime($transaksi['tanggal'])) ?></p>
        <p>Invoice: <?= $noInvoice ?></p>
    </div>
    
    <div class="items">
        <?php foreach ($details as $item): ?>
        <div class="item">
            <div class="item-name"><?= htmlspecialchars($item['nama_barang']) ?></div>
            <div class="item-line">
                <span><?= $item['qty'] ?> x <?= number_format($item['harga_jual'], 0, ',', '.') ?></span>
                <span><?= number_format($item['subtotal_setelah_diskon'], 0, ',', '.') ?></span>
            </div>
            <?php if ($item['diskon_item'] > 0): ?>
            <div style="color:green; font-size:10px;">Diskon item: <?= $item['diskon_item'] ?>%</div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>
    
    <div class="total">
        <div class="item-line">
            <strong>Subtotal:</strong>
            <strong><?= number_format($transaksi['total_belanja'], 0, ',', '.') ?></strong>
        </div>
        <?php if ($transaksi['diskon'] > 0): ?>
        <div class="item-line" style="color:green;">
            <span>Diskon:</span>
            <span>- <?= number_format($transaksi['diskon'], 0, ',', '.') ?></span>
        </div>
        <?php endif; ?>
        <div class="item-line" style="font-size:14px; margin-top:5px;">
            <strong>TOTAL:</strong>
            <strong><?= number_format($transaksi['total_setelah_diskon'], 0, ',', '.') ?></strong>
        </div>
        <div class="item-line">
            <span>Bayar:</span>
            <span><?= number_format($transaksi['bayar'], 0, ',', '.') ?></span>
        </div>
        <div class="item-line">
            <span>Kembali:</span>
            <span><?= number_format($transaksi['kembali'], 0, ',', '.') ?></span>
        </div>
    </div>
    
    <div class="footer">
        <p>Terima Kasih<br>Selamat Belanja Kembali</p>
    </div>
</div>

<div style="text-align: center;" class="no-print">
    <button onclick="window.print()">🖨️ Cetak Struk</button>
    <button onclick="window.close()">❌ Tutup</button>
</div>

<script>
    // Auto print saat halaman terbuka
    window.onload = function() {
        setTimeout(function() {
            window.print();
        }, 500);
    }
</script>
</body>
</html>