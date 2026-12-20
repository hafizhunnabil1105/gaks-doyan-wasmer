<?php
require_once '../config/koneksi.php';
require_once '../includes/auth.php';
require_once '../includes/grafik.php';
require_once '../includes/skema.php';
wajib_admin();
$judul = 'Pelanggan';

$tu = pilih_tabel($koneksi, ['users','user','pengguna','akun']);
$c  = kolom_pesanan($koneksi);
$kRole = $tu ? pilih_kolom($koneksi, $tu, ['role','peran','level']) : null;
$kHp   = $tu ? pilih_kolom($koneksi, $tu, ['telepon','no_hp','hp','no_telp','whatsapp']) : null;

// Segmentasi: tier loyalti berdasarkan total belanja pesanan Selesai (Bronze/Silver/Gold)
function segmen(int $n, int $belanja): array {
    $t = tier_dari($belanja);
    return [$t[0], $t[2]];
}

// ===== detail satu pelanggan =====
$id = (int)($_GET['id'] ?? 0);
if ($tu && $id && $c['user']) {
    $st = $koneksi->prepare("SELECT * FROM `$tu` WHERE id=?"); $st->bind_param('i', $id); $st->execute();
    $u = $st->get_result()->fetch_assoc();
    if ($u) {
        $riw = [];
        $st = $koneksi->prepare("SELECT * FROM pesanan WHERE `{$c['user']}`=? ORDER BY id DESC"); $st->bind_param('i', $id); $st->execute();
        $r = $st->get_result(); $belanja = 0;
        while ($b = $r->fetch_assoc()) { $riw[] = $b; if (($b['status'] ?? '') !== 'Batal') $belanja += (int)f($b, ['total','total_harga','grand_total','total_bayar'], 0); }
        $pi = poin_info($koneksi, $id);
        [$sg, $sk] = segmen(count($riw), $pi['belanja']);
        // riwayat interaksi: pesanan, pesan kontak, testimoni, retur, wishlist
        $log = [];
        foreach ($riw as $b) $log[] = [$b['created_at'] ?? '', 'Pesanan', 'Membuat pesanan ' . ($b['kode'] ?? '') . ' (' . ($b['status'] ?? '') . ')'];
        $em = (string)($u['email'] ?? '');
        $q = $koneksi->prepare("SELECT pesan, dibuat FROM pesan_kontak WHERE email=?"); $q->bind_param('s', $em); $q->execute(); $rr = $q->get_result();
        while ($b = $rr->fetch_assoc()) $log[] = [$b['dibuat'], 'Pesan', 'Mengirim pesan: ' . mb_strimwidth($b['pesan'], 0, 70, '...')];
        $nm = (string)f($u, ['nama'], '');
        $q = $koneksi->prepare("SELECT isi, bintang, dibuat FROM testimoni WHERE nama=?"); $q->bind_param('s', $nm); $q->execute(); $rr = $q->get_result();
        while ($b = $rr->fetch_assoc()) $log[] = [$b['dibuat'], 'Testimoni', 'Memberi ' . (int)$b['bintang'] . ' bintang: ' . mb_strimwidth($b['isi'], 0, 60, '...')];
        $q = $koneksi->prepare("SELECT jenis, alasan, status, dibuat FROM retur WHERE user_id=?"); $q->bind_param('i', $id); $q->execute(); $rr = $q->get_result();
        while ($b = $rr->fetch_assoc()) $log[] = [$b['dibuat'], 'Retur', $b['jenis'] . ' (' . $b['alasan'] . ') - ' . $b['status']];
        $q = $koneksi->prepare("SELECT COUNT(*) FROM wishlist WHERE user_id=?"); $q->bind_param('i', $id); $q->execute(); $nWish = (int)$q->get_result()->fetch_row()[0];
        usort($log, fn($x, $y) => strcmp($y[0], $x[0]));
        $log = array_slice($log, 0, 12);
        $hp = $kHp ? (string)($u[$kHp] ?? '') : '';
        $judul = 'Detail Pelanggan';
        include '../includes/admin_header.php'; ?>
        <p><a class="ad-btn kecil abu" href="pelanggan.php">&larr; Kembali</a></p>
        <div class="ad-card">
          <h2><?= e(f($u, ['nama','name','username'], 'Pelanggan')) ?> <span class="ad-badge <?= $sk ?>"><?= $sg ?></span></h2>
          <p class="ad-sub"><?= e($u['email'] ?? '') ?><?= $hp ? ' &middot; ' . e($hp) : '' ?></p>
          <div class="ad-stat" style="margin:0">
            <div class="ad-st"><small>Total Pesanan</small><b><?= count($riw) ?></b></div>
            <div class="ad-st h"><small>Total Belanja</small><b><?= rupiah($belanja) ?></b></div>
            <div class="ad-st k"><small>Saldo Poin</small><b><?= number_format($pi['saldo'], 0, ',', '.') ?></b><em style="display:block;font-style:normal;font-size:11.5px">tier <?= e($sg) ?> &middot; <?= $nWish ?> wishlist</em></div>
            <div class="ad-st c"><small>Rata-rata / Pesanan</small><b><?= rupiah(count($riw) ? intdiv($belanja, count($riw)) : 0) ?></b></div>
            <div class="ad-st k"><small>Hubungi</small><b style="font-size:16px"><?= $hp ? '<a class="ad-btn kecil" target="_blank" href="' . e('https://wa.me/' . hp_wa($hp) . '?text=' . rawurlencode('Halo ' . f($u, ['nama'], '') . ', terima kasih sudah memesan di ' . NAMA_BRAND . '!')) . '">Chat WhatsApp</a>' : '-' ?></b></div>
          </div>
        </div>
        <div class="ad-card"><h2>Riwayat Interaksi</h2><p class="ad-sub">Jejak aktivitas pelanggan ini (12 terbaru)</p>
        <?php if (!$log): ?><div class="ad-kosong">Belum ada interaksi.</div><?php else: ?><div class="ad-scroll"><table class="ad-tabel"><?php foreach ($log as $l): ?><tr><td style="width:110px"><small><?= e(date('d M Y H:i', strtotime($l[0]))) ?></small></td><td style="width:90px"><span class="ad-badge"><?= e($l[1]) ?></span></td><td><?= e($l[2]) ?></td></tr><?php endforeach; ?></table></div><?php endif; ?></div>
        <div class="ad-card" style="margin-top:14px"><h2>Riwayat Pesanan</h2><p class="ad-sub">Semua interaksi pemesanan pelanggan ini</p>
        <?php if (!$riw): ?><div class="ad-kosong">Belum pernah memesan.</div><?php else: ?>
        <div class="ad-scroll"><table class="ad-tabel"><tr><th>Kode</th><th>Total</th><th>Status</th><th>Bayar</th><th></th></tr>
        <?php foreach ($riw as $p): ?><tr>
          <td><b><?= e(f($p, ['kode','kode_pesanan'], '#' . $p['id'])) ?></b></td>
          <td><?= rupiah((int)f($p, ['total','total_harga','grand_total','total_bayar'], 0)) ?></td>
          <td><?= e($p['status'] ?? '') ?></td><td><?= e($p['status_bayar'] ?? '-') ?></td>
          <td><a class="ad-btn kecil biru" href="pesanan_detail.php?id=<?= (int)$p['id'] ?>">Detail</a></td></tr>
        <?php endforeach; ?></table></div><?php endif; ?></div>
        <?php include '../includes/admin_footer.php'; exit;
    }
}

