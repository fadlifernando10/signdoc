<?php
// register.php
require_once __DIR__ . '/includes/functions.php';
startSecureSession();

if (!empty($_SESSION['user_id'])) {
    header('Location: ' . APP_URL . '/dashboard.php');
    exit;
}

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Token keamanan tidak valid.';
    } else {
        $full_name = sanitize($_POST['full_name'] ?? '');
        $username  = sanitize($_POST['username'] ?? '');
        $email     = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
        $password  = $_POST['password'] ?? '';
        $confirm   = $_POST['confirm_password'] ?? '';

        if (!$full_name || !$username || !$email || !$password) {
            $error = 'Semua field wajib diisi.';
        } elseif (strlen($password) < 8) {
            $error = 'Password minimal 8 karakter.';
        } elseif ($password !== $confirm) {
            $error = 'Konfirmasi password tidak cocok.';
        } elseif (!preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username)) {
            $error = 'Username hanya boleh huruf, angka, underscore (3-50 karakter).';
        } else {
            $db = getDB();

            // Check uniqueness
            $chk = $db->prepare('SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1');
            $chk->bind_param('ss', $username, $email);
            $chk->execute();
            if ($chk->get_result()->num_rows > 0) {
                $error = 'Username atau email sudah digunakan.';
            } else {
                try {
                    // Generate RSA 2048 key pair
                    $keys = generateRSAKeyPair();

                    // Encrypt private key with AES-256-CBC
                    $encryptedPem = encryptPrivateKey($keys['private']);

                    // Save encrypted private key to /keys/ folder
                    if (!is_dir(KEYS_PATH)) {
                        mkdir(KEYS_PATH, 0700, true);
                    }
                    $keyFilename = 'priv_' . bin2hex(random_bytes(12)) . '.enc';
                    $keyFilePath = KEYS_PATH . $keyFilename;
                    if (file_put_contents($keyFilePath, $encryptedPem) === false) {
                        throw new RuntimeException('Gagal menyimpan kunci privat.');
                    }

                    // Hash password
                    $passwordHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

                    // Insert user
                    $ins = $db->prepare('INSERT INTO users (username, email, password_hash, full_name, public_key, private_key_file) VALUES (?,?,?,?,?,?)');
                    $ins->bind_param('ssssss', $username, $email, $passwordHash, $full_name, $keys['public'], $keyFilename);
                    $ins->execute();

                    $success = 'Akun berhasil dibuat! Sepasang kunci RSA 2048-bit telah di-generate dan kunci privat dienkripsi AES-256. Silakan login.';
                } catch (Exception $e) {
                    error_log('Register error: ' . $e->getMessage());
                    $error = 'Terjadi kesalahan saat membuat akun: ' . $e->getMessage();
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Register — <?= APP_NAME ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
body { font-family:'Inter',sans-serif; background:linear-gradient(135deg,#0f172a,#1e1b4b,#0f172a); min-height:100vh; display:flex; align-items:center; padding:2rem 0; }
.auth-card { background:#fff; border-radius:20px; padding:2.5rem; width:100%; max-width:480px; box-shadow:0 25px 50px rgba(0,0,0,.4); }
.auth-logo { width:56px; height:56px; background:linear-gradient(135deg,#4f46e5,#7c3aed); border-radius:16px; display:flex; align-items:center; justify-content:center; font-size:1.8rem; color:#fff; margin:0 auto 1rem; }
.form-control { border-radius:10px; padding:.65rem 1rem; border:1.5px solid #e2e8f0; }
.form-control:focus { border-color:#4f46e5; box-shadow:0 0 0 3px rgba(79,70,229,.15); }
.btn-reg { background:linear-gradient(135deg,#4f46e5,#7c3aed); border:none; border-radius:10px; padding:.75rem; font-weight:600; width:100%; }
.crypto-badge { background:#f0fdf4; border:1px solid #bbf7d0; border-radius:10px; padding:.75rem 1rem; font-size:.78rem; color:#166534; }
</style>
</head>
<body>
<div class="container">
<div class="row justify-content-center">
<div class="col-12">
<div class="auth-card mx-auto">
  <div class="auth-logo"><i class="bi bi-person-plus"></i></div>
  <h4 class="text-center fw-bold mb-1"><?= APP_NAME ?></h4>
  <p class="text-center text-muted small mb-3">Buat akun baru</p>

  <div class="crypto-badge mb-3">
    <i class="bi bi-key-fill me-1"></i>
    <strong>Auto-generate:</strong> RSA 2048-bit key pair saat register.
    Kunci privat dienkripsi <strong>AES-256-CBC</strong> sebelum disimpan.
  </div>

  <?php if ($error): ?>
    <div class="alert alert-danger py-2 small"><i class="bi bi-x-circle me-1"></i><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>
  <?php if ($success): ?>
    <div class="alert alert-success py-2 small"><i class="bi bi-check-circle me-1"></i><?= htmlspecialchars($success) ?></div>
    <div class="text-center mt-2"><a href="login.php" class="btn btn-sm btn-primary">Login Sekarang</a></div>
  <?php else: ?>

  <form method="POST" novalidate>
    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

    <div class="mb-3">
      <label class="form-label small fw-semibold">Nama Lengkap</label>
      <input type="text" name="full_name" class="form-control" placeholder="John Doe" required
             value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>">
    </div>
    <div class="row g-3 mb-3">
      <div class="col-6">
        <label class="form-label small fw-semibold">Username</label>
        <input type="text" name="username" class="form-control" placeholder="johndoe" required
               value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
      </div>
      <div class="col-6">
        <label class="form-label small fw-semibold">Email</label>
        <input type="email" name="email" class="form-control" placeholder="john@mail.com" required
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
      </div>
    </div>
    <div class="mb-3">
      <label class="form-label small fw-semibold">Password</label>
      <input type="password" name="password" class="form-control" placeholder="Min. 8 karakter" required>
      <div class="form-text">Minimal 8 karakter.</div>
    </div>
    <div class="mb-3">
      <label class="form-label small fw-semibold">Konfirmasi Password</label>
      <input type="password" name="confirm_password" class="form-control" placeholder="Ulangi password" required>
    </div>

    <button type="submit" class="btn btn-reg text-white mt-1">
      <i class="bi bi-person-plus me-2"></i>Buat Akun & Generate Kunci RSA
    </button>
  </form>

  <div class="text-center small mt-3">Sudah punya akun? <a href="login.php" class="text-primary fw-semibold">Login</a></div>
  <?php endif; ?>
</div>
</div>
</div>
</div>
</body>
</html>
