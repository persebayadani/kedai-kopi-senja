<?php
include 'auth.php';
include 'koneksi.php';

$kode = mysqli_real_escape_string($conn, $_GET['kode'] ?? '');
$trx  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT t.*, u.nama_lengkap 
                                                FROM transaksi t 
                                                JOIN users u ON t.id_user = u.id_user 
                                                WHERE t.kode_transaksi = '$kode'"));

if (!$trx) {
    die("Transaksi tidak ditemukan.");
}

$items = mysqli_query($conn, "SELECT dt.*, m.nama_menu 
                              FROM detail_transaksi dt 
                              JOIN menu m ON dt.id_menu = m.id_menu 
                              WHERE dt.id_transaksi = {$trx['id_transaksi']}");

$bayar_tampil   = ($trx['uang_bayar'] > 0) ? $trx['uang_bayar'] : $trx['total_bayar'];
$kembali_tampil = ($trx['uang_bayar'] > 0) ? $trx['kembalian'] : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Struk <?= $trx['kode_transaksi']; ?></title>
  <style>
    body {
      font-family: 'Courier New', Courier, monospace;
      background: #F4F1EC;
      display: flex;
      flex-direction: column;
      align-items: center;
      padding: 30px 15px;
      color: #111;
    }
    .receipt {
      background: #FFF;
      width: 310px;
      padding: 24px 20px;
      box-shadow: 0 8px 25px rgba(0,0,0,0.08);
      border-radius: 6px;
    }
    .center { text-align: center; }
    .line { border-top: 1px dashed #333; margin: 12px 0; }
    .row { display: flex; justify-content: space-between; font-size: 13px; margin: 4px 0; }
    .bold { font-weight: bold; }
    .actions { margin-top: 20px; display: flex; gap: 10px; }
    .btn {
      padding: 10px 18px; border: none; border-radius: 8px; cursor: pointer;
      font-family: sans-serif; font-size: 13px; font-weight: 600; text-decoration: none;
    }
    .btn-print { background: #D96C4A; color: #FFF; }
    .btn-back { background: #1E1916; color: #FFF; }

    @media print {
      body { background: #FFF; padding: 0; }
      .receipt { box-shadow: none; width: 100%; padding: 0; }
      .actions { display: none; }
    }
  </style>
</head>
<body>

  <div class="receipt">
    <div class="center">
      <h2 style="margin:0; font-size:18px;">KEDAI KOPI SENJA</h2>
      <p style="margin:4px 0 0; font-size:11px;">Jl. Raya Rungkut Madya, Surabaya<br>Telp: 0812-3456-7890</p>
    </div>

    <div class="line"></div>
    <div class="row"><span>Nota</span><span><?= $trx['kode_transaksi']; ?></span></div>
    <div class="row"><span>Tgl</span><span><?= $trx['tanggal_transaksi']; ?></span></div>
    <div class="row"><span>Kasir</span><span><?= $trx['nama_lengkap']; ?></span></div>
    <div class="row"><span>Plg</span><span><?= $trx['nama_pelanggan']; ?></span></div>
    <div class="line"></div>

    <?php while($i = mysqli_fetch_assoc($items)): ?>
      <div style="font-size:13px; margin-bottom:6px;">
        <div class="bold"><?= $i['nama_menu']; ?></div>
        <div class="row">
          <span><?= $i['jumlah']; ?> x <?= number_format($i['harga_satuan'], 0, ',', '.'); ?></span>
          <span><?= number_format($i['subtotal'], 0, ',', '.'); ?></span>
        </div>
      </div>
    <?php endwhile; ?>

    <div class="line"></div>
    <div class="row bold" style="font-size:15px;">
      <span>TOTAL</span>
      <span><?= rupiah($trx['total_bayar']); ?></span>
    </div>
    <div class="row">
      <span>Metode Bayar</span>
      <span><?= $trx['metode_bayar']; ?></span>
    </div>
    <div class="row">
      <span><?= ($trx['metode_bayar'] === 'Tunai') ? 'Tunai' : 'Nominal Bayar'; ?></span>
      <span><?= rupiah($bayar_tampil); ?></span>
    </div>
    <div class="row bold">
      <span>Kembalian</span>
      <span><?= rupiah($kembali_tampil); ?></span>
    </div>
    <div class="line"></div>

    <div class="center" style="font-size:11px; margin-top:10px;">
      Terima kasih atas kunjungan Anda!<br>
      Selamat menikmati kopi terbaik kami.
    </div>
  </div>

  <div class="actions">
    <button onclick="window.print()" class="btn btn-print">Cetak / Simpan PDF</button>
    <a href="kasir.php" class="btn btn-back">Kembali ke Kasir</a>
  </div>

</body>
</html>