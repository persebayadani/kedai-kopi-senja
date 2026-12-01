<?php
include 'auth.php';
include 'koneksi.php';

// Data KPI
$q_menu = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM menu"));
$q_trx  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total, COALESCE(SUM(total_bayar),0) AS omzet FROM transaksi"));
$q_low  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM menu WHERE stok <= 10"));

// Data Grafik 1: Menu Terlaris
$q_top = mysqli_query($conn, "SELECT m.nama_menu, COALESCE(SUM(dt.jumlah), 0) AS terjual 
                              FROM menu m LEFT JOIN detail_transaksi dt ON m.id_menu = dt.id_menu 
                              GROUP BY m.id_menu, m.nama_menu ORDER BY terjual DESC LIMIT 5");
$label_menu = [];
$data_terjual = [];
while ($row = mysqli_fetch_assoc($q_top)) {
    $label_menu[] = $row['nama_menu'];
    $data_terjual[] = (int)$row['terjual'];
}

// Data Grafik 2: Metode Pembayaran
$q_metode = mysqli_query($conn, "SELECT metode_bayar, COUNT(*) AS jumlah FROM transaksi GROUP BY metode_bayar");
$label_metode = [];
$data_metode = [];
while ($row = mysqli_fetch_assoc($q_metode)) {
    $label_metode[] = $row['metode_bayar'];
    $data_metode[] = (int)$row['jumlah'];
}

// Transaksi Terbaru
$recent = mysqli_query($conn, "SELECT t.kode_transaksi, t.nama_pelanggan, t.total_bayar, t.metode_bayar, t.tanggal_transaksi, u.nama_lengkap 
                               FROM transaksi t JOIN users u ON t.id_user = u.id_user 
                               ORDER BY t.id_transaksi DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard — Kedai Kopi Senja POS</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="style.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

<?php include 'sidebar.php'; ?>

<main class="main-content">
  <!-- Topbar -->
  <header class="topbar">
    <div class="topbar-title">
      <h1>Dashboard Ringkasan</h1>
      <p>Pantau penjualan, transaksi real-time, dan kondisi inventaris kedai kopi.</p>
    </div>
    <div class="topbar-actions">
      <a href="export_excel.php" class="btn btn-excel"><i class="fa-solid fa-file-excel"></i> Export Excel</a>
      <a href="kasir.php" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Transaksi Baru</a>
    </div>
  </header>

  <!-- 4 Kartu KPI -->
  <section class="grid-4">
    <div class="card stat-card">
      <div class="stat-info">
        <span>Total Pendapatan</span>
        <h2 class="terra"><?= rupiah($q_trx['omzet']); ?></h2>
      </div>
      <div class="stat-icon"><i class="fa-solid fa-wallet"></i></div>
    </div>

    <div class="card stat-card">
      <div class="stat-info">
        <span>Total Transaksi</span>
        <h2><?= $q_trx['total']; ?> Nota</h2>
      </div>
      <div class="stat-icon green"><i class="fa-solid fa-receipt"></i></div>
    </div>

    <div class="card stat-card">
      <div class="stat-info">
        <span>Varian Menu</span>
        <h2><?= $q_menu['total']; ?> Item</h2>
      </div>
      <div class="stat-icon"><i class="fa-solid fa-mug-saucer"></i></div>
    </div>

    <div class="card stat-card">
      <div class="stat-info">
        <span>Stok Menipis (&le;10)</span>
        <h2><?= $q_low['total']; ?> Menu</h2>
      </div>
      <div class="stat-icon <?= $q_low['total'] > 0 ? 'red' : 'green'; ?>">
        <i class="fa-solid fa-triangle-exclamation"></i>
      </div>
    </div>
  </section>

  <!-- 2 Grafik Penjualan -->
  <section class="grid-charts">
    <div class="card">
      <div class="card-header">
        <h3>Menu Paling Laris (Unit Terjual)</h3>
      </div>
      <canvas id="chartMenu" height="120"></canvas>
    </div>

    <div class="card">
      <div class="card-header">
        <h3>Metode Pembayaran</h3>
      </div>
      <div style="max-width: 240px; margin: 0 auto;">
        <canvas id="chartMetode"></canvas>
      </div>
    </div>
  </section>

  <!-- Tabel Transaksi Terbaru -->
  <section class="card">
    <div class="card-header">
      <h3>Transaksi Terbaru</h3>
      <a href="laporan.php" class="btn btn-outline btn-sm">Lihat Semua &rarr;</a>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Kode Nota</th>
            <th>Waktu</th>
            <th>Kasir</th>
            <th>Pelanggan</th>
            <th>Metode</th>
            <th>Total</th>
          </tr>
        </thead>
        <tbody>
          <?php while($row = mysqli_fetch_assoc($recent)): ?>
          <tr>
            <td><strong><?= $row['kode_transaksi']; ?></strong></td>
            <td><?= $row['tanggal_transaksi']; ?></td>
            <td><?= $row['nama_lengkap']; ?></td>
            <td><?= $row['nama_pelanggan']; ?></td>
            <td><span class="badge badge-method"><?= $row['metode_bayar']; ?></span></td>
            <td><strong><?= rupiah($row['total_bayar']); ?></strong></td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </section>
</main>

<script>
// Grafik Batang: Menu Terlaris
new Chart(document.getElementById('chartMenu'), {
  type: 'bar',
  data: {
    labels: <?= json_encode($label_menu); ?>,
    datasets: [{
      label: 'Terjual (pcs)',
      data: <?= json_encode($data_terjual); ?>,
      backgroundColor: '#D96C4A',
      borderRadius: 8,
      barThickness: 32
    }]
  },
  options: {
    responsive: true,
    plugins: { legend: { display: false } },
    scales: {
      y: { beginAtZero: true, ticks: { stepSize: 1 } },
      x: { grid: { display: false } }
    }
  }
});

// Grafik Donat: Metode Pembayaran
new Chart(document.getElementById('chartMetode'), {
  type: 'doughnut',
  data: {
    labels: <?= json_encode($label_metode); ?>,
    datasets: [{
      data: <?= json_encode($data_metode); ?>,
      backgroundColor: ['#D96C4A', '#1E1916', '#C89F7B'],
      borderWidth: 0
    }]
  },
  options: {
    responsive: true,
    cutout: '68%',
    plugins: { legend: { position: 'bottom' } }
  }
});
</script>
</body>
</html>