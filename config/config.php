<?php
// Fix OpenSSL di Windows XAMPP
if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
    $possibleConf = [
        'C:/xampp/apache/conf/openssl.cnf',
        'C:/xampp/php/extras/openssl/openssl.cnf',
    ];
    foreach ($possibleConf as $f) {
        if (file_exists($f)) { putenv('OPENSSL_CONF=' . $f); break; }
    }
}
if (ob_get_level() === 0) ob_start();

define('DB_HOST',     'localhost');
define('DB_USER',     'root');
define('DB_PASS',     '');
define('DB_NAME',     'signdoc');
define('DB_PORT',     3306);
define('APP_NAME',    'SignDoc');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'http://127.0.0.1/signdoc');
define('AES_SECRET_KEY', 'SignDoc@AES256Key!2024#Secure$XYZ');
define('AES_IV_LENGTH',  16);
define('SESSION_LIFETIME', 7200);
define('BASE_PATH',       dirname(__DIR__));
define('UPLOAD_PATH',     BASE_PATH . DIRECTORY_SEPARATOR . 'uploads'    . DIRECTORY_SEPARATOR);
define('KEYS_PATH',       BASE_PATH . DIRECTORY_SEPARATOR . 'keys'       . DIRECTORY_SEPARATOR);
define('SIGNATURE_PATH',  BASE_PATH . DIRECTORY_SEPARATOR . 'signatures' . DIRECTORY_SEPARATOR);
define('MAX_FILE_SIZE',   10 * 1024 * 1024);
define('ALLOWED_TYPES',   ['application/pdf', 'text/plain']);
define('ALLOWED_EXTS',    ['pdf', 'txt']);
define('QRCODE_PATH',     BASE_PATH . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'qrcodes' . DIRECTORY_SEPARATOR);
define('QR_VERIFY_URL',   APP_URL . '/verify_public.php?sig=');
