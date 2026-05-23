<?php
// dashboard.php
$pageTitle = 'Dashboard';
$page = 'dashboard';
require_once __DIR__ . '/includes/header.php';

$stats = getUserStats((int)$user['id']);
$db    = getDB();

// Recent documents
$stmt = $db->prepare(
    'SELECT d.*, u.full_name FROM documents d
     JOIN users u ON u.id = d.user_id
     WHERE d.user_id = ?
     ORDER BY d.uploaded_at DESC LIMIT 5'
);
$stmt->bind_param('i', $user['id']);
$stmt->execute();
$recentDocs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Recent signatures with verification status
$stmt2 = $db->prepare(
    'SELECT s.*, d.original_filename, d.sha256_hash, d.stored_filename,
            (SELECT result FROM verification_log vl WHERE vl.signature_id = s.id ORDER BY vl.verified_at DESC LIMIT 1) AS last_result
     FROM signatures s
     JOIN documents d ON d.id = s.document_id
     WHERE s.signer_id = ?
     ORDER BY s.signed_at DESC LIMIT 5'
);
$stmt2->bind_param('i', $user['id']);
$stmt2->execute();
$recentSigs = $stmt2->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!-- Stat Cards -->
<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3">
    <div class="stat-card">
      <div class="d-flex align-items-center justify-content-between">
        <div>
          <div class="value"><?= $stats['documents'] ?></div>
          <div class="label">Total Dokumen</div>
        </div>
        <div class="icon-box" style="background:#ede9fe"><i class="bi bi-file-earmark-text" style="color:#7c3aed"></i></div>
      </div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="stat-card">
      <div class="d-flex align-items-center justify-content-between">
        <div>
          <div class="value"><?= $stats['signatures'] ?></div>
          <div class="label">Tanda Tangan</div>
        </div>
        <div class="icon-box" style="background:#dbeafe"><i class="bi bi-pen" style="color:#2563eb"></i></div>
      </div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="stat-card">
      <div class="d-flex align-items-center justify-content-between">
        <div>
          <div class="value text-success"><?= $stats['valid'] ?></div>
          <div class="label">Verifikasi Valid</div>
        </div>
        <div class="icon-box" style="background:#dcfce7"><i class="bi bi-patch-check" style="color:#16a34a"></i></div>
      </div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="stat-card">
      <div class="d-flex align-items-center justify-content-between">
        <div>
          <div class="value text-danger"><?= $stats['invalid'] ?></div>
          <div class="label">Verifikasi Invalid</div>
        </div>
        <div class="icon-box" style="background:#fee2e2"><i class="bi bi-x-circle" style="color:#dc2626"></i></div>
      </div>
    </div>
  </div>
</div>

<!-- Quick Actions -->
<div class="row g-3 mb-4">
  <div class="col-12">
    <div class="card">
      <div class="card-body d-flex flex-wrap gap-2">
        <a href="upload.php" class="btn btn-primary"><i class="bi bi-cloud-arrow-up me-2"></i>Upload Dokumen</a>
        <a href="sign.php"   class="btn btn-outline-primary"><i class="bi bi-pen me-2"></i>Tanda Tangani</a>
        <a href="verify.php" class="btn btn-outline-success"><i class="bi bi-patch-check me-2"></i>Verifikasi Dokumen</a>
        <a href="profile.php" class="btn btn-outline-secondary"><i class="bi bi-key me-2"></i>Lihat Kunci RSA</a>
      </div>
    </div>
  </div>
</div>

