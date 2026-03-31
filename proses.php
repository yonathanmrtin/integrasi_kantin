<?php
require_once 'config.php';
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

$item = $_POST['item'] ?? '';
$qty  = (int)($_POST['qty'] ?? 0);

// --- CHALLENGE 1: Validasi Input ---
if ($qty <= 0) {
    die("Error: Jumlah pesanan harus lebih dari nol.");
}

// 1. Validasi Stok di Database
$res = $conn->query("SELECT * FROM stok_gudang WHERE nama_item = '$item'");
$data = $res->fetch_assoc();

$is_success = false; // Flag untuk Challenge 2

if ($data && $data['stok'] >= $qty) {
    $stok_baru = $data['stok'] - $qty;
    $conn->query("UPDATE stok_gudang SET stok = $stok_baru WHERE nama_item = '$item'");
    $status_msg = "Sukses! Pesanan $item ($qty) diproses. Sisa stok: $stok_baru";
    $is_success = true;
} else {
    $status_msg = "Gagal! Stok $item tidak mencukupi atau item tidak ada.";
    $is_success = false;
}

// 2. Kirim Notifikasi via API
// Mengirim status keberhasilan ke fungsi kirimWA
kirimWA($status_msg, $is_success);

// --- CHALLENGE 2: Custom Message di dalam Fungsi ---
function kirimWA($pesan, $status = true) {
    // Jika status false (Gagal), tambahkan prefix [WARNING]
    if (!$status) {
        $pesan = "[WARNING] " . $pesan;
    }

    $curl = curl_init();
    curl_setopt_array($curl, array(
        CURLOPT_URL => 'https://api.fonnte.com/send',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => array(
            'target' => WA_TARGET, 
            'message' => $pesan
        ),
        CURLOPT_HTTPHEADER => array("Authorization: " . WA_TOKEN),
    ));
    
    curl_exec($curl);
    curl_close($curl);
    
    echo "Respon Sistem: " . $pesan;
}
?>