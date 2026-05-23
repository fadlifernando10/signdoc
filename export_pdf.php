<?php
// export_pdf.php - Laporan Verifikasi (HTML to Print/PDF)
require_once __DIR__ . '/includes/functions.php';
requireLogin();
$user = currentUser();
$db   = getDB();

$sigId  = (int)($_GET['sig_id'] ?? 0);
$result = strtoupper(sanitize($_GET['result'] ?? 'UNKNOWN'));

if (!$sigId) { die('Invalid signature ID.'); }

$stmt = $db->prepare(
    'SELECT s.*, d.original_filename, d.sha256_hash, d.stored_filename, d.file_size, d.file_type,
            d.uploaded_at, u.full_name AS signer_name, u.email AS signer_email,
            u.username AS signer_username, u.public_key
     FROM signatures s
     JOIN documents d ON d.id = s.document_id
     JOIN users u ON u.id = s.signer_id
     WHERE s.id = ?'
);
$stmt->bind_param('i', $sigId);
$stmt->execute();
$sig = $stmt->get_result()->fetch_assoc();

if (!$sig) { die('Signature tidak ditemukan.'); }

$docFile     = UPLOAD_PATH . $sig['stored_filename'];
$isModified  = file_exists($docFile) && checkDocumentModified($docFile, $sig['sha256_hash']);
$currentHash = file_exists($docFile) ? computeSHA256($docFile) : 'File tidak ditemukan';

if ($result === 'UNKNOWN') {
    $result = $isModified ? 'MODIFIED' : verifyDocumentSignature($docFile, $sig['sig_filename'], $sig['public_key']);
}

