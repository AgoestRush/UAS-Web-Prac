<!-- <?php
require '../includes.php';
requireRole('pelanggan');
require '../config.php';

// Inisialisasi keranjang jika belum ada
if (!isset($_SESSION['keranjang'])) {
    $_SESSION['keranjang'] = [];
}

// Fitur Tambah ke Keranjang
if (isset($_POST['action']) && $_POST['action'] == 'add') {
    $id_menu = $_POST['id_menu'];
    
    // Cek stok terlebih dahulu ke DB
    $stmt = $pdo->prepare("SELECT m.id_menu, s.jumlah_stok FROM menu m JOIN stok s ON m.id_menu=s.id_menu WHERE m.id_menu = ?");
    $stmt->execute([$id_menu]);
    $stok_cek = $stmt->fetch();

    if ($stok_cek && $stok_cek['jumlah_stok'] > 0) {
        // Jika sudah ada di keranjang, tambah quantity nya
        if (isset($_SESSION['keranjang'][$id_menu])) {
            if ($_SESSION['keranjang'][$id_menu] < $stok_cek['jumlah_stok']) {
                $_SESSION['keranjang'][$id_menu]++;
            }
        } else {
            $_SESSION['keranjang'][$id_menu] = 1;
        }
    }
    header("Location: katalog.php");
    exit;
}

$menus = $pdo->query("SELECT m.*, s.jumlah_stok FROM menu m JOIN stok s ON m.id_menu=s.id_menu WHERE m.is_active=1")->fetchAll();

// Hitung total item di keranjang untuk badge navbar
$total_item_keranjang = array_sum($_SESSION['keranjang']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><title>Katalog Menu Kedai Kopi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-dark px-3">
  <span class="navbar-brand fw-semibold">E-Katalog Kedai Kopi</span>
  <div>
      <a href="riwayat.php" class="btn btn-outline-light btn-sm me-2">Riwayat</a>
      <a href="poin.php" class="btn btn-outline-warning btn-sm me-2">Loyalty Poin</a>
      <a href="checkout.php" class="btn btn-primary btn-sm me-2">
          <i class="fa-solid fa-shopping-cart"></i> Keranjang 
          <span class="badge bg-danger"><?= $total_item_keranjang ?></span>
      </a>
      <a href="../logout.php" class="btn btn-danger btn-sm">Keluar</a>
  </div>
</nav>
<div class="container mt-4">
    <h4 class="fw-bold mb-3 text-center">Daftar Menu Kopi Hari Ini</h4>
    <div class="row g-3">
        <?php foreach($menus as $m): ?>
        <div class="col-6 col-md-4 col-lg-3">
            <div class="card h-100 shadow-sm border-0">
                <div class="card-body p-3 d-flex flex-column justify-content-between">
                    <div>
                        <h6 class="fw-bold mb-1 text-dark"><?= htmlspecialchars($m['nama_menu']) ?></h6>
                        <p class="text-muted small mb-2" style="font-size:12px;"><?= htmlspecialchars($m['deskripsi']) ?></p>
                    </div>
                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-primary fw-semibold small">Rp <?= number_format($m['harga'],0,',','.') ?></span>
                            <span class="badge bg-<?= $m['jumlah_stok'] > 0 ? 'success' : 'danger' ?>-subtle text-<?= $m['jumlah_stok'] > 0 ? 'success' : 'danger' ?>" style="font-size:10px;">
                                <?= $m['jumlah_stok'] > 0 ? 'Tersedia (' . $m['jumlah_stok'] . ')' : 'Habis' ?>
                            </span>
                        </div>
                        <?php if($m['jumlah_stok'] > 0): ?>
                            <form action="katalog.php" method="POST">
                                <input type="hidden" name="id_menu" value="<?= $m['id_menu'] ?>">
                                <input type="hidden" name="action" value="add">
                                <button type="submit" class="btn btn-success btn-sm w-100">
                                    <i class="fa-solid fa-plus small"></i> Tambah
                                </button>
                            </form>
                        <?php else: ?>
                            <button class="btn btn-secondary btn-sm w-100" disabled>Habis</button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
</body>
</html> -->