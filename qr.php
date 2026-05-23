<?php
/**
 * qr.php — Endpoint generate & tampilkan QR Code inline
 * Akses: qr.php?sig=<signature_id>
 * Output: image/png langsung (bisa dipakai di <img src="qr.php?sig=5">)
 */
require_once __DIR__ . '/config/config.php';

$sigId = (int)($_GET['sig'] ?? 0);
if (!$sigId) {
    http_response_code(400);
    exit('Invalid ID');
}

// Cek cache dulu
if (!is_dir(QRCODE_PATH)) mkdir(QRCODE_PATH, 0755, true);
$cacheFile = QRCODE_PATH . 'qr_sig_' . $sigId . '.png';

// Serve dari cache jika ada
if (file_exists($cacheFile) && filesize($cacheFile) > 100) {
    header('Content-Type: image/png');
    header('Cache-Control: public, max-age=86400');
    readfile($cacheFile);
    exit;
}

// Generate baru
$url = QR_VERIFY_URL . $sigId;

require_once __DIR__ . '/vendor/phpqrcode/qrlib.php';

// Coba generate ke cache file
QRcode::png($url, $cacheFile, QR_ECLEVEL_M, 5, 2);

if (file_exists($cacheFile) && filesize($cacheFile) > 100) {
    header('Content-Type: image/png');
    header('Cache-Control: public, max-age=86400');
    readfile($cacheFile);
} else {
    // Last fallback: redirect ke QR API
    header('Location: https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=' . urlencode($url));
}
exit;
