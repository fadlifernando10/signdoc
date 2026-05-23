<?php
// verify.php
$pageTitle = 'Verifikasi Dokumen';
$page = 'verify';
require_once __DIR__ . '/includes/functions.php';
requireLogin();
$user = currentUser();
$db   = getDB();

$verifyResult = null;
$sigData      = null;
$isModified   = false;
$qrUrl        = null;
$sigId        = 0;

// POST: verifikasi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Token CSRF tidak valid.');
        header('Location: verify.php'); exit;
    }

    $sigId = (int)($_POST['sig_id'] ?? 0);

    $stmt = $db->prepare(
        'SELECT s.*, d.original_filename, d.stored_filename, d.sha256_hash, d.file_type,
                u.public_key, u.full_name AS signer_name, u.username AS signer_username
         FROM signatures s
         JOIN documents d ON d.id = s.document_id
         JOIN users u ON u.id = s.signer_id
         WHERE s.id = ?'
    );
    $stmt->bind_param('i', $sigId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    if (!$row) {
        setFlash('danger', 'Tanda tangan tidak ditemukan.');
        header('Location: verify.php'); exit;
    }

    $sigData  = $row;
    $filePath = UPLOAD_PATH . $row['stored_filename'];

    if (!file_exists($filePath)) {
        setFlash('danger', 'File dokumen tidak ditemukan di server.');
        header('Location: verify.php'); exit;
    }

    $isModified   = checkDocumentModified($filePath, $row['sha256_hash']);
    $verifyResult = $isModified ? 'MODIFIED' : verifyDocumentSignature($filePath, $row['sig_filename'], $row['public_key']);

    // Log verifikasi
    $ip        = $_SERVER['REMOTE_ADDR'] ?? '';
    $ua        = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500);
    $logResult = $verifyResult;
    $log = $db->prepare('INSERT INTO verification_log (document_id, signature_id, verified_by, result, ip_address, user_agent) VALUES (?,?,?,?,?,?)');
    $verifiedBy = $user['id'] ?? null;

$log->bind_param(
    'iiisss',
    $row['document_id'],
    $sigId,
    $verifiedBy,
    $logResult,
    $ip,
    $ua
);
    $log->execute();

    // QR URL
    $qrUrl = generateVerifyQR($sigId);
}

// Pre-select dari GET
$preselSigId = (int)($_GET['sig_id'] ?? 0);
if ($preselSigId && !$sigId) $sigId = $preselSigId;

// Daftar semua signature
$allSigs = $db->prepare(
    'SELECT s.id, s.signed_at, d.original_filename, u.full_name AS signer_name
     FROM signatures s
     JOIN documents d ON d.id = s.document_id
     JOIN users u ON u.id = s.signer_id
     ORDER BY s.signed_at DESC LIMIT 100'
);
$allSigs->execute();
$sigList = $allSigs->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<?php require_once __DIR__ . '/includes/header.php'; ?>

