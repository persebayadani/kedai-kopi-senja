<?php
include 'auth.php';
include 'koneksi.php';
$pesan = "";

if (isset($_POST['simpan_transaksi'])) {
    $id_user        = intval($_POST['id_user']);
    $nama_pelanggan = mysqli_real_escape_string($conn, $_POST['nama_pelanggan'] ?: 'Umum');
    $metode_bayar   = mysqli_real_escape_string($conn, $_POST['metode_bayar']);
    $cart           = json_decode($_POST['cart_data'], true);

    if (empty($cart)) {
        $pesan = "<div class='alert alert-error'>Keranjang masih kosong! Klik menu di sebelah kiri terlebih dahulu.</div>";
    } else {
        $total_bayar = 0;
        $stok_aman = true;

        foreach ($cart as $item) {
            $id_m = intval($item['id']);
            $qty  = intval($item['qty']);
            $cek  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT nama_menu, harga, stok FROM menu WHERE id_menu = $id_m"));
            if (!$cek || $qty > $cek['stok']) {
                $stok_aman = false;
                $pesan = "<div class='alert alert-error'>Stok <strong>{$cek['nama_menu']}</strong> tidak mencukupi (Sisa: {$cek['stok']}).</div>";
                break;
            }
            $total_bayar += ($cek['harga'] * $qty);
        }

        // Validasi dan hitung nominal bayar serta kembalian di sisi server
        $uang_bayar = 0;
        $kembalian  = 0;
        if ($stok_aman) {
            if ($metode_bayar === 'Tunai') {
                $uang_bayar = floatval($_POST['uang_bayar'] ?? 0);
                if ($uang_bayar < $total_bayar) {
                    $stok_aman = false;
                    $pesan = "<div class='alert alert-error'>Uang tunai yang diterima kurang dari total belanja (" . rupiah($total_bayar) . ").</div>";
                } else {
                    $kembalian = $uang_bayar - $total_bayar;
                }
            } else {
                // QRIS & Transfer selalu tercatat bayar pas (kembalian 0)
                $uang_bayar = $total_bayar;
                $kembalian  = 0;
            }
        }

        if ($stok_aman) {
            $kode_trx = "TRX-" . date("ymdHis");
            mysqli_query($conn, "INSERT INTO transaksi (kode_transaksi, id_user, nama_pelanggan, total_bayar, uang_bayar, kembalian, metode_bayar) 
                                 VALUES ('$kode_trx', $id_user, '$nama_pelanggan', $total_bayar, $uang_bayar, $kembalian, '$metode_bayar')");
            $id_trx_baru = mysqli_insert_id($conn);

            foreach ($cart as $item) {
                $id_m = intval($item['id']);
                $qty  = intval($item['qty']);
                $m    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT harga FROM menu WHERE id_menu = $id_m"));
                $sub  = $m['harga'] * $qty;
                mysqli_query($conn, "INSERT INTO detail_transaksi (id_transaksi, id_menu, jumlah, harga_satuan, subtotal) 
                                     VALUES ($id_trx_baru, $id_m, $qty, {$m['harga']}, $sub)");
            }

            $info_kembali = ($metode_bayar === 'Tunai') ? " | Kembalian: <strong>" . rupiah($kembalian) . "</strong>" : "";
            $pesan = "<div class='alert alert-success' style='display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;'>
                        <span><i class='fa-solid fa-circle-check'></i> Transaksi <strong>$kode_trx</strong> berhasil (" . rupiah($total_bayar) . "$info_kembali)! Stok otomatis ter-update.</span>
                        <a href='struk.php?kode=$kode_trx' target='_blank' class='btn btn-primary btn-sm'><i class='fa-solid fa-print'></i> Cetak Struk</a>
                      </div>";
        }
    }
}

$daftar_menu  = mysqli_query($conn, "SELECT m.*, k.nama_kategori FROM menu m JOIN kategori k ON m.id_kategori = k.id_kategori ORDER BY m.nama_menu ASC");
$daftar_kat   = mysqli_query($conn, "SELECT * FROM kategori");
$daftar_kasir = mysqli_query($conn, "SELECT id_user, nama_lengkap FROM users");
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Kasir POS — Kedai Kopi Senja</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include 'sidebar.php'; ?>

<main class="main-content">
  <header class="topbar">
    <div class="topbar-title">
      <h1>Kasir (Point of Sale)</h1>
      <p>Cari atau klik kartu menu untuk menambahkan ke keranjang pesanan.</p>
    </div>
  </header>

  <?= $pesan; ?>

  <div class="grid-2">
    <!-- KOLOM KIRI: Search, Filter Kategori, dan Kartu Menu -->
    <div>
      <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:center; margin-bottom:18px;">
        <input type="text" id="searchMenu" onkeyup="filterMenu()" class="form-control" 
               placeholder="Cari nama kopi atau snack..." style="max-width:260px; background:#FFF;">
        
        <button type="button" class="btn btn-primary btn-sm kat-btn" onclick="setKategori('all', this)">Semua</button>
        <?php while($k = mysqli_fetch_assoc($daftar_kat)): ?>
          <button type="button" class="btn btn-outline btn-sm kat-btn" 
                  onclick="setKategori('<?= strtolower($k['nama_kategori']); ?>', this)">
            <?= $k['nama_kategori']; ?>
          </button>
        <?php endwhile; ?>
      </div>

      <div class="pos-grid">
        <?php while($m = mysqli_fetch_assoc($daftar_menu)): ?>
        <div class="menu-card <?= $m['stok'] <= 0 ? 'habis' : ''; ?>" 
             data-kategori="<?= strtolower($m['nama_kategori']); ?>"
             onclick="addToCart(<?= $m['id_menu']; ?>, '<?= htmlspecialchars($m['nama_menu'], ENT_QUOTES); ?>', <?= $m['harga']; ?>, <?= $m['stok']; ?>)">
          <img src="<?= $m['gambar']; ?>" alt="<?= $m['nama_menu']; ?>">
          <div class="menu-card-body">
            <div>
              <h4><?= $m['nama_menu']; ?></h4>
              <div class="menu-card-price"><?= rupiah($m['harga']); ?></div>
            </div>
            <div class="menu-card-stock">
              <span class="badge <?= $m['stok'] > 10 ? 'badge-ok' : 'badge-low'; ?>">Stok: <?= $m['stok']; ?></span>
            </div>
          </div>
        </div>
        <?php endwhile; ?>
      </div>
    </div>

    <!-- KOLOM KANAN: Panel Keranjang (Sticky) -->
    <div class="card cart-panel">
      <div class="card-header">
        <h3><i class="fa-solid fa-basket-shopping"></i> Keranjang Pesanan</h3>
        <button type="button" onclick="clearCart()" class="btn btn-outline btn-sm">Reset</button>
      </div>

      <div id="cart-list" style="min-height: 80px; color: var(--ink-muted); font-size: 13px;">
        Belum ada menu dipilih.
      </div>

      <div class="cart-total">
        <span>Total Bayar</span>
        <span id="cart-total-text" style="color: var(--terra);">Rp 0</span>
      </div>

      <form method="POST" onsubmit="return prepareSubmit()">
        <input type="hidden" name="cart_data" id="cart_data">

        <div class="form-group">
          <label>Kasir Bertugas</label>
          <select name="id_user" class="form-control" required>
            <?php while($u = mysqli_fetch_assoc($daftar_kasir)): ?>
              <option value="<?= $u['id_user']; ?>" <?= $u['id_user'] == $_SESSION['id_user'] ? 'selected' : ''; ?>>
                <?= $u['nama_lengkap']; ?>
              </option>
            <?php endwhile; ?>
          </select>
        </div>

        <div class="form-group">
          <label>Nama Pelanggan</label>
          <input type="text" name="nama_pelanggan" class="form-control" placeholder="Contoh: Budi / Umum">
        </div>

        <div class="form-group">
          <label>Metode Pembayaran</label>
          <select name="metode_bayar" id="metode_bayar" class="form-control" onchange="cekMetode()">
            <option value="Tunai">Tunai (Cash)</option>
            <option value="QRIS">QRIS (Scan QR)</option>
            <option value="Transfer">Transfer Bank</option>
          </select>
        </div>

        <!-- Info Pembayaran Dinamis -->
     <div id="info-tunai" class="form-group" style="background:#FAF7F3; padding:12px; border-radius:10px; border:1px solid var(--border);">
       <label>Uang Diterima (Rp)</label>
       <input type="number" name="uang_bayar" id="uang_bayar" class="form-control" placeholder="Masukkan nominal uang..." oninput="hitungKembalian()">
       <div style="display:flex; gap:6px; flex-wrap:wrap; margin-top:8px;">
         <button type="button" class="btn btn-outline btn-sm" style="font-size:11px; padding:4px 8px;" onclick="setUangPas()">Uang Pas</button>
         <button type="button" class="btn btn-outline btn-sm" style="font-size:11px; padding:4px 8px;" onclick="setNominal(20000)">20rb</button>
         <button type="button" class="btn btn-outline btn-sm" style="font-size:11px; padding:4px 8px;" onclick="setNominal(50000)">50rb</button>
         <button type="button" class="btn btn-outline btn-sm" style="font-size:11px; padding:4px 8px;" onclick="setNominal(100000)">100rb</button>
       </div>
       <div style="display:flex; justify-content:space-between; margin-top:8px; font-size:13px;">
         <span>Kembalian:</span>
         <strong id="text-kembalian" style="color:var(--green);">Rp 0</strong>
       </div>
     </div>

        <div id="info-qris" style="display:none; text-align:center; background:#FAF7F3; padding:14px; border-radius:10px; border:1px solid var(--border); margin-bottom:14px;">
          <p style="font-size:12px; font-weight:700; margin-bottom:8px;">Scan QRIS — Kedai Kopi Senja</p>
          <img id="img-qris" src="" alt="QRIS Code" style="width:150px; height:150px; border-radius:8px; border:4px solid #FFF; box-shadow:0 2px 8px rgba(0,0,0,0.1);">
          <p style="font-size:11px; color:var(--ink-muted); margin-top:6px;">Pastikan pembayaran berhasil sebelum simpan.</p>
        </div>

        <div id="info-transfer" style="display:none; background:#FAF7F3; padding:12px; border-radius:10px; border:1px solid var(--border); margin-bottom:14px; font-size:12.5px;">
          <strong>Rekening Transfer:</strong><br>
          Bank BCA — <strong>8290-1234-56</strong><br>
          a.n. Kedai Kopi Senja Surabaya
        </div>

        <button type="submit" name="simpan_transaksi" class="btn btn-primary" style="width:100%; justify-content:center; padding:13px;">
          <i class="fa-solid fa-check"></i> Proses & Simpan Transaksi
        </button>
      </form>
    </div>
  </div>

  <footer>
    &copy; 2026 Sistem Informasi Kasir Kedai Kopi Senja &mdash; Kelompok 6 Basis Data Lanjut
  </footer>
</main>

<script>
let cart = [];
let activeKategori = 'all';
let currentTotal = 0;

function formatRp(n) {
  return 'Rp ' + n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
}

function setKategori(kat, btn) {
  activeKategori = kat;
  document.querySelectorAll('.kat-btn').forEach(b => {
    b.classList.remove('btn-primary');
    b.classList.add('btn-outline');
  });
  btn.classList.remove('btn-outline');
  btn.classList.add('btn-primary');
  filterMenu();
}

function filterMenu() {
  let keyword = document.getElementById('searchMenu').value.toLowerCase();
  document.querySelectorAll('.menu-card').forEach(card => {
    let nama = card.querySelector('h4').innerText.toLowerCase();
    let kat  = card.getAttribute('data-kategori');
    let matchNama = nama.includes(keyword);
    let matchKat  = (activeKategori === 'all' || kat === activeKategori);
    card.style.display = (matchNama && matchKat) ? 'flex' : 'none';
  });
}

function addToCart(id, nama, harga, maxStok) {
  let existing = cart.find(i => i.id === id);
  if (existing) {
    if (existing.qty < maxStok) existing.qty++;
    else alert('Maksimal stok tersedia: ' + maxStok);
  } else {
    cart.push({ id, nama, harga, qty: 1, maxStok });
  }
  renderCart();
}

function changeQty(id, delta) {
  let item = cart.find(i => i.id === id);
  if (!item) return;
  item.qty += delta;
  if (item.qty <= 0) cart = cart.filter(i => i.id !== id);
  else if (item.qty > item.maxStok) item.qty = item.maxStok;
  renderCart();
}

function clearCart() {
  cart = [];
  renderCart();
}

function renderCart() {
  const list = document.getElementById('cart-list');
  const totalEl = document.getElementById('cart-total-text');
  if (cart.length === 0) {
    list.innerHTML = 'Belum ada menu dipilih.';
    currentTotal = 0;
    totalEl.innerText = 'Rp 0';
    cekMetode();
    return;
  }
  let html = '';
  let total = 0;
  cart.forEach(i => {
    total += i.harga * i.qty;
    html += `
      <div class="cart-item">
        <div>
          <strong>${i.nama}</strong><br>
          <span style="color:var(--ink-muted); font-size:12px;">${formatRp(i.harga)}</span>
        </div>
        <div class="cart-qty">
          <button type="button" class="qty-btn" onclick="changeQty(${i.id}, -1)">-</button>
          <strong>${i.qty}</strong>
          <button type="button" class="qty-btn" onclick="changeQty(${i.id}, 1)">+</button>
        </div>
      </div>`;
  });
  list.innerHTML = html;
  currentTotal = total;
  totalEl.innerText = formatRp(total);
  cekMetode();
}

function cekMetode() {
  const metode = document.getElementById('metode_bayar').value;
  document.getElementById('info-tunai').style.display    = (metode === 'Tunai') ? 'block' : 'none';
  document.getElementById('info-qris').style.display     = (metode === 'QRIS') ? 'block' : 'none';
  document.getElementById('info-transfer').style.display = (metode === 'Transfer') ? 'block' : 'none';

  if (metode === 'QRIS') {
    const qrData = encodeURIComponent('QRIS-KEDAI-KOPI-SENJA-TOTAL-RP-' + currentTotal);
    document.getElementById('img-qris').src = 'https://api.qrserver.com/v1/create-qr-code/?size=160x160&data=' + qrData;
  }
  hitungKembalian();
}

function setUangPas() {
  document.getElementById('uang_bayar').value = currentTotal;
  hitungKembalian();
}

function setNominal(nominal) {
  document.getElementById('uang_bayar').value = nominal;
  hitungKembalian();
}

function hitungKembalian() {
  const uang = parseInt(document.getElementById('uang_bayar').value) || 0;
  const kembali = uang - currentTotal;
  const el = document.getElementById('text-kembalian');
  if (uang === 0) {
    el.innerText = 'Rp 0';
    el.style.color = 'var(--ink-muted)';
  } else if (kembali < 0) {
    el.innerText = 'Kurang ' + formatRp(Math.abs(kembali));
    el.style.color = 'var(--red)';
  } else {
    el.innerText = formatRp(kembali);
    el.style.color = 'var(--green)';
  }
}

function prepareSubmit() {
  if (cart.length === 0) {
    alert('Pilih minimal 1 menu terlebih dahulu!');
    return false;
  }

  // Validasi khusus metode Tunai
  const metode = document.getElementById('metode_bayar').value;
  if (metode === 'Tunai') {
    const uang = parseInt(document.getElementById('uang_bayar').value) || 0;
    if (uang === 0) {
      alert('Masukkan nominal uang yang diterima terlebih dahulu!');
      document.getElementById('uang_bayar').focus();
      return false;
    }
    if (uang < currentTotal) {
      alert('Uang yang diterima masih kurang ' + formatRp(currentTotal - uang) + '!');
      document.getElementById('uang_bayar').focus();
      return false;
    }
  }

  document.getElementById('cart_data').value = JSON.stringify(cart);
  return true;
} 
</script>
</body>
</html>