<?php
require_once 'config.php';

header('Content-Type: application/json');

$action = $_GET['action'] ?? $_POST['action'] ?? '';

// GET: Ambil produk berdasarkan kategori
if ($action == 'get_products' && $_SERVER['REQUEST_METHOD'] == 'GET') {
    $kategori = $_GET['kategori'] ?? 'display';
    
    // Prepared statement untuk keamanan
    $stmt = $conn->prepare("SELECT id, kode_barang, nama_barang, harga_jual, stok FROM barang WHERE kategori = ? ORDER BY nama_barang");
    $stmt->bind_param("s", $kategori);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $products = [];
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
    
    echo json_encode(['success' => true, 'data' => $products]);
    $stmt->close();
    exit;
}

// POST: Proses checkout
if ($action == 'checkout' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $cartJson = $_POST['cart'] ?? '';
    $totalBayar = (int)($_POST['total'] ?? 0);
    $bayar = (int)($_POST['bayar'] ?? 0);
    $kembali = $bayar - $totalBayar;
    
    if ($kembali < 0) {
        echo json_encode(['success' => false, 'message' => 'Uang kurang']);
        exit;
    }
    
    $cart = json_decode($cartJson, true);
    if (!$cart || empty($cart)) {
        echo json_encode(['success' => false, 'message' => 'Keranjang kosong']);
        exit;
    }
    
    // Mulai transaksi database
    $conn->begin_transaction();
    
    try {
        // Generate no invoice
        $noInvoice = generateNoInvoice($conn);
        
        // Insert ke tabel transaksi
        $stmt = $conn->prepare("INSERT INTO transaksi (no_invoice, total_belanja, bayar, kembali) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("siii", $noInvoice, $totalBayar, $bayar, $kembali);
        $stmt->execute();
        $stmt->close();
        
        // Insert detail transaksi dan update stok
        foreach ($cart as $item) {
            $barangId = $item['id'];
            $namaBarang = $item['name'];
            $hargaJual = $item['price'];
            $qty = $item['qty'];
            $subtotal = $hargaJual * $qty;
            
            // Insert detail
            $stmt = $conn->prepare("INSERT INTO detail_transaksi (no_invoice, barang_id, nama_barang, harga_jual, qty, subtotal) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sisiii", $noInvoice, $barangId, $namaBarang, $hargaJual, $qty, $subtotal);
            $stmt->execute();
            $stmt->close();
            
            // Update stok barang
            $stmt = $conn->prepare("UPDATE barang SET stok = stok - ? WHERE id = ?");
            $stmt->bind_param("ii", $qty, $barangId);
            $stmt->execute();
            $stmt->close();
        }
        
        $conn->commit();
        echo json_encode(['success' => true, 'message' => 'Transaksi berhasil', 'no_invoice' => $noInvoice]);
        
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'Gagal: ' . $e->getMessage()]);
    }
    
    exit;
}

// POST: Tambah barang baru
if ($action == 'tambah_barang' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $kodeBarang = $_POST['kode_barang'] ?? '';
    $namaBarang = $_POST['nama_barang'] ?? '';
    $kategori = $_POST['kategori'] ?? 'display';
    $hargaBeli = (int)($_POST['harga_beli'] ?? 0);
    $hargaJual = (int)($_POST['harga_jual'] ?? 0);
    $stok = (int)($_POST['stok'] ?? 0);
    
    $stmt = $conn->prepare("INSERT INTO barang (kode_barang, nama_barang, kategori, harga_beli, harga_jual, stok) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssiii", $kodeBarang, $namaBarang, $kategori, $hargaBeli, $hargaJual, $stok);
    
    if ($stmt->execute()) {
        header("Location: manajemen_barang.php?success=1");
    } else {
        header("Location: manajemen_barang.php?error=1");
    }
    $stmt->close();
    exit;
}

// POST: Edit barang
if ($action == 'edit_barang' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = (int)$_POST['id'];
    $kodeBarang = $_POST['kode_barang'] ?? '';
    $namaBarang = $_POST['nama_barang'] ?? '';
    $kategori = $_POST['kategori'] ?? 'display';
    $hargaBeli = (int)($_POST['harga_beli'] ?? 0);
    $hargaJual = (int)($_POST['harga_jual'] ?? 0);
    $stok = (int)($_POST['stok'] ?? 0);
    
    $stmt = $conn->prepare("UPDATE barang SET kode_barang=?, nama_barang=?, kategori=?, harga_beli=?, harga_jual=?, stok=? WHERE id=?");
    $stmt->bind_param("sssiiii", $kodeBarang, $namaBarang, $kategori, $hargaBeli, $hargaJual, $stok, $id);
    
    if ($stmt->execute()) {
        header("Location: manajemen_barang.php?success=2");
    } else {
        header("Location: manajemen_barang.php?error=2");
    }
    $stmt->close();
    exit;
}

// GET: Hapus barang
if ($action == 'hapus_barang' && $_SERVER['REQUEST_METHOD'] == 'GET') {
    $id = (int)$_GET['id'];
    
    $stmt = $conn->prepare("DELETE FROM barang WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        header("Location: manajemen_barang.php?success=3");
    } else {
        header("Location: manajemen_barang.php?error=3");
    }
    $stmt->close();
    exit;
}

$conn->close();
?>