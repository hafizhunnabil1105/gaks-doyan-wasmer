<?php
require_once 'config/koneksi.php';
require_once 'includes/skema.php';
if (session_status() === PHP_SESSION_NONE) session_start();
$p = $_GET['p'] ?? 'tentang';
$ok = ['tentang','faq','syarat','privasi','kontak','carapesan','testimoni'];
if (!in_array($p, $ok, true)) $p = 'tentang';
$pesan = ''; $err = false;
if ($p === 'kontak' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $n = trim($_POST['nama'] ?? ''); $em = trim($_POST['email'] ?? ''); $ps = trim($_POST['pesan'] ?? '');
    if ($n && filter_var($em, FILTER_VALIDATE_EMAIL) && $ps) {
        $s = $koneksi->prepare("INSERT INTO pesan_kontak (nama,email,pesan) VALUES (?,?,?)");
        $s->bind_param('sss', $n, $em, $ps); $s->execute();
        $pesan = 'Terima kasih, pesanmu sudah terkirim. Kami akan membalas secepatnya.';
    } else { $pesan = 'Mohon isi nama, email yang valid, dan pesan.'; $err = true; }
}
if ($p === 'testimoni' && $_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_SESSION['user'])) {
    $n = trim($_SESSION['user']['nama'] ?? $_SESSION['user']['username'] ?? 'Pelanggan'); $ps = trim($_POST['isi'] ?? ''); $b = max(1, min(5, (int)($_POST['bintang'] ?? 5)));
    if ($ps !== '') { $ps = mb_substr($ps, 0, 300); $s = $koneksi->prepare("INSERT INTO testimoni (nama,isi,bintang,tampil) VALUES (?,?,?,0)"); $s->bind_param('ssi', $n, $ps, $b); $s->execute(); $pesan = 'Terima kasih! Testimonimu akan tampil setelah disetujui admin.'; }
}
$testi = []; if ($p === 'tentang' && ($r = @$koneksi->query("SELECT * FROM testimoni WHERE tampil=1 ORDER BY id DESC LIMIT 3"))) while ($b = $r->fetch_assoc()) $testi[] = $b;
$judul = ['tentang'=>'Tentang Kami','faq'=>'FAQ','syarat'=>'Syarat & Ketentuan','privasi'=>'Kebijakan Privasi','kontak'=>'Kontak','carapesan'=>'Cara Pesan','testimoni'=>'Testimoni'][$p];
$testi = [];
if ($p === 'testimoni' && ($r = @$koneksi->query("SELECT * FROM testimoni WHERE tampil=1 ORDER BY id DESC"))) while ($b = $r->fetch_assoc()) $testi[] = $b;
include 'includes/header.php';
?>
<div class="gd-wrap gd-hal">
<?php if ($p === 'tentang'): ?>
  <div class="gd-kotak"><h1>Tentang <?= e(NAMA_BRAND) ?></h1>
    <p><?= e(NAMA_BRAND) ?> adalah UMKM rice bowl yang menyajikan nasi hangat dengan topping ayam, sapi, dan saus pilihan, dimasak fresh setiap ada pesanan. Kini pemesanan bisa dilakukan lewat website dengan alur yang jelas dari pilih menu sampai pesanan diterima.</p>
    <h3>Visi</h3><p>Menjadi rice bowl favorit anak muda dengan rasa konsisten, harga ramah kantong, dan layanan yang cepat.</p>
    <h3>Misi</h3><p>1. Menggunakan bahan segar dan proses higienis.<br>2. Memberi pengalaman pesan yang mudah dan transparan.<br>3. Terus berinovasi pada menu dan layanan.</p></div>
  <div class="gd-kotak"><h2>Cara Pesan</h2><div class="gd-langkah">
    <div class="gd-lg"><span>1</span><b>Pilih Menu</b><p>Tentukan menu, ukuran, dan topping.</p></div>
    <div class="gd-lg"><span>2</span><b>Checkout</b><p>Isi data, pilih antar atau ambil sendiri.</p></div>
    <div class="gd-lg"><span>3</span><b>Bayar</b><p>Transfer atau COD, kirim bukti lewat WhatsApp.</p></div>
    <div class="gd-lg"><span>4</span><b>Nikmati</b><p>Pesanan diproses dan siap disantap.</p></div></div></div>
  <?php if ($testi): ?><div class="gd-kotak"><h2>Kata Pelanggan</h2><div class="gd-testi"><?php foreach ($testi as $t): ?>
    <div class="gd-ts"><div class="bt"><?= str_repeat('&#9733;', (int)$t['bintang']) ?></div><p>"<?= e($t['isi']) ?>"</p><b><?= e($t['nama']) ?></b></div>
  <?php endforeach; ?></div></div><?php endif; ?>
