<?php
// login.php
require_once __DIR__ . '/includes/functions.php';
startSecureSession();

if (!empty($_SESSION['user_id'])) {
    header('Location: ' . APP_URL . '/dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Token keamanan tidak valid. Refresh halaman dan coba lagi.';
    } else {
        $username = sanitize($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($username && $password) {
            $db   = getDB();
            $stmt = $db->prepare('SELECT id, username, password_hash, full_name, is_active FROM users WHERE username = ? OR email = ? LIMIT 1');
            $stmt->bind_param('ss', $username, $username);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();

            if ($row && $row['is_active'] && password_verify($password, $row['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['user_id']  = $row['id'];
                $_SESSION['username'] = $row['username'];

                // Update last_login
                $upd = $db->prepare('UPDATE users SET last_login = NOW() WHERE id = ?');
                $upd->bind_param('i', $row['id']);
                $upd->execute();

                header('Location: ' . APP_URL . '/dashboard.php');
                exit;
            } else {
                $error = 'Username/email atau password salah.';
            }
        } else {
            $error = 'Semua field wajib diisi.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login — <?= APP_NAME ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
body { font-family:'Inter',sans-serif; background: linear-gradient(135deg,#0f172a 0%,#1e1b4b 50%,#0f172a 100%); min-height:100vh; display:flex; align-items:center; }
.auth-card { background:#fff; border-radius:20px; padding:2.5rem; width:100%; max-width:420px; box-shadow:0 25px 50px rgba(0,0,0,.4); }
.auth-logo { width:56px; height:56px; background:linear-gradient(135deg,#4f46e5,#7c3aed); border-radius:16px; display:flex; align-items:center; justify-content:center; font-size:1.8rem; color:#fff; margin:0 auto 1rem; }
.form-control { border-radius:10px; padding:.65rem 1rem; border:1.5px solid #e2e8f0; }
.form-control:focus { border-color:#4f46e5; box-shadow:0 0 0 3px rgba(79,70,229,.15); }
.btn-login { background:linear-gradient(135deg,#4f46e5,#7c3aed); border:none; border-radius:10px; padding:.75rem; font-weight:600; width:100%; }
.btn-login:hover { opacity:.9; }
.divider { text-align:center; color:#94a3b8; font-size:.8rem; position:relative; margin:1.25rem 0; }
.divider::before,.divider::after { content:''; position:absolute; top:50%; width:42%; height:1px; background:#e2e8f0; }
.divider::before { left:0; } .divider::after { right:0; }
</style>
</head>
<body>
<div class="container">
<div class="row justify-content-center">
<div class="col-12">
<div class="auth-card mx-auto">
  <div class="auth-logo"><i class="bi bi-shield-check"></i></div>
  <h4 class="text-center fw-700 mb-1"><?= APP_NAME ?></h4>
  <p class="text-center text-muted small mb-3">Digital Signature System</p>

  <?php if ($error): ?>
    <div class="alert alert-danger py-2 small"><i class="bi bi-x-circle me-1"></i><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <form method="POST" novalidate>
    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

    <div class="mb-3">
      <label class="form-label small fw-600">Username / Email</label>
      <input type="text" name="username" class="form-control" placeholder="username atau email" autocomplete="username" required>
    </div>
    <div class="mb-3">
      <label class="form-label small fw-600">Password</label>
      <div class="input-group">
        <input type="password" id="pwd" name="password" class="form-control" placeholder="••••••••" autocomplete="current-password" required>
        <button type="button" class="btn btn-outline-secondary" onclick="togglePwd()"><i class="bi bi-eye" id="eye-icon"></i></button>
      </div>
    </div>

    <button type="submit" class="btn btn-login text-white mt-1">
      <i class="bi bi-box-arrow-in-right me-2"></i>Masuk
    </button>
  </form>

  <div class="divider">atau</div>
  <div class="text-center small">Belum punya akun? <a href="register.php" class="text-primary fw-600">Daftar sekarang</a></div>
</div>
</div>
</div>
</div>
<script>
function togglePwd() {
  const i = document.getElementById('pwd');
  const e = document.getElementById('eye-icon');
  i.type = i.type === 'password' ? 'text' : 'password';
  e.className = i.type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash';
}
</script>
</body>
</html>