// ===== daftar =====
$q = trim($_GET['q'] ?? '');
$daftar = [];
if ($tu) {
    $sql = "SELECT * FROM `$tu`";
    $w = []; $par = []; $tp = '';
    if ($kRole) $w[] = "`$kRole` <> 'admin'";
    if ($q !== '') { $w[] = "(nama LIKE ? OR email LIKE ?)"; $par = ["%$q%", "%$q%"]; $tp = 'ss'; }
    if ($w) $sql .= ' WHERE ' . implode(' AND ', $w);
    $sql .= ' ORDER BY id DESC';
    $st = $koneksi->prepare($sql);
    if ($par) $st->bind_param($tp, ...$par);
    $st->execute(); $r = $st->get_result();
    while ($u = $r->fetch_assoc()) {
        $n = 0; $belanja = 0; $terakhir = '';
        if ($c['user']) {
            $s2 = $koneksi->prepare("SELECT COUNT(*) n, COALESCE(SUM(" . ($c['total'] ? "`{$c['total']}`" : '0') . "),0) s" . ($c['tgl'] ? ", MAX(`{$c['tgl']}`) t" : ", '' t") . " FROM pesanan WHERE `{$c['user']}`=? AND status<>'Batal'");
            $s2->bind_param('i', $u['id']); $s2->execute();
            $x = $s2->get_result()->fetch_assoc();
            $n = (int)$x['n']; $belanja = (int)$x['s']; $terakhir = $x['t'];
        }
        $pp = poin_info($koneksi, (int)$u['id']);
        $u['_n'] = $n; $u['_b'] = $belanja; $u['_tb'] = $pp['belanja']; $u['_t'] = $terakhir; $u['_p'] = $pp['saldo'];
        $daftar[] = $u;
    }
}
$rk = ['Gold' => 0, 'Silver' => 0, 'Bronze' => 0];
foreach ($daftar as $u) $rk[segmen($u['_n'], $u['_tb'])[0]]++;

