<?php
require '../includes.php';
requireRole('kasir'); // Di-bypass otomatis oleh includes.php jika user adalah admin
require '../config.php';

$is_admin = ($_SESSION['role'] === 'admin'); // Cek apakah Super Admin sedang berkunjung

// ==========================================
// LOGIKA UTAMA KERANJANG & TRANSAKSI KASIR
// ==========================================

// 1. Tambah ke keranjang belanja offline kasir
if (isset($_POST['tambah'])) {
    $id_menu = $_POST['id_menu'];
    $stmt = $pdo->prepare("SELECT m.*, s.jumlah_stok FROM menu m JOIN stok s ON m.id_menu=s.id_menu WHERE m.id_menu=?");
    $stmt->execute([$id_menu]);
    $menu = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($menu && $menu['jumlah_stok'] > 0) {
        $qty_sekarang = $_SESSION['cart'][$id_menu]['jumlah'] ?? 0;
        // Memastikan input kasir tidak melebihi stok gudang yang tersedia
        if ($qty_sekarang < $menu['jumlah_stok']) {
            if (!isset($_SESSION['cart'][$id_menu])) {
                $_SESSION['cart'][$id_menu] = [
                    'nama' => $menu['nama_menu'],
                    'harga' => $menu['harga'],
                    'jumlah' => 1
                ];
            } else {
                $_SESSION['cart'][$id_menu]['jumlah']++;
            }
        }
    }
    // Redirect setelah POST agar aman dari resubmit data saat page di-refresh
    header('Location: dashboard.php');
    exit;
}

// 2. Hapus item tertentu dari keranjang belanja kasir
if (isset($_GET['hapus'])) {
    unset($_SESSION['cart'][$_GET['hapus']]);
    header('Location: dashboard.php');
    exit;
}

// 3. Ambil semua katalog menu kopi yang aktif dari database db_kedaikopii
$menus = $pdo->query("SELECT m.*, s.jumlah_stok FROM menu m JOIN stok s ON m.id_menu=s.id_menu WHERE m.is_active=1")->fetchAll(PDO::FETCH_ASSOC);

// 4. Ambil data Antrean Pesanan Mandiri Customer (Status: Pending) untuk disinkronkan ke tabel bawah
$antrean = $pdo->query("SELECT t.*, u.nama_user AS nama_pelanggan FROM transaksi t LEFT JOIN users u ON t.id_customer = u.id WHERE t.status='pending' ORDER BY t.id_transaksi ASC")->fetchAll(PDO::FETCH_ASSOC);

