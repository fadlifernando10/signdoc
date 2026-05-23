<?php
// sign.php
$pageTitle = 'Tanda Tangani Dokumen';
$page = 'sign';
require_once __DIR__ . '/includes/functions.php';
requireLogin();
$user = currentUser();
$db   = getDB();

// POST: execute signing
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Token CSRF tidak valid.');
        header('Location: sign.php'); exit;
    }

    $docId = (int)($_POST['doc_id'] ?? 0);
    $notes = sanitize($_POST['notes'] ?? '');

    // Fetch document (must belong to current user or be any document)
    $stmt = $db->prepare('SELECT * FROM documents WHERE id = ?');
    $stmt->bind_param('i', $docId);
    $stmt->execute();
    $doc = $stmt->get_result()->fetch_assoc();

    if (!$doc) {
        setFlash('danger', 'Dokumen tidak ditemukan.');
        header('Location: sign.php'); exit;
    }

    $filePath = UPLOAD_PATH . $doc['stored_filename'];
    if (!file_exists($filePath)) {
        setFlash('danger', 'File dokumen tidak ditemukan di server.');
        header('Location: sign.php'); exit;
    }

    // Check if already signed by this user
    $chk = $db->prepare('SELECT id FROM signatures WHERE document_id = ? AND signer_id = ? LIMIT 1');
    $chk->bind_param('ii', $docId, $user['id']);
    $chk->execute();
    if ($chk->get_result()->num_rows > 0) {
        setFlash('danger', 'Anda sudah menandatangani dokumen ini sebelumnya.');
        header('Location: sign.php?doc_id=' . $docId); exit;
    }

    try {
        if (!is_dir(SIGNATURE_PATH)) mkdir(SIGNATURE_PATH, 0755, true);

        $result = signDocument($filePath, $user['private_key_file']);

        $ins = $db->prepare('INSERT INTO signatures (document_id, signer_id, sig_filename, signature_hash, notes) VALUES (?,?,?,?,?)');
        $ins->bind_param('iisss', $docId, $user['id'], $result['sig_filename'], $result['signature_hash'], $notes);
        $ins->execute();
        $sigId = $db->insert_id;

        setFlash('success', 'Dokumen berhasil ditandatangani! Signature ID: ' . $sigId);
        header('Location: verify.php?sig_id=' . $sigId); exit;
    } catch (Exception $e) {
        error_log('Sign error: ' . $e->getMessage());
        setFlash('danger', 'Gagal membuat tanda tangan: ' . $e->getMessage());
        header('Location: sign.php?doc_id=' . $docId); exit;
    }
}

// GET: show form
$preselectedDoc = null;
$docId = (int)($_GET['doc_id'] ?? 0);
if ($docId) {
    $stmt = $db->prepare('SELECT * FROM documents WHERE id = ?');
    $stmt->bind_param('i', $docId);
    $stmt->execute();
    $preselectedDoc = $stmt->get_result()->fetch_assoc();
}

// Available documents (all uploaded, not yet signed by current user)
$docs = $db->prepare(
    'SELECT d.* FROM documents d
     WHERE d.id NOT IN (SELECT document_id FROM signatures WHERE signer_id = ?)
     ORDER BY d.uploaded_at DESC LIMIT 50'
);
$docs->bind_param('i', $user['id']);
$docs->execute();
$availableDocs = $docs->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<?php require_once __DIR__ . '/includes/header.php'; ?>

<div class="row justify-content-center">
<div class="col-12 col-lg-7">
  <div class="card">
    <div class="card-header py-3 px-4"><i class="bi bi-pen me-2 text-primary"></i>Tanda Tangani Dokumen (RSA 2048 + SHA-256)</div>
    <div class="card-body p-4">

      <?php if ($preselectedDoc): ?>
      <div class="alert alert-success small mb-3">
        <i class="bi bi-file-earmark-check me-1"></i>
        Dokumen terpilih: <strong><?= htmlspecialchars($preselectedDoc['original_filename']) ?></strong>
        &nbsp;|&nbsp; SHA-256: <code class="small"><?= htmlspecialchars($preselectedDoc['sha256_hash']) ?></code>
      </div>
      <?php endif; ?>

      <form method="POST" novalidate>
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

        <div class="mb-3">
          <label class="form-label fw-semibold">Pilih Dokumen</label>
          <select name="doc_id" class="form-select" required>
            <option value="">— Pilih dokumen —</option>
            <?php foreach ($availableDocs as $d): ?>
            <option value="<?= $d['id'] ?>" <?= $docId == $d['id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($d['original_filename']) ?> (<?= date('d/m/Y', strtotime($d['uploaded_at'])) ?>)
            </option>
            <?php endforeach; ?>
          </select>
          <?php if (empty($availableDocs)): ?>
          <div class="form-text text-warning">Semua dokumen sudah ditandatangani atau belum ada dokumen. <a href="upload.php">Upload dulu</a>.</div>
          <?php endif; ?>
        </div>

        <div class="mb-3">
          <label class="form-label fw-semibold">Catatan (opsional)</label>
          <input type="text" name="notes" class="form-control" placeholder="Contoh: Tanda tangan persetujuan kontrak" maxlength="255">
        </div>

        <div class="alert alert-warning small">
          <i class="bi bi-key me-1"></i>
          Proses: Kunci privat RSA Anda akan di-<strong>decrypt AES-256</strong>, lalu digunakan
          <code>openssl_sign()</code> untuk membuat tanda tangan digital.
          Kunci privat <strong>tidak pernah dikirim</strong> ke mana pun.
        </div>

        <button type="submit" class="btn btn-primary" <?= empty($availableDocs) ? 'disabled' : '' ?>>
          <i class="bi bi-pen me-2"></i>Tanda Tangani Sekarang
        </button>
      </form>

    </div>
  </div>

  <!-- Technical detail -->
  <div class="card mt-3">
    <div class="card-header py-3 px-4"><i class="bi bi-cpu me-2 text-primary"></i>Detail Teknis Proses Penandatanganan</div>
    <div class="card-body">
      <div class="bg-dark text-success rounded p-3 small font-monospace">
        <div class="text-warning"># 1. Baca konten file</div>
        <div>$data = file_get_contents($filePath);</div>
        <br>
        <div class="text-warning"># 2. Decrypt kunci privat dari AES-256-CBC</div>
        <div>$pem = openssl_decrypt($encrypted, 'AES-256-CBC', $key, ...);</div>
        <br>
        <div class="text-warning"># 3. Buat tanda tangan digital</div>
        <div>openssl_sign($data, $signature, $privateKey, OPENSSL_ALGO_SHA256);</div>
        <br>
        <div class="text-warning"># 4. Simpan file .sig</div>
        <div>file_put_contents("signatures/xxx.sig", $signature);</div>
      </div>
    </div>
  </div>
</div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
