<?php
require '../includes.php';
requireRole('pelanggan');
require '../config.php';

$id_cust = $_SESSION['user_id'];

// Ambil total saldo poin saat ini
$stmt_poin = $pdo->prepare("SELECT total_poin FROM poin_customer WHERE id_customer = ?");
$stmt_poin->execute([$id_cust]);
$saldo_poin = $stmt_poin->fetchColumn() ?: 0;

// Ambil history penambahan poin dari riwayat transaksi
$riwayat = $pdo->prepare("SELECT rp.*, t.total_harga FROM riwayat_poin rp JOIN transaksi t ON rp.id_transaksi = t.id_transaksi WHERE rp.id_customer = ? ORDER BY rp.id_riwayat DESC");
$riwayat->execute([$id_cust]);
$data_riwayat = $riwayat->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><title>Loyalty Member Poin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-4" style="max-width: 500px;">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold m-0">Loyalty Poin Anda</h4>
        <a href="katalog.php" class="btn btn-secondary btn-sm">Kembali</a>
    </div>
    
    <div class="card bg-dark text-warning p-4 text-center shadow mb-4">
        <small class="text-white-50 uppercase text-xs">Total Saldo Poin Member</small>
        <h1 class="display-4 fw-bold my-1"><?= $saldo_poin ?></h1>
        <small class="text-light text-xs">*1 Poin didapat setiap pembelanjaan kelipatan Rp 1.000</small>
    </div>

    <h6 class="fw-semibold mb-2">Riwayat Perolehan Poin</h6>
    <div class="card p-2 shadow-sm">
        <?php if(empty($data_riwayat)): ?>
            <p class="text-muted small text-center my-3">Belum ada riwayat transaksi berpoin.</p>
        <?php else: ?>
            <table class="table table-sm small mb-0">
                <thead><tr><th>Tanggal</th><th>Belanja</th><th>Poin Masuk</th></tr></thead>
                <tbody>
                    <?php foreach($data_riwayat as $r): ?>
                    <tr>
                        <td><?= date('d/m/Y', strtotime($r['tanggal'])) ?></td>
                        <td>Rp <?= number_format($r['total_harga'],0,',','.') ?></td>
                        <td class="text-success fw-bold">+<?= $r['poin_didapat'] ?> Poin</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>
</body>
</html>