<?php
require_once '../config/koneksi.php';
require_once '../includes/auth.php';
require_once '../includes/skema.php';
wajib_admin();
$judul = 'Retur & Penukaran';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $st = in_array($_POST['status'] ?? '', ['Diajukan', 'Disetujui', 'Ditolak', 'Selesai'], true) ? $_POST['status'] : 'Diajukan';
    $cat = mb_substr(trim($_POST['catatan_admin'] ?? ''), 0, 250);
    $refund = max(0, (int)($_POST['refund'] ?? 0));
    $stokLagi = !empty($_POST['stok_kembali']);
    $koneksi->begin_transaction();
    try {
        $s = $koneksi->prepare("SELECT r.*, p.kode, p.total FROM retur r JOIN pesanan p ON p.id=r.pesanan_id WHERE r.id=? FOR UPDATE");
        $s->bind_param('i', $id); $s->execute();
        $r = $s->get_result()->fetch_assoc();
        if (!$r) throw new Exception('Data tidak ditemukan.');
        if ($refund > (int)$r['total']) $refund = (int)$r['total'];
        if ($r['jenis'] === 'Penukaran') $refund = 0;
        $u = $koneksi->prepare("UPDATE retur SET status=?, catatan_admin=?, refund=?, diperbarui=NOW() WHERE id=?");
        $u->bind_param('ssii', $st, $cat, $refund, $id); $u->execute();
        // stok kembali hanya sekali, saat pertama kali ditandai Selesai
        if ($st === 'Selesai' && $r['status'] !== 'Selesai' && $stokLagi) {
            $d = $koneksi->prepare("SELECT produk_id, qty FROM pesanan_detail WHERE pesanan_id=?");
            $d->bind_param('i', $r['pesanan_id']); $d->execute(); $q = $d->get_result();
            while ($x = $q->fetch_assoc()) if ($x['produk_id']) ubah_stok($koneksi, (int)$x['produk_id'], 'masuk', (int)$x['qty'], 'Retur ' . $r['kode']);
        }
        $koneksi->commit();
        sinkron_kas($koneksi);   // refund otomatis tercatat di buku kas
        $_SESSION['flash'] = 'Pengajuan retur diperbarui.';
    } catch (Throwable $e) { $koneksi->rollback(); $_SESSION['flash'] = $e->getMessage(); }
    header('Location: retur.php?id=' . $id); exit;
}

$warna = ['Diajukan' => 'coral', 'Disetujui' => 'kuning', 'Selesai' => 'hijau', 'Ditolak' => 'abu'];
$id = (int)($_GET['id'] ?? 0);
if ($id) {
    $s = $koneksi->prepare("SELECT r.*, p.kode, p.total, p.nama_pelanggan, p.no_hp, u.nama unama FROM retur r JOIN pesanan p ON p.id=r.pesanan_id LEFT JOIN users u ON u.id=r.user_id WHERE r.id=?");
    $s->bind_param('i', $id); $s->execute();
    $r = $s->get_result()->fetch_assoc();
    if ($r) {
        $items = [];
        $d = $koneksi->prepare("SELECT nama_produk, qty, subtotal FROM pesanan_detail WHERE pesanan_id=?");
        $d->bind_param('i', $r['pesanan_id']); $d->execute(); $q = $d->get_result();
        while ($x = $q->fetch_assoc()) $items[] = $x;
        include '../includes/admin_header.php'; ?>
<p><a class="ad-btn kecil abu" href="retur.php">&larr; Semua pengajuan</a></p>
<div class="ad-dua">
  <div class="ad-card"><h2>Pengajuan #<?= (int)$r['id'] ?> <span class="ad-badge <?= $warna[$r['status']] ?? '' ?>"><?= e($r['status']) ?></span></h2>
    <p class="ad-sub"><?= e($r['jenis']) ?> &middot; diajukan <?= e(date('d M Y H:i', strtotime($r['dibuat']))) ?></p>
    <p><b>Pelanggan:</b> <?= e($r['unama'] ?: $r['nama_pelanggan']) ?> <?= $r['no_hp'] ? '(' . e($r['no_hp']) . ')' : '' ?><br>
    <b>Pesanan:</b> <a href="pesanan_detail.php?id=<?= (int)$r['pesanan_id'] ?>"><?= e($r['kode']) ?></a> &middot; <?= rupiah($r['total']) ?><br>
    <b>Alasan:</b> <?= e($r['alasan']) ?><br><b>Penjelasan:</b> <?= e($r['detail'] ?: '-') ?></p>
    <div class="ad-scroll"><table class="ad-tabel"><tr><th>Item pesanan</th><th>Jml</th><th>Subtotal</th></tr>
    <?php foreach ($items as $x): ?><tr><td><?= e($x['nama_produk']) ?></td><td><?= (int)$x['qty'] ?></td><td><?= rupiah($x['subtotal']) ?></td></tr><?php endforeach; ?></table></div></div>
  <div class="ad-card"><h2>Tindak Lanjut</h2><p class="ad-sub">Alur: Diajukan &rarr; Disetujui / Ditolak &rarr; Selesai</p>
    <form class="ad-form" method="post"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
      <label>Status<select name="status"><?php foreach (array_keys($warna) as $o): ?><option <?= $r['status'] === $o ? 'selected' : '' ?>><?= $o ?></option><?php endforeach; ?></select></label>
      <?php if ($r['jenis'] === 'Pengembalian'): ?><label>Refund (Rp) &mdash; tercatat di buku kas saat Selesai<input type="number" name="refund" min="0" max="<?= (int)$r['total'] ?>" value="<?= (int)($r['refund'] ?: $r['total']) ?>"></label><?php endif; ?>
      <label>Catatan untuk pelanggan<input name="catatan_admin" maxlength="250" value="<?= e($r['catatan_admin']) ?>"></label>
      <label style="display:flex;gap:8px;align-items:center"><input type="checkbox" name="stok_kembali" value="1" style="width:auto"> Kembalikan item ke stok (jika masih layak jual)</label>
      <button class="ad-btn">Simpan</button></form></div>
</div>
<?php include '../includes/admin_footer.php'; exit; } }

