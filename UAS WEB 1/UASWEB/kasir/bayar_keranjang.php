<?php
require '../includes.php';
requireRole('kasir');
require '../config.php';

if (!isset($_GET['id'])) {
    header('Location: dashboard.php');
    exit;
}

$id_tx = $_GET['id'];

// Ambil data transaksi pending dari DB
$stmt = $pdo->prepare("SELECT t.*, u.nama_user FROM transaksi t LEFT JOIN users u ON t.id_customer = u.id WHERE t.id_transaksi = ?");
$stmt->execute([$id_tx]);
$transaksi = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$transaksi) {
    die("Pesanan tidak ditemukan.");
}

// Ambil detail item menu yang dipesan
$stmt_detail = $pdo->prepare("SELECT dt.*, m.nama_menu FROM detail_transaksi dt JOIN menu m ON dt.id_menu = m.id_menu WHERE dt.id_transaksi = ?");
$stmt_detail->execute([$id_tx]);
$items = $stmt_detail->fetchAll(PDO::FETCH_ASSOC);

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nominal = (float)$_POST['nominal_bayar'];
    $total = (float)$transaksi['total_harga'];

    if ($nominal < $total) {
        $error = 'Uang tidak cukup! Kurang Rp ' . number_format($total - $nominal, 0, ',', '.');
    } else {
        $kembalian = $nominal - $total;

        try {
            $pdo->beginTransaction();

            // 1. Selesaikan status pesanan menjadi 'selesai' dan catat uang pembayarannya
            $stmt_update = $pdo->prepare("UPDATE transaksi SET id_kasir = ?, nominal_bayar = ?, kembalian = ?, status = 'selesai' WHERE id_transaksi = ?");
            $stmt_update->execute([$_SESSION['user_id'], $nominal, $kembalian, $id_tx]);

            // 2. FITUR BARU: Loop semua item dalam pesanan ini untuk mengurangi stok di gudang
            foreach ($items as $item) {
                $stmt_stok = $pdo->prepare("UPDATE stok SET jumlah_stok = jumlah_stok - ? WHERE id_menu = ?");
                $stmt_stok->execute([$item['jumlah'], $item['id_menu']]);
            }

            // 3. OPSI TAMBAHAN: Berikan loyalty poin ke customer (jika transaksi tersebut punya member/id_customer)
            if (!empty($transaksi['id_customer'])) {
                $id_customer = $transaksi['id_customer'];
                $poin_didapat = floor($total / 1000); // 1 poin tiap Rp 1.000

                if ($poin_didapat > 0) {
                    // Update total poin di tabel poin_customer
                    $stmt_poin = $pdo->prepare("INSERT INTO poin_customer (id_customer, total_poin) VALUES (?, ?) ON DUPLICATE KEY UPDATE total_poin = total_poin + ?");
                    $stmt_poin->execute([$id_customer, $poin_didapat, $poin_didapat]);

                    // Catat ke riwayat poin agar muncul di halaman poin.php pelanggan
                    $stmt_riwayat = $pdo->prepare("INSERT INTO riwayat_poin (id_customer, id_transaksi, poin_didapat) VALUES (?, ?, ?)");
                    $stmt_riwayat->execute([$id_customer, $id_tx, $poin_didapat]);
                }
            }

            $pdo->commit();
            
            // Simpan ke session untuk dicetak struknya
            $_SESSION['last_transaksi'] = $id_tx;
            header('Location: struk.php');
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Gagal memproses pembayaran & potong stok: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"><title>Pelunasan Pesanan Online</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-4" style="max-width:450px">
  <div class="card shadow-sm border-0">
    <div class="card-body">
      <h5 class="fw-bold text-success mb-1">Pelunasan Nota #<?= $id_tx ?></h5>
      <p class="text-muted small mb-3">Pelanggan: <?= $transaksi['nama_user'] ? htmlspecialchars($transaksi['nama_user']) : 'Member' ?></p>
      
      <?php if ($error): ?>
        <div class="alert alert-danger py-2 small"><?= $error ?></div>
      <?php endif; ?>

      <table class="table table-sm small table-borderless border-bottom mb-3">
        <?php foreach ($items as $item): ?>
        <tr>
          <td><?= htmlspecialchars($item['nama_menu']) ?></td>
          <td class="text-center">x<?= $item['jumlah'] ?></td>
          <td class="text-end">Rp <?= number_format($item['subtotal'], 0, ',', '.') ?></td>
        </tr>
        <?php endforeach; ?>
        <tr class="table-active fw-bold border-top">
          <td colspan="2">Total Tagihan</td>
          <td class="text-end text-danger">Rp <?= number_format($transaksi['total_harga'], 0, ',', '.') ?></td>
        </tr>
      </table>

      <form method="POST">
        <div class="mb-3">
          <label class="form-label small fw-semibold">Jumlah Uang yang Diterima (Rp)</label>
          <input type="number" name="nominal_bayar" class="form-control form-control-lg text-center fw-bold text-primary" min="<?= $transaksi['total_harga'] ?>" placeholder="0" required autofocus>
        </div>
        <button type="submit" class="btn btn-success w-100 fw-semibold">Bayar & Cetak Struk</button>
        <a href="dashboard.php" class="btn btn-light w-100 text-muted mt-2 small">Batal</a>
      </form>
    </div>
  </div>
</div>
</body>
</html>