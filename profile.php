<?php
// profile.php
$pageTitle = 'Profil & Kunci RSA';
$page = 'profile';
require_once __DIR__ . '/includes/functions.php';
requireLogin();
$user = currentUser();
$db   = getDB();

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Token CSRF tidak valid.');
    } else {
        $fullName = sanitize($_POST['full_name'] ?? '');
        $email    = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
        if (!$fullName || !$email) {
            setFlash('danger', 'Nama dan email wajib diisi dengan benar.');
        } else {
            $upd = $db->prepare('UPDATE users SET full_name = ?, email = ? WHERE id = ?');
            $upd->bind_param('ssi', $fullName, $email, $user['id']);
            $upd->execute();
            setFlash('success', 'Profil berhasil diperbarui.');
        }
    }
    header('Location: profile.php'); exit;
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Token CSRF tidak valid.');
    } else {
        $current = $_POST['current_password'] ?? '';
        $newpwd  = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        $stmt = $db->prepare('SELECT password_hash FROM users WHERE id = ?');
        $stmt->bind_param('i', $user['id']); $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();

        if (!password_verify($current, $row['password_hash'])) {
            setFlash('danger', 'Password lama tidak sesuai.');
        } elseif (strlen($newpwd) < 8) {
            setFlash('danger', 'Password baru minimal 8 karakter.');
        } elseif ($newpwd !== $confirm) {
            setFlash('danger', 'Konfirmasi password tidak cocok.');
        } else {
            $hash = password_hash($newpwd, PASSWORD_BCRYPT, ['cost' => 12]);
            $upd  = $db->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $upd->bind_param('si', $hash, $user['id']);
            $upd->execute();
            setFlash('success', 'Password berhasil diubah.');
        }
    }
    header('Location: profile.php'); exit;
}

// Re-fetch user for latest data
$user = currentUser();
?>
<?php require_once __DIR__ . '/includes/header.php'; ?>

<div class="row g-3">
  <!-- Profile Info -->
  <div class="col-12 col-lg-5">
    <div class="card mb-3">
      <div class="card-header py-3 px-4"><i class="bi bi-person-circle me-2 text-primary"></i>Informasi Profil</div>
      <div class="card-body p-4">
        <form method="POST" novalidate>
          <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
          <div class="mb-3">
            <label class="form-label small fw-semibold">Nama Lengkap</label>
            <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($user['full_name']) ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Email</label>
            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Username</label>
            <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($user['username']) ?>" readonly>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Bergabung Sejak</label>
            <input type="text" class="form-control bg-light" value="<?= date('d M Y H:i', strtotime($user['created_at'])) ?>" readonly>
          </div>
          <button type="submit" name="update_profile" class="btn btn-primary btn-sm">
            <i class="bi bi-save me-1"></i>Simpan Perubahan
          </button>
        </form>
      </div>
    </div>

    <div class="card">
      <div class="card-header py-3 px-4"><i class="bi bi-lock me-2 text-primary"></i>Ganti Password</div>
      <div class="card-body p-4">
        <form method="POST" novalidate>
          <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
          <div class="mb-3">
            <label class="form-label small fw-semibold">Password Lama</label>
            <input type="password" name="current_password" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Password Baru</label>
            <input type="password" name="new_password" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Konfirmasi Password Baru</label>
            <input type="password" name="confirm_password" class="form-control" required>
          </div>
          <button type="submit" name="change_password" class="btn btn-warning btn-sm text-white">
            <i class="bi bi-key me-1"></i>Ganti Password
          </button>
        </form>
      </div>
    </div>
  </div>

  <!-- RSA Keys Info -->
  <div class="col-12 col-lg-7">
    <div class="card">
      <div class="card-header py-3 px-4 d-flex align-items-center justify-content-between">
        <span><i class="bi bi-key me-2 text-primary"></i>Kunci RSA 2048-bit Anda</span>
        <span class="badge bg-success">Aktif</span>
      </div>
      <div class="card-body p-4">
        <div class="alert alert-info small mb-3">
          <i class="bi bi-info-circle me-1"></i>
          Kunci ini di-generate otomatis saat Anda mendaftar.
          <strong>Kunci privat</strong> disimpan dalam enkripsi <strong>AES-256-CBC</strong> di folder <code>/keys/</code>.
          Kunci publik tersimpan di database untuk verifikasi.
        </div>

        <div class="mb-3">
          <label class="form-label small fw-semibold d-flex align-items-center gap-2">
            <i class="bi bi-lock-fill text-warning"></i>Kunci Privat (Terenkripsi AES-256)
          </label>
          <div class="bg-warning bg-opacity-10 border border-warning rounded p-3">
            <code class="small">
              File: <strong><?= htmlspecialchars($user['private_key_file']) ?></strong><br>
              Lokasi: <strong><?= KEYS_PATH . htmlspecialchars($user['private_key_file']) ?></strong><br>
              Enkripsi: <strong>AES-256-CBC dengan random IV</strong><br>
              Status: <span class="text-success">✓ Aman terenkripsi</span>
            </code>
          </div>
        </div>

        <div class="mb-3">
          <label class="form-label small fw-semibold d-flex align-items-center justify-content-between">
            <span><i class="bi bi-unlock-fill text-success me-1"></i>Kunci Publik RSA (PEM Format)</span>
            <button class="btn btn-xs btn-outline-secondary" style="font-size:.75rem;padding:.2rem .6rem"
                    onclick="navigator.clipboard.writeText(document.getElementById('pubkey').value); this.textContent='✓ Tersalin!'">
              Salin
            </button>
          </label>
          <textarea id="pubkey" class="form-control font-monospace" style="font-size:.72rem;height:220px" readonly><?= htmlspecialchars($user['public_key']) ?></textarea>
        </div>

        <div class="row g-2 text-center small">
          <div class="col-4">
            <div class="bg-light rounded p-2">
              <div class="fw-bold text-primary">RSA 2048</div>
              <div class="text-muted">Algoritma</div>
            </div>
          </div>
          <div class="col-4">
            <div class="bg-light rounded p-2">
              <div class="fw-bold text-success">SHA-256</div>
              <div class="text-muted">Hash Algorithm</div>
            </div>
          </div>
          <div class="col-4">
            <div class="bg-light rounded p-2">
              <div class="fw-bold text-warning">AES-256-CBC</div>
              <div class="text-muted">Key Protection</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
