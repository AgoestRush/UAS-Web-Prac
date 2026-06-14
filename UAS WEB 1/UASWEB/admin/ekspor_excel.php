<?php
require '../includes.php';
requireRole('admin');
require '../config.php';

// Menentukan nama file keluaran laporan excel kedai kopi kalian
$filename = "Laporan_Omzet_KedaiKopi_" . date('Ymd_His') . ".xls";

// Mengatur Header HTTP agar memaksa browser melakukan unduhan berkas spreadsheet
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=$filename");
header("Pragma: no-cache");
header("Expires: 0");

// Mengambil data terupdate dari database phpMyAdmin
$laporan = $pdo->query("SELECT t.*, u.nama_user AS nama_kasir FROM transaksi t LEFT JOIN users u ON t.id_kasir = u.id ORDER BY t.id_transaksi DESC")->fetchAll();
$grand_total = $pdo->query("SELECT SUM(total_harga) FROM transaksi WHERE status='selesai'")->fetchColumn() ?? 0;
?>

<table border="1">
    <thead>
        <tr>
            <th colspan="7" style="font-size: 16px; font-weight: bold; text-align: center; height: 30px;">
                LAPORAN OMZET PENJUALAN KEDAI KOPI MANTAAP
            </th>
        </tr>
        <tr>
            <th colspan="7" style="text-align: center; font-style: italic;">
                Tanggal Ekspor: <?= date('d-m-Y H:i:s') ?>
            </th>
        </tr>
        <tr>
            <th colspan="7" style="text-align: left; font-weight: bold; background-color: #d9edf7;">
                Total Pendapatan Akumulatif (Selesai): Rp <?= number_format($grand_total, 0, ',', '.') ?>
            </th>
        </tr>
        <tr style="background-color: #f2f2f2; font-weight: bold;">
            <th>ID Transaksi</th>
            <th>Tanggal Waktu</th>
            <th>Operator Kasir</th>
            <th>Total Belanja</th>
            <th>Nominal Bayar</th>
            <th>Kembalian</th>
            <th>Status Transaksi</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach($laporan as $l): ?>
        <tr>
            <td style="text-align: center;">#<?= $l['id_transaksi'] ?></td>
            <td><?= date('d-m-Y H:i', strtotime($l['created_at'])) ?></td>
            <td><?= $l['nama_kasir'] ? htmlspecialchars($l['nama_kasir']) : 'Sistem Online' ?></td>
            <td style="text-align: right;">Rp <?= number_format($l['total_harga'], 0, ',', '.') ?></td>
            <td style="text-align: right;">Rp <?= number_format($l['nominal_bayar'], 0, ',', '.') ?></td>
            <td style="text-align: right;">Rp <?= number_format($l['kembalian'], 0, ',', '.') ?></td>
            <td style="text-align: center; font-weight: bold;">
                <?= strtoupper($l['status']) ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>