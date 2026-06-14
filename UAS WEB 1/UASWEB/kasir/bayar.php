<?php
require '../includes.php';
requireRole('kasir');
require '../config.php';

// Menyelaraskan penangkapan parameter antrean online dari dashboard kasir
$is_online = isset($_GET['proses_antrean']) || isset($_GET['id_online']);
$id_transaksi_online = $_GET['proses_antrean'] ?? $_GET['id_online'] ?? null;

$cart_items = [];
$total = 0;
$id_customer = null;

if ($is_online) {
    // Jalur Pembayaran Online: Tarik data dari DB transaksi pending milik pembeli
    $stmt_tx = $pdo->prepare("SELECT * FROM transaksi WHERE id_transaksi = ? AND status = 'pending'");
    $stmt_tx->execute([$id_transaksi_online]);
    $transaksi_ol = $stmt_tx->fetch(PDO::FETCH_ASSOC);

    if (!$transaksi_ol) { 
        header('Location: dashboard.php'); 
        exit; 
    }

    $total = $transaksi_ol['total_harga'];
    $id_customer = $transaksi_ol['id_customer'];

    // Ambil detail item menu pesanan online pembeli
    $stmt_dt = $pdo->prepare("SELECT dt.*, m.nama_menu AS nama FROM detail_transaksi dt JOIN menu m ON dt.id_menu = m.id_menu WHERE dt.id_transaksi = ?");
    $stmt_dt->execute([$id_transaksi_online]);
    $cart_items = $stmt_dt->fetchAll(PDO::FETCH_ASSOC);
} else {
    // Jalur Pembayaran Offline Manual Kasir
    $cart = $_SESSION['cart'] ?? [];
    if (empty($cart)) { header('Location: dashboard.php'); exit; }
    
    foreach ($cart as $id_m => $item) {
        $cart_items[] = [
            'id_menu' => $id_m,
            'nama' => $item['nama'],
            'jumlah' => $item['jumlah'],
            'harga_satuan' => $item['harga'],
            'subtotal' => $item['harga'] * $item['jumlah']
        ];
    }
    $total = array_sum(array_map(fn($i) => $i['harga'] * $i['jumlah'], $cart));
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nominal = (float)$_POST['nominal_bayar'];
    if (!$is_online) {
        $id_customer = !empty($_POST['id_customer']) ? $_POST['id_customer'] : null;
    }

    if ($nominal < $total) {
        $error = 'Uang tidak cukup! Kurang Rp ' . number_format($total - $nominal, 0, ',', '.');
    } else {
        $kembalian = $nominal - $total;

        try {
            $pdo->beginTransaction();

            if ($is_online) {
                // 1. UPDATE status transaksi online menjadi selesai, catat kasir pelaksana dan nominal uang masuk [cite: 121]
                $stmt = $pdo->prepare("UPDATE transaksi SET id_kasir = ?, nominal_bayar = ?, kembalian = ?, status = 'selesai' WHERE id_transaksi = ?");
                $stmt->execute([$_SESSION['user_id'], $nominal, $kembalian, $id_transaksi_online]);
                $id_transaksi = $id_transaksi_online;
                
                // 2. KARENA CHECKOUT.PHP TIDAK MEMOTONG STOK, KASIR MEMOTONG STOK DI SINI [cite: 121]
                foreach ($cart_items as $item) {
                    $pdo->prepare("UPDATE stok SET jumlah_stok = jumlah_stok - ? WHERE id_menu = ?")
                        ->execute([$item['jumlah'], $item['id_menu']]);
                }

                // 3. KARENA CHECKOUT.PHP BELUM MENGHITUNG POIN, KASIR MEMPROSES UPDATE POIN DI SINI [cite: 125]
                if ($id_customer) {
                    $poin = floor($total / 1000);
                    if ($poin > 0) {
                        $pdo->prepare("INSERT INTO poin_customer (id_customer, total_poin) VALUES (?,?) ON DUPLICATE KEY UPDATE total_poin = total_poin + ?")
                            ->execute([$id_customer, $poin, $poin]);
                        $pdo->prepare("INSERT INTO riwayat_poin (id_customer, id_transaksi, poin_didapat) VALUES (?,?,?)")
                            ->execute([$id_customer, $id_transaksi, $poin]);
                    }
                }
            } else {
                // Jalur Transaksi Baru untuk Manual Meja Kasir (Offline) [cite: 121]
                $stmt = $pdo->prepare("INSERT INTO transaksi (id_kasir, id_customer, tanggal, total_harga, nominal_bayar, kembalian, status, created_at) VALUES (?,?,CURDATE(),?,?,?,'selesai',NOW())");
                $stmt->execute([$_SESSION['user_id'], $id_customer, $total, $nominal, $kembalian]);
                $id_transaksi = $pdo->lastInsertId();

                // Simpan detail item & Potong Stok Offline [cite: 121]
                foreach ($cart_items as $item) {
                    $pdo->prepare("INSERT INTO detail_transaksi (id_transaksi, id_menu, jumlah, harga_satuan, subtotal) VALUES (?,?,?,?,?)")
                        ->execute([$id_transaksi, $item['id_menu'], $item['jumlah'], $item['harga_satuan'], $item['subtotal']]);
                    
                    $pdo->prepare("UPDATE stok SET jumlah_stok = jumlah_stok - ? WHERE id_menu = ?")
                        ->execute([$item['jumlah'], $item['id_menu']]);
                }

                // Hitung perolehan poin offline member [cite: 125]
                if ($id_customer) {
                    $poin = floor($total / 1000);
                    if ($poin > 0) {
                        $pdo->prepare("INSERT INTO poin_customer (id_customer, total_poin) VALUES (?,?) ON DUPLICATE KEY UPDATE total_poin = total_poin + ?")
                            ->execute([$id_customer, $poin, $poin]);
                        $pdo->prepare("INSERT INTO riwayat_poin (id_customer, id_transaksi, poin_didapat) VALUES (?,?,?)")
                            ->execute([$id_customer, $id_transaksi, $poin]);
                    }
                }
            }

            $pdo->commit();
            if (!$is_online) { $_SESSION['cart'] = []; }
            $_SESSION['last_transaksi'] = $id_transaksi;
            
            header('Location: struk.php');
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Transaksi gagal diproses: ' . $e->getMessage();
        }
    }
}

