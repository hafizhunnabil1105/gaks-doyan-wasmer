<?php
// =====================================================================
//  FITUR TAMBAHAN Ga'ks Doyan
//  Berisi: tabel otomatis, ongkir per zona, poin loyalti & tier,
//  stok otomatis (mutasi), buku kas otomatis, dan gateway pembayaran simulasi.
//  Tidak perlu import SQL manual: semua tabel dibuat sendiri oleh pastikan_fitur().
// =====================================================================

// ---------- Pengaturan ----------
foreach ([
    'GRATIS_ONGKIR_MIN' => 60000,    // belanja >= ini gratis ongkir
    'COD_MAKS'          => 150000,   // batas nilai pesanan yang boleh COD
    'POIN_PER'          => 10000,    // tiap Rp10.000 belanja = 1 poin
    'POIN_NILAI'        => 100,      // 1 poin = potongan Rp100
    'POIN_MIN_TUKAR'    => 10,       // minimal tukar 10 poin
    'GATEWAY_SECRET'    => 'gaksdoyan-sandbox-2026', // kunci tanda tangan callback (simulasi)
    'STOK_TIPIS'        => 5,
    'RETUR_HARI'        => 7,        // batas pengajuan retur sejak pesanan dibuat
] as $_k => $_v) if (!defined($_k)) define($_k, $_v);

// ---------- Zona pengiriman ----------
function zona_ongkir(): array {
    return [
        'Dekat (0-2 km)'   => (int)ONGKIR_ANTAR,
        'Sedang (2-5 km)'  => (int)ONGKIR_ANTAR + 1000,
        'Jauh (5-10 km)'   => (int)ONGKIR_ANTAR + 2500,
    ];
}
function hitung_ongkir(string $ambil, string $zona, int $subtotal): int {
    if ($ambil !== 'Antar') return 0;
    $z = zona_ongkir();
    if (!isset($z[$zona])) $zona = array_key_first($z);
    if ($subtotal >= GRATIS_ONGKIR_MIN) return 0;
    return $z[$zona];
}

