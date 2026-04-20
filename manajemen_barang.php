<?php
require_once 'config.php';
session_start();

// Ambil semua data barang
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
    <title>Manajemen Barang - POS Toko</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .form-container {
            background: white;
            padding: 20px;
            border-radius: 20px;
            margin-bottom: 20px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        .form-group input, .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 8px;
        }
        .btn-submit {
            background: #27ae60;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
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
        .alert {
            padding: 10px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .alert-success {
            background: #d4edda;
            color: #155724;
        }
        .alert-error {
            background: #f8d7da;
            color: #721c24;
        }
    </style>
</head>
<body>
<div class="dashboard">
    <div class="header">
        <div class="logo">
            <h1>📦 Manajemen Barang</h1>
            <p>Tambah / Edit / Hapus Barang</p>
        </div>
        <div class="nav-buttons">
            <a href="index.php" class="btn-nav">🛒 Kasir</a>
            <a href="manajemen_barang.php" class="btn-nav">📦 Manajemen Barang</a>
            <a href="laporan.php" class="btn-nav">📊 Laporan</a>
        </div>
    </div>

    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success">
            <?php 
                if ($_GET['success'] == 1) echo "✅ Barang berhasil ditambahkan!";
                if ($_GET['success'] == 2) echo "✅ Barang berhasil diupdate!";
                if ($_GET['success'] == 3) echo "✅ Barang berhasil dihapus!";
            ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['error'])): ?>
        <div class="alert alert-error">
            <?php 
                if ($_GET['error'] == 1) echo "❌ Gagal menambahkan barang!";
                if ($_GET['error'] == 2) echo "❌ Gagal mengupdate barang!";
                if ($_GET['error'] == 3) echo "❌ Gagal menghapus barang!";
            ?>
        </div>
    <?php endif; ?>

    <!-- Form Tambah Barang -->
    <div class="form-container">
        <h3>Tambah Barang Baru</h3>
        <form action="proses.php?action=tambah_barang" method="POST">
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
                    <option value="display">Barang Display (Eceran)</option>
                    <option value="simpanan">Barang Simpanan (Grosir)</option>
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
            <button type="submit" class="btn-submit">➕ Tambah Barang</button>
        </form>
    </div>

    <!-- Tabel Daftar Barang -->
    <div class="table-container">
        <h3>Daftar Semua Barang</h3>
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
                    <td><?= htmlspecialchars($barang['nama_barang']) ?></td>
                    <td><?= $barang['kategori'] == 'display' ? '🏪 Display' : '📦 Simpanan' ?></td>
                    <td><?= formatRupiah($barang['harga_beli']) ?></td>
                    <td><?= formatRupiah($barang['harga_jual']) ?></td>
                    <td><?= $barang['stok'] ?></td>
                    <td>
                        <button class="btn-edit" onclick="editBarang(<?= htmlspecialchars(json_encode($barang)) ?>)">✏️ Edit</button>
                        <button class="btn-delete" onclick="if(confirm('Yakin hapus?')) location.href='proses.php?action=hapus_barang&id=<?= $barang['id'] ?>'">🗑️ Hapus</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Edit -->
<div id="editModal" class="modal">
    <div class="modal-content">
        <h3>Edit Barang</h3>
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
            <button type="submit" class="btn-submit">💾 Update</button>
            <button type="button" onclick="closeModal()" style="background:#95a5a6;">Batal</button>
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