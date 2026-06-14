<?php
require '../includes.php';
requireRole('admin');
require '../config.php';

// Aksi Update Jumlah Stok
if (isset($_POST['update_stok'])) {
    $id_stok = $_POST['id_stok'];
    $jumlah = $_POST['jumlah_stok'];
    $minimum = $_POST['stok_minimum'];

    $pdo->prepare("UPDATE stok SET jumlah_stok = ?, stok_minimum = ?, updated_by = ? WHERE id_stok = ?")
        ->execute([$jumlah, $minimum, $_SESSION['user_id'], $id_stok]);
    header('Location: stok.php');
    exit;
}

$stok_data = $pdo->query("SELECT s.*, m.nama_menu FROM stok s JOIN menu m ON s.id_menu = m.id_menu")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><title>Manajemen Stok Gudang</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4" style="max-width: 800px;">
    <div class="d-flex justify-content-between mb-4"><h3 class="fw-bold">Gudang Ketersediaan Stok</h3><a href="dashboard.php" class="btn btn-secondary btn-sm">Kembali</a></div>
    <div class="card p-3 shadow-sm">
        <table class="table table-sm small align-middle">
            <thead><tr><th>Nama Menu</th><th>Stok Sekarang</th><th>Batas Minimum</th><th>Aksi Simpan</th></tr></thead>
            <tbody>
                <?php foreach($stok_data as $s): ?>
                <tr>
                    <form method="POST">
                        <td><?= htmlspecialchars($s['nama_menu']) ?></td>
                        <td><input type="number" name="jumlah_stok" value="<?= $s['jumlah_stok'] ?>" min="0" class="form-control form-control-sm d-inline-block" style="width: 80px;" required></td>
                        <td><input type="number" name="stok_minimum" value="<?= $s['stok_minimum'] ?>" min="0" class="form-control form-control-sm d-inline-block" style="width: 80px;" required></td>
                        <td>
                            <input type="hidden" name="id_stok" value="<?= $s['id_stok'] ?>">
                            <button name="update_stok" class="btn btn-success btn-sm py-0">Update</button>
                        </td>
                    </form>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>