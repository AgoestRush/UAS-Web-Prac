<?php
include 'config.php'; // Menggunakan file config.php yang sudah kita satukan kemarin

$success_message = "";
$error_message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $nama_user = mysqli_real_escape_string($conn, $_POST['nama_user']);
    $email    = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password']; 

    $cek_user = mysqli_query($conn, "SELECT * FROM users WHERE username = '$username' OR email = '$email'");
    
    if (mysqli_num_rows($cek_user) > 0) {
        $error_message = "Username atau Email sudah terdaftar! Gunakan yang lain.";
    } else {
        // Mendaftarkan user baru dengan role otomatis sebagai 'pelanggan' [cite: 118-122, 176]
        $query = "INSERT INTO users (username, nama_user, email, password, role) VALUES ('$username', '$nama_user', '$email', '$password', 'pelanggan')";
        
        if (mysqli_query($conn, $query)) {
            $success_message = "Pendaftaran berhasil! Silakan <a href='login.php'>Login di sini</a>.";
        } else {
            $error_message = "Gagal mendaftar, terjadi kesalahan sistem.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Akun - Kedai Kopi</title>
    <style>
        body { font-family: Arial, sans-serif; display: flex; justify-content: center; align-items: center; height: 100vh; background: #f4f4f4; margin: 0; }
        .box { background: white; padding: 25px; border: 1px solid #ccc; border-radius: 5px; width: 300px; }
        .input-group { margin-bottom: 12px; }
        .input-group input { width: 100%; padding: 8px; box-sizing: border-box; }
        .btn { width: 100%; padding: 10px; background: #2e5c22; color: white; border: none; cursor: pointer; font-weight: bold; }
        .error { color: red; font-size: 13px; margin-bottom: 10px; text-align: center; }
        .success { color: green; font-size: 13px; margin-bottom: 10px; text-align: center; }
    </style>
</head>
<body>

<div class="box">
    <h3 style="text-align: center; margin-top: 0;">DAFTAR AKUN BARU</h3>
    
    <?php if (!empty($error_message)): ?>
        <div class="alert error"><?php echo $error_message; ?></div>
    <?php endif; ?>

    <?php if (!empty($success_message)): ?>
        <div class="alert success"><?php echo $success_message; ?></div>
    <?php endif; ?>

    <form action="" method="POST">
        <div class="input-group">
            <input type="text" name="username" placeholder="Buat Username" required>
        </div>
        <div class="input-group">
            <input type="text" name="nama_user" placeholder="Nama                                                                                                                                                    Anda" required>
        </div>
        <div class="input-group">
            <input type="email" name="email" placeholder="Masukkan Email Identitas" required>
        </div>
        <div class="input-group">
            <input type="password" name="password" placeholder="Buat Password" required>
        </div>
        <button type="submit" class="btn">DAFTAR SEKARANG</button>
    </form>
    
    <p style="text-align: center; font-size: 13px; margin-top: 15px; margin-bottom: 0;">
        Sudah punya akun? <a href="login.php" style="color: #2e5c22; font-weight: bold;">Login di sini</a>
    </p>
</div>

</body>
</html>