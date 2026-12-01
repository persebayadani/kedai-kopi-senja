<?php
include 'auth.php';
include 'koneksi.php';
$pesan = "";

if (isset($_GET['batal'])) {
    $kode = mysqli_real_escape_string($conn, $_GET['batal']);
    $trx  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id_transaksi FROM transaksi WHERE kode_transaksi = '$kode'"));
    if ($trx) {
        $id_trx = $trx['id_transaksi'];
        mysqli_query($conn, "DELETE FROM detail_transaksi WHERE id_transaksi = $id_trx");
        mysqli_query($conn, "DELETE FROM transaksi WHERE id_transaksi = $id_trx");
        $pesan = "<div class='alert alert-success'>Transaksi <strong>$kode</strong> dibatalkan. Stok otomatis dikembalikan oleh Trigger!</div>";
    }
}

// Ambil & validasi filter rentang tanggal (format YYYY-MM-DD)
$awal  = $_GET['awal'] ?? '';
$akhir = $_GET['akhir'] ?? '';
if ($awal && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $awal)) $awal = '';
if ($akhir && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $akhir)) $akhir = '';

$where = "";
if ($awal && $akhir) {
    $where = "WHERE DATE(tanggal_transaksi) BETWEEN '$awal' AND '$akhir'";
} elseif ($awal) {
    $where = "WHERE DATE(tanggal_transaksi) >= '$awal'";
} elseif ($akhir) {
    $where = "WHERE DATE(tanggal_transaksi) <= '$akhir'";
}

// Link Export Excel otomatis mengikuti filter tanggal
$params    = http_build_query(array_filter(['awal' => $awal, 'akhir' => $akhir]));
$excel_url = "export_excel.php" . ($params ? "?$params" : "");

$laporan = mysqli_query($conn, "SELECT * FROM v_laporan_penjualan $where ORDER BY tanggal_transaksi DESC");
$riwayat = mysqli_query($conn, "SELECT r.*, m.nama_menu FROM riwayat_stok r JOIN menu m ON r.id_menu = m.id_menu ORDER BY r.id_riwayat DESC LIMIT 15");
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Laporan & Excel — Kedai Kopi Senja</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include 'sidebar.php'; ?>

