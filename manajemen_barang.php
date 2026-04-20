<?php
require_once 'config.php';
session_start();

$result = $conn->query("SELECT * FROM barang ORDER BY kategori, nama_barang");
$barangList = [];
while ($row = $result->fetch_assoc()) {
    $barangList[] = $row;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Barang - POS Toko</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            font-family: 'Segoe UI', sans-serif;
            min-height: 100vh;
        }
        .dashboard-container { padding: 20px; max-width: 1200px; margin: 0 auto; }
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
        .form-card {
            background: white;
            border-radius: 20px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #2c3e4e;
        }
        .form-group input, .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 10px;
        }
        .btn-submit {
            background: linear-gradient(135deg, #27ae60 0%, #219a52 100%);
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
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
        .btn-edit {
            background: #3498db;
            color: white;
            padding: 5px 10px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        .btn-delete {
            background: #e74c3c;
            color: white;
            padding: 5px 10px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
        }
        .modal-content {
            background: white;
            margin: 5% auto;
            padding: 20px;
            width: 90%;
            max-width: 500px;
            border-radius: 20px;
        }
        .grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        @media (max-width: 768px) {
            .grid-2 { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<div class="dashboard-container">
    <div class="dashboard-header">
        <h1><i class="fas fa-edit"></i> Kelola Barang Super Keren</h1>
        <p>Tambah, edit, atau hapus data barang</p>
        <div class="nav-buttons">
            <a href="dashboard.php" class="btn-nav"><i class="fas fa-chart-line"></i> Dashboard</a>
            <a href="index.php" class="btn-nav"><i class="fas fa-cash-register"></i> Kasir</a>
            <a href="jurnal_penjualan.php" class="btn-nav"><i class="fas fa-book"></i> Jurnal</a>
            <a href="monitoring_stock.php" class="btn-nav"><i class="fas fa-boxes"></i> Monitoring</a>
            <a href="manajemen_barang.php" class="btn-nav"><i class="fas fa-edit"></i> Kelola</a>
            <a href="laporan.php" class="btn-nav"><i class="fas fa-file-alt"></i> Laporan</a>
        </div>
    </div>

    <div class="form-card">
        <h3><i class="fas fa-plus-circle"></i> Tambah Barang Baru</h3>
        <form action="proses.php?action=tambah_barang" method="POST">
            <div class="grid-2">
                <div class="form-group">
                    <label>Kode Barang</label>
                    <input type="text" name="kode_barang" required placeholder="Contoh: BRG001">
                </div>
                <div class="form-group">
                    <label>Nama Barang</label>
                    <input type="text" name="nama_barang" required>
                </div>
                <div class="form-group">
                    <label>Kategori</label>
                    <select name="kategori" required>
                        <option value="display">🏪 Barang Display (Eceran)</option>
                        <option value="simpanan">📦 Barang Simpanan (Grosir)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Harga Beli</label>
                    <input type="number" name="harga_beli" required>
                </div>
                <div class="form-group">
                    <label>Harga Jual</label>
                    <input type="number" name="harga_jual" required>
                </div>
                <div class="form-group">
                    <label>Stok Awal</label>
                    <input type="number" name="stok" required>
                </div>
            </div>
            <button type="submit" class="btn-submit"><i class="fas fa-save"></i> Simpan Barang</button>
        </form>
    </div>

    <div class="table-card">
        <h3><i class="fas fa-list"></i> Daftar Semua Barang</h3>
        <div style="overflow-x: auto;">
        <table>
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Barang</th>
                    <th>Kategori</th>
                    <th>Harga Beli</th>
                    <th>Harga Jual</th>
                    <th>Stok</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($barangList as $barang): ?>
                <tr>
                    <td><?= htmlspecialchars($barang['kode_barang']) ?></td>
                    <td><strong><?= htmlspecialchars($barang['nama_barang']) ?></strong></td>
                    <td><?= $barang['kategori'] == 'display' ? '🏪 Display' : '📦 Simpanan' ?></td>
                    <td><?= formatRupiah($barang['harga_beli']) ?></td>
                    <td><?= formatRupiah($barang['harga_jual']) ?></td>
                    <td><span style="font-size:18px; font-weight:bold;"><?= $barang['stok'] ?></span></td>
                    <td>
                        <button class="btn-edit" onclick="editBarang(<?= htmlspecialchars(json_encode($barang)) ?>)"><i class="fas fa-edit"></i> Edit</button>
                        <button class="btn-delete" onclick="if(confirm('Yakin hapus?')) location.href='proses.php?action=hapus_barang&id=<?= $barang['id'] ?>'"><i class="fas fa-trash"></i> Hapus</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>

<div id="editModal" class="modal">
    <div class="modal-content">
        <h3><i class="fas fa-edit"></i> Edit Barang</h3>
        <form id="editForm" action="proses.php?action=edit_barang" method="POST">
            <input type="hidden" name="id" id="edit_id">
            <div class="form-group">
                <label>Kode Barang</label>
                <input type="text" name="kode_barang" id="edit_kode" required>
            </div>
            <div class="form-group">
                <label>Nama Barang</label>
                <input type="text" name="nama_barang" id="edit_nama" required>
            </div>
            <div class="form-group">
                <label>Kategori</label>
                <select name="kategori" id="edit_kategori" required>
                    <option value="display">Barang Display</option>
                    <option value="simpanan">Barang Simpanan</option>
                </select>
            </div>
            <div class="form-group">
                <label>Harga Beli</label>
                <input type="number" name="harga_beli" id="edit_harga_beli" required>
            </div>
            <div class="form-group">
                <label>Harga Jual</label>
                <input type="number" name="harga_jual" id="edit_harga_jual" required>
            </div>
            <div class="form-group">
                <label>Stok</label>
                <input type="number" name="stok" id="edit_stok" required>
            </div>
            <button type="submit" class="btn-submit"><i class="fas fa-save"></i> Update</button>
            <button type="button" onclick="closeModal()" style="background:#95a5a6; padding:10px 20px; border:none; border-radius:10px; cursor:pointer;">Batal</button>
        </form>
    </div>
</div>

<script>
function editBarang(barang) {
    document.getElementById('edit_id').value = barang.id;
    document.getElementById('edit_kode').value = barang.kode_barang;
    document.getElementById('edit_nama').value = barang.nama_barang;
    document.getElementById('edit_kategori').value = barang.kategori;
    document.getElementById('edit_harga_beli').value = barang.harga_beli;
    document.getElementById('edit_harga_jual').value = barang.harga_jual;
    document.getElementById('edit_stok').value = barang.stok;
    document.getElementById('editModal').style.display = 'block';
}

function closeModal() {
    document.getElementById('editModal').style.display = 'none';
}

window.onclick = function(event) {
    if (event.target == document.getElementById('editModal')) {
        closeModal();
    }
}
</script>
</body>
</html>