include '../includes/admin_header.php'; ?>
<div class="ad-stat">
  <div class="ad-st"><small>Total Pelanggan</small><b><?= count($daftar) ?></b></div>
  <div class="ad-st h"><small>Gold (belanja &ge; Rp500rb)</small><b><?= $rk['Gold'] ?></b></div>
  <div class="ad-st k"><small>Silver (Rp150rb - 499rb)</small><b><?= $rk['Silver'] ?></b></div>
  <div class="ad-st c"><small>Bronze (&lt; Rp150rb)</small><b><?= $rk['Bronze'] ?></b></div>
</div>
<div class="ad-card">
  <h2>Data Pelanggan (CRM)</h2>
  <p class="ad-sub">Tier dan poin otomatis dari total belanja. Klik Detail untuk riwayat interaksi dan chat WhatsApp.</p>
  <form class="ad-form baris" method="get" style="margin-bottom:16px">
    <label>Cari nama / email<input name="q" value="<?= e($q) ?>" placeholder="Ketik lalu Enter"></label>
    <div><button class="ad-btn biru">Cari</button></div>
  </form>
  <?php if (!$tu): ?><div class="ad-hint">Tabel pengguna tidak ditemukan.</div>
  <?php elseif (!$daftar): ?><div class="ad-kosong">Belum ada pelanggan.</div>
  <?php else: ?><div class="ad-scroll"><table class="ad-tabel">
    <tr><th>Nama</th><th>Email</th><th>Pesanan</th><th>Total Belanja</th><th>Poin</th><th>Tier</th><th></th></tr>
    <?php foreach ($daftar as $u): [$sg, $sk] = segmen($u['_n'], $u['_tb']); ?>
    <tr><td><b><?= e(f($u, ['nama','name','username'], '-')) ?></b></td><td><?= e($u['email'] ?? '') ?></td>
      <td><?= $u['_n'] ?></td><td><?= rupiah($u['_b']) ?></td><td><b><?= number_format($u['_p'], 0, ',', '.') ?></b></td>
      <td><span class="ad-badge <?= $sk ?>"><?= $sg ?></span></td>
      <td><a class="ad-btn kecil biru" href="pelanggan.php?id=<?= (int)$u['id'] ?>">Detail</a></td></tr>
    <?php endforeach; ?></table></div><?php endif; ?>
</div>
<?php include '../includes/admin_footer.php'; ?>