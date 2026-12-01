<?php
include 'auth.php';
hanya_admin();
include 'koneksi.php';
$pesan = "";

// Tambah Menu Baru (Support Upload Foto dari Laptop ATAU Link URL)
if (isset($_POST['tambah_menu'])) {
    $nama = mysqli_real_escape_string($conn, $_POST['nama_menu']);
    $kat  = intval($_POST['id_kategori']);
    $hrg  = floatval($_POST['harga']);
    $stok = intval($_POST['stok']);

    // Default gambar jika kosong
    $gambar = 'https://images.unsplash.com/photo-1509042239860-f550ce710b93?w=400';

    // Prioritas 1: Jika upload file foto dari laptop
    if (!empty($_FILES['foto_file']['name'])) {
        if (!is_dir('uploads')) {
            mkdir('uploads', 0777, true);
        }
        $ext = strtolower(pathinfo($_FILES['foto_file']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        if (in_array($ext, $allowed)) {
            $nama_file = 'menu_' . time() . '.' . $ext;
            $tujuan = 'uploads/' . $nama_file;
            if (move_uploaded_file($_FILES['foto_file']['tmp_name'], $tujuan)) {
                $gambar = $tujuan;
            }
        } else {
            $pesan = "<div class='alert alert-error'>Format foto harus JPG, JPEG, PNG, atau WEBP.</div>";
        }
    } 
    // Prioritas 2: Jika mengisi link URL gambar
    elseif (!empty($_POST['gambar'])) {
        $gambar = mysqli_real_escape_string($conn, $_POST['gambar']);
    }

    if ($pesan === "") {
        mysqli_query($conn, "INSERT INTO menu (id_kategori, nama_menu, harga, stok, gambar) VALUES ($kat, '$nama', $hrg, $stok, '$gambar')");
        $pesan = "<div class='alert alert-success'>Menu <strong>$nama</strong> berhasil ditambahkan!</div>";
    }
}

// Restock memanggil Stored Procedure sp_restock_menu
if (isset($_POST['restock'])) {
    $id_menu = intval($_POST['id_menu']);
    $tambah  = intval($_POST['tambah_stok']);
    if ($tambah > 0) {
        mysqli_query($conn, "CALL sp_restock_menu($id_menu, $tambah)");
        $pesan = "<div class='alert alert-success'>Stok berhasil ditambah (+$tambah) menggunakan <strong>Stored Procedure</strong>!</div>";
    }
}

// Hapus Menu (Cek dulu agar tidak bentrok dengan Foreign Key transaksi)
if (isset($_GET['hapus'])) {
    $id_hapus = intval($_GET['hapus']);
    $cek_trx  = mysqli_query($conn, "SELECT id_detail FROM detail_transaksi WHERE id_menu = $id_hapus LIMIT 1");
    if (mysqli_num_rows($cek_trx) > 0) {
        $pesan = "<div class='alert alert-error'>Menu tidak bisa dihapus karena sudah tercatat di riwayat transaksi.</div>";
    } else {
        mysqli_query($conn, "DELETE FROM riwayat_stok WHERE id_menu = $id_hapus");
        mysqli_query($conn, "DELETE FROM menu WHERE id_menu = $id_hapus");
        $pesan = "<div class='alert alert-success'>Menu berhasil dihapus dari katalog.</div>";
    }
}

$kategori = mysqli_query($conn, "SELECT * FROM kategori");
$menus    = mysqli_query($conn, "SELECT m.*, k.nama_kategori FROM menu m JOIN kategori k ON m.id_kategori = k.id_kategori ORDER BY m.id_menu DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Menu & Stok — Kedai Kopi Senja</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include 'sidebar.php'; ?>

<main class="main-content">
  <header class="topbar">
    <div class="topbar-title">
      <h1>Manajemen Menu & Stok</h1>
      <p>Kelola katalog produk, upload foto menu, dan tambah stok inventaris kedai kopi.</p>
    </div>
  </header>

  <?= $pesan; ?>

  <div class="grid-2">
    <div class="card">
      <div class="card-header"><h3>Daftar Menu & Restock</h3></div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Foto</th>
              <th>Menu</th>
              <th>Harga</th>
              <th>Stok</th>
              <th>Restock Cepat</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php while($m = mysqli_fetch_assoc($menus)): ?>
            <tr>
              <td>
                <img src="<?= $m['gambar']; ?>" class="thumb-img" 
                     onerror="this.src='https://images.unsplash.com/photo-1509042239860-f550ce710b93?w=400'">
              </td>
              <td>
                <strong><?= $m['nama_menu']; ?></strong><br>
                <span style="font-size:11px; color:var(--ink-muted);"><?= $m['nama_kategori']; ?></span>
              </td>
              <td><?= rupiah($m['harga']); ?></td>
              <td><span class="badge <?= $m['stok'] > 10 ? 'badge-ok' : 'badge-low'; ?>"><?= $m['stok']; ?></span></td>
              <td>
                <form method="POST" style="display:flex; gap:6px;">
                  <input type="hidden" name="id_menu" value="<?= $m['id_menu']; ?>">
                  <input type="number" name="tambah_stok" min="1" value="10" style="width:58px; padding:5px; border-radius:8px; border:1px solid #ccc;">
                  <button type="submit" name="restock" class="btn btn-primary btn-sm">+ Stok</button>
                </form>
              </td>
              <td>
                <a href="?hapus=<?= $m['id_menu']; ?>" 
                   onclick="return confirm('Hapus menu <?= htmlspecialchars($m['nama_menu'], ENT_QUOTES); ?>?')"
                   class="btn btn-outline btn-sm" style="color:var(--red); border-color:#FAD2CF;" title="Hapus Menu">
                  <i class="fa-solid fa-trash"></i>
                </a>
              </td>
            </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card">
      <div class="card-header"><h3>Tambah Menu Baru</h3></div>
      <form method="POST" enctype="multipart/form-data">
        <div class="form-group">
          <label>Nama Menu</label>
          <input type="text" name="nama_menu" class="form-control" placeholder="Misal: Kopi Hitam / Caramel Macchiato" required>
        </div>
        <div class="form-group">
          <label>Kategori</label>
          <select name="id_kategori" class="form-control">
            <?php while($k = mysqli_fetch_assoc($kategori)): ?>
              <option value="<?= $k['id_kategori']; ?>"><?= $k['nama_kategori']; ?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Harga (Rp)</label>
          <input type="number" name="harga" class="form-control" placeholder="25000" required>
        </div>
        <div class="form-group">
          <label>Stok Awal</label>
          <input type="number" name="stok" class="form-control" value="20" required>
        </div>
        <div class="form-group">
          <label>Upload Foto dari Laptop (Disarankan)</label>
          <input type="file" name="foto_file" class="form-control" accept=".jpg,.jpeg,.png,.webp" style="padding:8px;">
        </div>
        <div class="form-group">
          <label>Atau Link Gambar (Opsional)</label>
          <input type="url" name="gambar" class="form-control" placeholder="https://...">
        </div>
        <button type="submit" name="tambah_menu" class="btn btn-primary" style="width:100%; justify-content:center;">
          <i class="fa-solid fa-plus"></i> Simpan Menu
        </button>
      </form>
    </div>
  </div>

  <footer>
    &copy; 2026 Sistem Informasi Kasir Kedai Kopi Senja &mdash; Kelompok 6 Basis Data Lanjut
  </footer>
</main>
</body>
</html>