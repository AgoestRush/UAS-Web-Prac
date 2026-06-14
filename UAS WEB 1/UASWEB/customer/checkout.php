<?php
require '../includes.php';
require '../config.php';

$id_cust = $_SESSION['user_id'];
$is_admin = ($_SESSION['role'] === 'admin');

// Aksi hapus item / kosongkan keranjang
if (isset($_GET['action'])) {
    if ($_GET['action'] == 'delete' && isset($_GET['id'])) {
        unset($_SESSION['keranjang'][$_GET['id']]);
    } elseif ($_GET['action'] == 'clear') {
        $_SESSION['keranjang'] = [];
    }
    header("Location: checkout.php");
    exit;
}

// Proses Simpan Pesanan (Checkout Mandiri Customer)
if (isset($_POST['proses_checkout'])) {
    if (empty($_SESSION['keranjang'])) {
        header("Location: checkout.php?error=keranjang_kosong");
        exit;
    }

    try {
        $pdo->beginTransaction();

        // 1. Hitung total harga dan kumpulkan item yang valid
        $total_harga = 0;
        $items_to_buy = [];
        foreach ($_SESSION['keranjang'] as $id_menu => $qty) {
            $stmt = $pdo->prepare("SELECT m.*, s.jumlah_stok FROM menu m JOIN stok s ON m.id_menu=s.id_menu WHERE m.id_menu = ?");
            $stmt->execute([$id_menu]);
            $menu = $stmt->fetch();

            if (!$menu || $menu['jumlah_stok'] < $qty) {
                throw new Exception("Stok untuk menu '" . ($menu['nama_menu'] ?? 'Tidak Diketahui') . "' tidak mencukupi.");
            }

            $subtotal = $menu['harga'] * $qty;
            $total_harga += $subtotal;

            $items_to_buy[] = [
                'id_menu' => $menu['id_menu'],
                'qty' => $qty,
                'harga' => $menu['harga'],
                'subtotal' => $subtotal
            ];
        }

        // 2. Simpan Nota Utama ke tabel transaksi dengan status 'pending'
        $stmt_tx = $pdo->prepare("INSERT INTO transaksi (id_customer, id_kasir, tanggal, total_harga, nominal_bayar, kembalian, status, created_at) VALUES (?, NULL, CURDATE(), ?, NULL, NULL, 'pending', NOW())");
        $stmt_tx->execute([$id_cust, $total_harga]);
        $id_transaksi = $pdo->lastInsertId();

        // 3. Simpan Rincian Item Menu ke detail_transaksi
        foreach ($items_to_buy as $item) {
            $stmt_detail = $pdo->prepare("INSERT INTO detail_transaksi (id_transaksi, id_menu, jumlah, harga_satuan, subtotal) VALUES (?, ?, ?, ?, ?)");
            $stmt_detail->execute([
                $id_transaksi, 
                $item['id_menu'], 
                $item['qty'], 
                $item['harga'], 
                $item['subtotal']
            ]);
            // Stok baru dipotong di kasir saat pembayaran sukses.
        }

        $pdo->commit();

        // Kosongkan session keranjang belanja milik customer
        $_SESSION['keranjang'] = [];

        header("Location: riwayat.php?status=success");
        exit;

    } catch (Exception $e) {
        $pdo->rollBack();
        die("Checkout Gagal: " . $e->getMessage());
    }
}

// Menghitung total keranjang
$total_bayar = 0;
$detail_keranjang = [];
if (!empty($_SESSION['keranjang'])) {
    foreach ($_SESSION['keranjang'] as $id_menu => $qty) {
        $stmt = $pdo->prepare("SELECT * FROM menu WHERE id_menu = ?");
        $stmt->execute([$id_menu]);
        $menu = $stmt->fetch();
        if ($menu) {
            $sub = $menu['harga'] * $qty;
            $total_bayar += $sub;
            $detail_keranjang[] = [
                'id_menu' => $menu['id_menu'],
                'nama_menu' => $menu['nama_menu'],
                'harga' => $menu['harga'],
                'qty' => $qty,
                'subtotal' => $sub
            ];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><title>Keranjang & Checkout</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-dark px-3 mb-4">
  <span class="navbar-brand fw-semibold">Checkout Pesanan Mandiri</span>
  <a href="katalog.php" class="btn btn-outline-light btn-sm">Kembali Ke Katalog</a>
</nav>

<div class="container" style="max-width: 700px;">
    
    <?php if ($is_admin): ?>
        <div class="alert alert-warning shadow-sm border-0 mb-3 py-2 small">
            <i class="fa-solid fa-user-shield text-danger me-2"></i><strong>Mode Pratinjau Admin:</strong> Mensimulasikan halaman keranjang checkout pembeli.
        </div>
    <?php endif; ?>

    <div class="card shadow-sm border-0">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold m-0"><i class="fa-solid fa-shopping-bag text-primary me-2"></i>Konfirmasi Pesanan Anda</h5>
                <?php if(!empty($detail_keranjang)): ?>
                    <a href="checkout.php?action=clear" class="text-danger small text-decoration-none" onclick="return confirm('Kosongkan semua isi keranjang?')">Kosongkan Keranjang</a>
                <?php endif; ?>
            </div>

            <?php if(empty($detail_keranjang)): ?>
                <div class="text-center my-5">
                    <p class="text-muted mb-3">Keranjang belanja Anda masih kosong.</p>
                    <a href="katalog.php" class="btn btn-primary btn-sm px-4">Lihat Menu Kopi</a>
                </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr class="table-light small">
                            <th>Nama Menu</th>
                            <th>Harga</th>
                            <th class="text-center">Jumlah</th>
                            <th class="text-end">Subtotal</th>
                            <th class="text-center">Hapus</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($detail_keranjang as $item): ?>
                        <tr>
                            <td><span class="fw-semibold small"><?= htmlspecialchars($item['nama_menu']) ?></span></td>
                            <td class="small">Rp <?= number_format($item['harga'], 0, ',', '.') ?></td>
                            <td class="text-center small"><?= $item['qty'] ?></td>
                            <td class="text-end small fw-semibold text-dark">Rp <?= number_format($item['subtotal'], 0, ',', '.') ?></td>
                            <td class="text-center">
                                <a href="checkout.php?action=delete&id=<?= $item['id_menu'] ?>" class="text-danger"><i class="fa-solid fa-trash-can small"></i></a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="border-top pt-3 mt-2">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="fw-bold small">Total Pembayaran:</span>
                    <h4 class="text-danger fw-bold mb-0">Rp <?= number_format($total_bayar, 0, ',', '.') ?></h4>
                </div>
                
                <div class="alert alert-info-subtle text-info small border-0 p-2 mb-3" style="font-size: 11px;">
                    <i class="fa-solid fa-info-circle me-1"></i> Estimasi perolehan loyalty poin: <strong>+<?= floor($total_bayar/1000) ?> Poin</strong>. (Poin akan masuk setelah pesanan dilunasi).
                </div>

                <form action="checkout.php" method="POST">
                    <button type="submit" name="proses_checkout" class="btn btn-success w-100 fw-semibold" onclick="return confirm('Konfirmasi pembelian? Silakan menuju kasir untuk melakukan pembayaran setelah menekan tombol ini.')">
                        <i class="fa-solid fa-check-circle me-1"></i> Selesaikan & Pesan Sekarang
                    </button>
                </form>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>