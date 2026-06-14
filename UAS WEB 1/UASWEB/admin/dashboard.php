<?php
require '../includes.php';
requireRole('admin');
require '../config.php';

// 1. Hitung Pendapatan Hari Ini (Hanya transaksi yang sukses selesai)
$stmt = $pdo->query("SELECT SUM(total_harga) AS total FROM transaksi WHERE tanggal = CURDATE() AND status='selesai'");
$pendapatan = $stmt->fetch()['total'] ?? 0;

// 2. Hitung Total Pesanan Hari Ini
$stmt = $pdo->query("SELECT COUNT(*) AS total FROM transaksi WHERE tanggal = CURDATE()");
$total_pesanan = $stmt->fetch()['total'] ?? 0;

// 3. Hitung Item yang Stoknya Hampir Habis (<= stok_minimum)
$stmt = $pdo->query("SELECT COUNT(*) AS total FROM stok WHERE jumlah_stok <= stok_minimum");
$stok_menipis = $stmt->fetch()['total'] ?? 0;

// 4. Ambil 5 Notifikasi Batas Minimum Stok
$notifikasi = $pdo->query("SELECT m.nama_menu, s.jumlah_stok FROM stok s JOIN menu m ON s.id_menu = m.id_menu WHERE s.jumlah_stok <= s.stok_minimum LIMIT 5")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Admin - Kedai Kopi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        body { background-color: #f8f9fa; }
        .sidebar { min-height: 100vh; background-color: #2c3e50; color: white; }
        .sidebar .nav-link { color: #ecf0f1; margin-bottom: 5px; border-radius: 5px; transition: all 0.3s ease; font-size: 14px; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background-color: #34495e; color: #3498db; }
        .sidebar .nav-link i { margin-right: 10px; width: 20px; text-align: center; }
        .sidebar .menu-divider { border-top: 1px solid #4f5d73; margin: 15px 0 10px 0; padding-top: 5px; font-size: 11px; text-transform: uppercase; color: #a5b1c2; letter-spacing: 1px; font-weight: bold; }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <div class="col-md-2 sidebar p-3 d-flex flex-column">
            <h4 class="text-center py-3 border-bottom mb-3"><i class="fa-solid fa-mug-hot text-warning"></i> Kedai Kopi</h4>
            
            <ul class="nav flex-column mb-auto">
                <div class="menu-divider">Menu Utama Admin</div>
                <li><a href="dashboard.php" class="nav-link active"><i class="fa-solid fa-house"></i> Dashboard</a></li>
                <li><a href="menu.php" class="nav-link"><i class="fa-solid fa-mug-saucer"></i> Manajemen Menu</a></li>
                <li><a href="stok.php" class="nav-link"><i class="fa-solid fa-boxes-stacked"></i> Manajemen Stok</a></li>
                <li><a href="laporan.php" class="nav-link"><i class="fa-solid fa-chart-line"></i> Laporan Penjualan</a></li>
                
                <div class="menu-divider">Akses Kendali Fitur</div>
                <li><a href="../kasir/dashboard.php" class="nav-link text-info"><i class="fa-solid fa-cash-register"></i> Buka Aplikasi Kasir</a></li>
                <li><a href="../customer/katalog.php" class="nav-link text-warning"><i class="fa-solid fa-eye"></i> Lihat Katalog Member</a></li>
                <li><a href="../customer/riwayat.php" class="nav-link text-warning"><i class="fa-solid fa-clock-rotate-left"></i> Lihat Riwayat Member</a></li>
            </ul>
            <hr>
            <a href="../logout.php" class="nav-link text-danger fw-bold"><i class="fa-solid fa-right-from-bracket"></i> Logout / Keluar</a>
        </div>

        <div class="col-md-10 p-4">
            <div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom">
                <h2>Dashboard Ringkasan Admin</h2>
                <div class="bg-white px-3 py-2 rounded shadow-sm border">
                    <span class="fw-medium">Halo, <?= htmlspecialchars($_SESSION['username']); ?></span>
                    <span class="badge bg-danger ms-2">Super Admin</span>
                </div>
            </div>

            <div class="row g-4 mb-4">
                <div class="col-md-4">
                    <div class="card bg-primary text-white shadow-sm">
                        <div class="card-body">
                            <h6>Pendapatan Hari Ini</h6>
                            <h3>Rp <?= number_format($pendapatan, 0, ',', '.') ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card bg-success text-white shadow-sm">
                        <div class="card-body">
                            <h6>Total Pesanan Hari Ini</h6>
                            <h3><?= $total_pesanan ?> Transaksi</h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card bg-warning text-dark shadow-sm">
                        <div class="card-body">
                            <h6>Item Kritis Stok</h6>
                            <h3><?= $stok_menipis ?> Item</h3>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm border-0">
                <div class="card-header bg-white fw-bold py-3"><i class="fa-solid fa-bell text-danger me-2"></i> Peringatan Batas Minimum Stok</div>
                <div class="card-body">
                    <?php if (empty($notifikasi)): ?>
                        <p class="text-success small mb-0">Semua ketersediaan stok produk kopi aman terkendali.</p>
                    <?php else: ?>
                        <ul class="list-group list-group-flush">
                            <?php foreach ($notifikasi as $notif): ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center px-0 small">
                                    Produk "<?= htmlspecialchars($notif['nama_menu']) ?>" kritis, tersisa <?= $notif['jumlah_stok'] ?> porsi.
                                    <span class="badge bg-danger rounded-pill">Butuh Update</span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>