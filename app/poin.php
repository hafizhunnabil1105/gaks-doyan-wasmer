<?php
require_once 'config/koneksi.php';
require_once 'includes/auth.php';
require_once 'includes/skema.php';
wajib_login();
$judul = 'Poin Saya';
$uid = (int)$_SESSION['user']['id'];
$pi = poin_info($koneksi, $uid);
[$tn, $mult, , $next] = $pi['tier'];

$riw = [];
$s = $koneksi->prepare("SELECT kode, status, subtotal, total, poin_pakai, diskon_poin, created_at, (SELECT COUNT(*) FROM retur r WHERE r.pesanan_id=pesanan.id AND r.status='Selesai' AND r.refund>0) rf FROM pesanan WHERE user_id=? ORDER BY id DESC LIMIT 30");
$s->bind_param('i', $uid); $s->execute(); $r = $s->get_result();
while ($b = $r->fetch_assoc()) {
    $sub = (int)$b['subtotal'] > 0 ? (int)$b['subtotal'] : (int)$b['total'];
    if ($b['status'] === 'Selesai' && (int)$b['rf'] === 0) { $d = (int)floor(intdiv($sub, POIN_PER) * $mult); if ($d > 0) $riw[] = [$b['created_at'], 'Belanja ' . $b['kode'], '+' . $d, 'hijau']; }
    if ($b['status'] !== 'Batal' && (int)$b['poin_pakai'] > 0) $riw[] = [$b['created_at'], 'Ditukar di ' . $b['kode'] . ' (potongan ' . rupiah($b['diskon_poin']) . ')', '-' . (int)$b['poin_pakai'], 'merah'];
}
$persen = $next ? min(100, round($pi['belanja'] / $next * 100)) : 100;
include 'includes/header.php'; ?>
<div class="gd-wrap gd-hal">
  <div class="gd-kepala-hal"><h1>Poin Saya</h1><p>Setiap belanja dapat poin, tukar jadi potongan harga.</p></div>
  <div style="margin-top:16px"><?= menu_akun('poin.php') ?></div>
  <div class="gd-poin">
    <div><small>Saldo poin</small><div class="n"><?= number_format($pi['saldo'], 0, ',', '.') ?></div>
      <small>Setara potongan <?= rupiah($pi['saldo'] * POIN_NILAI) ?> di checkout</small>
      <div class="gd-bar"><i style="width:<?= $persen ?>%"></i></div>
      <small><?= $next ? 'Belanja ' . rupiah($next - $pi['belanja']) . ' lagi untuk naik tier' : 'Kamu sudah di tier tertinggi' ?></small></div>
    <div><span class="t">Tier <?= e($tn) ?></span><div style="margin-top:8px"><small>Bonus poin x<?= $mult ?></small></div></div>
  </div>
  <div class="gd-dua" style="margin-top:22px">
    <div class="gd-kotak"><h2>Riwayat Poin</h2>
      <?php if (!$riw): ?><p style="color:var(--gd-abu)">Belum ada riwayat. Poin masuk setelah pesananmu berstatus Selesai.</p><?php else: ?>
      <table class="gd-tabelsm"><tr><th>Tanggal</th><th>Keterangan</th><th>Poin</th></tr>
      <?php foreach ($riw as $x): ?><tr><td><?= e(date('d/m/y', strtotime($x[0]))) ?></td><td><?= e($x[1]) ?></td><td><span class="gd-lencana <?= $x[3] ?>"><?= e($x[2]) ?></span></td></tr><?php endforeach; ?></table><?php endif; ?></div>
    <div class="gd-kotak"><h2>Cara Kerja</h2>
      <p>Tiap belanja <b>Rp<?= number_format(POIN_PER, 0, ',', '.') ?></b> pada pesanan yang Selesai = <b>1 poin</b>.</p>
      <p>1 poin = potongan <b><?= rupiah(POIN_NILAI) ?></b>. Minimal tukar <?= (int)POIN_MIN_TUKAR ?> poin, maksimal setengah dari nilai belanja.</p>
      <h3>Tingkatan (tier)</h3>
      <p><b>Bronze</b>: belanja &lt; Rp150.000, poin x1<br><b>Silver</b>: Rp150.000 - Rp499.999, poin x1,5<br><b>Gold</b>: &ge; Rp500.000, poin x2</p>
      <a class="gd-btn" href="menu.php">Belanja lagi</a></div>
  </div>
</div>
<?php include 'includes/footer.php'; ?>