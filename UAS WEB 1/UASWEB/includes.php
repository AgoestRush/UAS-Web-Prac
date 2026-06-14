<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Proteksi: Jika belum login, tendang balik ke halaman login utama
if (!isset($_SESSION['user_id'])) {
    header('Location: /UAS%20Web/login.php');
    exit;
}

// Validasi Role Hak Akses Aktor
function requireRole($role) {
    // FITUR BYPASS: Jika role yang login adalah 'admin', bypass semua pengecekan
    // karena admin memiliki hak full access ke segala sistem operasional kedai kopi 
    if ($_SESSION['role'] === 'admin') {
        return;
    }
    
    if ($_SESSION['role'] !== $role) {
        header('Location: /UAS%20Web/login.php');
        exit;
    }
}
?>