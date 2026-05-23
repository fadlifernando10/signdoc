<?php
// documents.php
$pageTitle = 'Dokumen Saya';
$page = 'documents';
require_once __DIR__ . '/includes/functions.php';
requireLogin();
$user = currentUser();
$db   = getDB();

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_doc'])) {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        setFlash('danger', 'Token CSRF tidak valid.');
    } else {
        $delId = (int)($_POST['doc_id'] ?? 0);
        $stmt  = $db->prepare('SELECT stored_filename, user_id FROM documents WHERE id = ?');
        $stmt->bind_param('i', $delId);
        $stmt->execute();
        $doc = $stmt->get_result()->fetch_assoc();
        if ($doc && $doc['user_id'] == $user['id']) {
            // Remove file
            $f = UPLOAD_PATH . $doc['stored_filename'];
            if (file_exists($f)) unlink($f);
            // DB cascade deletes signatures, logs
            $del = $db->prepare('DELETE FROM documents WHERE id = ? AND user_id = ?');
            $del->bind_param('ii', $delId, $user['id']);
            $del->execute();
            setFlash('success', 'Dokumen berhasil dihapus.');
        } else {
            setFlash('danger', 'Dokumen tidak ditemukan atau bukan milik Anda.');
        }
    }
    header('Location: documents.php'); exit;
}

// Pagination
$perPage = 15;
$pageCur = max(1, (int)($_GET['p'] ?? 1));
$offset  = ($pageCur - 1) * $perPage;

$total = $db->prepare('SELECT COUNT(*) AS c FROM documents WHERE user_id = ?');
$total->bind_param('i', $user['id']); $total->execute();
$totalCount = (int)$total->get_result()->fetch_assoc()['c'];
$totalPages = ceil($totalCount / $perPage);

$stmt = $db->prepare(
    'SELECT d.*,
       (SELECT COUNT(*) FROM signatures s WHERE s.document_id = d.id) AS sig_count
     FROM documents d
     WHERE d.user_id = ?
     ORDER BY d.uploaded_at DESC
     LIMIT ? OFFSET ?'
);
$stmt->bind_param('iii', $user['id'], $perPage, $offset);
$stmt->execute();
$docs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<?php require_once __DIR__ . '/includes/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <span class="text-muted small">Total: <strong><?= $totalCount ?></strong> dokumen</span>
  <a href="upload.php" class="btn btn-primary btn-sm"><i class="bi bi-plus-circle me-1"></i>Upload Baru</a>
</div>

<div class="card">
  <div class="card-header py-3 px-4"><i class="bi bi-file-earmark-text me-2 text-primary"></i>Daftar Dokumen</div>
  <div class="table-responsive">
    <table class="table table-hover mb-0">
      <thead>
        <tr>
          <th>#</th>
          <th>Nama File</th>
          <th>Tipe</th>
          <th>Ukuran</th>
          <th>SHA-256 Hash</th>
          <th>Tanda Tangan</th>
          <th>Diupload</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
      <?php if (empty($docs)): ?>
        <tr><td colspan="8" class="text-center text-muted py-5">
          <i class="bi bi-inbox fs-2 d-block mb-2"></i>Belum ada dokumen. <a href="upload.php">Upload sekarang</a>
        </td></tr>
      <?php else: ?>
        <?php foreach ($docs as $d): ?>
        <tr>
          <td class="text-muted small"><?= $d['id'] ?></td>
          <td>
            <i class="bi bi-file-earmark-<?= $d['file_type'] === 'pdf' ? 'pdf text-danger' : 'text text-secondary' ?> me-1"></i>
            <span class="fw-semibold"><?= htmlspecialchars($d['original_filename']) ?></span>
            <?php
            $docFile = UPLOAD_PATH . $d['stored_filename'];
            $modified = file_exists($docFile) && checkDocumentModified($docFile, $d['sha256_hash']);
            if ($modified): ?>
              <span class="badge-modified ms-1"><i class="bi bi-exclamation-triangle me-1"></i>MODIFIED</span>
            <?php endif; ?>
          </td>
          <td><span class="badge bg-light text-dark border"><?= strtoupper($d['file_type']) ?></span></td>
          <td class="text-muted small"><?= formatBytes((int)$d['file_size']) ?></td>
          <td><code class="small text-muted" style="font-size:.7rem"><?= substr($d['sha256_hash'], 0, 16) ?>…</code></td>
          <td>
            <?php if ($d['sig_count'] > 0): ?>
              <span class="badge bg-success"><i class="bi bi-pen me-1"></i><?= $d['sig_count'] ?></span>
            <?php else: ?>
              <a href="sign.php?doc_id=<?= $d['id'] ?>" class="btn btn-xs btn-outline-primary" style="font-size:.75rem;padding:.2rem .6rem">Tanda Tangani</a>
            <?php endif; ?>
          </td>
          <td class="text-muted small"><?= date('d/m/Y H:i', strtotime($d['uploaded_at'])) ?></td>
          <td>
            <div class="d-flex gap-1">
              <a href="sign.php?doc_id=<?= $d['id'] ?>" class="btn btn-sm btn-outline-primary" title="Tanda Tangani"><i class="bi bi-pen"></i></a>
              <form method="POST" class="d-inline" onsubmit="return confirm('Hapus dokumen ini beserta semua tanda tangannya?')">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <input type="hidden" name="doc_id" value="<?= $d['id'] ?>">
                <button type="submit" name="delete_doc" class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash3"></i></button>
              </form>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
  <?php if ($totalPages > 1): ?>
  <div class="card-footer d-flex justify-content-center py-2">
    <nav>
      <ul class="pagination pagination-sm mb-0">
        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
        <li class="page-item <?= $p === $pageCur ? 'active' : '' ?>">
          <a class="page-link" href="?p=<?= $p ?>"><?= $p ?></a>
        </li>
        <?php endfor; ?>
      </ul>
    </nav>
  </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
