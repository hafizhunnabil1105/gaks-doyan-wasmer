<?php
date_default_timezone_set('Asia/Jakarta');

// Data koneksi: dibaca dari environment variable (Wasmer),
// kalau tidak ada dipakai nilai di sebelah kanan
$host = getenv('DB_HOST') ?: 'gateway01.ap-southeast-1.prod.aws.tidbcloud.com';
$user = getenv('DB_USER') ?: 'P5jM6MrGhHsvrgi.root';
$pass = getenv('DB_PASS') ?: 'gs85ReOJ4YyLHd3l';
$db   = getenv('DB_NAME') ?: 'gaks_doyan';
$port = (int)(getenv('DB_PORT') ?: 4000);

$koneksi = mysqli_init();
mysqli_ssl_set($koneksi, null, null, null, null, null);
mysqli_real_connect($koneksi, $host, $user, $pass, $db, $port, null, MYSQLI_CLIENT_SSL);

if (mysqli_connect_errno()) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

mysqli_set_charset($koneksi, "utf8mb4");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// BASE_URL otomatis: di laptop tetap /gaks-doyan/, di hosting memakai domainnya
$hostWeb = $_SERVER['HTTP_HOST'] ?? 'localhost';
if (strpos($hostWeb, 'localhost') !== false || strpos($hostWeb, '127.0.0.1') !== false) {
    define('BASE_URL', 'http://' . $hostWeb . '/gaks-doyan/');
} else {
    define('BASE_URL', 'https://' . $hostWeb . '/');
}
define('NAMA_BRAND', "Ga'ks Doyan");

function rupiah($angka) {
    return "Rp " . number_format($angka, 0, ',', '.');
}

// Alamat gambar + versi file, supaya browser selalu memuat gambar terbaru
function aset($path) {
    $file = __DIR__ . '/../' . $path;
    $v = is_file($file) ? filemtime($file) : 0;
    return BASE_URL . $path . '?v=' . $v;
}
?>