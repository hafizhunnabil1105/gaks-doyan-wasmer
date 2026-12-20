<?php
require_once '../config/koneksi.php';
require_once '../includes/auth.php';
require_once '../includes/skema.php';
wajib_admin();
$judul = 'Blog / Berita';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    if ($aksi === 'hapus' && $id) {
        $s = $koneksi->prepare("DELETE FROM artikel WHERE id=?"); $s->bind_param('i', $id); $s->execute();
        $_SESSION['flash'] = 'Artikel dihapus.';
    } elseif ($aksi === 'terbit' && $id) {
        $koneksi->query("UPDATE artikel SET terbit = 1 - terbit WHERE id=" . $id);
        $_SESSION['flash'] = 'Status terbit diubah.';
    } elseif ($aksi === 'simpan') {
        $j = trim($_POST['judul'] ?? ''); $rg = mb_substr(trim($_POST['ringkas'] ?? ''), 0, 250); $isi = trim($_POST['isi'] ?? '');
        $tb = empty($_POST['terbit']) ? 0 : 1;
        if ($j === '' || $isi === '') { $_SESSION['flash'] = 'Judul dan isi wajib diisi.'; header('Location: blog.php' . ($id ? "?edit=$id" : '?baru=1')); exit; }
        $img = slug_gambar_upload('gambar', 'blog');
        if ($id) {
            if ($img) { $s = $koneksi->prepare("UPDATE artikel SET judul=?, ringkas=?, isi=?, terbit=?, gambar=? WHERE id=?"); $s->bind_param('sssisi', $j, $rg, $isi, $tb, $img, $id); }
            else { $s = $koneksi->prepare("UPDATE artikel SET judul=?, ringkas=?, isi=?, terbit=? WHERE id=?"); $s->bind_param('sssii', $j, $rg, $isi, $tb, $id); }
        } else {
            $s = $koneksi->prepare("INSERT INTO artikel (judul, ringkas, isi, terbit, gambar) VALUES (?,?,?,?,?)"); $s->bind_param('sssis', $j, $rg, $isi, $tb, $img);
        }
        $s->execute();
        $_SESSION['flash'] = 'Artikel disimpan.';
    }
    header('Location: blog.php'); exit;
}

$edit = null;
if (!empty($_GET['edit'])) { $s = $koneksi->prepare("SELECT * FROM artikel WHERE id=?"); $e1 = (int)$_GET['edit']; $s->bind_param('i', $e1); $s->execute(); $edit = $s->get_result()->fetch_assoc(); }
$form = $edit || isset($_GET['baru']);
$daftar = $koneksi->query("SELECT * FROM artikel ORDER BY dibuat DESC, id DESC");
include '../includes/admin_header.php';
if ($form): ?>
<p><a class="ad-btn kecil abu" href="blog.php">&larr; Kembali</a></p>
<div class="ad-card"><h2><?= $edit ? 'Edit Artikel' : 'Artikel Baru' ?></h2>
  <form class="ad-form" method="post" enctype="multipart/form-data"><input type="hidden" name="aksi" value="simpan"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
    <label>Judul<input name="judul" maxlength="160" required value="<?= e($edit['judul'] ?? '') ?>"></label>
    <label>Ringkasan (tampil di daftar)<input name="ringkas" maxlength="250" value="<?= e($edit['ringkas'] ?? '') ?>"></label>
    <label>Isi artikel (pisahkan paragraf dengan baris kosong)<textarea name="isi" rows="10" required><?= e($edit['isi'] ?? '') ?></textarea></label>
    <label>Gambar / thumbnail (JPG, PNG, WEBP maks 2 MB)<input type="file" name="gambar" accept="image/*"></label>
    <?php if (!empty($edit['gambar'])): ?><small>Gambar saat ini: <?= e($edit['gambar']) ?></small><?php endif; ?>
    <label style="display:flex;gap:8px;align-items:center"><input type="checkbox" name="terbit" value="1" style="width:auto" <?= !$edit || $edit['terbit'] ? 'checked' : '' ?>> Terbitkan</label>
    <button class="ad-btn">Simpan Artikel</button></form></div>
<?php else: ?>
<div class="ad-card"><h2>Daftar Artikel <a class="ad-btn kecil" style="float:right" href="blog.php?baru=1">+ Artikel Baru</a></h2><p class="ad-sub">Tampil di halaman Blog pelanggan.</p>
<?php if ($daftar->num_rows === 0): ?><div class="ad-kosong">Belum ada artikel.</div><?php else: ?>
<div class="ad-scroll"><table class="ad-tabel"><tr><th>Judul</th><th>Tanggal</th><th>Status</th><th></th></tr>
<?php while ($a = $daftar->fetch_assoc()): ?><tr><td><b><?= e($a['judul']) ?></b></td><td><small><?= e(date('d M Y', strtotime($a['dibuat']))) ?></small></td>
  <td><span class="ad-badge <?= $a['terbit'] ? 'hijau' : 'abu' ?>"><?= $a['terbit'] ? 'Terbit' : 'Draft' ?></span></td>
  <td style="white-space:nowrap"><a class="ad-btn kecil biru" href="blog.php?edit=<?= (int)$a['id'] ?>">Edit</a>
    <form method="post" style="display:inline"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><button class="ad-btn kecil abu" name="aksi" value="terbit"><?= $a['terbit'] ? 'Sembunyikan' : 'Terbitkan' ?></button>
    <button class="ad-btn kecil abu" name="aksi" value="hapus" onclick="return confirm('Hapus artikel ini?')">Hapus</button></form></td></tr><?php endwhile; ?></table></div><?php endif; ?></div>
<?php endif; include '../includes/admin_footer.php'; ?>