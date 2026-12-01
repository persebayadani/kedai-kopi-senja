<?php
session_start();
include 'koneksi.php';

if (isset($_SESSION['id_user'])) {
    header("Location: index.php");
    exit;
}

$error = "";
if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);

    $q = mysqli_query($conn, "SELECT * FROM users WHERE username='$username' AND password='$password'");
    if (mysqli_num_rows($q) === 1) {
        $u = mysqli_fetch_assoc($q);
        $_SESSION['id_user']      = $u['id_user'];
        $_SESSION['nama_lengkap'] = $u['nama_lengkap'];
        $_SESSION['role']         = $u['role'];

        mysqli_query($conn, "INSERT INTO log_aktivitas (id_user, aktivitas) VALUES ({$u['id_user']}, 'Login ke sistem POS')");

        header("Location: index.php");
        exit;
    } else {
        $error = "Username atau password salah!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login — Kedai Kopi Senja POS</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="style.css">
  <style>
    body { margin: 0; padding: 0; display: flex; min-height: 100vh; background: #FFF; }
    .login-left {
      flex: 1.15;
      background: linear-gradient(rgba(30, 25, 22, 0.65), rgba(30, 25, 22, 0.85)),
                  url('https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?w=1200') center/cover no-repeat;
      color: #FFF;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      padding: 48px 56px;
    }
    .login-left h1 {
      font-family: 'Cormorant Garamond', serif;
      font-size: 52px;
      line-height: 1.1;
      margin-bottom: 14px;
    }
    .login-left p { font-size: 15px; color: #D8CFC7; max-width: 440px; line-height: 1.6; }
    .login-right {
      flex: 0.85;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 40px;
      background: var(--bg-main);
    }
    .login-box { width: 100%; max-width: 390px; }
    @media (max-width: 850px) { .login-left { display: none; } .login-right { flex: 1; } }
  </style>
</head>
<body>

  <!-- Sisi Kiri: Visual Branding -->
  <div class="login-left">
    <div style="display:flex; align-items:center; gap:12px;">
      <div class="brand-icon"><i class="fa-solid fa-mug-hot"></i></div>
      <strong style="font-size:18px; letter-spacing:0.04em;">Kopi Senja POS</strong>
    </div>

    <div>
      <h1>Kelola Kedai Kopi<br>Lebih Cepat &amp; Akurat.</h1>
      <p>Sistem Informasi Kasir dan Manajemen Inventaris terintegrasi real-time dengan otomatisasi stok database dan ekspor laporan Excel.</p>
    </div>

    <div style="font-size:12px; color:#A39A91;">
      &copy; 2026 Kedai Kopi Senja &mdash; Kelompok 6 Basis Data Lanjut
    </div>
  </div>

  <!-- Sisi Kanan: Form Login -->
  <div class="login-right">
    <div class="card login-box" style="padding:36px;">
      <h2 style="font-size:24px; font-weight:700; margin-bottom:6px;">Selamat Datang</h2>
      <p style="font-size:13px; color:var(--ink-muted); margin-bottom:24px;">Silakan masuk menggunakan akun pegawai Anda.</p>

      <?php if($error): ?>
        <div class="alert alert-error"><?= $error; ?></div>
      <?php endif; ?>

      <form method="POST">
        <div class="form-group">
          <label>Username</label>
          <input type="text" name="username" class="form-control" placeholder="Masukkan username" required autofocus>
        </div>
        <div class="form-group">
          <label>Password</label>
          <input type="password" name="password" class="form-control" placeholder="••••••••" required>
        </div>
        <button type="submit" name="login" class="btn btn-primary" style="width:100%; justify-content:center; padding:13px; margin-top:8px;">
          <i class="fa-solid fa-right-to-bracket"></i> Masuk Sistem
        </button>
      </form>

      <div style="margin-top:22px; padding-top:16px; border-top:1px solid var(--border); text-align:center;">
        <p style="font-size:12px; color:var(--ink-muted); margin-bottom:10px;">Isi cepat akun demo:</p>
        <div style="display:flex; gap:8px; justify-content:center;">
          <button type="button" class="btn btn-outline btn-sm" onclick="isiDemo('admin','admin123')">
            <i class="fa-solid fa-user-shield"></i> Demo Admin
          </button>
          <button type="button" class="btn btn-outline btn-sm" onclick="isiDemo('kasir1','kasir123')">
            <i class="fa-solid fa-user"></i> Demo Kasir
          </button>
        </div>
      </div>
    </div>
  </div>

<script>
function isiDemo(u, p) {
  document.querySelector('input[name="username"]').value = u;
  document.querySelector('input[name="password"]').value = p;
}
</script>
</body>
</html>