// ---------- Pembuatan tabel otomatis ----------
function pastikan_fitur(mysqli $k): void {
    if (!empty($_SESSION['fitur_v3'])) return;
    try {
        $k->query("CREATE TABLE IF NOT EXISTS artikel (id INT AUTO_INCREMENT PRIMARY KEY, judul VARCHAR(160) NOT NULL, ringkas VARCHAR(255) NOT NULL DEFAULT '', isi TEXT NOT NULL, gambar VARCHAR(200) DEFAULT NULL, terbit TINYINT(1) NOT NULL DEFAULT 1, dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB");
        $k->query("CREATE TABLE IF NOT EXISTS wishlist (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, produk_id INT NOT NULL, dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY uq_wish (user_id, produk_id)) ENGINE=InnoDB");
        $k->query("CREATE TABLE IF NOT EXISTS retur (id INT AUTO_INCREMENT PRIMARY KEY, pesanan_id INT NOT NULL, user_id INT NOT NULL, jenis VARCHAR(20) NOT NULL DEFAULT 'Pengembalian', alasan VARCHAR(120) NOT NULL, detail TEXT, status VARCHAR(20) NOT NULL DEFAULT 'Diajukan', catatan_admin VARCHAR(255) DEFAULT NULL, refund INT NOT NULL DEFAULT 0, dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP, diperbarui TIMESTAMP NULL DEFAULT NULL) ENGINE=InnoDB");
        $k->query("CREATE TABLE IF NOT EXISTS mutasi_stok (id INT AUTO_INCREMENT PRIMARY KEY, produk_id INT NOT NULL, jenis VARCHAR(10) NOT NULL, jumlah INT NOT NULL, stok_akhir INT NOT NULL DEFAULT 0, keterangan VARCHAR(150) NOT NULL DEFAULT '', dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP, KEY (produk_id)) ENGINE=InnoDB");
        $k->query("CREATE TABLE IF NOT EXISTS kas (id INT AUTO_INCREMENT PRIMARY KEY, tipe VARCHAR(10) NOT NULL, sumber VARCHAR(20) NOT NULL, ref_id INT NOT NULL, tanggal DATE NOT NULL, keterangan VARCHAR(190) NOT NULL, jumlah INT NOT NULL DEFAULT 0, UNIQUE KEY uq_kas (sumber, ref_id)) ENGINE=InnoDB");
        $k->query("CREATE TABLE IF NOT EXISTS pembayaran (id INT AUTO_INCREMENT PRIMARY KEY, pesanan_id INT NOT NULL, metode VARCHAR(40) NOT NULL, jumlah INT NOT NULL DEFAULT 0, referensi VARCHAR(60) NOT NULL, status VARCHAR(20) NOT NULL DEFAULT 'Berhasil', dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY uq_ref (referensi)) ENGINE=InnoDB");

        if ($k->query("SHOW TABLES LIKE 'pesanan'")->num_rows) {
            $tambah = [
                'status_bayar' => "VARCHAR(30) NOT NULL DEFAULT 'Menunggu verifikasi'",
                'metode_ambil' => "VARCHAR(20) NOT NULL DEFAULT 'Antar'",
                'subtotal'     => "INT NOT NULL DEFAULT 0",
                'ongkir'       => "INT NOT NULL DEFAULT 0",
                'zona'         => "VARCHAR(40) DEFAULT NULL",
                'poin_pakai'   => "INT NOT NULL DEFAULT 0",
                'diskon_poin'  => "INT NOT NULL DEFAULT 0",
                'bukti_bayar'  => "VARCHAR(200) DEFAULT NULL",
                'dibayar_at'   => "DATETIME DEFAULT NULL",
                'alasan_batal' => "VARCHAR(255) DEFAULT NULL",
            ];
            foreach ($tambah as $kol => $def)
                if (!$k->query("SHOW COLUMNS FROM pesanan LIKE '$kol'")->num_rows) $k->query("ALTER TABLE pesanan ADD COLUMN $kol $def");
            $k->query("UPDATE pesanan SET status='Batal' WHERE status='Dibatalkan'");
        }
        if ((int)$k->query("SELECT COUNT(*) n FROM artikel")->fetch_assoc()['n'] === 0) {
            $a = $k->prepare("INSERT INTO artikel (judul, ringkas, isi) VALUES (?,?,?)");
            foreach ([
                ['Kenapa Rice Bowl Jadi Favorit Anak Muda?', 'Praktis, kenyang, dan bisa dipilih topping sesuai selera. Ini alasannya.', "Rice bowl menggabungkan nasi hangat, lauk, dan saus dalam satu wadah. Praktis dimakan di mana saja, porsinya pas, dan harganya ramah di kantong.\n\nKeunggulan lainnya adalah fleksibilitas. Kamu bisa memilih ukuran, menambah topping, dan mengatur level pedas sesuai selera. Di Ga'ks Doyan, setiap bowl dimasak fresh setelah pesanan masuk, jadi masih hangat saat sampai."],
                ['Tips Memilih Topping yang Pas', 'Bingung memilih topping? Ikuti panduan singkat ini supaya bowl-mu makin nikmat.', "Mulai dari lauk utama: ayam teriyaki cocok untuk rasa manis gurih, sedangkan ayam geprek untuk kamu yang suka pedas.\n\nTambahkan topping pelengkap seperti telur, keju, atau saus mentai untuk tekstur creamy. Jangan lupa padukan dengan minuman dingin agar rasa pedasnya seimbang."],
                ['Program Poin Ga\'ks Doyan Resmi Dibuka', 'Setiap belanja dapat poin yang bisa ditukar menjadi potongan harga.', "Mulai sekarang setiap pesanan yang selesai akan menambah poin di akunmu. Tiap Rp10.000 belanja bernilai 1 poin, dan 1 poin setara potongan Rp100 saat checkout.\n\nSemakin sering memesan, tier-mu naik dari Bronze ke Silver hingga Gold dengan bonus poin lebih besar. Cek saldo poinmu di menu Poin Saya."],
            ] as [$j, $r, $i]) { $a->bind_param('sss', $j, $r, $i); $a->execute(); }
        }
        $_SESSION['fitur_v3'] = 1;
    } catch (Throwable $x) { /* diabaikan agar halaman tetap tampil */ }
}

