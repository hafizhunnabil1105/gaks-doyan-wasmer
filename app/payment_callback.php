<?php
// Endpoint webhook pembayaran (SIMULASI / sandbox).
// Gateway sungguhan (mis. Midtrans) akan memanggil URL ini setelah pelanggan membayar.
// Format: POST order_id, status (settlement), jumlah, metode, referensi, signature (HMAC-SHA256).
require_once 'config/koneksi.php';
require_once 'includes/skema.php';
header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['ok' => false, 'pesan' => 'Gunakan POST.']); exit; }
$data = $_POST ?: (json_decode(file_get_contents('php://input'), true) ?: []);
[$ok, $pesan] = terima_callback($koneksi, $data);
if (!$ok) http_response_code(400);
echo json_encode(['ok' => $ok, 'pesan' => $pesan]);