$customers = $pdo->query("SELECT id, nama_user FROM users WHERE role='pelanggan'")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"><title>Proses Pembayaran Kasir</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-4" style="max-width:480px">
  <div class="card shadow-sm border-0">
    <div class="card-body">
      <h5 class="fw-bold mb-3 text-dark"><?= $is_online ? 'Pelunasan Pesanan Online #' . $id_transaksi_online : 'Form Pembayaran Kasir (Offline)' ?></h5>
      <?php if ($error): ?>
        <div class="alert alert-danger small py-2"><?= $error ?></div>
      <?php endif; ?>
      
      <table class="table table-sm mb-3 small">
        <thead>
            <tr class="table-light">
                <th>Item Menu</th>
                <th>Qty</th>
                <th class="text-end">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($cart_items as $item): ?>
            <tr>
              <td><?= htmlspecialchars($item['nama']) ?></td>
              <td>x<?= $item['jumlah'] ?? $item['qty'] ?></td>
              <td class="text-end">Rp <?= number_format($item['subtotal'],0,',','.') ?></td>
            </tr>
            <?php endforeach; ?>
            <tr class="fw-bold border-top table-active">
              <td colspan="2">Total Wajib Lunas</td>
              <td class="text-end text-danger">Rp <?= number_format($total,0,',','.') ?></td>
            </tr>
        </tbody>
      </table>
      
      <form method="POST">
        <?php if (!$is_online): ?>
        <div class="mb-3">
          <label class="form-label small fw-medium">Pilih Akun Member Customer (Opsional)</label>
          <select name="id_customer" class="form-select form-select-sm">
            <option value="">-- Melayani Tanpa Member --</option>
            <?php foreach ($customers as $c): ?>
            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nama_user']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <?php endif; ?>
        
        <div class="mb-3">
          <label class="form-label small fw-semibold">Uang Nominal Diterima (Rp)</label>
          <input type="number" name="nominal_bayar" class="form-control form-control-lg text-center fw-bold text-primary" min="<?= $total ?>" placeholder="0" required autofocus>
        </div>
        <button type="submit" class="btn btn-success w-100 fw-bold">Proses Pembayaran & Selesai</button>
        <a href="dashboard.php" class="btn btn-outline-secondary w-100 mt-2 btn-sm">Kembali</a>
      </form>
    </div>
  </div>
</div>
</body>
</html>