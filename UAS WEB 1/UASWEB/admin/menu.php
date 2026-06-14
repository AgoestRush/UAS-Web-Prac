<?php
require '../includes.php';
requireRole('admin');
require '../config.php';

$error_message = "";
$success_message = "";

// ==========================================
// 1. ISI LOGIKA CRUD (CREATE, UPDATE, DELETE)
// ==========================================

// Aksi A: Tambah Menu Baru (Create)
if (isset($_POST['tambah_menu'])) {
    $nama = $_POST['nama_menu'];
    $deskripsi = $_POST['deskripsi'];
    $harga = $_POST['harga'];
    $kategori = $_POST['kategori'];

    $pdo->prepare("INSERT INTO menu (nama_menu, deskripsi, harga, kategori, is_active) VALUES (?, ?, ?, ?, 1)")
        ->execute([$nama, $deskripsi, $harga, $kategori]);
    $id_baru = $pdo->lastInsertId();
    
    // Otomatis membuat baris stok awal kosong di database stok
    $pdo->prepare("INSERT INTO stok (id_menu, jumlah_stok, stok_minimum, updated_by) VALUES (?, 0, 5, ?)")
        ->execute([$id_baru, $_SESSION['user_id']]);
    
    header('Location: menu.php?success=Menu berhasil ditambahkan');
    exit;
}

// Aksi B: Simpan Perubahan Menu (Update)
if (isset($_POST['update_menu'])) {
    $id_menu = $_POST['id_menu'];
    $nama = $_POST['nama_menu'];
    $deskripsi = $_POST['deskripsi'];
    $harga = $_POST['harga'];
    $kategori = $_POST['kategori'];

    $pdo->prepare("UPDATE menu SET nama_menu = ?, deskripsi = ?, harga = ?, kategori = ? WHERE id_menu = ?")
        ->execute([$nama, $deskripsi, $harga, $kategori, $id_menu]);
    
    header('Location: menu.php?success=Menu berhasil diperbarui');
    exit;
}

// Aksi C: Hapus Menu dari Sistem (Delete)
if (isset($_GET['hapus'])) {
    $id_hapus = $_GET['hapus'];
    try {
        // Mencoba menghapus data menu
        $pdo->prepare("DELETE FROM menu WHERE id_menu = ?")->execute([$id_hapus]);
        header('Location: menu.php?success=Menu berhasil dihapus dari sistem');
        exit;
    } catch (Exception $e) {
        // Menangani jika gagal karena item menu terikat riwayat transaksi kasir
        $error_message = "Menu tidak bisa dihapus secara permanen karena memiliki data riwayat transaksi kasir! Solusi: Silakan klik 'Ubah Status' menjadi Non-Aktif agar tidak muncul di kasir.";
    }
}

// Aksi D: Mengubah Status Aktif/Nonaktif (Toggle)
if (isset($_GET['toggle'])) {
    $id = $_GET['toggle'];
    $pdo->prepare("UPDATE menu SET is_active = NOT is_active WHERE id_menu = ?")->execute([$id]);
    header('Location: menu.php');
    exit;
}

// ==========================================
// 2. PENYIAPAN DATA UNTUK FORM EDIT
// ==========================================
$edit_menu = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM menu WHERE id_menu = ?");
    $stmt->execute([$_GET['edit']]);
    $edit_menu = $stmt->fetch();
}

// Mengambil pesan sukses dari URL jika ada
if (isset($_GET['success'])) {
    $success_message = $_GET['success'];
}

