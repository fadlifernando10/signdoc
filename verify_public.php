<?php
// verify_public.php - Public QR code verification (no login required)
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$sigId = (int)($_GET['sig'] ?? 0);
$verifyResult = null;
$sig = null;
$isModified = false;

if ($sigId) {
    $db   = getDB();
    $stmt = $db->prepare(
        'SELECT s.*, d.original_filename, d.sha256_hash, d.stored_filename, d.file_type,
                u.full_name AS signer_name, u.email AS signer_email, u.public_key
         FROM signatures s
         JOIN documents d ON d.id = s.document_id
         JOIN users u ON u.id = s.signer_id
         WHERE s.id = ?'
    );
    $stmt->bind_param('i', $sigId);
    $stmt->execute();
    $sig = $stmt->get_result()->fetch_assoc();

    if ($sig) {
        $filePath   = UPLOAD_PATH . $sig['stored_filename'];
        $isModified = file_exists($filePath) && checkDocumentModified($filePath, $sig['sha256_hash']);
        $verifyResult = verifyDocumentSignature($filePath, $sig['sig_filename'], $sig['public_key']);
        if ($isModified) $verifyResult = 'MODIFIED';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Verifikasi Publik — <?= APP_NAME ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<style>
body { font-family: 'Segoe UI', sans-serif; background: #f1f5f9; min-height:100vh; display:flex; align-items:center; }
.verify-card { background:#fff; border-radius:16px; padding:2rem; max-width:520px; width:100%; box-shadow:0 8px 32px rgba(0,0,0,.1); }
</style>
</head>
<body>
<div class="container py-4">
<div class="verify-card mx-auto">

  <div class="d-flex align-items-center gap-2 mb-4">
    <div style="width:42px;height:42px;background:#1e1b4b;border-radius:12px;display:flex;align-items:center;justify-content:center">
      <i class="bi bi-shield-check text-white"></i>
    </div>
    <div>
      <div class="fw-bold"><?= APP_NAME ?></div>
      <div class="text-muted" style="font-size:.8rem">Verifikasi Tanda Tangan Digital Publik</div>
    </div>
  </div>

  <?php if (!$sig): ?>
    <div class="alert alert-danger"><i class="bi bi-x-circle me-2"></i>Tanda tangan tidak ditemukan.</div>
  <?php elseif ($verifyResult === 'VALID'): ?>
    <div class="alert alert-success text-center py-3">
      <div style="font-size:2.5rem">✅</div>
      <div class="fw-bold fs-5">VALID</div>
      <div class="small">Tanda tangan digital sah dan dokumen belum dimodifikasi.</div>
    </div>
  <?php elseif ($verifyResult === 'MODIFIED'): ?>
    <div class="alert alert-warning text-center py-3">
      <div style="font-size:2.5rem">⚠️</div>
      <div class="fw-bold fs-5">DOKUMEN DIMODIFIKASI</div>
      <div class="small">Dokumen telah berubah sejak ditandatangani. Tanda tangan tidak valid.</div>
    </div>
  <?php else: ?>
    <div class="alert alert-danger text-center py-3">
      <div style="font-size:2.5rem">❌</div>
      <div class="fw-bold fs-5">TIDAK VALID</div>
      <div class="small">Tanda tangan tidak valid atau tidak cocok dengan dokumen.</div>
    </div>
  <?php endif; ?>

  <?php if ($sig): ?>
  <table class="table table-sm small">
    <tr><th class="text-muted">Dokumen</th><td><?= htmlspecialchars($sig['original_filename']) ?></td></tr>
    <tr><th class="text-muted">Penanda Tangan</th><td><?= htmlspecialchars($sig['signer_name']) ?></td></tr>
    <tr><th class="text-muted">Ditandatangani</th><td><?= date('d M Y H:i', strtotime($sig['signed_at'])) ?></td></tr>
    <tr><th class="text-muted">Algoritma</th><td><?= htmlspecialchars($sig['algorithm']) ?></td></tr>
    <tr><th class="text-muted">Signature ID</th><td>#<?= $sig['id'] ?></td></tr>
  </table>
  <?php endif; ?>

  <div class="text-center mt-2">
    <a href="<?= APP_URL ?>/login.php" class="btn btn-sm btn-outline-primary">
      <i class="bi bi-box-arrow-in-right me-1"></i>Login ke <?= APP_NAME ?>
    </a>
  </div>
</div>
</div>
</body>
</html>
