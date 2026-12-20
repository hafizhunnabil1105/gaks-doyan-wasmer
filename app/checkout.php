<?php
include 'config/koneksi.php';
include 'includes/auth.php';
include_once 'includes/skema.php';
wajib_login();

class StokKurang extends Exception {}

$keranjang = $_SESSION['keranjang'] ?? [];
if (!$keranjang) {
    header("Location: " . BASE_URL . "keranjang.php");
    exit;
}

$subtotal = 0;
foreach ($keranjang as $it) { $subtotal += $it['harga'] * $it['qty']; }

$uid  = (int)$_SESSION['user']['id'];
$zona = zona_ongkir();
$pi   = poin_info($koneksi, $uid);   // saldo poin pelanggan (untuk ditampilkan)

$data = [
    'nama'    => $_SESSION['user']['nama'],
    'no_hp'   => '',
    'alamat'  => '',
    'catatan' => '',
    'metode'  => 'Transfer',
    'ambil'   => 'Antar',
    'zona'    => array_key_first($zona),
    'poin'    => 0,
];
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data['nama']    = trim($_POST['nama'] ?? '');
    $data['no_hp']   = trim($_POST['no_hp'] ?? '');
    $data['alamat']  = trim($_POST['alamat'] ?? '');
    $data['catatan'] = trim($_POST['catatan'] ?? '');
    $data['metode']  = $_POST['metode'] ?? 'Transfer';
    $data['ambil']   = ($_POST['ambil'] ?? 'Antar') === 'Ambil' ? 'Ambil' : 'Antar';
    $data['zona']    = isset($zona[$_POST['zona'] ?? '']) ? $_POST['zona'] : array_key_first($zona);
    $data['poin']    = max(0, (int)($_POST['poin'] ?? 0));

    $ongkir = hitung_ongkir($data['ambil'], $data['zona'], $subtotal);

    if ($data['nama'] === '') {
        $error = "Nama wajib diisi.";
    } elseif ($data['ambil'] === 'Antar' && $data['alamat'] === '') {
        $error = "Alamat wajib diisi untuk pesanan diantar.";
    } elseif (!preg_match('/^[0-9+\-\s]{9,20}$/', $data['no_hp'])) {
        $error = "Nomor HP tidak valid. Contoh: 081234567890.";
    } elseif (!in_array($data['metode'], ['COD', 'Transfer', 'QRIS'])) {
        $error = "Pilih metode pembayaran.";
    } elseif ($data['poin'] > 0 && $data['poin'] < POIN_MIN_TUKAR) {
        $error = "Minimal tukar poin adalah " . POIN_MIN_TUKAR . " poin.";
    }

    if (!$error) {
        $per_produk = [];
        foreach ($keranjang as $it) {
            $per_produk[$it['produk_id']] = ($per_produk[$it['produk_id']] ?? 0) + $it['qty'];
        }
        $kode = 'GD' . date('ymd') . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));

        mysqli_begin_transaction($koneksi);
        try {
            // kunci baris pelanggan supaya poin tidak bisa dipakai dua kali bersamaan
            $kunci = mysqli_prepare($koneksi, "SELECT id FROM users WHERE id = ? FOR UPDATE");
            mysqli_stmt_bind_param($kunci, "i", $uid);
            mysqli_stmt_execute($kunci);
            mysqli_stmt_get_result($kunci);   // wajib dibaca/ditutup agar query berikutnya tidak 'out of sync'
            mysqli_stmt_close($kunci);
            $pi = poin_info($koneksi, $uid);

            // validasi & hitung potongan poin
            $poin_pakai = min($data['poin'], $pi['saldo']);
            $maks_poin  = intdiv((int)floor($subtotal / 2), POIN_NILAI);   // maksimal setengah belanja
            $poin_pakai = min($poin_pakai, $maks_poin);
            if ($data['poin'] > 0 && $poin_pakai < POIN_MIN_TUKAR) throw new StokKurang("Poin tidak cukup untuk ditukar.");
            $diskon = $poin_pakai * POIN_NILAI;
            $total  = $subtotal + $ongkir - $diskon;

            if ($data['metode'] === 'COD' && $total > COD_MAKS) throw new StokKurang("COD hanya untuk total sampai " . rupiah(COD_MAKS) . ". Pilih Transfer atau QRIS.");

            foreach ($per_produk as $pid => $jml) {
                $s = mysqli_prepare($koneksi, "SELECT nama, stok FROM produk WHERE id = ? AND tersedia = 1 FOR UPDATE");
                mysqli_stmt_bind_param($s, "i", $pid);
                mysqli_stmt_execute($s);
                $r = mysqli_fetch_assoc(mysqli_stmt_get_result($s));
                if (!$r) throw new StokKurang("Ada produk di keranjangmu yang sudah tidak tersedia.");
                if ((int)$r['stok'] < $jml) {
                    throw new StokKurang("Stok " . $r['nama'] . " tidak cukup. Sisa " . (int)$r['stok'] . ".");
                }
                // stok otomatis berkurang + tercatat di riwayat mutasi stok
                ubah_stok($koneksi, (int)$pid, 'keluar', (int)$jml, "Pesanan $kode");
            }

            $alamat = $data['ambil'] === 'Ambil' ? 'Ambil di toko: ' . TOKO_ALAMAT : $data['alamat'];
            $zn = $data['ambil'] === 'Antar' ? $data['zona'] : null;

            $s = mysqli_prepare($koneksi, "INSERT INTO pesanan
                (user_id, kode, nama_pelanggan, no_hp, alamat, catatan, metode_bayar, metode_ambil, zona, subtotal, ongkir, poin_pakai, diskon_poin, total)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($s, "issssssssiiiii", $uid, $kode, $data['nama'], $data['no_hp'],
                $alamat, $data['catatan'], $data['metode'], $data['ambil'], $zn, $subtotal, $ongkir, $poin_pakai, $diskon, $total);
            mysqli_stmt_execute($s);
            $pesanan_id = mysqli_insert_id($koneksi);

            $d = mysqli_prepare($koneksi, "INSERT INTO pesanan_detail
                (pesanan_id, produk_id, nama_produk, keterangan, harga, qty, subtotal)
                VALUES (?, ?, ?, ?, ?, ?, ?)");
            foreach ($keranjang as $it) {
                $nama_item = $it['nama'] . ($it['varian'] ? ' (' . $it['varian'] . ')' : '');
                $ket = [];
                if ($it['topping']) $ket[] = 'Topping: ' . implode(', ', $it['topping']);
                if ($it['catatan']) $ket[] = 'Catatan: ' . $it['catatan'];
                $ket = implode(' | ', $ket);
                $sub = $it['harga'] * $it['qty'];
                mysqli_stmt_bind_param($d, "iissiii", $pesanan_id, $it['produk_id'], $nama_item,
                    $ket, $it['harga'], $it['qty'], $sub);
                mysqli_stmt_execute($d);
            }

            mysqli_commit($koneksi);
            unset($_SESSION['keranjang']);
            header("Location: " . BASE_URL . "pesanan_sukses.php?kode=" . $kode);
            exit;
        } catch (StokKurang $ex) {
            mysqli_rollback($koneksi);
            $error = $ex->getMessage();
        } catch (Throwable $ex) {
            mysqli_rollback($koneksi);
            $error = "Terjadi kesalahan saat menyimpan pesanan. Coba lagi.";
        }
    }
}

