<?php
session_start();
include 'config.php';

$error_message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];

    $query = "SELECT * FROM users WHERE username = '$username' OR email = '$username'";
    $result = mysqli_query($conn, $query);

    if (mysqli_num_rows($result) > 0) {
        $user_data = mysqli_fetch_assoc($result);
        $now = date('Y-m-d H:i:s');

        if ($user_data['lockout_until'] && $user_data['lockout_until'] > $now) {
            $error_message = "Akun dikunci sementara karena salah password 3 kali! Silakan coba lagi nanti.";
        } else {
            if ($password === $user_data['password']) {

                mysqli_query($conn, "UPDATE users SET login_attempts = 0, lockout_until = NULL WHERE id = ".$user_data['id']);

                $_SESSION['user_id']   = $user_data['id'];
                $_SESSION['username']  = $user_data['username'];
                $_SESSION['role']      = $user_data['role'];

                // Pengalihan halaman ke subfolder proyek UAS kalian
                if ($user_data['role'] == 'admin') {
                    header("Location: admin/dashboard.php"); 
                } elseif ($user_data['role'] == 'kasir') {
                    header("Location: kasir/dashboard.php"); 
                } else {
                    header("Location: customer/katalog.php"); 
                }
                exit();
            } else {
                $attempts = $user_data['login_attempts'] + 1;
                
                if ($attempts >= 3) {
                    $lockout_time = date('Y-m-d H:i:s', strtotime('+30 seconds'));
                    mysqli_query($conn, "UPDATE users SET login_attempts = $attempts, lockout_until = '$lockout_time' WHERE id = ".$user_data['id']);
                    $error_message = "Salah password 3 kali! Akun Anda dikunci selama 30 detik.";
                } else {
                    mysqli_query($conn, "UPDATE users SET login_attempts = $attempts WHERE id = ".$user_data['id']);
                    $error_message = "Password salah! Percobaan ke-$attempts dari 3.";
                }
            }
        }
    } else {
        $error_message = "Username atau Email tidak ditemukan!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login - Kedai Kopi</title>
    <style>
        body { font-family: Arial, sans-serif; display: flex; justify-content: center; align-items: center; height: 100vh; background: #f4f4f4; margin: 0; }
        .box { background: white; padding: 25px; border: 1px solid #ccc; border-radius: 5px; width: 300px; }
        .input-group { margin-bottom: 12px; }
        .input-group input { width: 100%; padding: 8px; box-sizing: border-box; }
        .btn { width: 100%; padding: 10px; background: #5c3c22; color: white; border: none; cursor: pointer; font-weight: bold; }
        .error { color: red; font-size: 13px; margin-bottom: 10px; text-align: center; }
    </style>
</head>
<body>

<div class="box">
    <h3 style="text-align: center; margin-top: 0;">FORM LOGIN</h3>
    
    <?php if (!empty($error_message)): ?>
        <div class="error"><?php echo $error_message; ?></div>
    <?php endif; ?>

    <form action="" method="POST">
        <div class="input-group">
            <input type="text" name="username" placeholder="Username atau Email" required>
        </div>
        <div class="input-group">
            <input type="password" name="password" placeholder="Password" required>
        </div>
        <button type="submit" class="btn">MASUK</button>
    </form>
    
    <p style="text-align: center; font-size: 13px; margin-top: 15px; margin-bottom: 0;">
        Belum punya akun? <a href="register.php" style="color: #5c3c22; font-weight: bold;">Daftar di sini</a>
    </p>
</div>

</body>
</html>