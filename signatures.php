<?php
// signatures.php
$pageTitle = 'Riwayat Tanda Tangan';
$page = 'signatures';
require_once __DIR__ . '/includes/functions.php';
requireLogin();
$user = currentUser();
$db   = getDB();

$stmt = $db->prepare(
    'SELECT s.*, d.original_filename, d.sha256_hash, d.stored_filename, d.file_type,
            u.full_name AS signer_name,
            (SELECT result FROM verification_log vl WHERE vl.signature_id = s.id ORDER BY vl.verified_at DESC LIMIT 1) AS last_result,
            (SELECT verified_at FROM verification_log vl WHERE vl.signature_id = s.id ORDER BY vl.verified_at DESC LIMIT 1) AS last_verified
     FROM signatures s
     JOIN documents d ON d.id = s.document_id
     JOIN users u ON u.id = s.signer_id
     WHERE s.signer_id = ? OR d.user_id = ?
     ORDER BY s.signed_at DESC'
);
$stmt->bind_param('ii', $user['id'], $user['id']);
$stmt->execute();
$sigs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<?php require_once __DIR__ . '/includes/header.php'; ?>

<div class="card">
  <div class="card-header py-3 px-4 d-flex align-items-center justify-content-between">
    <span><i class="bi bi-vector-pen me-2 text-primary"></i>Riwayat Tanda Tangan Digital</span>
    <span class="badge bg-light text-dark border"><?= count($sigs) ?> entri</span>
  </div>
  <div class="table-responsive">
    <table class="table table-hover mb-0">
      <thead>
        <tr>
          <th>#</th>
          <th>Dokumen</th>
          <th>Penanda Tangan</th>
          <th>Hash Signature</th>
          <th>Status</th>
          <th>Ditandatangani</th>
          <th>Terakhir Diverifikasi</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
      <?php if (empty($sigs)): ?>
        <tr><td colspan="8" class="text-center text-muted py-5">
          <i class="bi bi-inbox fs-2 d-block mb-2"></i>Belum ada tanda tangan.
        </td></tr>
      <?php else: ?>
        <?php foreach ($sigs as $s): ?>
        <?php
          $docFile  = UPLOAD_PATH . $s['stored_filename'];
          $modified = file_exists($docFile) && checkDocumentModified($docFile, $s['sha256_hash']);
        ?>
        <tr>
          <td class="text-muted small"><?= $s['id'] ?></td>
          <td>
            <i class="bi bi-file-earmark-<?= $s['file_type'] === 'pdf' ? 'pdf text-danger' : 'text text-secondary' ?> me-1"></i>
            <?= htmlspecialchars($s['original_filename']) ?>
          </td>
          <td><?= htmlspecialchars($s['signer_name']) ?></td>
          <td><code class="small text-muted"><?= substr($s['signature_hash'], 0, 12) ?>…</code></td>
          <td>
            <?php if ($modified): ?>
              <span class="badge-modified"><i class="bi bi-exclamation-triangle me-1"></i>MODIFIED</span>
            <?php elseif ($s['last_result'] === 'VALID'): ?>
              <span class="badge-valid"><i class="bi bi-check-circle me-1"></i>VALID</span>
            <?php elseif ($s['last_result'] === 'INVALID'): ?>
              <span class="badge-invalid"><i class="bi bi-x-circle me-1"></i>INVALID</span>
            <?php else: ?>
              <span class="badge bg-secondary text-white">Belum diverifikasi</span>
            <?php endif; ?>
          </td>
          <td class="text-muted small"><?= date('d/m/Y H:i', strtotime($s['signed_at'])) ?></td>
          <td class="text-muted small">
            <?= $s['last_verified'] ? date('d/m/Y H:i', strtotime($s['last_verified'])) : '—' ?>
          </td>
          <td>
            <div class="d-flex gap-1">
              <a href="verify.php?sig_id=<?= $s['id'] ?>" class="btn btn-sm btn-outline-success" title="Verifikasi">
                <i class="bi bi-patch-check"></i>
              </a>
              <a href="export_pdf.php?sig_id=<?= $s['id'] ?>&result=<?= htmlspecialchars($s['last_result'] ?? 'UNKNOWN') ?>"
                 class="btn btn-sm btn-outline-secondary" title="Export PDF" target="_blank">
                <i class="bi bi-file-pdf"></i>
              </a>
              <a href="<?= APP_URL ?>/qr.php?sig=<?= $s['id'] ?>" target="_blank"
                 class="btn btn-sm btn-outline-dark" title="Lihat QR Code">
                <i class="bi bi-qr-code"></i>
              </a>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
