<?php
include 'auth.php';
hanya_admin();
include 'koneksi.php';

$logs = mysqli_query($conn, "SELECT l.*, u.nama_lengkap, u.role 
                             FROM log_aktivitas l 
                             JOIN users u ON l.id_user = u.id_user 
                             ORDER BY l.id_log DESC LIMIT 30");
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Log Aktivitas — Kedai Kopi Senja</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include 'sidebar.php'; ?>

<main class="main-content">
  <header class="topbar">
    <div class="topbar-title">
      <h1>Log Aktivitas (Audit Trail)</h1>
      <p>Riwayat akses login dan aktivitas pengguna sistem POS.</p>
    </div>
  </header>

  <div class="card">
    <div class="card-header"><h3>Aktivitas Terbaru</h3></div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Waktu</th>
            <th>Pengguna</th>
            <th>Role</th>
            <th>Aktivitas</th>
          </tr>
        </thead>
        <tbody>
          <?php while($l = mysqli_fetch_assoc($logs)): ?>
          <tr>
            <td><?= $l['waktu']; ?></td>
            <td><strong><?= $l['nama_lengkap']; ?></strong></td>
            <td><span class="badge badge-method" style="text-transform:capitalize;"><?= $l['role']; ?></span></td>
            <td><?= $l['aktivitas']; ?></td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</main>
</body>
</html>