// Menampilkan seluruh katalog menu yang ada di database phpMyAdmin
$all_menu = $pdo->query("SELECT * FROM menu")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Manajemen Menu Kopi - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        body { background-color: #f8f9fa; }
        .card { border-radius: 10px; border: none; }
    </style>
</head>
<body class="bg-light">
<div class="container py-4">
    
    <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
        <h3 class="fw-bold"><i class="fa-solid fa-mug-saucer text-primary me-2"></i>Manajemen Menu Kopi</h3>
        <a href="dashboard.php" class="btn btn-secondary btn-sm"><i class="fa-solid fa-arrow-left me-1"></i> Kembali ke Dashboard</a>
    </div>

    <?php if (!empty($error_message)): ?>
        <div class="alert alert-danger shadow-sm small border-0 mb-4"><?= $error_message ?></div>
    <?php endif; ?>
    <?php if (!empty($success_message)): ?>
        <div class="alert alert-success shadow-sm small border-0 mb-4"><?= htmlspecialchars($success_message) ?></div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-md-4">
            <div class="card p-4 shadow-sm bg-white">
                <?php if ($edit_menu): ?>
                    <h5 class="fw-bold text-warning mb-3"><i class="fa-solid fa-pen-to-square me-2"></i>Edit Menu Kopi</h5>
                    <form method="POST">
                        <input type="hidden" name="id_menu" value="<?= $edit_menu['id_menu'] ?>">
                        
                        <div class="mb-2">
                            <label class="small fw-medium">Nama Menu</label>
                            <input type="text" name="nama_menu" class="form-control form-control-sm" value="<?= htmlspecialchars($edit_menu['nama_menu']) ?>" required>
                        </div>
                        <div class="mb-2">
                            <label class="small fw-medium">Deskripsi Varian</label>
                            <textarea name="deskripsi" class="form-control form-control-sm" rows="3"><?= htmlspecialchars($edit_menu['deskripsi']) ?></textarea>
                        </div>
                        <div class="mb-2">
                            <label class="small fw-medium">Harga Jual (Rp)</label>
                            <input type="number" name="harga" class="form-control form-control-sm" value="<?= $edit_menu['harga'] ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="small fw-medium">Kategori Kopi</label>
                            <input type="text" name="kategori" class="form-control form-control-sm" value="<?= htmlspecialchars($edit_menu['kategori']) ?>" placeholder="Coffee / Non-Coffee" required>
                        </div>
                        <div class="d-flex gap-2">
                            <button name="update_menu" class="btn btn-warning btn-sm w-100 fw-semibold text-white">Simpan Perubahan</button>
                            <a href="menu.php" class="btn btn-outline-secondary btn-sm w-50">Batal</a>
                        </div>
                    </form>
                <?php else: ?>
                    <h5 class="fw-bold text-primary mb-3"><i class="fa-solid fa-plus me-2"></i>Tambah Item Baru</h5>
                    <form method="POST">
                        <div class="mb-2">
                            <label class="small fw-medium">Nama Menu</label>
                            <input type="text" name="nama_menu" class="form-control form-control-sm" placeholder="Contoh: Caramel Macchiato" required>
                        </div>
                        <div class="mb-2">
                            <label class="small fw-medium">Deskripsi Varian</label>
                            <textarea name="deskripsi" class="form-control form-control-sm" placeholder="Rincian rasa, espresso, atau takaran susu" rows="3"></textarea>
                        </div>
                        <div class="mb-2">
                            <label class="small fw-medium">Harga Jual (Rp)</label>
                            <input type="number" name="harga" class="form-control form-control-sm" placeholder="Masukkan nominal" required>
                        </div>
                        <div class="mb-3">
                            <label class="small fw-medium">Kategori Kopi</label>
                            <input type="text" name="kategori" class="form-control form-control-sm" placeholder="Coffee / Non-Coffee" required>
                        </div>
                        <button name="tambah_menu" class="btn btn-primary btn-sm w-100 fw-semibold">Simpan Menu Baru</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card p-3 shadow-sm bg-white">
                <table class="table table-hover table-sm small align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Nama Kopi</th>
                            <th>Kategori</th>
                            <th>Harga Jual</th>
                            <th class="text-center">Status</th>
                            <th class="text-center" style="width: 180px;">Aksi Admin</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($all_menu as $m): ?>
                        <tr>
                            <td class="fw-medium"><?= htmlspecialchars($m['nama_menu']) ?></td>
                            <td><span class="text-muted"><?= htmlspecialchars($m['kategori']) ?></span></td>
                            <td class="fw-semibold">Rp <?= number_format($m['harga'], 0, ',', '.') ?></td>
                            <td class="text-center">
                                <span class="badge bg-<?= $m['is_active'] ? 'success' : 'danger' ?>-subtle text-<?= $m['is_active'] ? 'success' : 'danger' ?>">
                                    <?= $m['is_active'] ? 'Aktif' : 'Non-Aktif' ?>
                                </span>
                            </td>
                            <td class="text-center">
                                <div class="btn-group btn-group-sm">
                                    <a href="?toggle=<?= $m['id_menu'] ?>" class="btn btn-outline-secondary btn-xs px-2" title="Ubah Status Aktif">
                                        <i class="fa-solid fa-power-off"></i>
                                    </a>
                                    <a href="?edit=<?= $m['id_menu'] ?>" class="btn btn-outline-warning btn-xs px-2" title="Edit Item">
                                        <i class="fa-solid fa-edit"></i>
                                    </a>
                                    <a href="?hapus=<?= $m['id_menu'] ?>" onclick="return confirm('Apakah Anda yakin ingin menghapus varian menu <?= htmlspecialchars($m['nama_menu']) ?> secara permanen?');" class="btn btn-outline-danger btn-xs px-2" title="Hapus Item">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</body>
</html>