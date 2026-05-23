<?php
// includes/functions.php - Core Helper Functions
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';

// ── Session ──────────────────────────────────────────────────
function startSecureSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.cookie_httponly', 1);
        ini_set('session.use_strict_mode', 1);
        session_set_cookie_params([
            'lifetime' => SESSION_LIFETIME,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function requireLogin(): void {
    startSecureSession();
    if (empty($_SESSION['user_id'])) {
        header('Location: ' . APP_URL . '/login.php');
        exit;
    }
}

function currentUser(): ?array {
    if (empty($_SESSION['user_id'])) return null;
    $db   = getDB();
    $stmt = $db->prepare('SELECT id, username, email, full_name, public_key, private_key_file, created_at FROM users WHERE id = ? AND is_active = 1');
    $stmt->bind_param('i', $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_assoc() ?: null;
}

// ── Input Sanitization ───────────────────────────────────────
function sanitize(string $val): string {
    return htmlspecialchars(strip_tags(trim($val)), ENT_QUOTES, 'UTF-8');
}
function sanitizeFilename(string $name): string {
    return preg_replace('/[^a-zA-Z0-9._\-]/', '_', basename($name));
}

// ── RSA Key Generation ───────────────────────────────────────
use phpseclib3\Crypt\RSA;

function generateRSAKeyPair(): array
{
    $private = RSA::createKey(2048);

    $public = $private->getPublicKey();

    return [
        'private' => $private->toString('PKCS8'),
        'public'  => $public->toString('PKCS8')
    ];
}

// ── AES-256-CBC ──────────────────────────────────────────────
function encryptPrivateKey(string $pem): string {
    $iv         = random_bytes(AES_IV_LENGTH);
    $ciphertext = openssl_encrypt($pem, 'AES-256-CBC', AES_SECRET_KEY, OPENSSL_RAW_DATA, $iv);
    if ($ciphertext === false) throw new RuntimeException('AES encryption failed.');
    return base64_encode($iv . $ciphertext);
}

function decryptPrivateKey(string $encoded): string {
    $raw = base64_decode($encoded, true);
    if ($raw === false || strlen($raw) <= AES_IV_LENGTH) throw new RuntimeException('Invalid encrypted key format.');
    $iv         = substr($raw, 0, AES_IV_LENGTH);
    $ciphertext = substr($raw, AES_IV_LENGTH);
    $pem        = openssl_decrypt($ciphertext, 'AES-256-CBC', AES_SECRET_KEY, OPENSSL_RAW_DATA, $iv);
    if ($pem === false) throw new RuntimeException('AES decryption failed.');
    return $pem;
}

// ── File Helpers ─────────────────────────────────────────────
function generateRandomFilename(string $ext): string {
    return bin2hex(random_bytes(16)) . '.' . $ext;
}
function computeSHA256(string $filepath): string {
    return hash_file('sha256', $filepath);
}
function formatBytes(int $bytes): string {
    if ($bytes >= 1048576) return round($bytes / 1048576, 2) . ' MB';
    if ($bytes >= 1024)    return round($bytes / 1024, 2)    . ' KB';
    return $bytes . ' B';
}

// ── Digital Signature ────────────────────────────────────────
function signDocument(string $filePath, string $encryptedKeyFile): array {
    $encPath = KEYS_PATH . $encryptedKeyFile;
    if (!file_exists($encPath)) throw new RuntimeException('File kunci privat tidak ditemukan: ' . $encPath);
    $encryptedPem  = file_get_contents($encPath);
    $privateKeyPem = decryptPrivateKey(trim($encryptedPem));
    $privateKey    = openssl_pkey_get_private($privateKeyPem);
    if ($privateKey === false) throw new RuntimeException('Invalid private key: ' . openssl_error_string());
    $fileContent = file_get_contents($filePath);
    $ok = openssl_sign($fileContent, $signature, $privateKey, OPENSSL_ALGO_SHA256);
    if (!$ok) throw new RuntimeException('openssl_sign failed: ' . openssl_error_string());
    $sigFilename = generateRandomFilename('sig');
    if (!is_dir(SIGNATURE_PATH)) mkdir(SIGNATURE_PATH, 0755, true);
    file_put_contents(SIGNATURE_PATH . $sigFilename, $signature);
    return ['sig_filename' => $sigFilename, 'signature_hash' => hash('sha256', $signature)];
}

function verifyDocumentSignature(string $filePath, string $sigFilename, string $publicKeyPem): string {
    $sigPath = SIGNATURE_PATH . $sigFilename;
    if (!file_exists($filePath) || !file_exists($sigPath)) return 'INVALID';
    $fileContent = file_get_contents($filePath);
    $sigBytes    = file_get_contents($sigPath);
    $publicKey   = openssl_pkey_get_public($publicKeyPem);
    if ($publicKey === false) return 'INVALID';
    $result = openssl_verify($fileContent, $sigBytes, $publicKey, OPENSSL_ALGO_SHA256);
    return $result === 1 ? 'VALID' : 'INVALID';
}

function checkDocumentModified(string $filePath, string $storedHash): bool {
    if (!file_exists($filePath)) return false;
    return hash_file('sha256', $filePath) !== $storedHash;
}

// ── QR Code ──────────────────────────────────────────────────
function generateVerifyQR(int $sigId): string {
    // Gunakan endpoint qr.php yang handle generate + cache otomatis
    return APP_URL . '/qr.php?sig=' . $sigId;
}

function generateVerifyQRFile(int $sigId): string {
    if (!is_dir(QRCODE_PATH)) mkdir(QRCODE_PATH, 0755, true);
    $filename = 'qr_sig_' . $sigId . '.png';
    $filepath = QRCODE_PATH . $filename;
    if (!file_exists($filepath) || filesize($filepath) < 100) {
        $url    = QR_VERIFY_URL . $sigId;
        $qrFile = BASE_PATH . '/vendor/phpqrcode/qrlib.php';
        require_once $qrFile;
        QRcode::png($url, $filepath, QR_ECLEVEL_M, 5, 2);
    }
    return $filepath;
}

// ── Flash Messages ───────────────────────────────────────────
function setFlash(string $type, string $msg): void {
    startSecureSession();
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}
function getFlash(): ?array {
    startSecureSession();
    if (!empty($_SESSION['flash'])) { $f = $_SESSION['flash']; unset($_SESSION['flash']); return $f; }
    return null;
}

// ── CSRF ─────────────────────────────────────────────────────
function csrfToken(): string {
    startSecureSession();
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}
function verifyCsrf(string $token): bool {
    startSecureSession();
    return !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// ── Stats ────────────────────────────────────────────────────
function getUserStats(int $userId): array {
    $db = getDB();
    $r1 = $db->prepare('SELECT COUNT(*) AS c FROM documents WHERE user_id = ?');
    $r1->bind_param('i', $userId); $r1->execute();
    $docs = $r1->get_result()->fetch_assoc()['c'];

    $r2 = $db->prepare('SELECT COUNT(*) AS c FROM signatures WHERE signer_id = ?');
    $r2->bind_param('i', $userId); $r2->execute();
    $sigs = $r2->get_result()->fetch_assoc()['c'];

    $r3 = $db->prepare('SELECT COUNT(*) AS c FROM verification_log WHERE verified_by = ? AND result = "VALID"');
    $r3->bind_param('i', $userId); $r3->execute();
    $valid = $r3->get_result()->fetch_assoc()['c'];

    $r4 = $db->prepare('SELECT COUNT(*) AS c FROM verification_log WHERE verified_by = ? AND result = "INVALID"');
    $r4->bind_param('i', $userId); $r4->execute();
    $invalid = $r4->get_result()->fetch_assoc()['c'];

    return ['documents' => (int)$docs, 'signatures' => (int)$sigs, 'valid' => (int)$valid, 'invalid' => (int)$invalid];
}
