<?php
/**
 * qrlib.php — Pure PHP QR Code Generator
 * Menggunakan Google Charts QR API (online) atau
 * menyimpan sebagai file PNG via cURL/file_get_contents
 * Tidak perlu library eksternal — berjalan di XAMPP default
 */

if (!defined('QR_ECLEVEL_L')) define('QR_ECLEVEL_L', 0);
if (!defined('QR_ECLEVEL_M')) define('QR_ECLEVEL_M', 1);
if (!defined('QR_ECLEVEL_Q')) define('QR_ECLEVEL_Q', 2);
if (!defined('QR_ECLEVEL_H')) define('QR_ECLEVEL_H', 3);

if (!class_exists('QRcode')) {
    class QRcode {
        /**
         * Generate QR code PNG
         * @param string $text   Data yang di-encode ke QR
         * @param mixed  $outfile Path file output, atau false untuk output langsung
         * @param int    $level  Error correction level (diabaikan, hanya compat)
         * @param int    $size   Ukuran pixel (default 5 = 150px)
         * @param int    $margin Margin (diabaikan)
         */
        public static function png(string $text, $outfile = false, int $level = 1, int $size = 5, int $margin = 2): void {
            $pixelSize = $size * 30; // size 5 = 150px
            if ($pixelSize < 100) $pixelSize = 100;
            if ($pixelSize > 400) $pixelSize = 400;

            // Gunakan QR Server API (free, tidak butuh key)
            $url = 'https://api.qrserver.com/v1/create-qr-code/'
                 . '?size=' . $pixelSize . 'x' . $pixelSize
                 . '&data=' . rawurlencode($text)
                 . '&format=png'
                 . '&ecc=M'
                 . '&margin=2';

            $imgData = false;

            // Coba file_get_contents (jika allow_url_fopen = On)
            if (ini_get('allow_url_fopen')) {
                $ctx = stream_context_create(['http' => [
                    'timeout' => 8,
                    'user_agent' => 'SignDoc/1.0',
                ]]);
                $imgData = @file_get_contents($url, false, $ctx);
            }

            // Fallback: cURL
            if ($imgData === false && function_exists('curl_init')) {
                $ch = curl_init($url);
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT        => 8,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_SSL_VERIFYPEER => false,
                    CURLOPT_USERAGENT      => 'SignDoc/1.0',
                ]);
                $imgData = curl_exec($ch);
                curl_close($ch);
            }

            // Jika dapat data gambar
            if ($imgData !== false && strlen($imgData) > 100) {
                if ($outfile !== false) {
                    file_put_contents($outfile, $imgData);
                } else {
                    header('Content-Type: image/png');
                    echo $imgData;
                }
                return;
            }

            // Last resort: buat QR placeholder pakai GD
            self::generatePlaceholder($text, $outfile, $pixelSize);
        }

        /**
         * Fallback: buat gambar placeholder jika tidak ada koneksi internet
         */
        private static function generatePlaceholder(string $text, $outfile, int $size): void {
            if (!function_exists('imagecreatetruecolor')) return;

            $img   = imagecreatetruecolor($size, $size);
            $white = imagecolorallocate($img, 255, 255, 255);
            $black = imagecolorallocate($img, 0, 0, 0);
            $gray  = imagecolorallocate($img, 180, 180, 180);

            imagefill($img, 0, 0, $white);
            imagerectangle($img, 0, 0, $size-1, $size-1, $black);

            // Gambar pola sudut QR (finder pattern simulasi)
            $fp = (int)($size * 0.2);
            // Sudut kiri atas
            imagefilledrectangle($img, 4, 4, $fp, $fp, $black);
            imagefilledrectangle($img, 8, 8, $fp-4, $fp-4, $white);
            imagefilledrectangle($img, 12, 12, $fp-8, $fp-8, $black);
            // Sudut kanan atas
            imagefilledrectangle($img, $size-$fp-4, 4, $size-5, $fp, $black);
            imagefilledrectangle($img, $size-$fp, 8, $size-9, $fp-4, $white);
            imagefilledrectangle($img, $size-$fp+4, 12, $size-13, $fp-8, $black);
            // Sudut kiri bawah
            imagefilledrectangle($img, 4, $size-$fp-4, $fp, $size-5, $black);
            imagefilledrectangle($img, 8, $size-$fp, $fp-4, $size-9, $white);
            imagefilledrectangle($img, 12, $size-$fp+4, $fp-8, $size-13, $black);

            // Teks di tengah
            $label = 'QR Code';
            $fw = imagefontwidth(2) * strlen($label);
            imagestring($img, 2, ($size - $fw) / 2, $size/2 - 6, $label, $gray);
            $short = substr($text, 0, 24);
            $fw2   = imagefontwidth(1) * strlen($short);
            imagestring($img, 1, max(2, ($size - $fw2) / 2), $size/2 + 6, $short, $gray);

            if ($outfile !== false) {
                imagepng($img, $outfile);
            } else {
                header('Content-Type: image/png');
                imagepng($img);
            }
            imagedestroy($img);
        }
    }
}
