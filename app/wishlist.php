<?php
require_once 'config/koneksi.php';
require_once 'includes/auth.php';
require_once 'includes/skema.php';
wajib_login();
$judul = 'Wishlist';
$uid = (int)$_SESSION['user']['id'];

$flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
$daftar = [];
$s = $koneksi->prepare("SELECT p.* FROM wishlist w JOIN produk p ON p.id=w.produk_id WHERE w.user_id=? ORDER BY w.id DESC");
$s->bind_param('i', $uid); $s->execute(); $r = $s->get_result();
while ($b = $r->fetch_assoc()) $daftar[] = $b;
include 'includes/header.php'; ?>
<div class="gd-wrap gd-hal">
  <div class="gd-kepala-hal"><h1>Wishlist Saya</h1><p>Menu favorit yang kamu simpan.</p></div>
  <div style="margin-top:16px"><?= menu_akun('wishlist.php') ?></div>
  <?php if ($flash): ?><div class="gd-flash <?= ($flash['tipe'] ?? '') === 'err' ? 'err' : '' ?>"><?= e($flash['pesan'] ?? '') ?></div><?php endif; ?>
  <?php if (!$daftar): ?>
    <div class="gd-kotak" style="text-align:center"><p>Wishlist masih kosong. Tekan ikon hati pada menu untuk menyimpannya.</p><a class="gd-btn" href="menu.php">Lihat Menu</a></div>
  <?php else: ?>
  <div class="gd-wl">
  <?php foreach ($daftar as $p): $stok = (int)f($p, ['stok'], 0); $g = url_gambar(f($p, ['gambar','foto'])); ?>
    <div class="gd-kartu">
      <div class="gd-foto"><?php if ($g): ?><img src="<?= e($g) ?>" alt="<?= e($p['nama']) ?>"><?php else: ?><svg class="kosong" viewBox="0 0 24 24"><path d="M3 11h18a9 9 0 0 1-18 0z"/></svg><?php endif; ?>
        <?php if ($stok <= 0): ?><span class="gd-tag abu">Habis</span><?php endif; ?></div>
      <div class="gd-isi"><h3><?= e($p['nama']) ?></h3>
        <div class="gd-bawah"><span class="gd-harga"><?= rupiah((int)$p['harga']) ?></span></div>
        <div class="aksi">
          <?php if ($stok > 0): ?><form method="post" action="wishlist_aksi.php"><input type="hidden" name="aksi" value="keranjang"><input type="hidden" name="produk_id" value="<?= (int)$p['id'] ?>"><input type="hidden" name="kembali" value="keranjang.php"><button class="gd-btn">Ke keranjang</button></form><?php endif; ?>
          <form method="post" action="wishlist_aksi.php"><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="produk_id" value="<?= (int)$p['id'] ?>"><button class="gd-btn garis">Hapus</button></form>
        </div></div>
    </div>
  <?php endforeach; ?></div><?php endif; ?>
</div>
<?php include 'includes/footer.php'; ?>