$maks_poin_tampil = min($pi['saldo'], intdiv((int)floor($subtotal / 2), POIN_NILAI));
include 'includes/header.php';
?>
<section class="wadah halaman">
  <a class="kembali" href="keranjang.php">&larr; Kembali ke keranjang</a>
  <h2 class="judul">Checkout</h2>

  <?php if ($error): ?><div class="info err"><?= e($error) ?></div><?php endif; ?>

  <form method="POST" class="co-grid" id="coform">
    <div class="kartu-web co-form">
      <h3 style="margin:0">Data pemesan</h3>

      <label class="f">Nama penerima</label>
      <input class="input-web" type="text" name="nama" value="<?= e($data['nama']) ?>" required>

      <label class="f">Nomor HP / WhatsApp</label>
      <input class="input-web" type="text" name="no_hp" placeholder="081234567890" value="<?= e($data['no_hp']) ?>" required>

      <label class="f">Pengambilan pesanan</label>
      <div class="bayar-list">
        <label><input type="radio" name="ambil" value="Antar" <?= $data['ambil'] === 'Antar' ? 'checked' : '' ?>>
          <span>Diantar ke alamat<small>Ongkir sesuai zona. Gratis ongkir belanja min. <?= rupiah(GRATIS_ONGKIR_MIN) ?></small></span></label>
        <label><input type="radio" name="ambil" value="Ambil" <?= $data['ambil'] === 'Ambil' ? 'checked' : '' ?>>
          <span>Ambil sendiri di toko<small>Tanpa ongkir, ambil di <?= e(TOKO_ALAMAT) ?></small></span></label>
      </div>

      <div id="blokantar">
        <label class="f">Zona pengantaran</label>
        <select class="input-web" name="zona" id="zona">
          <?php foreach ($zona as $nz => $tarif): ?><option value="<?= e($nz) ?>" data-tarif="<?= $tarif ?>" <?= $data['zona'] === $nz ? 'selected' : '' ?>><?= e($nz) ?> &mdash; <?= rupiah($tarif) ?></option><?php endforeach; ?>
        </select>
        <label class="f">Alamat lengkap</label>
        <textarea class="input-web" name="alamat" rows="3" placeholder="Nama jalan, nomor rumah, patokan"><?= e($data['alamat']) ?></textarea>
      </div>

      <label class="f">Catatan untuk pesanan (opsional)</label>
      <input class="input-web" type="text" name="catatan" maxlength="150" value="<?= e($data['catatan']) ?>">

      <label class="f">Metode pembayaran</label>
      <div class="bayar-list">
        <label>
          <input type="radio" name="metode" value="Transfer" <?= $data['metode'] === 'Transfer' ? 'checked' : '' ?>>
          <span>Transfer bank<small>Bisa bayar online (instan) atau unggah bukti transfer</small></span>
        </label>
        <label>
          <input type="radio" name="metode" value="QRIS" <?= $data['metode'] === 'QRIS' ? 'checked' : '' ?>>
          <span>QRIS<small>Scan kode QRIS, status langsung Lunas lewat bayar online</small></span>
        </label>
        <label>
          <input type="radio" name="metode" value="COD" <?= $data['metode'] === 'COD' ? 'checked' : '' ?>>
          <span>COD<small>Bayar tunai saat diterima (maks. <?= rupiah(COD_MAKS) ?>)</small></span>
        </label>
      </div>

      <label class="f">Tukar poin loyalti</label>
      <?php if ($maks_poin_tampil >= POIN_MIN_TUKAR): ?>
        <input class="input-web" type="number" name="poin" id="poin" min="0" max="<?= $maks_poin_tampil ?>" step="1" value="<?= (int)$data['poin'] ?>">
        <small class="k-kecil">Saldo <?= number_format($pi['saldo'], 0, ',', '.') ?> poin (tier <?= e($pi['tier'][0]) ?>). Bisa dipakai sampai <?= $maks_poin_tampil ?> poin untuk pesanan ini. 1 poin = <?= rupiah(POIN_NILAI) ?>.</small>
      <?php else: ?>
        <input type="hidden" name="poin" id="poin" value="0">
        <small class="k-kecil">Saldo poinmu <?= number_format($pi['saldo'], 0, ',', '.') ?>. Poin bisa ditukar mulai <?= (int)POIN_MIN_TUKAR ?> poin. Selesaikan pesanan untuk mengumpulkan poin.</small>
      <?php endif; ?>
    </div>

    <div class="kartu-web ringkas">
      <h3>Ringkasan pesanan</h3>
      <?php foreach ($keranjang as $it): ?>
        <div class="r-baris">
          <span><?= (int)$it['qty'] ?>x <?= e($it['nama']) ?><?= $it['varian'] ? ' (' . e($it['varian']) . ')' : '' ?>
            <?php if ($it['topping']): ?><br><small class="k-kecil"><?= e(implode(', ', $it['topping'])) ?></small><?php endif; ?>
          </span>
          <b><?= rupiah($it['harga'] * $it['qty']) ?></b>
        </div>
      <?php endforeach; ?>
      <div class="r-baris"><span>Subtotal</span><b id="rsub"><?= rupiah($subtotal) ?></b></div>
      <div class="r-baris"><span>Ongkir</span><b id="rong">-</b></div>
      <div class="r-baris" id="rdisk" style="display:none"><span>Potongan poin</span><b id="rdisk2" style="color:#1f6b46"></b></div>
      <div class="r-total"><span>Total</span><b id="rtot"><?= rupiah($subtotal) ?></b></div>
      <button type="submit" class="btn-biru btn-lebar">Buat Pesanan</button>
    </div>
  </form>
