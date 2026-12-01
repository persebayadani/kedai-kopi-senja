<?php
include 'auth.php';
hanya_admin();
include 'koneksi.php';

$pesan = "";

// Tambah User Baru
if (isset($_POST['tambah_user'])) {
    $nama = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
    $user = mysqli_real_escape_string($conn, $_POST['username']);
    $pass = mysqli_real_escape_string($conn, $_POST['password']);
    $role = mysqli_real_escape_string($conn, $_POST['role']);

    $cek = mysqli_query($conn, "SELECT id_user FROM users WHERE username='$user'");
    if (mysqli_num_rows($cek) > 0) {
        $pesan = "<div class='alert alert-error'>Username <strong>$user</strong> sudah dipakai! Gunakan username lain.</div>";
    } else {
        mysqli_query($conn, "INSERT INTO users (nama_lengkap, username, password, role) VALUES ('$nama', '$user', '$pass', '$role')");
        $pesan = "<div class='alert alert-success'>Akun <strong>$nama</strong> ($role) berhasil ditambahkan!</div>";
    }
}

// Hapus User (tidak bisa hapus akun sendiri yang sedang login)
if (isset($_GET['hapus'])) {
    $id_hapus = intval($_GET['hapus']);
    if ($id_hapus == $_SESSION['id_user']) {
        $pesan = "<div class='alert alert-error'>Tidak bisa menghapus akun yang sedang kamu gunakan login!</div>";
    } else {
        mysqli_query($conn, "DELETE FROM users WHERE id_user = $id_hapus");
        $pesan = "<div class='alert alert-success'>Akun berhasil dihapus.</div>";
    }
}

$users = mysqli_query($conn, "SELECT * FROM users ORDER BY id_user ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Kelola Pegawai — Kedai Kopi Senja</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include 'sidebar.php'; ?>

<main class="main-content">
  <header class="topbar">
    <div class="topbar-title">
      <h1>Kelola Pegawai & Akses</h1>
      <p>Tambah atau hapus akun Admin dan Kasir yang dapat mengakses sistem POS.</p>
    </div>
  </header>

  <?= $pesan; ?>

  <div class="grid-2">
    <!-- Daftar Pegawai -->
    <div class="card">
      <div class="card-header"><h3>Daftar Akun Aktif</h3></div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Nama Lengkap</th>
              <th>Username</th>
              <th>Role</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php while($u = mysqli_fetch_assoc($users)): ?>
            <tr>
              <td><strong><?= $u['nama_lengkap']; ?></strong></td>
              <td><?= $u['username']; ?></td>
              <td>
                <span class="badge <?= $u['role'] == 'admin' ? 'badge-ok' : 'badge-method'; ?>" style="text-transform:capitalize;">
                  <?= $u['role']; ?>
                </span>
              </td>
              <td>
                <?php if ($u['id_user'] != $_SESSION['id_user']): ?>
                  <a href="?hapus=<?= $u['id_user']; ?>" 
                     onclick="return confirm('Hapus akun <?= $u['nama_lengkap']; ?>?')"
                     class="btn btn-outline btn-sm" style="color:var(--red); border-color:#FAD2CF;">
                    <i class="fa-solid fa-trash"></i>
                  </a>
                <?php else: ?>
                  <span style="font-size:11px; color:var(--ink-muted);">Sedang Aktif</span>
                <?php endif; ?>
              </td>
            </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Form Tambah Pegawai -->
    <div class="card">
      <div class="card-header"><h3>Tambah Akun Baru</h3></div>
      <form method="POST">
        <div class="form-group">
          <label>Nama Lengkap</label>
          <input type="text" name="nama_lengkap" class="form-control" placeholder="Contoh: Wawa / Icha" required>
        </div>
        <div class="form-group">
          <label>Username Login</label>
          <input type="text" name="username" class="form-control" placeholder="Contoh: wawa" required>
        </div>
        <div class="form-group">
          <label>Password</label>
          <input type="password" name="password" class="form-control" placeholder="Minimal 6 karakter" required>
        </div>
        <div class="form-group">
          <label>Hak Akses (Role)</label>
          <select name="role" class="form-control">
            <option value="kasir">Kasir (Dashboard, Kasir, Laporan)</option>
            <option value="admin">Admin (Akses Penuh)</option>
          </select>
        </div>
        <button type="submit" name="tambah_user" class="btn btn-primary" style="width:100%; justify-content:center;">
          <i class="fa-solid fa-user-plus"></i> Simpan Akun
        </button>
      </form>
    </div>
  </div>

  <footer style="margin-top:40px; text-align:center; font-size:12px; color:var(--ink-muted);">
    &copy; 2026 Sistem Informasi Kasir Kedai Kopi Senja &mdash; Kelompok 6 Basis Data Lanjut
  </footer>
</main>
</body>
</html>