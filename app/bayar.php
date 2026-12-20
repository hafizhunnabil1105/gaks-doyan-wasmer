<?php
// Halaman pembayaran online SIMULASI (sandbox). Tidak ada uang sungguhan yang berpindah.
require_once 'config/koneksi.php';
require_once 'includes/auth.php';
require_once 'includes/skema.php';
wajib_login();
$judul = 'Pembayaran Online';

$kode = trim($_GET['kode'] ?? $_POST['kode'] ?? '');
$s = $koneksi->prepare("SELECT * FROM pesanan WHERE kode=?");
$s->bind_param('s', $kode); $s->execute();
$p = $s->get_result()->fetch_assoc();
$u = $_SESSION['user'];
if (!$p || (($u['role'] ?? '') !== 'admin' && (int)$p['user_id'] !== (int)$u['id'])) { header('Location: pesanan_saya.php'); exit; }
$total = (int)$p['total'];
$selesai = $p['status_bayar'] === 'Lunas';
$batal = $p['status'] === 'Batal';
$hasil = '';

if (!$selesai && !$batal && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $metode = $_POST['metode'] ?? 'Virtual Account';
    if (!in_array($metode, ['Virtual Account BCA', 'QRIS', 'GoPay', 'ShopeePay'], true)) $metode = 'Virtual Account BCA';
    // Seperti gateway asli: server gateway menandatangani data lalu memanggil callback.
    $payload = ['order_id' => $kode, 'status' => 'settlement', 'jumlah' => $total, 'metode' => $metode, 'referensi' => 'SBX-' . strtoupper(bin2hex(random_bytes(4)))];
    $payload['signature'] = tanda_tangan($kode, 'settlement', $total);
    [$ok, $hasil] = terima_callback($koneksi, $payload);
    if ($ok) { $_SESSION['flash'] = ['tipe' => 'ok', 'pesan' => 'Pembayaran berhasil. Pesananmu otomatis diproses.']; header('Location: pesanan_sukses.php?kode=' . urlencode($kode)); exit; }
}
include 'includes/header.php'; ?>
<div class="gd-wrap gd-hal">
<div class="gd-gw">
  <div class="kep"><b>Pembayaran Online</b><span class="sbx">SANDBOX / SIMULASI</span></div>
  <div class="isi">
    <small style="color:var(--gd-abu)">Pesanan <?= e($kode) ?></small>
    <div class="nom"><?= rupiah($total) ?></div>
    <?php if ($selesai): ?><div class="gd-flash">Pesanan ini sudah Lunas.</div><a class="gd-btn" href="pesanan_sukses.php?kode=<?= urlencode($kode) ?>">Kembali ke pesanan</a>
    <?php elseif ($batal): ?><div class="gd-flash err">Pesanan sudah dibatalkan.</div>
    <?php else: ?>
      <?php if ($hasil): ?><div class="gd-flash err"><?= e($hasil) ?></div><?php endif; ?>
      <form method="post"><input type="hidden" name="kode" value="<?= e($kode) ?>">
        <p style="margin:14px 0 4px;font-weight:700">Pilih cara bayar</p>
        <label class="pil"><input type="radio" name="metode" value="Virtual Account BCA" checked> Virtual Account BCA</label>
        <label class="pil"><input type="radio" name="metode" value="QRIS"> QRIS</label>
        <label class="pil"><input type="radio" name="metode" value="GoPay"> GoPay</label>
        <label class="pil"><input type="radio" name="metode" value="ShopeePay"> ShopeePay</label>
        <button class="gd-btn" style="width:100%;margin-top:10px">Bayar Sekarang</button>
      </form>
      <p class="cat">Ini simulasi untuk keperluan demo tugas. Tombol di atas meniru gateway pembayaran: status pesanan otomatis menjadi Lunas dan langsung diproses, tanpa uang sungguhan. Pada sistem nyata, bagian ini diganti Midtrans/Xendit dan endpoint <code>payment_callback.php</code> menerima notifikasinya.</p>
    <?php endif; ?>
  </div>
</div></div>
<?php include 'includes/footer.php'; ?>