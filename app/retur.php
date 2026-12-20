<?php
require_once 'config/koneksi.php';
require_once 'includes/auth.php';
require_once 'includes/skema.php';
wajib_login();
$judul = 'Retur & Penukaran';
$uid = (int)$_SESSION['user']['id'];
$pesan = ''; $err = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $oid = (int)($_POST['pesanan_id'] ?? 0);
    $jenis = in_array($_POST['jenis'] ?? '', ['Pengembalian', 'Penukaran'], true) ? $_POST['jenis'] : 'Pengembalian';
    $alasan = trim($_POST['alasan'] ?? ''); $detail = mb_substr(trim($_POST['detail'] ?? ''), 0, 500);
    $s = $koneksi->prepare("SELECT id, status, created_at FROM pesanan WHERE id=? AND user_id=?");
    $s->bind_param('ii', $oid, $uid); $s->execute();
    $o = $s->get_result()->fetch_assoc();
    $s = $koneksi->prepare("SELECT id FROM retur WHERE pesanan_id=? AND status<>'Ditolak'");
    $s->bind_param('i', $oid); $s->execute();
    $sudah = $s->get_result()->num_rows > 0;
    if (!$o || $o['status'] !== 'Selesai') { $pesan = 'Hanya pesanan yang sudah Selesai yang bisa diajukan retur.'; $err = true; }
    elseif ($sudah) { $pesan = 'Pesanan ini sudah pernah diajukan retur.'; $err = true; }
    elseif (strtotime($o['created_at']) < time() - RETUR_HARI * 86400) { $pesan = 'Batas pengajuan ' . (int)RETUR_HARI . ' hari sudah lewat.'; $err = true; }
    elseif ($alasan === '') { $pesan = 'Pilih alasan retur.'; $err = true; }
    else {
        $s = $koneksi->prepare("INSERT INTO retur (pesanan_id, user_id, jenis, alasan, detail) VALUES (?,?,?,?,?)");
        $s->bind_param('iisss', $oid, $uid, $jenis, $alasan, $detail); $s->execute();
        $pesan = 'Pengajuanmu sudah dikirim. Admin akan menanggapi secepatnya.';
    }
}

// pesanan yang boleh diajukan
$boleh = [];
$s = $koneksi->prepare("SELECT p.id, p.kode, p.total, p.created_at FROM pesanan p
    WHERE p.user_id=? AND p.status='Selesai' AND p.created_at >= DATE_SUB(NOW(), INTERVAL " . (int)RETUR_HARI . " DAY)
    AND NOT EXISTS (SELECT 1 FROM retur r WHERE r.pesanan_id=p.id AND r.status<>'Ditolak') ORDER BY p.id DESC");
$s->bind_param('i', $uid); $s->execute(); $r = $s->get_result();
while ($b = $r->fetch_assoc()) $boleh[] = $b;
$pre = (int)($_GET['pesanan'] ?? 0);

$riw = [];
$s = $koneksi->prepare("SELECT r.*, p.kode FROM retur r JOIN pesanan p ON p.id=r.pesanan_id WHERE r.user_id=? ORDER BY r.id DESC");
$s->bind_param('i', $uid); $s->execute(); $r = $s->get_result();
while ($b = $r->fetch_assoc()) $riw[] = $b;
$warna = ['Diajukan' => 'kuning', 'Disetujui' => 'hijau', 'Selesai' => 'hijau', 'Ditolak' => 'merah'];
include 'includes/header.php'; ?>
<div class="gd-wrap gd-hal">
  <div class="gd-kepala-hal"><h1>Retur &amp; Penukaran</h1><p>Ada masalah dengan pesananmu? Ajukan di sini dalam <?= (int)RETUR_HARI ?> hari sejak pesanan dibuat.</p></div>
  <div style="margin-top:16px"><?= menu_akun('retur.php') ?></div>
  <?php if ($pesan): ?><div class="gd-flash <?= $err ? 'err' : '' ?>"><?= e($pesan) ?></div><?php endif; ?>
  <div class="gd-dua">
    <div class="gd-kotak"><h2>Ajukan Baru</h2>
      <?php if (!$boleh): ?><p style="color:var(--gd-abu)">Tidak ada pesanan yang bisa diajukan. Hanya pesanan berstatus <b>Selesai</b> dalam <?= (int)RETUR_HARI ?> hari terakhir.</p>
      <?php else: ?>
      <form class="gd-form" method="post">
        <label>Pesanan<select name="pesanan_id"><?php foreach ($boleh as $b): ?><option value="<?= (int)$b['id'] ?>" <?= $pre === (int)$b['id'] ? 'selected' : '' ?>><?= e($b['kode']) ?> &middot; <?= rupiah($b['total']) ?></option><?php endforeach; ?></select></label>
        <label>Jenis<select name="jenis"><option>Pengembalian</option><option>Penukaran</option></select></label>
        <label>Alasan<select name="alasan"><option>Pesanan tidak sesuai</option><option>Makanan rusak / tumpah</option><option>Kualitas tidak sesuai</option><option>Ada item yang kurang</option><option>Lainnya</option></select></label>
        <label>Penjelasan (opsional)<textarea name="detail" rows="3" maxlength="500" placeholder="Ceritakan masalahnya"></textarea></label>
        <button class="gd-btn">Kirim Pengajuan</button>
      </form><?php endif; ?></div>
    <div class="gd-kotak"><h2>Riwayat Pengajuan</h2>
      <?php if (!$riw): ?><p style="color:var(--gd-abu)">Belum ada pengajuan.</p><?php else: ?>
      <table class="gd-tabelsm"><tr><th>Pesanan</th><th>Jenis</th><th>Status</th></tr>
      <?php foreach ($riw as $x): ?><tr><td><b><?= e($x['kode']) ?></b><br><small><?= e($x['alasan']) ?></small></td><td><?= e($x['jenis']) ?></td>
        <td><span class="gd-lencana <?= $warna[$x['status']] ?? '' ?>"><?= e($x['status']) ?></span><?php if ($x['catatan_admin']): ?><br><small>Admin: <?= e($x['catatan_admin']) ?></small><?php endif; ?><?php if ((int)$x['refund'] > 0 && $x['status'] === 'Selesai'): ?><br><small>Refund <?= rupiah($x['refund']) ?></small><?php endif; ?></td></tr><?php endforeach; ?></table><?php endif; ?></div>
  </div>
</div>
<?php include 'includes/footer.php'; ?>