<main class="main-content">
  <header class="topbar">
    <div class="topbar-title">
      <h1>Laporan Penjualan & Log Stok</h1>
      <p>Data diambil dari SQL View dan siap diekspor ke Microsoft Excel.</p>
    </div>
    <div class="topbar-actions">
      <a href="<?= $excel_url; ?>" class="btn btn-excel">
        <i class="fa-solid fa-file-excel"></i> Download Excel (.xls)
      </a>
    </div>
  </header>

  <?= $pesan; ?>

  <div class="card" style="margin-bottom:24px;">
    <div class="card-header" style="flex-wrap:wrap; gap:12px;">
      <h3>Rekap Transaksi (SQL View)</h3>
      <?php if ($awal || $akhir): ?>
        <span class="badge badge-ok">
          Periode: <?= $awal ?: 'Awal'; ?> s/d <?= $akhir ?: 'Sekarang'; ?>
        </span>
      <?php endif; ?>
    </div>

    <!-- Form Filter Rentang Tanggal -->
    <form method="GET" style="display:flex; gap:10px; flex-wrap:wrap; align-items:flex-end; background:#FAF7F3; padding:14px; border-radius:10px; border:1px solid var(--border); margin-bottom:18px;">
      <div>
        <label style="display:block; font-size:12px; font-weight:600; margin-bottom:4px;">Dari Tanggal</label>
        <input type="date" name="awal" value="<?= htmlspecialchars($awal); ?>" class="form-control" style="background:#FFF; width:auto;">
      </div>
      <div>
        <label style="display:block; font-size:12px; font-weight:600; margin-bottom:4px;">Sampai Tanggal</label>
        <input type="date" name="akhir" value="<?= htmlspecialchars($akhir); ?>" class="form-control" style="background:#FFF; width:auto;">
      </div>
      <div style="display:flex; gap:8px;">
        <button type="submit" class="btn btn-primary btn-sm" style="height:40px;">
          <i class="fa-solid fa-filter"></i> Filter
        </button>
        <?php if ($awal || $akhir): ?>
          <a href="laporan.php" class="btn btn-outline btn-sm" style="height:40px; display:inline-flex; align-items:center;">
            <i class="fa-solid fa-xmark"></i> Reset
          </a>
        <?php endif; ?>
      </div>
    </form>

    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Kode</th>
            <th>Tanggal</th>
            <th>Kasir</th>
            <th>Pelanggan</th>
            <th>Menu</th>
            <th>Qty</th>
            <th>Subtotal</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php
          $total_qty   = 0;
          $total_omzet = 0;
          if (mysqli_num_rows($laporan) > 0):
            while($r = mysqli_fetch_assoc($laporan)):
              $total_qty   += $r['jumlah'];
              $total_omzet += $r['subtotal'];
          ?>
          <tr>
            <td><strong><?= $r['kode_transaksi']; ?></strong></td>
            <td><?= $r['tanggal_transaksi']; ?></td>
            <td><?= $r['nama_kasir']; ?></td>
            <td><?= $r['nama_pelanggan']; ?></td>
            <td><?= $r['nama_menu']; ?></td>
            <td><?= $r['jumlah']; ?></td>
            <td><strong><?= rupiah($r['subtotal']); ?></strong></td>
            <td style="display:flex; gap:6px;">
              <a href="struk.php?kode=<?= $r['kode_transaksi']; ?>" target="_blank" class="btn btn-outline btn-sm" title="Cetak Struk">
                <i class="fa-solid fa-print"></i>
              </a>
              <a href="?batal=<?= $r['kode_transaksi']; ?>" 
                 onclick="return confirm('Batalkan transaksi <?= $r['kode_transaksi']; ?>? Stok akan otomatis kembali.')"
                 class="btn btn-outline btn-sm" style="color:var(--red); border-color:#FAD2CF;" title="Batalkan Transaksi">
                 <i class="fa-solid fa-rotate-left"></i>
              </a>
            </td>
          </tr>
          <?php
            endwhile;
          else:
          ?>
          <tr>
            <td colspan="8" style="text-align:center; padding:24px; color:var(--ink-muted);">
              Tidak ada data transaksi pada rentang tanggal yang dipilih.
            </td>
          </tr>
          <?php endif; ?>
        </tbody>
        <?php if ($total_omzet > 0): ?>
        <tfoot>
          <tr style="background:#FAF7F3; font-weight:700;">
            <td colspan="5" style="text-align:right;">Total Periode Ini:</td>
            <td><?= $total_qty; ?></td>
            <td colspan="2" style="color:var(--terra); font-size:15px;"><?= rupiah($total_omzet); ?></td>
          </tr>
        </tfoot>
        <?php endif; ?>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-header"><h3>Riwayat Perubahan Stok (Otomatis via Trigger & Stored Procedure)</h3></div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Waktu</th>
            <th>Menu</th>
            <th>Tipe</th>
            <th>Jumlah</th>
            <th>Keterangan</th>
          </tr>
        </thead>
        <tbody>
          <?php while($s = mysqli_fetch_assoc($riwayat)): ?>
          <tr>
            <td><?= $s['tanggal']; ?></td>
            <td><strong><?= $s['nama_menu']; ?></strong></td>
            <td>
              <span class="badge <?= $s['tipe'] == 'masuk' ? 'badge-ok' : 'badge-low'; ?>">
                <?= strtoupper($s['tipe']); ?>
              </span>
            </td>
            <td><?= $s['jumlah']; ?></td>
            <td><?= $s['keterangan']; ?></td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>

  <footer>
    &copy; 2026 Sistem Informasi Kasir Kedai Kopi Senja &mdash; Kelompok 6 Basis Data Lanjut
  </footer>
</main>
</body>
</html>