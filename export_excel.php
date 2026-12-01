<?php
include 'koneksi.php';

// Ambil & validasi parameter tanggal dari laporan.php
$awal  = $_GET['awal'] ?? '';
$akhir = $_GET['akhir'] ?? '';
if ($awal && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $awal)) $awal = '';
if ($akhir && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $akhir)) $akhir = '';

$where = "";
if ($awal && $akhir) {
    $where = "WHERE DATE(tanggal_transaksi) BETWEEN '$awal' AND '$akhir'";
    $label_periode = "$awal s/d $akhir";
    $nama_periode  = "{$awal}_sd_{$akhir}";
} elseif ($awal) {
    $where = "WHERE DATE(tanggal_transaksi) >= '$awal'";
    $label_periode = "Mulai $awal";
    $nama_periode  = "mulai_{$awal}";
} elseif ($akhir) {
    $where = "WHERE DATE(tanggal_transaksi) <= '$akhir'";
    $label_periode = "Sampai $akhir";
    $nama_periode  = "sampai_{$akhir}";
} else {
    $label_periode = "Semua Periode";
    $nama_periode  = date('Y-m-d');
}

header("Content-type: application/vnd-ms-excel");
header("Content-Disposition: attachment; filename=Laporan_Kasir_Kedai_Kopi_" . $nama_periode . ".xls");

$data = mysqli_query($conn, "SELECT * FROM v_laporan_penjualan $where ORDER BY tanggal_transaksi DESC");
?>
<h3>Laporan Penjualan — Kedai Kopi Senja</h3>
<p>Periode: <?= $label_periode; ?></p>

<table border="1">
  <thead>
    <tr style="background-color:#EFECE6; font-weight:bold;">
      <th>Kode Transaksi</th>
      <th>Tanggal</th>
      <th>Kasir</th>
      <th>Pelanggan</th>
      <th>Menu</th>
      <th>Kategori</th>
      <th>Jumlah</th>
      <th>Harga Satuan</th>
      <th>Subtotal</th>
      <th>Metode Bayar</th>
    </tr>
  </thead>
  <tbody>
    <?php
    $total_qty   = 0;
    $total_omzet = 0;
    while($row = mysqli_fetch_assoc($data)):
      $total_qty   += $row['jumlah'];
      $total_omzet += $row['subtotal'];
    ?>
    <tr>
      <td><?= $row['kode_transaksi']; ?></td>
      <td><?= $row['tanggal_transaksi']; ?></td>
      <td><?= $row['nama_kasir']; ?></td>
      <td><?= $row['nama_pelanggan']; ?></td>
      <td><?= $row['nama_menu']; ?></td>
      <td><?= $row['nama_kategori']; ?></td>
      <td><?= $row['jumlah']; ?></td>
      <td><?= $row['harga_satuan']; ?></td>
      <td><?= $row['subtotal']; ?></td>
      <td><?= $row['metode_bayar']; ?></td>
    </tr>
    <?php endwhile; ?>
  </tbody>
  <tfoot>
    <tr style="background-color:#FAF7F3; font-weight:bold;">
      <td colspan="6" align="right">TOTAL PENDAPATAN</td>
      <td><?= $total_qty; ?></td>
      <td></td>
      <td><?= $total_omzet; ?></td>
      <td></td>
    </tr>
  </tfoot>
</table>