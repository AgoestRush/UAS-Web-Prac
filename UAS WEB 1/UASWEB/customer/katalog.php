<?php
require '../includes.php';
require '../config.php';

// Inisialisasi status Super Admin untuk menampilkan banner kendali khusus
$is_admin = ($_SESSION['role'] === 'admin');

// Inisialisasi keranjang jika belum ada di session
if (!isset($_SESSION['keranjang'])) {
    $_SESSION['keranjang'] = [];
}

// Fitur Tambah ke Keranjang
if (isset($_POST['action']) && $_POST['action'] == 'add') {
    $id_menu = $_POST['id_menu'];
    
    // Cek ketersediaan stok terlebih dahulu ke DB
    $stmt = $pdo->prepare("SELECT m.id_menu, s.jumlah_stok FROM menu m JOIN stok s ON m.id_menu=s.id_menu WHERE m.id_menu = ?");
    $stmt->execute([$id_menu]);
    $stok_cek = $stmt->fetch();

    if ($stok_cek && $stok_cek['jumlah_stok'] > 0) {
        // Jika sudah ada di keranjang, cek batas maksimum stok lalu tambah quantity-nya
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

// FITUR PENCARIAN: Menangkap kata kunci pencarian dari form input
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Jika sedang melakukan pencarian, filter data berdasarkan nama_menu atau kategori[cite: 2]
if ($search !== '') {
    $stmt = $pdo->prepare("SELECT m.*, s.jumlah_stok 
                           FROM menu m 
                           JOIN stok s ON m.id_menu = s.id_menu 
                           WHERE m.is_active = 1 AND (m.nama_menu LIKE ? OR m.kategori LIKE ?)");
    $stmt->execute(["%$search%", "%$search%"]);
    $menus = $stmt->fetchAll();
} else {
    // Jika tidak ada pencarian, tampilkan semua menu aktif seperti bawaan asli[cite: 2]
    $menus = $pdo->query("SELECT m.*, s.jumlah_stok FROM menu m JOIN stok s ON m.id_menu=s.id_menu WHERE m.is_active=1")->fetchAll();
}

// Hitung total item di keranjang untuk badge navbar[cite: 2]
$total_item_keranjang = array_sum($_SESSION['keranjang']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Katalog Menu Kedai Kopi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
</head>
<body class="bg-light">

<!-- Navbar Utama -->
<nav class="navbar navbar-dark bg-dark px-3">
  <span class="navbar-brand fw-semibold">E-Katalog Kedai Kopi</span>
  <div>
      <a href="riwayat.php" class="btn btn-lifecycle btn-outline-light btn-sm me-2">Riwayat</a>
      <?php if (!$is_admin): ?>
          <a href="poin.php" class="btn btn-outline-warning btn-sm me-2">Loyalty Poin</a>
      <?php endif; ?>
      <a href="checkout.php" class="btn btn-primary btn-sm me-2">
          <i class="fa-solid fa-shopping-cart"></i> Keranjang 
          <span class="badge bg-danger"><?= $total_item_keranjang ?></span>
      </a>
      <a href="../logout.php" class="btn btn-danger btn-sm">Keluar</a>
  </div>
</nav>

<div class="container mt-4">
    <!-- Banner Navigasi Kembali Khusus Super Admin -->
    <?php if ($is_admin): ?>
        <div class="alert alert-warning d-flex justify-content-between align-items-center shadow-sm border-0 mb-4 py-2">
            <div class="small"><i class="fa-solid fa-user-shield text-danger me-2"></i><strong>Mode Pratinjau Admin:</strong> Uji coba fitur pencarian katalog pelanggan.</div>
            <a href="../admin/dashboard.php" class="btn btn-dark btn-sm fw-semibold" style="font-size: 13px;"><i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Dashboard Admin</a>
        </div>
    <?php endif; ?>

    <h4 class="fw-bold mb-1 text-center">Daftar Menu Kopi Hari Ini</h4>
    <p class="text-muted small text-center mb-4">Temukan minuman dan kudapan kesukaan Anda</p>
    
    <!-- Bar Pencarian (Search Bar) -->
    <div class="row justify-content-center mb-4">
        <div class="col-md-6">
            <form action="katalog.php" method="GET" class="d-flex shadow-sm rounded">
                <input type="text" name="search" class="form-control" placeholder="Cari nama kopi atau kategori..." value="<?= htmlspecialchars($search) ?>" autofocus>
                <button type="submit" class="btn btn-primary px-3">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </button>
                <?php if ($search !== ''): ?>
                    <a href="katalog.php" class="btn btn-lifecycle btn-secondary px-3 d-flex align-items-center justify-content-center" title="Bersihkan Pencarian">
                        <i class="fa-solid fa-times"></i>
                    </a>
                <?php endif; ?>
            </form>
            <?php if ($search !== ''): ?>
                <div class="text-muted small mt-2 ps-1">
                    Menampilkan hasil pencarian untuk: <strong>"<?= htmlspecialchars($search) ?>"</strong> (<?= count($menus) ?> menu ditemukan)
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Tampilan Item Menu Kopi -->
    <div class="row g-3">
        <?php if (empty($menus)): ?>
            <div class="col-12 text-center my-5">
                <i class="fa-solid fa-mug-hot text-muted display-2 mb-3"></i>
                <h5 class="text-muted fw-bold">Menu Tidak Ditemukan</h5>
                <p class="text-muted small mb-3">Maaf, menu dengan kata kunci tersebut tidak tersedia.</p>
                <a href="katalog.php" class="btn btn-sm btn-secondary px-3">Lihat Semua Menu</a>
            </div>
        <?php else: ?>
            <?php foreach($menus as $m): ?>
            <div class="col-6 col-md-4 col-lg-3">
                <div class="card h-100 shadow-sm border-0">
                    <div class="card-body p-3 d-flex flex-column justify-content-between">
                        <div>
                            <h6 class="fw-bold mb-1 text-dark"><?= htmlspecialchars($m['nama_menu']) ?></h6>
                            <p class="text-muted small mb-2" style="font-size:12px; height: 36px; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical;"><?= htmlspecialchars($m['deskripsi']) ?></p>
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
                                    <button type="submit" class="btn btn-success btn-sm w-100 fw-medium">
                                        <i class="fa-solid fa-plus small"></i> Tambah ke Keranjang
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
        <?php endif; ?>
    </div>
</div>
</body>
</html>