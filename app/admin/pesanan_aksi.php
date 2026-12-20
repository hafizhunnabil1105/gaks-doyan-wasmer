<?php
require_once '../config/koneksi.php';
require_once '../includes/auth.php';
require_once '../includes/skema.php';
wajib_admin();

$id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
$aksi = strtolower(trim($_POST['aksi'] ?? $_GET['aksi'] ?? ($_POST['status'] ?? $_GET['status'] ?? '')));
$alasan = trim($_POST['alasan'] ?? '');
$kembali = 'pesanan_detail.php?id=' . $id;
if (!$id) { header('Location: pesanan.php'); exit; }

$peta = ['verifikasi' => 'verifikasi', 'lunas' => 'verifikasi', 'proses' => 'proses', 'diproses' => 'proses',
         'antar' => 'antar', 'diantar' => 'antar', 'selesai' => 'selesai', 'batal' => 'batal'];
$aksi = $peta[$aksi] ?? '';

$koneksi->begin_transaction();
try {
    $s = $koneksi->prepare("SELECT * FROM pesanan WHERE id=? FOR UPDATE");
    $s->bind_param('i', $id); $s->execute();
    $p = $s->get_result()->fetch_assoc();
    if (!$p) throw new Exception('Pesanan tidak ditemukan.');
    $pesan = '';

    if ($aksi === 'verifikasi') {
        $s = $koneksi->prepare("UPDATE pesanan SET status_bayar='Lunas', dibayar_at=COALESCE(dibayar_at, NOW()) WHERE id=?");
        $s->bind_param('i', $id); $s->execute();
        $ref = 'ADM-' . $p['kode'];
        $i = $koneksi->prepare("INSERT IGNORE INTO pembayaran (pesanan_id, metode, jumlah, referensi, status) VALUES (?,?,?,?, 'Diverifikasi admin')");
        $m = (string)$p['metode_bayar']; $jm = (int)$p['total'];
        $i->bind_param('isis', $id, $m, $jm, $ref); $i->execute();
        $pesan = 'Pembayaran diverifikasi (Lunas).';
    } elseif (in_array($aksi, ['proses', 'antar', 'selesai'], true)) {
        $baru = ['proses' => 'Diproses', 'antar' => 'Diantar', 'selesai' => 'Selesai'][$aksi];
        if ($p['status'] === 'Batal') throw new Exception('Pesanan sudah dibatalkan.');
        $s = $koneksi->prepare("UPDATE pesanan SET status=? WHERE id=?");
        $s->bind_param('si', $baru, $id); $s->execute();
        if ($baru === 'Selesai') $koneksi->query("UPDATE pesanan SET status_bayar='Lunas' WHERE id=$id");
        $pesan = "Status diubah menjadi $baru.";
    } elseif ($aksi === 'batal') {
        if ($p['status'] === 'Batal') throw new Exception('Pesanan sudah dibatalkan.');
        if ($alasan === '') throw new Exception('Isi alasan pembatalan.');
        $s = $koneksi->prepare("UPDATE pesanan SET status='Batal', alasan_batal=? WHERE id=?");
        $s->bind_param('si', $alasan, $id); $s->execute();
        // stok otomatis kembali + tercatat di mutasi stok
        if ($p['status'] !== 'Batal') kembalikan_stok_pesanan($koneksi, $id, (string)$p['kode']);
        $pesan = 'Pesanan dibatalkan dan stok dikembalikan.';
    } else {
        throw new Exception('Aksi tidak dikenal.');
    }
    $koneksi->commit();
    sinkron_kas($koneksi);   // pembukuan otomatis mengikuti status pesanan
    $_SESSION['flash'] = $pesan;
} catch (Throwable $e) {
    $koneksi->rollback();
    $_SESSION['flash'] = $e->getMessage();
}
header('Location: ' . $kembali); exit;