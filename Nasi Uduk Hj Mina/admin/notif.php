<?php
// Endpoint JSON untuk pengecekan notifikasi admin (dipanggil otomatis tiap ±10 detik).
require_once __DIR__.'/../config/koneksi.php';
require_once __DIR__.'/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

if (!is_admin()) {
    http_response_code(401);
    echo json_encode(['ok'=>false]);
    exit;
}
// Lepas kunci sesi agar pengecekan berkala tidak menghambat halaman admin lain.
session_write_close();

echo json_encode(['ok'=>true] + admin_notif_counts($conn));