$resultColor = ['VALID' => '#16a34a', 'INVALID' => '#dc2626', 'MODIFIED' => '#d97706'][$result] ?? '#6b7280';
$resultBg    = ['VALID' => '#dcfce7', 'INVALID' => '#fee2e2', 'MODIFIED' => '#fef3c7'][$result] ?? '#f3f4f6';
$resultIcon  = ['VALID' => '✅', 'INVALID' => '❌', 'MODIFIED' => '⚠️'][$result] ?? '❓';
$resultText  = ['VALID' => 'Tanda tangan VALID. Dokumen otentik dan tidak dimodifikasi.',
                'INVALID' => 'Tanda tangan TIDAK VALID. Signature tidak cocok.',
                'MODIFIED' => 'PERINGATAN: Dokumen telah dimodifikasi setelah ditandatangani!'][$result] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Laporan Verifikasi #<?= $sigId ?> — <?= APP_NAME ?></title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; }
  body { font-family: Arial, sans-serif; font-size: 12px; color: #1e293b; background: #f8fafc; }
  .page { max-width: 800px; margin: 0 auto; background: #fff; padding: 40px; }

  .header { background: #0f172a; color: #fff; padding: 24px 28px; border-radius: 10px; margin-bottom: 24px; display: flex; align-items: center; gap: 16px; }
  .header .logo { width: 48px; height: 48px; background: #4f46e5; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 24px; flex-shrink: 0; }
  .header h1 { font-size: 18px; margin-bottom: 3px; }
  .header p  { font-size: 11px; opacity: .65; margin: 0; }

  .result-box { padding: 18px 22px; border-radius: 10px; margin-bottom: 22px; background: <?= $resultBg ?>; border: 2px solid <?= $resultColor ?>; display: flex; align-items: center; gap: 14px; }
  .result-icon { font-size: 32px; line-height: 1; }
  .result-label { font-size: 10px; text-transform: uppercase; letter-spacing: .08em; color: <?= $resultColor ?>; margin-bottom: 2px; }
  .result-value { font-size: 20px; font-weight: 700; color: <?= $resultColor ?>; margin-bottom: 4px; }
  .result-desc  { font-size: 11px; color: <?= $resultColor ?>; opacity: .85; }

  .section { margin-bottom: 20px; }
  .section-title { font-size: 13px; font-weight: 700; color: #1e293b; padding-bottom: 8px; border-bottom: 2px solid #e2e8f0; margin-bottom: 12px; display: flex; align-items: center; gap: 6px; }
  table { width: 100%; border-collapse: collapse; }
  tr:nth-child(even) td { background: #f8fafc; }
  td { padding: 8px 12px; border-bottom: 1px solid #f1f5f9; font-size: 11px; vertical-align: top; }
  td.lbl { color: #64748b; font-weight: 600; width: 32%; white-space: nowrap; }
  .mono { font-family: 'Courier New', monospace; font-size: 9.5px; word-break: break-all; }
  .key-box { background: #f8f9ff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px; font-family: 'Courier New', monospace; font-size: 8.5px; white-space: pre-wrap; word-break: break-all; line-height: 1.5; }
  .warn-box { background: #fef3c7; border: 1px solid #f59e0b; border-radius: 8px; padding: 12px 14px; margin-bottom: 16px; font-size: 11px; color: #92400e; }
  .footer { margin-top: 28px; font-size: 10px; color: #94a3b8; text-align: center; border-top: 1px solid #e2e8f0; padding-top: 14px; }
  .hash-match { color: #16a34a; font-weight: 600; }
  .hash-diff  { color: #dc2626; font-weight: 600; }

  .no-print { text-align: center; margin: 20px 0; }
  .btn-print { background: #4f46e5; color: #fff; border: none; padding: 10px 28px; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; margin-right: 8px; }
  .btn-back  { background: #e2e8f0; color: #1e293b; border: none; padding: 10px 22px; border-radius: 8px; font-size: 13px; cursor: pointer; }

  @media print {
    .no-print { display: none !important; }
    body { background: #fff; }
    .page { padding: 20px; box-shadow: none; }
  }
</style>
</head>
<body>

<div class="no-print">
  <button class="btn-print" onclick="window.print()">🖨️ Print / Save as PDF</button>
  <button class="btn-back" onclick="history.back()">← Kembali</button>
  <p style="margin-top:8px;font-size:11px;color:#64748b">Gunakan "Print → Save as PDF" di browser untuk simpan sebagai file PDF</p>
</div>

<div class="page">

  <!-- Header -->
  <div class="header">
    <div class="logo">🛡️</div>
    <div>
      <h1><?= APP_NAME ?> — Laporan Verifikasi Tanda Tangan Digital</h1>
      <p>Digenerate: <?= date('d F Y, H:i:s') ?> &nbsp;|&nbsp; Diverifikasi oleh: <?= htmlspecialchars($user['full_name']) ?></p>
    </div>
  </div>

  <!-- Result -->
  <div class="result-box">
    <div class="result-icon"><?= $resultIcon ?></div>
    <div>
      <div class="result-label">Hasil Verifikasi Tanda Tangan Digital</div>
      <div class="result-value"><?= $result ?></div>
      <div class="result-desc"><?= $resultText ?></div>
    </div>
  </div>

  <?php if ($isModified): ?>
  <div class="warn-box">
    ⚠️ <strong>PERINGATAN MODIFIKASI:</strong> Hash SHA-256 dokumen saat ini berbeda dari hash
    saat penandatanganan. Dokumen kemungkinan telah diubah setelah ditandatangani!
  </div>
  <?php endif; ?>

  <!-- Dokumen -->
  <div class="section">
    <div class="section-title">📄 Informasi Dokumen</div>
    <table>
      <tr><td class="lbl">Nama Dokumen</td><td><?= htmlspecialchars($sig['original_filename']) ?></td></tr>
      <tr><td class="lbl">Tipe File</td><td><?= strtoupper($sig['file_type']) ?></td></tr>
      <tr><td class="lbl">Ukuran File</td><td><?= formatBytes((int)$sig['file_size']) ?></td></tr>
      <tr><td class="lbl">Waktu Upload</td><td><?= date('d M Y H:i:s', strtotime($sig['uploaded_at'])) ?></td></tr>
      <tr><td class="lbl">Document ID</td><td>#<?= $sig['document_id'] ?></td></tr>
    </table>
  </div>

  <!-- Kriptografi -->
  <div class="section">
    <div class="section-title">🔐 Detail Kriptografi</div>
    <table>
      <tr>
        <td class="lbl">SHA-256 Hash Asli</td>
        <td class="mono"><?= $sig['sha256_hash'] ?></td>
      </tr>
      <tr>
        <td class="lbl">SHA-256 Hash Saat Ini</td>
        <td class="mono">
          <?= $currentHash ?>
          <?php if ($isModified): ?>
            <span class="hash-diff"> ✗ BERBEDA — dokumen dimodifikasi!</span>
          <?php else: ?>
            <span class="hash-match"> ✓ COCOK</span>
          <?php endif; ?>
        </td>
      </tr>
      <tr><td class="lbl">Hash Signature (.sig)</td><td class="mono"><?= $sig['signature_hash'] ?></td></tr>
      <tr><td class="lbl">File Signature</td><td class="mono"><?= htmlspecialchars($sig['sig_filename']) ?></td></tr>
      <tr><td class="lbl">Algoritma</td><td><?= htmlspecialchars($sig['algorithm']) ?> (openssl_sign / openssl_verify)</td></tr>
      <tr><td class="lbl">Kunci Asimetris</td><td>RSA 2048-bit</td></tr>
      <tr><td class="lbl">Enkripsi Private Key</td><td>AES-256-CBC dengan random IV</td></tr>
    </table>
  </div>

  <!-- Penanda Tangan -->
  <div class="section">
    <div class="section-title">✍️ Informasi Penanda Tangan</div>
    <table>
      <tr><td class="lbl">Nama Lengkap</td><td><?= htmlspecialchars($sig['signer_name']) ?></td></tr>
      <tr><td class="lbl">Username</td><td><?= htmlspecialchars($sig['signer_username']) ?></td></tr>
      <tr><td class="lbl">Email</td><td><?= htmlspecialchars($sig['signer_email']) ?></td></tr>
      <tr><td class="lbl">Waktu Tanda Tangan</td><td><?= date('d M Y H:i:s', strtotime($sig['signed_at'])) ?></td></tr>
      <tr><td class="lbl">Catatan</td><td><?= htmlspecialchars($sig['notes'] ?? '—') ?></td></tr>
    </table>
  </div>

  <!-- QR Code -->
  <div class="section">
    <div class="section-title">📱 QR Code Verifikasi</div>
    <div style="display:flex;align-items:flex-start;gap:20px">
      <div>
        <img
          src="' . APP_URL . '/qr.php?sig=' . \$sig['id'] . '"
          alt="QR Verifikasi"
          style="width:130px;height:130px;border:1px solid #e2e8f0;border-radius:8px;display:block"
        >
        <div style="font-size:9px;color:#94a3b8;margin-top:4px;text-align:center">Scan untuk verifikasi</div>
      </div>
      <div style="font-size:11px;color:#475569">
        <div style="margin-bottom:6px"><strong>URL Verifikasi Publik:</strong></div>
        <div style="font-family:monospace;font-size:10px;background:#f8fafc;padding:6px 10px;border-radius:6px;word-break:break-all">
          ' . QR_VERIFY_URL . \$sig['id'] . '
        </div>
        <div style="margin-top:8px;font-size:10px;color:#64748b">
          Siapapun dapat scan QR ini untuk memverifikasi<br>
          keaslian dokumen tanpa perlu login ke sistem.
        </div>
      </div>
    </div>
  </div>

  <!-- Public Key -->
  <div class="section">
    <div class="section-title">🔑 Kunci Publik RSA Penanda Tangan</div>
    <div class="key-box"><?= htmlspecialchars($sig['public_key'] ?? '') ?></div>
  </div>

  <!-- Footer -->
  <div class="footer">
    Laporan dibuat otomatis oleh <strong><?= APP_NAME ?> v<?= APP_VERSION ?></strong>
    &nbsp;|&nbsp; Signature ID: #<?= $sig['id'] ?>
    &nbsp;|&nbsp; Dokumen ID: #<?= $sig['document_id'] ?>
    &nbsp;|&nbsp; <?= date('d M Y H:i:s') ?>
  </div>

</div><!-- /.page -->

</body>
</html>