<?php elseif ($p === 'carapesan'): ?>
  <div class="gd-kepala-hal"><h1>Cara Pesan</h1><p>Empat langkah mudah, tanpa ribet.</p></div>
  <div class="gd-langkah lebar" style="margin:18px 0 30px">
    <div class="gd-lg"><span>1</span><b>Pilih Menu</b><p>Tentukan menu, ukuran, dan topping.</p></div>
    <div class="gd-lg"><span>2</span><b>Checkout</b><p>Isi data, pilih antar atau ambil sendiri.</p></div>
    <div class="gd-lg"><span>3</span><b>Bayar</b><p>Transfer atau COD, kirim bukti lewat WhatsApp.</p></div>
    <div class="gd-lg"><span>4</span><b>Nikmati</b><p>Pesanan diproses dan siap disantap.</p></div>
  </div>
  <p style="text-align:center"><a class="gd-btn" href="menu.php">Mulai Pesan</a></p>
<?php elseif ($p === 'testimoni'): ?>
  <div class="gd-kepala-hal"><h1>Kata Mereka</h1><p>Testimoni pelanggan setia kami.</p></div>
  <?php if ($pesan): ?><div class="gd-flash"><?= e($pesan) ?></div><?php endif; ?>
  <?php if (!$testi): ?><div class="gd-kotak" style="margin-top:18px;text-align:center">Belum ada testimoni.</div><?php else: ?>
  <div class="gd-testi" style="margin-top:18px"><?php foreach ($testi as $t): ?>
    <div class="gd-ts"><div class="bt"><?= str_repeat('&#9733;', (int)$t['bintang']) ?></div><p>"<?= e($t['isi']) ?>"</p><b><?= e($t['nama']) ?></b></div>
  <?php endforeach; ?></div><?php endif; ?>
  <div class="gd-kotak" style="margin-top:22px;max-width:560px"><h3 style="margin-top:0">Tulis Testimoni</h3>
  <?php if (empty($_SESSION['user'])): ?><p>Silakan <a href="login.php"><b>login</b></a> untuk menulis testimoni.</p><?php else: ?>
    <form class="gd-form" method="post"><label>Penilaian<select name="bintang"><option value="5">5 - Sangat puas</option><option value="4">4 - Puas</option><option value="3">3 - Cukup</option><option value="2">2 - Kurang</option><option value="1">1 - Buruk</option></select></label>
    <label>Ceritamu<textarea name="isi" rows="3" maxlength="300" required></textarea></label><button class="gd-btn">Kirim</button></form><?php endif; ?></div>
