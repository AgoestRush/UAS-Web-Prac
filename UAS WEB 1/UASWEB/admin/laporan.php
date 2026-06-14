<?php
require '../includes.php';
requireRole('admin');
require '../config.php';

// Ambil semua data transaksi gabungan operator kasir 
$laporan = $pdo->query("SELECT t.*, u.nama_user AS nama_kasir FROM transaksi t LEFT JOIN users u ON t.id_kasir = u.id ORDER BY t.id_transaksi DESC")->fetchAll();

// Menghitung total omzet bersih (hanya transaksi yang berstatus 'selesai') 
$grand_total = $pdo->query("SELECT SUM(total_harga) FROM transaksi WHERE status='selesai'")->fetchColumn() ?? 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Penjualan Kedai</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
</head>
<body class="bg-light">
<div class="container py-4">
    <div class="d-flex justify-content-between mb-3 align-items-center">
        <h3 class="fw-bold">Laporan Omzet Penjualan</h3>
        <div>
            <a href="ekspor_excel.php" class="btn btn-success btn-sm me-2">
                <i class="fa-solid fa-file-excel me-1"></i> Ekspor ke Excel
            </a>
            <a href="dashboard.php" class="btn btn-secondary btn-sm">
                <i class="fa-solid fa-arrow-left me-1"></i> Kembali
            </a>
        </div>
    </div>
    
    <div class="alert alert-info py-2 fw-semibold">
        Total Pendapatan Akumulatif: Rp <?= number_format($grand_total, 0, ',', '.') ?>
    </div>
    
    <div class="card p-3 shadow-sm border-0">
        <table class="table table-striped table-sm small align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>ID</th>
                    <th>Tanggal</th>
                    <th>Operator Kasir</th>
                    <th>Total Belanja</th>
                    <th>Nominal Bayar</th>
                    <th>Kembalian</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($laporan as $l): ?>
                <tr>
                    <td>#<?= $l['id_transaksi'] ?></td>
                    <td><?= date('d-m-Y H:i', strtotime($l['created_at'])) ?></td>
                    <td><?= $l['nama_kasir'] ? htmlspecialchars($l['nama_kasir']) : '-' ?></td>
                    <td>Rp <?= number_format($l['total_harga'], 0, ',', '.') ?></td>
                    <td>Rp <?= number_format($l['nominal_bayar'], 0, ',', '.') ?></td>
                    <td>Rp <?= number_format($l['kembalian'], 0, ',', '.') ?></td>
                    <td>
                        <?php if ($l['status'] == 'pending'): ?>
                            <span class="badge bg-warning text-dark">Online (Pending)</span>
                        <?php elseif ($l['status'] == 'batal'): ?>
                            <span class="badge bg-danger">Batal</span>
                        <?php else: ?>
                            <span class="badge bg-success">Selesai</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>