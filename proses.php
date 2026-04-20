<?php
require_once 'config.php';

header('Content-Type: application/json');

$action = $_GET['action'] ?? $_POST['action'] ?? '';

// GET: Ambil produk berdasarkan kategori
if ($action == 'get_products' && $_SERVER['REQUEST_METHOD'] == 'GET') {
    $kategori = $_GET['kategori'] ?? 'display';
    
    $stmt = $conn->prepare("SELECT id, kode_barang, nama_barang, harga_jual, stok, minimal_stok FROM barang WHERE kategori = ? ORDER BY nama_barang");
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

// POST: Proses checkout dengan diskon
if ($action == 'checkout' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $cartJson = $_POST['cart'] ?? '';
    $totalBayar = (int)($_POST['total'] ?? 0);
    $bayar = (int)($_POST['bayar'] ?? 0);
    $diskonGlobal = (int)($_POST['diskon'] ?? 0);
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
    
    // Hitung subtotal
    $subtotal = 0;
    foreach ($cart as $item) {
        $subtotal += $item['price'] * $item['qty'];
    }
    $totalSetelahDiskon = $totalBayar;
    
    // Mulai transaksi database
    $conn->begin_transaction();
    
    try {
        // Generate no invoice
        $noInvoice = generateNoInvoice($conn);
        
        // Insert ke tabel transaksi (dengan diskon)
        $stmt = $conn->prepare("INSERT INTO transaksi (no_invoice, total_belanja, diskon, total_setelah_diskon, bayar, kembali) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("siiiii", $noInvoice, $subtotal, $diskonGlobal, $totalSetelahDiskon, $bayar, $kembali);
        $stmt->execute();
        $stmt->close();
        
        // Insert detail transaksi dan update stok
        foreach ($cart as $item) {
            $barangId = $item['id'];
            $namaBarang = $item['name'];
            $hargaJual = $item['price'];
            $qty = $item['qty'];
            $subtotalItem = $hargaJual * $qty;
            $diskonItem = $item['diskonItem'] ?? 0;
            $subtotalSetelahDiskon = $subtotalItem - ($subtotalItem * $diskonItem / 100);
            
            // Ambil stok sebelum update untuk log
            $stmtStock = $conn->prepare("SELECT stok FROM barang WHERE id = ?");
            $stmtStock->bind_param("i", $barangId);
            $stmtStock->execute();
            $resultStock = $stmtStock->get_result();
            $stokSebelum = $resultStock->fetch_assoc()['stok'];
            $stmtStock->close();
            
            // Insert detail
            $stmt = $conn->prepare("INSERT INTO detail_transaksi (no_invoice, barang_id, nama_barang, harga_jual, diskon_item, qty, subtotal, subtotal_setelah_diskon) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sisiiiii", $noInvoice, $barangId, $namaBarang, $hargaJual, $diskonItem, $qty, $subtotalItem, $subtotalSetelahDiskon);
            $stmt->execute();
            $stmt->close();
            
            // Update stok barang
            $stmt = $conn->prepare("UPDATE barang SET stok = stok - ? WHERE id = ?");
            $stmt->bind_param("ii", $qty, $barangId);
            $stmt->execute();
            $stmt->close();
            
            // Insert log stok
            $stmtLog = $conn->prepare("INSERT INTO log_stok (barang_id, stok_sebelum, stok_sesudah, perubahan, keterangan) VALUES (?, ?, ?, ?, ?)");
            $stokSesudah = $stokSebelum - $qty;
            $keterangan = "Penjualan - Invoice: $noInvoice";
            $stmtLog->bind_param("iiiii", $barangId, $stokSebelum, $stokSesudah, $qty, $keterangan);
            $stmtLog->execute();
            $stmtLog->close();
        }
        
        $conn->commit();
        echo json_encode(['success' => true, 'message' => 'Transaksi berhasil', 'no_invoice' => $noInvoice]);
        
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'Gagal: ' . $e->getMessage()]);
    }
    
    exit;
}

// GET: Ambil detail transaksi untuk cetak PDF
if ($action == 'get_transaksi' && $_SERVER['REQUEST_METHOD'] == 'GET') {
    $noInvoice = $_GET['invoice'] ?? '';
    
    // Ambil header transaksi
    $stmt = $conn->prepare("SELECT * FROM transaksi WHERE no_invoice = ?");
    $stmt->bind_param("s", $noInvoice);
    $stmt->execute();
    $transaksi = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    // Ambil detail transaksi
    $stmt = $conn->prepare("SELECT * FROM detail_transaksi WHERE no_invoice = ?");
    $stmt->bind_param("s", $noInvoice);
    $stmt->execute();
    $details = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    echo json_encode(['success' => true, 'transaksi' => $transaksi, 'details' => $details]);
    exit;
}

$conn->close();
?>