// ---------- Poin loyalti & tier ----------
function tier_dari(int $belanja): array {
    // [nama, pengali poin, warna badge admin, batas berikutnya]
    if ($belanja >= 500000) return ['Gold', 2.0, 'hijau', 0];
    if ($belanja >= 150000) return ['Silver', 1.5, 'kuning', 500000];
    return ['Bronze', 1.0, '', 150000];
}
function poin_info(mysqli $k, int $uid): array {
    $belanja = 0; $dasar = 0; $pakai = 0;
    $s = $k->prepare("SELECT status, subtotal, total, poin_pakai, (SELECT COUNT(*) FROM retur r WHERE r.pesanan_id=pesanan.id AND r.status='Selesai' AND r.refund>0) rf FROM pesanan WHERE user_id=?");
    $s->bind_param('i', $uid); $s->execute(); $r = $s->get_result();
    while ($b = $r->fetch_assoc()) {
        if ($b['status'] === 'Batal') continue;
        $pakai += (int)$b['poin_pakai'];
        if ($b['status'] === 'Selesai' && (int)$b['rf'] === 0) {   // pesanan yang di-refund tidak menambah poin
            $sub = (int)$b['subtotal'] > 0 ? (int)$b['subtotal'] : (int)$b['total'];
            $belanja += $sub; $dasar += intdiv($sub, POIN_PER);
        }
    }
    $t = tier_dari($belanja);
    $dapat = (int)floor($dasar * $t[1]);
    return ['belanja' => $belanja, 'dapat' => $dapat, 'pakai' => $pakai, 'saldo' => max(0, $dapat - $pakai), 'tier' => $t];
}

// ---------- Stok otomatis + log mutasi ----------
// $jenis: 'keluar' | 'masuk'. Mengubah stok produk dan mencatat riwayatnya.
function ubah_stok(mysqli $k, int $pid, string $jenis, int $jml, string $ket): void {
    if ($pid <= 0 || $jml <= 0) return;
    $tanda = $jenis === 'keluar' ? '-' : '+';
    $k->query("UPDATE produk SET stok = GREATEST(0, stok $tanda $jml) WHERE id=$pid");
    $akhir = 0;
    if ($r = $k->query("SELECT stok FROM produk WHERE id=$pid")) $akhir = (int)($r->fetch_row()[0] ?? 0);
    $s = $k->prepare("INSERT INTO mutasi_stok (produk_id, jenis, jumlah, stok_akhir, keterangan) VALUES (?,?,?,?,?)");
    $s->bind_param('isiis', $pid, $jenis, $jml, $akhir, $ket); $s->execute();
}
// Kembalikan stok semua item satu pesanan (dipakai saat batal).
function kembalikan_stok_pesanan(mysqli $k, int $oid, string $kode): void {
    $s = $k->prepare("SELECT produk_id, qty FROM pesanan_detail WHERE pesanan_id=?");
    $s->bind_param('i', $oid); $s->execute(); $r = $s->get_result();
    while ($d = $r->fetch_assoc()) if ($d['produk_id']) ubah_stok($k, (int)$d['produk_id'], 'masuk', (int)$d['qty'], "Pesanan $kode dibatalkan");
}
function stok_menipis(mysqli $k): array {
    $o = [];
    $t = (int)STOK_TIPIS;
    if ($r = @$k->query("SELECT id, nama, stok FROM produk WHERE stok <= $t AND (aktif IS NULL OR aktif=1) ORDER BY stok, nama")) while ($b = $r->fetch_assoc()) $o[] = $b;
    return $o;
}