<?php elseif ($p === 'faq'): ?>
  <?php
  $faq = [
    ['Pemesanan', 'Bagaimana cara memesan?', 'Pilih menu, atur varian dan topping, masukkan ke keranjang, lalu checkout. Pilih antar atau ambil sendiri, pilih metode pembayaran, dan pesananmu langsung tercatat. Kamu perlu login atau mendaftar terlebih dahulu.'],
    ['Pemesanan', 'Apakah harus punya akun untuk memesan?', 'Ya. Akun diperlukan agar riwayat pesanan, wishlist, dan poin loyalti tersimpan rapi. Pendaftaran gratis dan hanya butuh satu menit.'],
    ['Pemesanan', 'Bisakah membatalkan atau mengubah pesanan?', 'Pesanan bisa dibatalkan sendiri lewat halaman Pesanan Saya selama statusnya masih Baru. Setelah diproses, hubungi kami lewat WhatsApp. Stok dan poin yang terpakai otomatis dikembalikan saat pesanan dibatalkan.'],
    ['Pemesanan', 'Bagaimana cara melacak pesanan?', 'Buka menu Lacak Pesanan lalu masukkan kode pesananmu, atau lihat statusnya di halaman Pesanan Saya.'],
    ['Pembayaran', 'Metode pembayaran apa saja yang tersedia?', 'COD (bayar di tempat), transfer bank, dan QRIS. Untuk transfer dan QRIS tersedia juga tombol Bayar Online di halaman pesanan sukses, sehingga status langsung menjadi Lunas tanpa menunggu verifikasi manual. Info rekening: ' . BANK_INFO . '.'],
    ['Pembayaran', 'Apakah ada batas nilai untuk COD?', 'COD tersedia untuk pesanan dengan total sampai ' . rupiah(COD_MAKS) . '. Di atas itu, silakan pilih transfer atau QRIS.'],
    ['Pembayaran', 'Bagaimana jika saya sudah transfer tetapi status belum Lunas?', 'Unggah bukti transfer di halaman pesanan sukses atau kirim lewat WhatsApp. Admin akan memverifikasi dan status berubah menjadi Lunas.'],
    ['Pengiriman', 'Berapa ongkos kirim?', 'Ongkir dihitung per zona jarak mulai ' . rupiah(ONGKIR_ANTAR) . '. Belanja minimal ' . rupiah(GRATIS_ONGKIR_MIN) . ' gratis ongkir. Ambil sendiri di toko tidak dikenakan ongkir.'],
    ['Pengiriman', 'Berapa lama pesanan sampai?', 'Estimasi sekitar ' . (int)ESTIMASI_MENIT . ' menit setelah pesanan diproses, tergantung antrean dan jarak.'],
    ['Pengiriman', 'Jam operasional toko?', 'Setiap hari pukul ' . JAM_BUKA . ' sampai ' . JAM_TUTUP . '.'],
    ['Poin & Promo', 'Bagaimana cara kerja poin loyalti?', 'Setiap belanja Rp' . number_format(POIN_PER, 0, ',', '.') . ' pada pesanan yang Selesai bernilai 1 poin. Poin bisa ditukar saat checkout, 1 poin sama dengan potongan ' . rupiah(POIN_NILAI) . '. Semakin tinggi tier (Bronze, Silver, Gold) semakin besar bonus poinnya.'],
    ['Poin & Promo', 'Di mana saya melihat saldo poin?', 'Buka menu Poin Saya setelah login. Di sana ada saldo, tier, dan riwayat poinmu.'],
    ['Retur', 'Bagaimana jika pesanan saya bermasalah?', 'Ajukan retur atau penukaran lewat menu Retur dalam ' . (int)RETUR_HARI . ' hari sejak pesanan dibuat. Isi alasan dan penjelasan, lalu admin akan menanggapi. Status pengajuan bisa dipantau di halaman yang sama.'],
    ['Akun', 'Bagaimana menyimpan menu favorit?', 'Tekan ikon hati pada kartu menu untuk menyimpannya ke Wishlist. Dari sana kamu bisa memindahkannya ke keranjang kapan saja.'],
    ['Akun', 'Apakah data saya aman?', 'Kata sandi disimpan terenkripsi dan data hanya dipakai untuk memproses pesanan. Selengkapnya ada di Kebijakan Privasi.'],
  ];
  $kat = []; foreach ($faq as $f1) $kat[$f1[0]] = 1;
  ?>
  <div class="gd-kotak"><h1>Pertanyaan yang Sering Ditanyakan</h1>
    <p style="color:var(--gd-abu);margin-top:-6px">Cari jawabanmu di sini. Kalau belum ketemu, <a href="halaman.php?p=kontak"><b>hubungi kami</b></a>.</p>
    <input class="gd-faqcari" id="faqcari" type="search" placeholder="Ketik kata kunci, misalnya ongkir, poin, retur...">
    <div class="gd-faqtab" id="faqtab"><button class="on" data-k="">Semua</button><?php foreach (array_keys($kat) as $kk): ?><button data-k="<?= e($kk) ?>"><?= e($kk) ?></button><?php endforeach; ?></div>
    <div id="faqlist">
    <?php foreach ($faq as $f1): ?>
      <div class="gd-acc" data-k="<?= e($f1[0]) ?>" data-t="<?= e(mb_strtolower($f1[1] . ' ' . $f1[2])) ?>"><button type="button"><?= e($f1[1]) ?></button><div><p><?= e($f1[2]) ?></p></div></div>
    <?php endforeach; ?>
    </div>
    <div class="gd-faqkosong" id="faqkosong">Tidak ada pertanyaan yang cocok. Coba kata kunci lain.</div>
  </div>
  <script>
  (function(){
    var kat='', cari=document.getElementById('faqcari');
    function saring(){var q=cari.value.toLowerCase().trim(),n=0;
      document.querySelectorAll('#faqlist .gd-acc').forEach(function(a){
        var ok=(kat===''||a.dataset.k===kat)&&(q===''||a.dataset.t.indexOf(q)>-1);
        a.style.display=ok?'':'none'; if(ok)n++;});
      document.getElementById('faqkosong').style.display=n?'none':'block';}
    document.querySelectorAll('#faqlist .gd-acc>button').forEach(function(b){b.onclick=function(){
      var a=b.parentNode,d=a.querySelector('div'),buka=a.classList.toggle('buka');
      d.style.maxHeight=buka?d.scrollHeight+'px':'0';};});
    document.querySelectorAll('#faqtab button').forEach(function(b){b.onclick=function(){
      document.querySelectorAll('#faqtab button').forEach(function(x){x.classList.remove('on')});
      b.classList.add('on');kat=b.dataset.k;saring();};});
    cari.oninput=saring;
  })();
  </script>
