<?php
session_start();
include 'koneksi.php';
if (isset($_SESSION['id_user'])) {
    $id = $_SESSION['id_user'];
    mysqli_query($conn, "INSERT INTO log_aktivitas (id_user, aktivitas) VALUES ($id, 'Logout dari sistem POS')");
}
session_destroy();
header("Location: login.php");
exit;
?>