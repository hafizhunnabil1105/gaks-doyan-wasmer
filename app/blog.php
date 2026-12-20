<?php
require_once 'config/koneksi.php';
require_once 'includes/skema.php';

$id = (int)($_GET['id'] ?? 0);
$a = null;
if ($id) {
    $s = $koneksi->prepare("SELECT * FROM artikel WHERE id=? AND terbit=1");
    $s->bind_param('i', $id); $s->execute();
    $a = $s->get_result()->fetch_assoc();
}
function bulan_id(string $t): string {
    $b = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    $x = strtotime($t);
    return date('j', $x) . ' ' . $b[(int)date('n', $x) - 1] . ' ' . date('Y', $x);
}
function gambar_artikel(?string $g): string {
    if (!$g) return '';
    $f = __DIR__ . '/assets/img/' . $g;
    return is_file($f) ? aset('assets/img/' . $g) : url_gambar($g);
}

if ($a) {
    $judul = $a['judul'];
    $lain = [];
    $s = $koneksi->prepare("SELECT id, judul, dibuat FROM artikel WHERE terbit=1 AND id<>? ORDER BY dibuat DESC LIMIT 3");
    $s->bind_param('i', $id); $s->execute(); $r = $s->get_result();
    while ($b = $r->fetch_assoc()) $lain[] = $b;
    include 'includes/header.php'; $img = gambar_artikel($a['gambar']); ?>
<div class="gd-wrap gd-hal"><div class="gd-kotak gd-artikel">
  <a href="blog.php" style="text-decoration:none;color:var(--gd-coral);font-weight:700">&larr; Semua artikel</a>
  <h1 style="margin-top:12px"><?= e($a['judul']) ?></h1>
  <div class="gd-update">Terbit <?= e(bulan_id($a['dibuat'])) ?> &middot; oleh <?= e(NAMA_BRAND) ?></div>
  <?php if ($img): ?><div class="hero"><img src="<?= e($img) ?>" alt="<?= e($a['judul']) ?>"></div><?php endif; ?>
  <div class="isi"><?php foreach (preg_split('/\n\s*\n/', trim($a['isi'])) as $para): ?><p><?= nl2br(e($para)) ?></p><?php endforeach; ?></div>
  <?php if ($lain): ?><h3>Baca juga</h3><?php foreach ($lain as $l): ?><p style="margin:6px 0"><a href="blog.php?id=<?= (int)$l['id'] ?>"><?= e($l['judul']) ?></a> <small style="color:var(--gd-abu)">&middot; <?= e(bulan_id($l['dibuat'])) ?></small></p><?php endforeach; endif; ?>
</div></div>
<?php include 'includes/footer.php'; exit; }

$judul = 'Blog';
$daftar = [];
if ($r = $koneksi->query("SELECT * FROM artikel WHERE terbit=1 ORDER BY dibuat DESC, id DESC")) while ($b = $r->fetch_assoc()) $daftar[] = $b;
include 'includes/header.php'; ?>
<div class="gd-wrap gd-hal">
  <div class="gd-kepala-hal"><h1>Blog &amp; Berita</h1><p>Cerita, tips, dan kabar terbaru dari <?= e(NAMA_BRAND) ?>.</p></div>
  <?php if (!$daftar): ?><div class="gd-kotak" style="text-align:center;margin-top:18px">Belum ada artikel.</div><?php else: ?>
  <div class="gd-blog">
  <?php foreach ($daftar as $a): $img = gambar_artikel($a['gambar']); ?>
    <a class="gd-post" href="blog.php?id=<?= (int)$a['id'] ?>">
      <div class="im"><?php if ($img): ?><img src="<?= e($img) ?>" alt="<?= e($a['judul']) ?>"><?php else: ?><?= e(mb_strtoupper(mb_substr($a['judul'], 0, 1))) ?><?php endif; ?></div>
      <div class="tx"><small><?= e(bulan_id($a['dibuat'])) ?></small><h3><?= e($a['judul']) ?></h3><p><?= e($a['ringkas'] ?: mb_strimwidth(strip_tags($a['isi']), 0, 110, '...')) ?></p></div>
    </a>
  <?php endforeach; ?></div><?php endif; ?>
</div>
<?php include 'includes/footer.php'; ?>