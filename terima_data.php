<?php
// Set zona waktu ke Makassar
date_default_timezone_set('Asia/Makassar');

// Panggil file koneksi
include 'koneksi.php';

// ==========================================
// TANGKAP DATA POST DARI ESP32 NODE 2
// ==========================================
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Ambil data yang dikirim dari ESP32
    $node  = $_POST['node'];
    $jarak = $_POST['jarak'];
    $water = $_POST['water'];
    $soil  = $_POST['soil'];
    $jenis = $_POST['jenis'];

    // JIKA DATA REALTIME (Update/Timpa baris yang ada)
    if ($jenis == "realtime") {
        $query = "UPDATE tb_monitoring 
                  SET jarak_cm='$jarak', water_percent='$water', soil_percent='$soil', waktu_update=NOW() 
                  WHERE nama_node='$node'";
        
        if (mysqli_query($conn, $query)) {
            echo "Sukses: Data Realtime Terupdate!";
        } else {
            echo "Error Realtime: " . mysqli_error($conn);
        }
    } 
    
    // JIKA DATA RIWAYAT (Bikin baris histori baru)
    else if ($jenis == "riwayat") {
        $query = "INSERT INTO tb_riwayat (nama_node, jarak_cm, water_percent, soil_percent, waktu) 
                  VALUES ('$node', '$jarak', '$water', '$soil', NOW())";
                  
        if (mysqli_query($conn, $query)) {
            echo "Sukses: Riwayat Tersimpan!";
        } else {
            echo "Error Riwayat: " . mysqli_error($conn);
        }
    }
} else {
    echo "Akses ditolak. Gunakan metode POST.";
}
?>