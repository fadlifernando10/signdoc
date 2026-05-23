<?php
// upload.php
$pageTitle = 'Upload Dokumen';
$page = 'upload';
require_once __DIR__ . '/includes/functions.php';
requireLogin();
$user = currentUser();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Token CSRF tidak valid.');
        header('Location: upload.php'); exit;
    }

    $file = $_FILES['document'] ?? null;

    if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
        setFlash('danger', 'Upload gagal. Error code: ' . ($file['error'] ?? 'none'));
        header('Location: upload.php'); exit;
    }

    // Size check
    if ($file['size'] > MAX_FILE_SIZE) {
        setFlash('danger', 'File terlalu besar. Maksimal ' . formatBytes(MAX_FILE_SIZE));
        header('Location: upload.php'); exit;
    }

    // Extension check
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_EXTS)) {
        setFlash('danger', 'Tipe file tidak diizinkan. Hanya PDF dan TXT.');
        header('Location: upload.php'); exit;
    }

    // MIME type check (more reliable than extension)
    $finfo    = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);
    if (!in_array($mimeType, ALLOWED_TYPES)) {
        // Also accept text/plain with txt extension
        if (!($ext === 'txt' && strpos($mimeType, 'text/') === 0)) {
            setFlash('danger', 'Tipe MIME tidak valid: ' . htmlspecialchars($mimeType));
            header('Location: upload.php'); exit;
        }
    }

    // Create upload dir if needed
    if (!is_dir(UPLOAD_PATH)) mkdir(UPLOAD_PATH, 0755, true);

    $storedFilename = generateRandomFilename($ext);
    $destPath       = UPLOAD_PATH . $storedFilename;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        setFlash('danger', 'Gagal memindahkan file upload.');
        header('Location: upload.php'); exit;
    }

    // Compute SHA-256
    $sha256 = computeSHA256($destPath);

    // Save to DB
    $db   = getDB();
    $stmt = $db->prepare('INSERT INTO documents (user_id, original_filename, stored_filename, file_type, file_size, sha256_hash) VALUES (?,?,?,?,?,?)');
    $origName = sanitizeFilename($file['name']);
    $stmt->bind_param('isssss', $user['id'], $origName, $storedFilename, $ext, $file['size'], $sha256);
    $stmt->execute();
    $docId = $db->insert_id;

    setFlash('success', "Dokumen berhasil diupload! SHA-256: {$sha256}");
    header('Location: sign.php?doc_id=' . $docId); exit;
}

$flash = getFlash();
?>
<?php $flash = null; // already fetched above, header.php will not find it
require_once __DIR__ . '/includes/header.php'; ?>

<div class="row justify-content-center">
<div class="col-12 col-lg-7">
  <div class="card">
    <div class="card-header py-3 px-4"><i class="bi bi-cloud-arrow-up me-2 text-primary"></i>Upload Dokumen Baru</div>
    <div class="card-body p-4">

      <div class="alert alert-info small mb-4">
        <i class="bi bi-info-circle me-1"></i>
        Setelah upload, sistem akan menghitung <strong>SHA-256 hash</strong> dokumen.
        Hash ini digunakan sebagai "sidik jari" dokumen untuk deteksi modifikasi.
      </div>

      <form method="POST" enctype="multipart/form-data" novalidate>
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <input type="hidden" name="MAX_FILE_SIZE" value="<?= MAX_FILE_SIZE ?>">

        <div class="upload-zone mb-4" onclick="document.getElementById('docInput').click()">
          <input type="file" id="docInput" name="document" accept=".pdf,.txt" class="d-none" required>
          <i class="bi bi-file-earmark-arrow-up fs-1 text-primary d-block mb-2"></i>
          <div class="upload-text fw-semibold">Klik atau drag & drop file di sini</div>
          <div class="text-muted small mt-1">Format: PDF, TXT — Maksimal 10 MB</div>
        </div>

        <div class="d-flex gap-3">
          <button type="submit" class="btn btn-primary px-4">
            <i class="bi bi-cloud-arrow-up me-2"></i>Upload & Hitung Hash
          </button>
          <a href="documents.php" class="btn btn-outline-secondary">Batal</a>
        </div>
      </form>

    </div>
  </div>

  <!-- How it works -->
  <div class="card mt-3">
    <div class="card-header py-3 px-4"><i class="bi bi-diagram-3 me-2 text-primary"></i>Alur Kerja Tanda Tangan Digital</div>
    <div class="card-body">
      <div class="d-flex flex-column gap-3">
        <?php
        $steps = [
          ['bi-cloud-arrow-up','Upload Dokumen','File PDF/TXT diupload dan disimpan dengan nama acak (random filename)','primary'],
          ['bi-hash','Hash SHA-256','Sistem menghitung hash SHA-256 dokumen. Hash = sidik jari unik dokumen','info'],
          ['bi-key','Decrypt Kunci Privat','Kunci privat RSA yang tersimpan di-decrypt dari AES-256-CBC','warning'],
          ['bi-pen','Digital Signature','openssl_sign() menandatangani hash dengan kunci privat RSA 2048-bit','success'],
          ['bi-patch-check','Verifikasi','openssl_verify() memverifikasi dengan kunci publik. Deteksi modifikasi dari perubahan hash','danger'],
        ];
        foreach ($steps as $i => [$icon, $title, $desc, $color]):
        ?>
        <div class="d-flex gap-3 align-items-start">
          <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 bg-<?= $color ?> bg-opacity-10 text-<?= $color ?>"
               style="width:36px;height:36px;font-size:.9rem">
            <i class="bi bi-<?= $icon ?>"></i>
          </div>
          <div>
            <div class="fw-semibold small"><?= ($i+1) ?>. <?= $title ?></div>
            <div class="text-muted" style="font-size:.8rem"><?= $desc ?></div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