<?php elseif ($p === 'syarat'): ?>
  <div class="gd-kotak"><h1>Syarat &amp; Ketentuan</h1>
    <div class="gd-update">Terakhir diperbarui: <?= date('d F Y') ?></div>
    <div class="gd-legal">
      <nav class="gd-daftar"><b>Daftar isi</b>
        <a href="#s1">1. Ketentuan umum</a><a href="#s2">2. Aturan penggunaan</a><a href="#s3">3. Pemesanan &amp; pembayaran</a><a href="#s4">4. Pengiriman</a><a href="#s5">5. Pembatalan &amp; retur</a><a href="#s6">6. Poin loyalti</a><a href="#s7">7. Hak kekayaan intelektual</a><a href="#s8">8. Batasan tanggung jawab</a><a href="#s9">9. Perubahan &amp; hukum</a></nav>
      <div>
        <h3 id="s1">1. Ketentuan umum</h3>
        <p>Dengan mengakses dan menggunakan website <?= e(NAMA_BRAND) ?>, Anda menyatakan telah membaca, memahami, dan menyetujui syarat dan ketentuan ini. Jika tidak setuju, mohon tidak menggunakan layanan kami.</p>
        <h3 id="s2">2. Aturan penggunaan</h3>
        <ul><li>Pengguna wajib memberikan data yang benar dan menjaga kerahasiaan kata sandi akunnya.</li>
        <li>Satu orang cukup memiliki satu akun. Akun tidak boleh dipindahtangankan.</li>
        <li>Dilarang memakai website untuk tindakan melanggar hukum, mengirim pesanan palsu, mencoba menembus keamanan sistem, atau mengganggu pengguna lain.</li>
        <li>Kami berhak menangguhkan akun yang melanggar aturan ini tanpa pemberitahuan terlebih dahulu.</li></ul>
        <h3 id="s3">3. Pemesanan &amp; pembayaran</h3>
        <ul><li>Harga dan ketersediaan menu dapat berubah sewaktu-waktu. Harga yang berlaku adalah yang tertera saat pesanan dibuat.</li>
        <li>Pesanan dianggap sah setelah dibuat melalui checkout. Pembayaran non-COD dianggap lunas setelah terverifikasi atau berhasil lewat Bayar Online.</li>
        <li>COD tersedia untuk pesanan sampai <?= rupiah(COD_MAKS) ?>.</li>
        <li>Pesanan akan otomatis ditolak jika stok tidak mencukupi saat checkout.</li></ul>
        <h3 id="s4">4. Pengiriman</h3>
        <p>Ongkir dihitung berdasarkan zona jarak dan dapat gratis untuk belanja minimal <?= rupiah(GRATIS_ONGKIR_MIN) ?>. Estimasi waktu bersifat perkiraan. Keterlambatan akibat cuaca, lalu lintas, atau alamat yang tidak jelas bukan tanggung jawab penuh kami. Pastikan alamat dan nomor HP aktif benar.</p>
        <h3 id="s5">5. Pembatalan &amp; retur</h3>
        <ul><li>Pesanan dapat dibatalkan sendiri sebelum diproses. Stok dan poin yang terpakai dikembalikan otomatis.</li>
        <li>Pengajuan retur atau penukaran dapat dilakukan maksimal <?= (int)RETUR_HARI ?> hari sejak pesanan dibuat melalui menu Retur, disertai alasan yang jelas.</li>
        <li>Keputusan retur, termasuk besaran pengembalian dana, ditentukan admin setelah pengecekan.</li></ul>
        <h3 id="s6">6. Poin loyalti</h3>
        <p>Poin hanya diberikan untuk pesanan berstatus Selesai, tidak dapat diuangkan, dan tidak dapat dipindahtangankan. Poin pada pesanan yang dibatalkan dikembalikan ke saldo. Kami dapat mengubah skema poin dengan pemberitahuan di website.</p>
        <h3 id="s7">7. Hak kekayaan intelektual</h3>
        <p>Seluruh konten di website ini, termasuk nama dan logo <?= e(NAMA_BRAND) ?>, foto produk, teks, desain, dan kode program, adalah milik <?= e(NAMA_BRAND) ?> atau dipakai dengan izin dan dilindungi hukum hak cipta. Dilarang menyalin, memperbanyak, atau memakainya untuk kepentingan komersial tanpa izin tertulis. Testimoni dan ulasan yang Anda kirim dapat kami tampilkan di website ini.</p>
        <h3 id="s8">8. Batasan tanggung jawab</h3>
        <p>Kami berupaya menyajikan informasi seakurat mungkin, namun website disediakan apa adanya. Kami tidak bertanggung jawab atas kerugian tidak langsung, gangguan layanan di luar kendali kami (gangguan internet, listrik, atau penyedia pembayaran), maupun kesalahan data yang diberikan pengguna. Tanggung jawab kami atas suatu pesanan terbatas pada nilai pesanan tersebut. Untuk alergi makanan, pelanggan wajib menyampaikannya lewat kolom catatan.</p>
        <h3 id="s9">9. Perubahan &amp; hukum yang berlaku</h3>
        <p>Syarat dan ketentuan dapat diperbarui sewaktu-waktu dan berlaku sejak dipublikasikan di halaman ini. Ketentuan ini tunduk pada hukum Republik Indonesia. Pertanyaan? Hubungi <?= e(TOKO_TELP) ?>.</p>
      </div>
    </div></div>
