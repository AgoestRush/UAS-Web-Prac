<?php
require '../includes.php';
require '../config.php';

$id_cust = $_SESSION['user_id'];
$is_admin = ($_SESSION['role'] === 'admin'); // Cek status Super Admin

try {
    if ($is_admin) {
        // JIKA ADMIN: Ambil semua riwayat transaksi semua pelanggan
        $stmt = $pdo->query("SELECT t.*, k.nama_user AS nama_kasir, p.nama_user AS nama_pelanggan 
                             FROM transaksi t 
                             LEFT JOIN users k ON t.id_kasir = k.id 
                             LEFT JOIN users p ON t.id_customer = p.id 
                             ORDER BY t.id_transaksi DESC");
        $riwayat_transaksi = $stmt->fetchAll();

        $all_details = $pdo->query("SELECT dt.*, m.nama_menu FROM detail_transaksi dt JOIN menu m ON dt.id_menu = m.id_menu")->fetchAll();
    } else {
        // JIKA CUSTOMER: Ambil hanya miliknya sendiri
        $stmt = $pdo->prepare("SELECT t.*, u.nama_user AS nama_kasir 
                               FROM transaksi t 
                               LEFT JOIN users u ON t.id_kasir = u.id 
                               WHERE t.id_customer = ? 
                               ORDER BY t.id_transaksi DESC");
        $stmt->execute([$id_cust]);
        $riwayat_transaksi = $stmt->fetchAll();

        $stmt_detail = $pdo->prepare("SELECT dt.*, m.nama_menu 
                                      FROM detail_transaksi dt 
                                      JOIN menu m ON dt.id_menu = m.id_menu
                                      JOIN transaksi t ON dt.id_transaksi = t.id_transaksi
                                      WHERE t.id_customer = ?");
        $stmt_detail->execute([$id_cust]);
        $all_details = $stmt_detail->fetchAll();
    }

    // Kelompokkan detail item berdasarkan id_transaksi
    $details_by_tx = [];
    foreach ($all_details as $detail) {
        $details_by_tx[$detail['id_transaksi']][] = $detail;
    }
} catch (Exception $e) {
    die("Gagal memuat riwayat: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Riwayat Pesanan - Kedai Kopi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-dark px-3">
  <span class="navbar-brand fw-semibold">E-Katalog Kedai Kopi</span>
  <div>
      <a href="katalog.php" class="btn btn-outline-light btn-sm me-2">Katalog Menu</a>
      <?php if (!$is_admin): ?>
          <a href="poin.php" class="btn btn-outline-warning btn-sm me-2">Loyalty Poin</a>
      <?php endif; ?>
      <a href="../logout.php" class="btn btn-danger btn-sm">Keluar</a>
  </div>
</nav>

<div class="container mt-4" style="max-width: 700px;">
    
    <?php if ($is_admin): ?>
        <div class="alert alert-warning d-flex justify-content-between align-items-center shadow-sm border-0 mb-4 py-2">
            <div class="small"><i class="fa-solid fa-user-shield text-danger me-2"></i><strong>Mode Super Admin:</strong> Memantau seluruh aktivitas riwayat pelanggan.</div>
            <a href="../admin/dashboard.php" class="btn btn-dark btn-sm fw-semibold" style="font-size: 13px;"><i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Dashboard Admin</a>
        </div>
    <?php endif; ?>

    <?php if(isset($_GET['status']) && $_GET['status'] == 'success'): ?>
        <div class="alert alert-success alert-dismissible fade show small shadow-sm border-0" role="alert">
            <strong>Checkout Berhasil!</strong> Pesanan Anda telah dibuat. Silakan menuju kasir untuk melakukan pembayaran dengan menyebutkan nomor Nota Anda.
        </div>
    <?php endif; ?>

    <h4 class="fw-bold mb-3">
        <i class="fa-solid fa-history text-secondary me-2"></i>
        <?= $is_admin ? "Seluruh Rekap Riwayat Pembeli" : "Riwayat Pesanan Anda" ?>
    </h4>

    <?php if (empty($riwayat_transaksi)): ?>
        <div class="card p-4 text-center border-0 shadow-sm">
            <p class="text-muted mb-0">Belum ada pemesanan yang tercatat.</p>
        </div>
    <?php else: ?>
        <?php foreach ($riwayat_transaksi as $tx): ?>
            <div class="card p-3 shadow-sm border-0 mb-3">
                <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-2">
                    <div>
                        <span class="fw-bold text-primary">Nota #<?= $tx['id_transaksi'] ?></span>
                        <div class="text-muted" style="font-size: 11px;">
                            <?= date('d M Y, H:i', strtotime($tx['created_at'])) ?>
                            <?php if ($is_admin && isset($tx['nama_pelanggan'])): ?>
                                <span class="badge bg-secondary ms-1">Oleh: <?= htmlspecialchars($tx['nama_pelanggan']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div>
                        <?php if($tx['status'] == 'pending'): ?>
                            <span class="badge bg-warning text-dark px-2 py-1"><i class="fa-solid fa-clock me-1"></i>Menunggu Pembayaran</span>
                        <?php else: ?>
                            <span class="badge bg-success-subtle text-success px-2 py-1"><i class="fa-solid fa-check-circle me-1"></i>Selesai / Lunas</span>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($tx['status'] == 'selesai'): ?>
                    <div class="small text-muted mb-2">
                        Melayani oleh Kasir: <strong><?= htmlspecialchars($tx['nama_kasir'] ?? 'Sistem') ?></strong>
                    </div>
                <?php endif; ?>

                <table class="table table-sm table-borderless small mb-2">
                    <thead>
                        <tr class="border-bottom text-muted">
                            <th>Item Pesanan</th>
                            <th class="text-center" style="width: 50px;">Qty</th>
                            <th class="text-end" style="width: 100px;">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $tx_id = $tx['id_transaksi'];
                        if (isset($details_by_tx[$tx_id])): 
                            foreach ($details_by_tx[$tx_id] as $item): 
                        ?>
                            <tr>
                                <td><?= htmlspecialchars($item['nama_menu']) ?></td>
                                <td class="text-center"><?= $item['jumlah'] ?></td>
                                <td class="text-end">Rp <?= number_format($item['subtotal'], 0, ',', '.') ?></td>
                            </tr>
                        <?php 
                            endforeach;
                        endif; 
                        ?>
                    </tbody>
                </table>
                
                <div class="d-flex justify-content-between align-items-center border-top pt-2 mt-2">
                    <div class="small text-muted">
                        <?php if ($tx['status'] == 'selesai'): ?>
                            Bayar: Rp <?= number_format($tx['nominal_bayar'], 0, ',', '.') ?> &nbsp;&nbsp; 
                            Kembalian: Rp <?= number_format($tx['kembalian'], 0, ',', '.') ?>
                        <?php else: ?>
                            Kasir: <i>Belum Melalui Kasir</i>
                        <?php endif; ?>
                    </div>
                    <div class="fw-bold text-dark">
                        Total<?= $tx['status'] == 'pending' ? ' Belanja' : '' ?>: <span class="<?= $tx['status'] == 'pending' ? 'text-danger' : '' ?>">Rp <?= number_format($tx['total_harga'], 0, ',', '.') ?></span>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
</body>
</html>