// ---------- Buku kas otomatis (sinkron dengan pesanan, pengeluaran, retur) ----------
function sinkron_kas(mysqli $k): void {
    try {
        $k->query("INSERT IGNORE INTO kas (tipe, sumber, ref_id, tanggal, keterangan, jumlah)
                   SELECT 'masuk','pesanan', id, DATE(created_at), CONCAT('Pesanan ', kode), total FROM pesanan WHERE status='Selesai'");
        $k->query("DELETE FROM kas WHERE sumber='pesanan' AND ref_id NOT IN (SELECT id FROM pesanan WHERE status='Selesai')");
        $k->query("INSERT IGNORE INTO kas (tipe, sumber, ref_id, tanggal, keterangan, jumlah)
                   SELECT 'keluar','pengeluaran', id, tanggal, CONCAT(kategori, ': ', keterangan), jumlah FROM pengeluaran");
        $k->query("DELETE FROM kas WHERE sumber='pengeluaran' AND ref_id NOT IN (SELECT id FROM pengeluaran)");
        $k->query("INSERT IGNORE INTO kas (tipe, sumber, ref_id, tanggal, keterangan, jumlah)
                   SELECT 'keluar','retur', r.id, DATE(COALESCE(r.diperbarui, r.dibuat)), CONCAT('Refund retur #', r.id), r.refund FROM retur r WHERE r.status='Selesai' AND r.refund>0");
        $k->query("DELETE FROM kas WHERE sumber='retur' AND ref_id NOT IN (SELECT id FROM retur WHERE status='Selesai' AND refund>0)");
    } catch (Throwable $x) { /* diabaikan */ }
}

// ---------- Gateway pembayaran (SIMULASI / sandbox) ----------
function tanda_tangan(string $kode, string $status, int $jumlah): string {
    return hash_hmac('sha256', "$kode|$status|$jumlah", GATEWAY_SECRET);
}
// Dipanggil oleh halaman bayar.php (simulasi) DAN endpoint payment_callback.php (webhook).
// Aman dipanggil berulang: referensi unik mencegah pencatatan ganda.
function terima_callback(mysqli $k, array $d): array {
    $kode = (string)($d['order_id'] ?? ''); $st = (string)($d['status'] ?? '');
    $jml = (int)($d['jumlah'] ?? 0); $ttd = (string)($d['signature'] ?? '');
    $metode = mb_substr((string)($d['metode'] ?? 'Gateway'), 0, 40); $ref = (string)($d['referensi'] ?? '');
    if (!hash_equals(tanda_tangan($kode, $st, $jml), $ttd)) return [false, 'Tanda tangan tidak valid.'];
    $s = $k->prepare("SELECT id, total, status, status_bayar FROM pesanan WHERE kode=?");
    $s->bind_param('s', $kode); $s->execute();
    $p = $s->get_result()->fetch_assoc();
    if (!$p) return [false, 'Pesanan tidak ditemukan.'];
    if ($jml !== (int)$p['total']) return [false, 'Nominal tidak sesuai.'];
    if ($st !== 'settlement') return [false, 'Pembayaran belum berhasil.'];
    if ($p['status'] === 'Batal') return [false, 'Pesanan sudah dibatalkan.'];
    if ($ref === '') $ref = 'SBX-' . strtoupper(bin2hex(random_bytes(4)));
    $id = (int)$p['id'];
    $i = $k->prepare("INSERT IGNORE INTO pembayaran (pesanan_id, metode, jumlah, referensi, status) VALUES (?,?,?,?, 'Berhasil')");
    $i->bind_param('isis', $id, $metode, $jml, $ref); $i->execute();
    $k->query("UPDATE pesanan SET status_bayar='Lunas', dibayar_at=COALESCE(dibayar_at, NOW()), status=IF(status='Baru','Diproses',status) WHERE id=$id");
    return [true, 'Pembayaran diterima. Pesanan otomatis diproses.'];
}

// ---------- Menu kecil halaman akun pelanggan ----------
function menu_akun(string $aktif = ''): string {
    $m = ['pesanan_saya.php' => 'Pesanan', 'wishlist.php' => 'Wishlist', 'poin.php' => 'Poin Saya', 'retur.php' => 'Retur', 'akun.php' => 'Akun'];
    $o = '<div class="gd-subnav">';
    foreach ($m as $f => $t) $o .= '<a href="' . $f . '" class="' . ($aktif === $f ? 'on' : '') . '">' . $t . '</a>';
    return $o . '</div>';
}
function slug_gambar_upload(string $kolom, string $folder, array $ext = ['jpg','jpeg','png','webp']): ?string {
    if (empty($_FILES[$kolom]['name']) || $_FILES[$kolom]['error'] !== UPLOAD_ERR_OK) return null;
    if ($_FILES[$kolom]['size'] > 2 * 1024 * 1024) return null;
    $e = strtolower(pathinfo($_FILES[$kolom]['name'], PATHINFO_EXTENSION));
    if (!in_array($e, $ext, true)) return null;
    if (@getimagesize($_FILES[$kolom]['tmp_name']) === false) return null;
    $dir = dirname(__DIR__) . '/assets/img/' . $folder;
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    $nama = $folder . '_' . date('ymdHis') . '_' . bin2hex(random_bytes(2)) . '.' . $e;
    return move_uploaded_file($_FILES[$kolom]['tmp_name'], $dir . '/' . $nama) ? $folder . '/' . $nama : null;
}

if (isset($koneksi) && $koneksi instanceof mysqli) pastikan_fitur($koneksi);