<!-- Recent Documents & Signatures -->
<div class="row g-3">
  <div class="col-12 col-xl-6">
    <div class="card h-100">
      <div class="card-header d-flex align-items-center justify-content-between py-3 px-4">
        <span><i class="bi bi-file-earmark-text me-2 text-primary"></i>Dokumen Terbaru</span>
        <a href="documents.php" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
      </div>
      <div class="card-body p-0">
        <?php if (empty($recentDocs)): ?>
          <div class="text-center text-muted py-5">
            <i class="bi bi-inbox fs-2 d-block mb-2"></i>Belum ada dokumen. <a href="upload.php">Upload sekarang</a>
          </div>
        <?php else: ?>
        <table class="table table-hover mb-0">
          <thead><tr><th>Nama File</th><th>Tipe</th><th>Tanggal</th></tr></thead>
          <tbody>
          <?php foreach ($recentDocs as $d): ?>
            <tr>
              <td>
                <i class="bi bi-file-earmark-<?= $d['file_type'] === 'pdf' ? 'pdf text-danger' : 'text text-secondary' ?> me-1"></i>
                <span class="text-truncate d-inline-block" style="max-width:180px" title="<?= htmlspecialchars($d['original_filename']) ?>">
                  <?= htmlspecialchars($d['original_filename']) ?>
                </span>
              </td>
              <td><span class="badge bg-light text-dark border"><?= strtoupper($d['file_type']) ?></span></td>
              <td class="text-muted small"><?= date('d/m/Y', strtotime($d['uploaded_at'])) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-12 col-xl-6">
    <div class="card h-100">
      <div class="card-header d-flex align-items-center justify-content-between py-3 px-4">
        <span><i class="bi bi-vector-pen me-2 text-primary"></i>Tanda Tangan Terbaru</span>
        <a href="signatures.php" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
      </div>
      <div class="card-body p-0">
        <?php if (empty($recentSigs)): ?>
          <div class="text-center text-muted py-5">
            <i class="bi bi-pen fs-2 d-block mb-2"></i>Belum ada tanda tangan.
          </div>
        <?php else: ?>
        <table class="table table-hover mb-0">
          <thead><tr><th>Dokumen</th><th>Status</th><th>Tanggal</th></tr></thead>
          <tbody>
          <?php foreach ($recentSigs as $s): ?>
            <tr>
              <td class="text-truncate" style="max-width:160px"><?= htmlspecialchars($s['original_filename']) ?></td>
              <td>
                <?php
                  $docFile = UPLOAD_PATH . $s['stored_filename'];
                  $modified = file_exists($docFile) && checkDocumentModified($docFile, $s['sha256_hash']);
                  if ($modified): ?>
                  <span class="badge-modified"><i class="bi bi-exclamation-triangle me-1"></i>MODIFIED</span>
                <?php elseif ($s['last_result'] === 'VALID'): ?>
                  <span class="badge-valid"><i class="bi bi-check-circle me-1"></i>VALID</span>
                <?php elseif ($s['last_result'] === 'INVALID'): ?>
                  <span class="badge-invalid"><i class="bi bi-x-circle me-1"></i>INVALID</span>
                <?php else: ?>
                  <span class="badge bg-secondary">Belum diverifikasi</span>
                <?php endif; ?>
              </td>
              <td class="text-muted small"><?= date('d/m/Y', strtotime($s['signed_at'])) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<!-- Crypto Info Panel -->
<div class="row g-3 mt-2">
  <div class="col-12">
    <div class="card border-0" style="background:linear-gradient(135deg,#1e1b4b,#312e81);color:#fff">
      <div class="card-body p-4">
        <h6 class="fw-bold mb-3"><i class="bi bi-shield-lock me-2"></i>Informasi Keamanan Kriptografi</h6>
        <div class="row g-3 text-center">
          <div class="col-6 col-md-3">
            <div style="background:rgba(255,255,255,.1);border-radius:10px;padding:.75rem">
              <div style="font-size:1.4rem">🔑</div>
              <div class="fw-bold small">RSA 2048-bit</div>
              <div style="font-size:.72rem;opacity:.7">Asymmetric key pair</div>
            </div>
          </div>
          <div class="col-6 col-md-3">
            <div style="background:rgba(255,255,255,.1);border-radius:10px;padding:.75rem">
              <div style="font-size:1.4rem">🔐</div>
              <div class="fw-bold small">AES-256-CBC</div>
              <div style="font-size:.72rem;opacity:.7">Private key encryption</div>
            </div>
          </div>
          <div class="col-6 col-md-3">
            <div style="background:rgba(255,255,255,.1);border-radius:10px;padding:.75rem">
              <div style="font-size:1.4rem">#️⃣</div>
              <div class="fw-bold small">SHA-256</div>
              <div style="font-size:.72rem;opacity:.7">Document hashing</div>
            </div>
          </div>
          <div class="col-6 col-md-3">
            <div style="background:rgba(255,255,255,.1);border-radius:10px;padding:.75rem">
              <div style="font-size:1.4rem">✍️</div>
              <div class="fw-bold small">openssl_sign()</div>
              <div style="font-size:.72rem;opacity:.7">Digital signature</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