<?php elseif ($p === 'privasi'): ?>
  <div class="gd-kotak"><h1>Kebijakan Privasi</h1>
    <div class="gd-update">Terakhir diperbarui: <?= date('d F Y') ?></div>
    <div class="gd-legal">
      <nav class="gd-daftar"><b>Daftar isi</b>
        <a href="#p1">1. Data yang kami kumpulkan</a><a href="#p2">2. Penggunaan data</a><a href="#p3">3. Perlindungan data</a><a href="#p4">4. Cookies &amp; sesi</a><a href="#p5">5. Pihak ketiga</a><a href="#p6">6. Hak Anda</a><a href="#p7">7. Penyimpanan data</a><a href="#p8">8. Kontak</a></nav>
      <div>
        <h3 id="p1">1. Data yang kami kumpulkan</h3>
        <p>Saat mendaftar dan memesan, kami mengumpulkan nama, email, nomor telepon, alamat pengantaran, riwayat pesanan, wishlist, poin, serta pesan atau testimoni yang Anda kirim. Kami tidak meminta data kartu kredit.</p>
        <h3 id="p2">2. Penggunaan data</h3>
        <ul><li>Memproses, mengantar, dan melacak pesanan.</li><li>Menghubungi Anda terkait pesanan, retur, atau pertanyaan.</li><li>Mengelola akun, poin loyalti, dan promo yang relevan.</li><li>Membuat laporan penjualan internal tanpa mengungkap identitas ke publik.</li></ul>
        <h3 id="p3">3. Perlindungan data &amp; keamanan informasi</h3>
        <ul><li>Kata sandi disimpan dalam bentuk hash terenkripsi, bukan teks asli.</li><li>Seluruh query database memakai prepared statement untuk mencegah SQL injection.</li><li>Halaman akun dan admin dilindungi login dan pembatasan peran (RBAC).</li><li>Transaksi stok dan pesanan memakai database transaction agar data tetap konsisten.</li><li>Akses data pelanggan hanya untuk admin yang berwenang.</li></ul>
        <h3 id="p4">4. Cookies &amp; sesi</h3>
        <p>Kami memakai cookie sesi (session) untuk menjaga Anda tetap login dan menyimpan isi keranjang selama berkunjung. Cookie ini tidak dipakai untuk pelacakan iklan dan terhapus saat Anda keluar atau menutup browser. Anda dapat menonaktifkan cookie di browser, tetapi fitur login dan keranjang tidak akan berfungsi.</p>
        <h3 id="p5">5. Pihak ketiga</h3>
        <p>Data tidak dijual. Informasi hanya dibagikan seperlunya kepada penyedia pembayaran dan pengantar pesanan. Website memakai Google Maps untuk peta lokasi toko dan layanan WhatsApp untuk konfirmasi, yang masing-masing memiliki kebijakan privasi sendiri.</p>
        <h3 id="p6">6. Hak Anda</h3>
        <p>Anda dapat melihat dan mengubah data di halaman Akun, serta meminta penghapusan akun dan data pribadi dengan menghubungi kami. Permintaan diproses dalam waktu wajar kecuali data diperlukan untuk catatan keuangan.</p>
        <h3 id="p7">7. Penyimpanan data</h3>
        <p>Data disimpan selama akun aktif dan selama diperlukan untuk pembukuan. Setelah itu data dihapus atau dianonimkan.</p>
        <h3 id="p8">8. Kontak</h3>
        <p>Pertanyaan tentang privasi: WhatsApp <?= e(TOKO_TELP) ?> atau lewat halaman Kontak.</p>
      </div>
    </div></div>
<?php else: ?>
  <div class="gd-dua">
    <div class="gd-kotak"><h1>Hubungi Kami</h1>
      <?php if ($pesan): ?><div class="gd-flash <?= $err ? 'err' : '' ?>"><?= e($pesan) ?></div><?php endif; ?>
      <form class="gd-form" method="post">
        <label>Nama<input name="nama" required></label><label>Email<input type="email" name="email" required></label>
        <label>Pesan<textarea name="pesan" rows="5" required></textarea></label><button class="gd-btn">Kirim Pesan</button></form></div>
    <div class="gd-kotak"><h2>Info Toko</h2>
      <p><b>Alamat:</b> <?= e(TOKO_ALAMAT) ?></p><p><b>Telepon/WA:</b> <?= e(TOKO_TELP) ?></p><p><b>Instagram:</b> <?= e(TOKO_IG) ?></p><p><b>Jam buka:</b> <?= e(JAM_BUKA) ?> - <?= e(JAM_TUTUP) ?></p>
      <iframe class="gd-peta" loading="lazy" src="https://www.google.com/maps?q=<?= urlencode(TOKO_ALAMAT) ?>&output=embed"></iframe></div>
  </div>
<?php endif; ?>
</div>
<?php include 'includes/footer.php'; ?>