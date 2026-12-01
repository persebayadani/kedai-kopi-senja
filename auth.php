<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit;
}

// Fungsi khusus untuk halaman yang hanya boleh dibuka Admin
function hanya_admin() {
    if ($_SESSION['role'] !== 'admin') {
        echo "<script>alert('Akses ditolak! Halaman ini khusus Admin.'); window.location='index.php';</script>";
        exit;
    }
}
?>