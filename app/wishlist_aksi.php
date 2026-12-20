<?php
require_once 'config/koneksi.php';
require_once 'includes/auth.php';
require_once 'includes/skema.php';
wajib_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: wishlist.php'); exit; }

$uid = (int)$_SESSION['user']['id'];
$pid = (int)($_POST['produk_id'] ?? 0);
$aksi = $_POST['aksi'] ?? 'toggle';
$kembali = $_POST['kembali'] ?? 'wishlist.php';
if (!preg_match('/^[a-z_]+\.php(\?[A-Za-z0-9=&_#-]*)?$/', $kembali)) $kembali = 'wishlist.php';

$s = $koneksi->prepare("SELECT * FROM produk WHERE id=?");
$s->bind_param('i', $pid); $s->execute();
$p = $s->get_result()->fetch_assoc();
if (!$p) { header('Location: ' . $kembali); exit; }

if ($aksi === 'hapus') {
    $s = $koneksi->prepare("DELETE FROM wishlist WHERE user_id=? AND produk_id=?");
    $s->bind_param('ii', $uid, $pid); $s->execute();
    $_SESSION['flash'] = ['tipe' => 'ok', 'pesan' => $p['nama'] . ' dihapus dari wishlist.'];
} elseif ($aksi === 'keranjang') {
    // pindah ke keranjang (porsi 1, tanpa topping), lalu hapus dari wishlist
    if ((int)$p['stok'] < 1 || (isset($p['tersedia']) && !(int)$p['tersedia'])) {
        $_SESSION['flash'] = ['tipe' => 'err', 'pesan' => $p['nama'] . ' sedang habis.'];
    } else {
        $ker = $_SESSION['keranjang'] ?? [];
        $sudah = 0; foreach ($ker as $it) if ((int)$it['produk_id'] === $pid) $sudah += (int)$it['qty'];
        if ($sudah + 1 > (int)$p['stok']) {
            $_SESSION['flash'] = ['tipe' => 'err', 'pesan' => 'Stok ' . $p['nama'] . ' tidak mencukupi.'];
        } else {
            $key = 'k' . md5($pid . '|0||');
            if (isset($ker[$key])) $ker[$key]['qty']++;
            else $ker[$key] = ['produk_id' => $pid, 'nama' => $p['nama'], 'varian' => '', 'topping' => [], 'catatan' => '', 'harga' => (int)$p['harga'], 'gambar' => $p['gambar'], 'qty' => 1];
            $_SESSION['keranjang'] = $ker;
            $s = $koneksi->prepare("DELETE FROM wishlist WHERE user_id=? AND produk_id=?");
            $s->bind_param('ii', $uid, $pid); $s->execute();
            $_SESSION['flash'] = ['tipe' => 'ok', 'pesan' => $p['nama'] . ' dipindah ke keranjang.'];
        }
    }
} else { // toggle (ikon hati di halaman menu)
    $s = $koneksi->prepare("SELECT id FROM wishlist WHERE user_id=? AND produk_id=?");
    $s->bind_param('ii', $uid, $pid); $s->execute();
    if ($s->get_result()->num_rows) $s = $koneksi->prepare("DELETE FROM wishlist WHERE user_id=? AND produk_id=?");
    else $s = $koneksi->prepare("INSERT INTO wishlist (user_id, produk_id) VALUES (?,?)");
    $s->bind_param('ii', $uid, $pid); $s->execute();
}
header('Location: ' . $kembali); exit;