<div class="row g-3">
  <!-- Panel kiri: form pilih -->
  <div class="col-12 col-lg-4">
    <div class="card">
      <div class="card-header py-3 px-4">
        <i class="bi bi-patch-check me-2 text-primary"></i>Pilih Tanda Tangan
      </div>
      <div class="card-body p-4">
        <form method="POST" novalidate>
          <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
          <div class="mb-3">
            <label class="form-label small fw-semibold">Tanda Tangan</label>
            <select name="sig_id" class="form-select" required>
              <option value="">— Pilih —</option>
              <?php foreach ($sigList as $s): ?>
              <option value="<?= $s['id'] ?>" <?= $sigId == $s['id'] ? 'selected' : '' ?>>
                #<?= $s['id'] ?> — <?= htmlspecialchars($s['original_filename']) ?>
                (<?= htmlspecialchars($s['signer_name']) ?>)
              </option>
              <?php endforeach; ?>
            </select>
          </div>
          <button type="submit" class="btn btn-primary w-100">
            <i class="bi bi-search me-2"></i>Verifikasi
          </button>
        </form>

        <?php if ($verifyResult && $sigData): ?>
        <!-- QR CODE BOX -->
        <div class="mt-4 text-center">
          <div class="fw-semibold small mb-2">
            <i class="bi bi-qr-code me-1 text-primary"></i>QR Verifikasi Publik
          </div>
          <div class="qr-wrapper d-inline-block p-2 border rounded-3 bg-white">
            <img
              src="<?= htmlspecialchars(APP_URL) ?>/qr.php?sig=<?= $sigId ?>"
              alt="QR Code Verifikasi #<?= $sigId ?>"
              style="width:160px;height:160px;display:block"
              onerror="this.src='https://api.qrserver.com/v1/create-qr-code/?size=160x160&data=<?= urlencode(QR_VERIFY_URL . $sigId) ?>'"
            >
          </div>
          <div class="text-muted mt-2" style="font-size:.72rem;line-height:1.4">
            Scan untuk verifikasi dokumen ini<br>tanpa perlu login
          </div>
          <div class="mt-2 d-flex gap-2 justify-content-center flex-wrap">
            <a href="<?= htmlspecialchars(APP_URL) ?>/qr.php?sig=<?= $sigId ?>"
               download="qr_signdoc_<?= $sigId ?>.png"
               class="btn btn-sm btn-outline-secondary">
              <i class="bi bi-download me-1"></i>Unduh QR
            </a>
            <a href="<?= htmlspecialchars(QR_VERIFY_URL . $sigId) ?>"
               target="_blank"
               class="btn btn-sm btn-outline-primary">
              <i class="bi bi-box-arrow-up-right me-1"></i>Link
            </a>
          </div>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Panel kanan: hasil -->
  <div class="col-12 col-lg-8">
    <?php if ($verifyResult && $sigData): ?>
    <div class="card">
      <div class="card-header py-3 px-4 d-flex align-items-center justify-content-between">
        <span><i class="bi bi-clipboard-check me-2"></i>Hasil Verifikasi</span>
        <?php if ($verifyResult === 'VALID'): ?>
          <span class="badge-valid fs-6 px-3 py-2">
            <i class="bi bi-check-circle-fill me-1"></i>VALID
          </span>
        <?php elseif ($verifyResult === 'MODIFIED'): ?>
          <span class="badge-modified fs-6 px-3 py-2">
            <i class="bi bi-exclamation-triangle-fill me-1"></i>DOKUMEN DIMODIFIKASI
          </span>
        <?php else: ?>
          <span class="badge-invalid fs-6 px-3 py-2">
            <i class="bi bi-x-circle-fill me-1"></i>INVALID
          </span>
        <?php endif; ?>
      </div>
      <div class="card-body p-4">

        <?php if ($verifyResult === 'VALID'): ?>
        <div class="alert alert-success d-flex align-items-start gap-3">
          <i class="bi bi-shield-check fs-3 text-success mt-1 flex-shrink-0"></i>
          <div>
            <div class="fw-bold">Tanda tangan VALID</div>
            <div class="small">Dokumen tidak dimodifikasi sejak ditandatangani. Signature cocok dengan kunci publik penanda tangan.</div>
          </div>
        </div>
        <?php elseif ($verifyResult === 'MODIFIED'): ?>
        <div class="alert alert-warning d-flex align-items-start gap-3">
          <i class="bi bi-exclamation-triangle fs-3 text-warning mt-1 flex-shrink-0"></i>
          <div>
            <div class="fw-bold">PERINGATAN: Dokumen telah dimodifikasi!</div>
            <div class="small">Hash SHA-256 saat ini berbeda dari hash saat penandatanganan. Dokumen kemungkinan telah diubah atau rusak.</div>
          </div>
        </div>
        <?php else: ?>
        <div class="alert alert-danger d-flex align-items-start gap-3">
          <i class="bi bi-x-circle fs-3 text-danger mt-1 flex-shrink-0"></i>
          <div>
            <div class="fw-bold">Tanda tangan TIDAK VALID</div>
            <div class="small">Signature tidak cocok dengan kunci publik penanda tangan.</div>
          </div>
        </div>
        <?php endif; ?>

        <!-- Detail -->
        <div class="row g-2 small">
          <div class="col-md-6">
            <div class="bg-light rounded-3 p-3">
              <div class="text-muted fw-semibold mb-1" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.05em">Nama Dokumen</div>
              <div class="fw-semibold"><?= htmlspecialchars($sigData['original_filename']) ?></div>
            </div>
          </div>
          <div class="col-md-6">
            <div class="bg-light rounded-3 p-3">
              <div class="text-muted fw-semibold mb-1" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.05em">Penanda Tangan</div>
              <div class="fw-semibold"><?= htmlspecialchars($sigData['signer_name']) ?>
                <span class="text-muted fw-normal">(@<?= htmlspecialchars($sigData['signer_username']) ?>)</span>
              </div>
            </div>
          </div>
          <div class="col-12">
            <div class="bg-light rounded-3 p-3">
              <div class="text-muted fw-semibold mb-1" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.05em">SHA-256 Hash Asli (saat upload)</div>
              <code class="small text-break"><?= htmlspecialchars($sigData['sha256_hash']) ?></code>
            </div>
          </div>
          <?php if ($isModified): ?>
          <div class="col-12">
            <div class="bg-warning bg-opacity-10 rounded-3 p-3 border border-warning">
              <div class="text-warning fw-semibold mb-1" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.05em">SHA-256 Hash Saat Ini (BERBEDA!)</div>
              <code class="small text-break text-danger"><?= htmlspecialchars(computeSHA256(UPLOAD_PATH . $sigData['stored_filename'])) ?></code>
            </div>
          </div>
          <?php endif; ?>
          <div class="col-md-6">
            <div class="bg-light rounded-3 p-3">
              <div class="text-muted fw-semibold mb-1" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.05em">Ditandatangani</div>
              <div><?= date('d M Y H:i:s', strtotime($sigData['signed_at'])) ?></div>
            </div>
          </div>
          <div class="col-md-6">
            <div class="bg-light rounded-3 p-3">
              <div class="text-muted fw-semibold mb-1" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.05em">Algoritma</div>
              <div><?= htmlspecialchars($sigData['algorithm']) ?></div>
            </div>
          </div>
          <div class="col-12">
            <div class="bg-light rounded-3 p-3">
              <div class="text-muted fw-semibold mb-1" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.05em">File Signature (.sig)</div>
              <code class="small"><?= htmlspecialchars($sigData['sig_filename']) ?></code>
            </div>
          </div>
        </div>

        <!-- Aksi bawah -->
        <div class="d-flex gap-2 mt-3 flex-wrap">
          <a href="export_pdf.php?sig_id=<?= $sigId ?>&result=<?= $verifyResult ?>"
             class="btn btn-outline-primary btn-sm" target="_blank">
            <i class="bi bi-file-pdf me-1"></i>Export Laporan PDF
          </a>
          <a href="<?= htmlspecialchars(QR_VERIFY_URL . $sigId) ?>"
             target="_blank" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-qr-code me-1"></i>Halaman Verifikasi Publik
          </a>
          <a href="<?= htmlspecialchars(APP_URL) ?>/qr.php?sig=<?= $sigId ?>"
             download="qr_signdoc_<?= $sigId ?>.png"
             class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-download me-1"></i>Unduh QR Code
          </a>
        </div>

      </div>
    </div>

    <?php else: ?>
    <div class="card h-100">
      <div class="card-body d-flex flex-column align-items-center justify-content-center text-center text-muted py-5">
        <i class="bi bi-qr-code fs-1 mb-3 text-primary opacity-50"></i>
        <h6 class="fw-semibold">Pilih tanda tangan untuk diverifikasi</h6>
        <p class="small mb-0">
          Sistem akan memverifikasi menggunakan <code>openssl_verify()</code>,<br>
          mendeteksi modifikasi via SHA-256, dan generate QR Code.
        </p>
      </div>
    </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
