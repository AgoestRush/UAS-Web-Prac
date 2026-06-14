<?php
// Memulai session secara mandiri jika includes.php belum memulainya
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require '../config.php';

// Ambil ID Transaksi terakhir dari session belanja
$id_transaksi = $_SESSION['last_transaksi'] ?? null;

// JIKA SESSION KOSONG, coba intip apakah ada ID transaksi dari URL (untuk backup)
if (!$id_transaksi && isset($_GET['id'])) {
    $id_transaksi = $_GET['id'];
}

// Jika tetap tidak ada ID transaksi, baru lempar ke dashboard
if (!$id_transaksi) {
    header('Location: dashboard.php');
    exit;
}

try {
    // 1. Ambil data utama transaksi beserta nama kasir & pelanggan (Gunakan LEFT JOIN agar fleksibel)
    $stmt = $pdo->prepare("SELECT t.*, k.nama_user AS nama_kasir, p.nama_user AS nama_pelanggan 
                           FROM transaksi t 
                           LEFT JOIN users k ON t.id_kasir = k.id 
                           LEFT JOIN users p ON t.id_customer = p.id 
                           WHERE t.id_transaksi = ?");
    $stmt->execute([$id_transaksi]);
    $transaksi = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$transaksi) {
        die("Data transaksi tidak ditemukan di sistem.");
    }

    // 2. Ambil rincian item kopi yang dibeli
    $stmt_detail = $pdo->prepare("SELECT dt.*, m.nama_menu 
                                  FROM detail_transaksi dt 
                                  JOIN menu m ON dt.id_menu = m.id_menu 
                                  WHERE dt.id_transaksi = ?");
    $stmt_detail->execute([$id_transaksi]);
    $details = $stmt_detail->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    die("Gagal memuat struk: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Cetak Struk #<?= $id_transaksi ?></title>
  <style>
    body { font-family: 'Courier New', Courier, monospace; font-size: 12px; color: #000; background: #fff; margin: 0; padding: 10px; }
    .struk-box { max-width: 280px; margin: 0 auto; text-align: center; }
    .title { font-size: 15px; font-weight: bold; margin-bottom: 2px; }
    .line { border-top: 1px dashed #000; margin: 5px 0; }
    .flex-space { display: flex; justify-content: space-between; text-align: left; margin: 2px 0; }
    .item-table { width: 100%; border-collapse: collapse; margin-top: 5px; text-align: left; }
    .item-table td { padding: 2px 0; vertical-align: top; }
    .text-end { text-align: right; }
    .fw-semibold { font-weight: bold; }
    .mb-3 { margin-bottom: 10px; }
    @media print { .no-print { display: none; } }
  </style>
</head>
<body>

<div class="no-print" style="max-width: 280px; margin: 0 auto 15px auto; text-align: center;">
    <button onclick="window.print()" style="padding: 5px 15px; background: #28a745; color: #fff; border: 0; border-radius: 3px; cursor: pointer;">🖨️ Cetak Struk</button>
    <a href="dashboard.php" style="padding: 5px 15px; background: #6c757d; color: #fff; text-decoration: none; border-radius: 3px; margin-left: 5px; display: inline-block; font-size: 11px;">Kembali</a>
</div>

<div class="struk-box">
  <div class="title">KEDAI KOPI MANDIRI</div>
  <div style="font-size: 10px; color: #555;">Jl. Coffee Programming No. 45</div>
  <div style="font-size: 10px; color: #555;">Telp: 0812-3456-7890</div>
  
  <div class="line"></div>
  
  <div style="text-align: left; font-size: 11px;">
    <div class="flex-space"><span>NOTA:</span> <span>#<?= $transaksi['id_transaksi'] ?></span></div>
    <div class="flex-space"><span>TGL :</span> <span><?= date('d/m/Y H:i', strtotime($transaksi['created_at'])) ?></span></div>
    <div class="flex-space"><span>KASIR:</span> <span><?= $transaksi['nama_kasir'] ? htmlspecialchars($transaksi['nama_kasir']) : 'Sistem Online' ?></span></div>
    <?php if ($transaksi['nama_pelanggan']): ?>
      <div class="flex-space"><span>MEMBER:</span> <span><?= htmlspecialchars($transaksi['nama_pelanggan']) ?></span></div>
    <?php endif; ?>
  </div>
  
  <div class="line"></div>
  
  <table class="item-table">
    <tbody>
      <?php foreach ($details as $item): ?>
      <tr>
        <td>
          <?= htmlspecialchars($item['nama_menu']) ?><br>
          <small><?= $item['jumlah'] ?> x Rp <?= number_format($item['harga_satuan'], 0, ',', '.') ?></small>
        </td>
        <td class="text-end" style="width: 80px;">
          Rp <?= number_format($item['subtotal'], 0, ',', '.') ?>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  
  <div class="line"></div>
  
  <div class="flex-space fw-semibold">
    <span>TOTAL TAGIHAN</span>
    <span>Rp <?= number_format($transaksi['total_harga'], 0, ',', '.') ?></span>
  </div>
  <div class="flex-space">
    <span>TUNAI / BAYAR</span>
    <span>Rp <?= number_format($transaksi['nominal_bayar'], 0, ',', '.') ?></span>
  </div>
  <div class="flex-space">
    <span>KEMBALIAN</span>
    <span>Rp <?= number_format($transaksi['kembalian'], 0, ',', '.') ?></span>
  </div>
  
  <div class="line"></div>
  <div style="margin-top: 10px; font-style: italic; font-size: 11px;"> Terima Kasih atas Kunjungan Anda!<br>Nikmati Kopi Terbaik Setiap Hari </div>
</div>

</body>
</html>