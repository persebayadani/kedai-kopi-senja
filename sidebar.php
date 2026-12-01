<?php
$halaman   = basename($_SERVER['PHP_SELF']);
$nama_user = $_SESSION['nama_lengkap'] ?? 'Guest';
$role_user = $_SESSION['role'] ?? 'kasir';
$inisial   = strtoupper(substr($nama_user, 0, 2));
?>
<aside class="sidebar">
  <div class="brand">
    <div class="brand-icon"><i class="fa-solid fa-mug-hot"></i></div>
    <div class="brand-text">
      <h2>Kopi Senja</h2>
      <span>POS & Inventaris</span>
    </div>
  </div>

  <div class="nav-label">Menu Utama</div>
  <nav class="nav-menu">
    <a href="index.php" class="nav-item <?= $halaman == 'index.php' ? 'active' : ''; ?>">
      <i class="fa-solid fa-chart-pie"></i> Dashboard
    </a>
    <a href="kasir.php" class="nav-item <?= $halaman == 'kasir.php' ? 'active' : ''; ?>">
      <i class="fa-solid fa-cash-register"></i> Kasir (POS)
    </a>
    <?php if ($role_user === 'admin'): ?>
        <a href="users.php" class="nav-item <?= $halaman == 'users.php' ? 'active' : ''; ?>">
      <i class="fa-solid fa-users-gear"></i> Kelola Pegawai
    </a>
    <a href="menu.php" class="nav-item <?= $halaman == 'menu.php' ? 'active' : ''; ?>">
      <i class="fa-solid fa-boxes-stacked"></i> Menu & Stok
    </a>
    <?php endif; ?>
    <a href="laporan.php" class="nav-item <?= $halaman == 'laporan.php' ? 'active' : ''; ?>">
      <i class="fa-solid fa-file-excel"></i> Laporan & Excel
    </a>
    <?php if ($role_user === 'admin'): ?>
    <a href="log.php" class="nav-item <?= $halaman == 'log.php' ? 'active' : ''; ?>">
      <i class="fa-solid fa-clock-rotate-left"></i> Log Aktivitas
    </a>
    <?php endif; ?>
  </nav>

  <div class="sidebar-footer" style="justify-content:space-between;">
    <div style="display:flex; align-items:center; gap:10px;">
      <div class="user-avatar"><?= $inisial; ?></div>
      <div class="user-info">
        <strong><?= $nama_user; ?></strong>
        <span style="text-transform:capitalize;"><?= $role_user; ?></span>
      </div>
    </div>
    <a href="logout.php" title="Keluar" style="color:#E57373; font-size:16px; padding:6px;">
      <i class="fa-solid fa-right-from-bracket"></i>
    </a>
  </div>
</aside>