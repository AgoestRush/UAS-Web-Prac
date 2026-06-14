<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "db_kedaikopii"; 
$port = 3307; // Mengikuti konfigurasi port XAMPP aktif Anda

// 1. Koneksi MySQLi (Original tim Login & Dashboard)
$conn = mysqli_connect($host, $user, $pass, $db, $port);
if (!$conn) {
    die("Koneksi MySQLi gagal: " . mysqli_connect_error());
}

// 2. Koneksi PDO (Original tim Transaksi & CRUD)
try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    die("Koneksi PDO gagal: " . $e->getMessage());
}
?>