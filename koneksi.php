<?php
// ==========================================
// KONEKSI KE DATABASE (Kelompok7)
// ==========================================
$host = "localhost";
$user = "root";
$pass = ""; // Kosongkan jika pakai Laragon default
$db   = "Kelompok7";

// Buka gerbang koneksi
$conn = mysqli_connect($host, $user, $pass, $db);

// Cek kalau gagal nyambung
if (!$conn) {
    die("Koneksi Database Kelompok 7 Gagal: " . mysqli_connect_error());
}
?>