$cart = $_SESSION['cart'] ?? [];
$total = array_sum(array_map(fn($i) => $i['harga'] * $i['jumlah'], $cart));
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Dashboard Kasir - Transaksi Kedai</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
  <style>
      body { background-color: #f8f9fa; }
      .navbar { background-color: #0d6efd !important; }
      .card { border-radius: 8px; }
      .btn-xs { padding: 2px 8px; font-size: 11px; border-radius: 3px; }
      .text-danger-custom { color: #dc3545; font-weight: bold; }
  </style>
</head>
<body>

<nav class="navbar navbar-dark shadow-sm py-2 px-3">
  <div class="container-fluid d-flex justify-content-between align-items-center">
    <span class="navbar-brand fw-bold m-0"><i class="fa-solid fa-cash-register me-2"></i>Kasir App Kedai Kopi</span>
    <span class="text-white small">Halo, Operator: <strong><?= htmlspecialchars($_SESSION['username']) ?></strong></span>
    <a href="../logout.php" class="btn btn-outline-light btn-sm px-3 fw-medium">Logout</a>
  </div>
</nav>

<div class="container-fluid mt-3 px-3">
    
  <?php if ($is_admin): ?>
      <div class="alert alert-warning d-flex justify-content-between align-items-center shadow-sm border-0 mb-3 py-2">
          <div class="small">
              <i class="fa-solid fa-user-shield text-danger me-2"></i>
              <strong>Mode Simulasi Akses Admin:</strong> Anda sedang memantau halaman ruang operasional meja kasir.
          </div>
          <a href="../admin/dashboard.php" class="btn btn-dark btn-sm fw-semibold" style="font-size: 13px;">
              <i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Dashboard Admin
          </a>
      </div>
  <?php endif; ?>

  <div class="row g-3">
    <div class="col-md-7">
      <h6 class="fw-bold mb-3 text-dark"><i class="fa-solid fa-mug-hot me-1 text-secondary"></i> Daftar Menu Kopi</h6>
      <div class="row g-2">
        <?php foreach ($menus as $m): ?>
        <div class="col-6 col-lg-4">
          <div class="card h-100 shadow-sm border border-light-subtle bg-white">
            <div class="card-body p-3 d-flex flex-column justify-content-between">
              <div>
                <p class="fw-bold mb-1 text-dark" style="font-size: 15px;"><?= htmlspecialchars($m['nama_menu']) ?></p>
                <p class="text-muted small mb-2">Rp <?= number_format($m['harga'], 0, ',', '.') ?></p>
              </div>
              <div>
                <p class="small mb-2 fw-medium <?= $m['jumlah_stok'] <= 3 ? 'text-danger-custom' : 'text-success' ?>" style="font-size: 13px;">
                  Stok: <?= $m['jumlah_stok'] ?>
                </p>
                <?php if ($m['jumlah_stok'] > 0): ?>
                <form method="POST">
                  <input type="hidden" name="id_menu" value="<?= $m['id_menu'] ?>">
                  <button name="tambah" class="btn btn-primary btn-sm w-100 fw-semibold text-center">+ Tambah</button>
                </form>
                <?php else: ?>
                <button class="btn btn-secondary btn-sm w-100 fw-semibold" disabled>Stok Habis</button>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    
    <div class="col-md-5">
        
      <h6 class="fw-bold mb-2 text-dark"><i class="fa-solid fa-basket-shopping me-1 text-secondary"></i> Keranjang Belanja Kasir (Offline)</h6>
      <div class="card shadow-sm border-0 bg-white mb-3">
        <div class="card-body p-3">
          <?php if (empty($cart)): ?>
            <p class="text-muted small text-center my-4">Keranjang masih kosong</p>
          <?php else: ?>
          <table class="table table-sm small align-middle mb-0">
            <thead>
                <tr class="table-light">
                    <th>Item</th>
                    <th>Qty</th>
                    <th>Subtotal</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($cart as $id => $item): ?>
            <tr>
              <td><?= htmlspecialchars($item['nama']) ?></td>
              <td><strong><?= $item['jumlah'] ?></strong></td>
              <td>Rp <?= number_format($item['harga'] * $item['jumlah'], 0, ',', '.') ?></td>
              <td class="text-center">
                  <a href="?hapus=<?= $id ?>" class="text-danger fw-bold text-decoration-none" onclick="return confirm('Hapus item dari keranjang?')">✕</a>
              </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
          <hr class="my-2">
          <div class="d-flex justify-content-between fw-bold text-dark mb-3 small">
            <span>Total Tagihan Belanja:</span>
            <span class="text-primary">Rp <?= number_format($total, 0, ',', '.') ?></span>
          </div>
          <a href="bayar.php" class="btn btn-success w-100 fw-bold btn-sm py-2">Lanjut Pembayaran</a>
          <?php endif; ?>
        </div>
      </div>

      <h6 class="fw-bold mb-2 text-danger"><i class="fa-solid fa-bolt me-1"></i> Antrean Pesanan Mandiri Customer</h6>
      <div class="card shadow-sm border-0 bg-white">
        <div class="card-body p-2">
          <?php if (empty($antrean)): ?>
            <p class="text-muted small text-center my-3">Tidak ada antrean pesanan online aktif saat ini.</p>
          <?php else: ?>
            <table class="table table-hover table-sm small align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Nota</th>
                        <th>Pelanggan</th>
                        <th>Total</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($antrean as $ant): ?>
                    <tr>
                        <td class="fw-bold text-primary">#<?= $ant['id_transaksi'] ?></td>
                        <td><?= $ant['nama_pelanggan'] ? htmlspecialchars($ant['nama_pelanggan']) : 'Umum/Member' ?></td>
                        <td class="fw-semibold text-danger">Rp <?= number_format($ant['total_harga'], 0, ',', '.') ?></td>
                        <td class="text-center">
                            <a href="bayar.php?proses_antrean=<?= $ant['id_transaksi'] ?>" class="btn btn-success btn-xs py-0 fw-medium">
                                Bayar
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
          <?php endif; ?>
        </div>
      </div>

    </div>
  </div>
</div>

</body>
</html>