$filter = $_GET['status'] ?? 'Semua';
$tahap = ['Semua', 'Diajukan', 'Disetujui', 'Selesai', 'Ditolak'];
if (!in_array($filter, $tahap, true)) $filter = 'Semua';
$hitung = ['Semua' => 0];
$r = $koneksi->query("SELECT status, COUNT(*) n FROM retur GROUP BY status");
while ($b = $r->fetch_assoc()) { $hitung[$b['status']] = (int)$b['n']; $hitung['Semua'] += (int)$b['n']; }
$sql = "SELECT r.*, p.kode, p.total, p.nama_pelanggan FROM retur r JOIN pesanan p ON p.id=r.pesanan_id" . ($filter !== 'Semua' ? " WHERE r.status='" . $koneksi->real_escape_string($filter) . "'" : '') . " ORDER BY r.id DESC LIMIT 200";
$daftar = $koneksi->query($sql);
include '../includes/admin_header.php'; ?>
<div class="ad-filter"><?php foreach ($tahap as $t): ?><a class="<?= $filter === $t ? 'on' : '' ?>" href="retur.php?status=<?= urlencode($t) ?>"><?= $t ?> (<?= (int)($hitung[$t] ?? 0) ?>)</a><?php endforeach; ?></div>
<div class="ad-card"><h2>Manajemen Retur &amp; Penukaran (RMA)</h2><p class="ad-sub">Pengajuan dari pelanggan untuk pesanan yang sudah selesai.</p>
<?php if (!$daftar || $daftar->num_rows === 0): ?><div class="ad-kosong">Belum ada pengajuan retur.</div><?php else: ?>
<div class="ad-scroll"><table class="ad-tabel"><tr><th>#</th><th>Pesanan</th><th>Pelanggan</th><th>Jenis</th><th>Alasan</th><th>Status</th><th>Diajukan</th><th></th></tr>
<?php while ($x = $daftar->fetch_assoc()): ?><tr><td>#<?= (int)$x['id'] ?></td><td><b><?= e($x['kode']) ?></b><br><small><?= rupiah($x['total']) ?></small></td><td><?= e($x['nama_pelanggan']) ?></td><td><?= e($x['jenis']) ?></td><td><small><?= e($x['alasan']) ?></small></td>
  <td><span class="ad-badge <?= $warna[$x['status']] ?? '' ?>"><?= e($x['status']) ?></span></td><td><small><?= e(date('d M H:i', strtotime($x['dibuat']))) ?></small></td>
  <td><a class="ad-btn kecil biru" href="retur.php?id=<?= (int)$x['id'] ?>">Detail</a></td></tr><?php endwhile; ?></table></div><?php endif; ?></div>
<?php include '../includes/admin_footer.php'; ?>