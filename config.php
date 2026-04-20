<?php
// config.php - Koneksi database dengan prepared statement

$host = 'localhost';
$user = 'root';
$password = '';
$database = 'db_pos_kelontong';

// Buat koneksi
$conn = new mysqli($host, $user, $password, $database);

// Cek koneksi
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

// Set charset ke UTF-8
$conn->set_charset("utf8");

// Fungsi helper untuk format rupiah
function formatRupiah($angka) {
    return "Rp " . number_format($angka, 0, ',', '.');
}

// Fungsi untuk generate no invoice otomatis
function generateNoInvoice($conn) {
    $tanggal = date('Ymd');
    $query = "SELECT no_invoice FROM transaksi WHERE no_invoice LIKE '$tanggal%' ORDER BY id DESC LIMIT 1";
    $result = $conn->query($query);
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $lastNo = (int)substr($row['no_invoice'], -4);
        $newNo = $lastNo + 1;
    } else {
        $newNo = 1;
    }
    
    return $tanggal . str_pad($newNo, 4, '0', STR_PAD_LEFT);
}
?>