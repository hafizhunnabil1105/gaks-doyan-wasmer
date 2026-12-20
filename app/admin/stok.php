<?php
require_once '../config/koneksi.php';
require_once '../includes/auth.php';
require_once '../includes/skema.php';
wajib_admin();
$judul = 'Stok & Inventaris';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pid = (int)($_POST['produk_id'] ?? 0); $jml = (int)($_POST['jumlah'] ?? 0);
    $ket = trim($_POST['keterangan'] ?? '') ?: 'Tambah stok manual';
    $jenis = ($_POST['jenis'] ?? 'masuk') === 'keluar' ? 'keluar' : 'masuk';
    if ($pid && $jml > 0) {
        ubah_stok($koneksi, $pid, $jenis, $jml, $ket);
        $_SESSION['flash'] = 'Stok diperbarui dan tercatat di riwayat.';
    }
    header('Location: stok.php'); exit;
}

$produk = [];
if ($r = $koneksi->query("SELECT id, nama, stok, aktif FROM produk ORDER BY stok ASC, nama")) while ($b = $r->fetch_assoc()) $produk[] = $b;
$tipis = stok_menipis($koneksi);
$riw = [];
if ($r = $koneksi->query("SELECT m.*, p.nama FROM mutasi_stok m LEFT JOIN produk p ON p.id=m.produk_id ORDER BY m.id DESC LIMIT 25")) while ($b = $r->fetch_assoc()) $riw[] = $b;
include '../includes/admin_header.php'; ?>
<?php if ($tipis): ?><div class="ad-flash" style="background:#fdecea;border-color:#f3b9b2;color:#a8291a"><b>Peringatan stok menipis:</b> <?= e(implode(', ', array_map(fn($x) => $x['nama'] . ' (' . (int)$x['stok'] . ')', $tipis))) ?>. Segera tambah stok.</div><?php endif; ?>
<div class="ad-dua">
  <div class="ad-card"><h2>Stok Produk</h2><p class="ad-sub">Stok berkurang otomatis saat ada pesanan dan kembali otomatis saat dibatalkan. Batas menipis: <?= (int)STOK_TIPIS ?> porsi.</p>
    <div class="ad-scroll" style="max-height:420px"><table class="ad-tabel"><tr><th>Produk</th><th>Stok</th><th>Status</th><th>Tambah / kurangi</th></tr>
    <?php foreach ($produk as $p): $st = (int)$p['stok']; ?>
      <tr><td><b><?= e($p['nama']) ?></b></td><td><b><?= $st ?></b></td>
        <td><span class="ad-badge <?= $st <= 0 ? 'abu' : ($st <= STOK_TIPIS ? 'coral' : 'hijau') ?>"><?= $st <= 0 ? 'Habis' : ($st <= STOK_TIPIS ? 'Menipis' : 'Aman') ?></span></td>
        <td><form method="post" style="display:flex;gap:6px"><input type="hidden" name="produk_id" value="<?= (int)$p['id'] ?>">
          <select name="jenis" style="padding:5px;border:1.5px solid var(--ad-garis);border-radius:8px"><option value="masuk">Masuk +</option><option value="keluar">Keluar -</option></select>
          <input type="number" name="jumlah" min="1" required style="width:70px;padding:5px 8px;border:1.5px solid var(--ad-garis);border-radius:8px" placeholder="Jml">
          <button class="ad-btn kecil biru">Simpan</button></form></td></tr>
    <?php endforeach; ?></table></div></div>
  <div class="ad-card"><h2>Riwayat Mutasi Stok</h2><p class="ad-sub">25 pergerakan terakhir</p>
    <?php if (!$riw): ?><div class="ad-kosong">Belum ada pergerakan stok.</div><?php else: ?>
    <div class="ad-scroll" style="max-height:420px"><table class="ad-tabel"><tr><th>Waktu</th><th>Produk</th><th>Jml</th><th>Sisa</th><th>Keterangan</th></tr>
    <?php foreach ($riw as $m): ?><tr><td><small><?= e(date('d/m H:i', strtotime($m['dibuat']))) ?></small></td><td><?= e($m['nama'] ?? '#' . $m['produk_id']) ?></td>
      <td><span class="ad-badge <?= $m['jenis'] === 'masuk' ? 'hijau' : 'coral' ?>"><?= $m['jenis'] === 'masuk' ? '+' : '-' ?><?= (int)$m['jumlah'] ?></span></td><td><?= (int)$m['stok_akhir'] ?></td><td><small><?= e($m['keterangan']) ?></small></td></tr><?php endforeach; ?></table></div><?php endif; ?></div>
</div>
<?php include '../includes/admin_footer.php'; ?>