</section>
<script>
(function(){
  var SUB=<?= (int)$subtotal ?>, GRATIS=<?= (int)GRATIS_ONGKIR_MIN ?>, NILAI=<?= (int)POIN_NILAI ?>, MAKS=<?= (int)$maks_poin_tampil ?>, COD=<?= (int)COD_MAKS ?>;
  var f=document.getElementById('coform');
  function rp(n){return 'Rp '+n.toString().replace(/\B(?=(\d{3})+(?!\d))/g,'.');}
  function hitung(){
    var antar=f.querySelector('[name=ambil]:checked').value==='Antar';
    document.getElementById('blokantar').style.display=antar?'':'none';
    var tarif=parseInt(document.getElementById('zona').selectedOptions[0].dataset.tarif,10);
    var ong=antar?(SUB>=GRATIS?0:tarif):0;
    var p=Math.max(0,Math.min(MAKS,parseInt(document.getElementById('poin').value||0,10)||0));
    var dis=p*NILAI, tot=SUB+ong-dis;
    document.getElementById('rong').textContent=!antar?'Ambil sendiri':(ong===0?'Gratis':rp(ong));
    document.getElementById('rdisk').style.display=dis>0?'':'none';
    document.getElementById('rdisk2').textContent='-'+rp(dis);
    document.getElementById('rtot').textContent=rp(tot);
    var cod=f.querySelector('[name=metode][value=COD]');
    cod.disabled=tot>COD; if(cod.disabled&&cod.checked) f.querySelector('[name=metode][value=Transfer]').checked=true;
    cod.parentNode.style.opacity=cod.disabled?.5:1;
  }
  f.addEventListener('change',hitung); f.addEventListener('input',hitung); hitung();
})();
</script>
<?php include 'includes/footer.php'; ?>