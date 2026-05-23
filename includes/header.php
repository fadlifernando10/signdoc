<?php
// includes/header.php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$user  = currentUser();
$flash = getFlash();
$page  = $page ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($pageTitle ?? 'Dashboard') ?> — <?= APP_NAME ?></title>

<!-- Bootstrap 5 -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<!-- Bootstrap Icons -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<!-- Google Fonts -->
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<style>
:root {
  --sidebar-w: 260px;
  --primary: #4f46e5;
  --primary-dark: #3730a3;
  --sidebar-bg: #0f172a;
  --sidebar-text: #94a3b8;
  --sidebar-active: #4f46e5;
  --card-shadow: 0 1px 3px rgba(0,0,0,.08), 0 4px 16px rgba(0,0,0,.04);
}
* { font-family: 'Inter', sans-serif; }
body { background: #f1f5f9; min-height: 100vh; }

/* ── Sidebar ── */
#sidebar {
  position: fixed; top: 0; left: 0; height: 100vh;
  width: var(--sidebar-w); background: var(--sidebar-bg);
  display: flex; flex-direction: column; z-index: 1040;
  transition: transform .3s ease;
  overflow-y: auto;
}
#sidebar .brand {
  padding: 1.5rem 1.25rem 1rem;
  border-bottom: 1px solid rgba(255,255,255,.06);
}
#sidebar .brand h4 {
  color: #fff; font-weight: 700; font-size: 1.3rem; margin: 0;
}
#sidebar .brand small { color: var(--sidebar-text); font-size: .72rem; }
#sidebar .nav-section {
  padding: .75rem 1.25rem .3rem;
  font-size: .68rem; font-weight: 600; letter-spacing: .08em;
  color: #475569; text-transform: uppercase;
}
#sidebar .nav-link {
  display: flex; align-items: center; gap: .7rem;
  color: var(--sidebar-text); padding: .55rem 1.25rem;
  border-radius: 8px; margin: .1rem .5rem;
  font-size: .875rem; font-weight: 500;
  transition: all .2s;
  text-decoration: none;
}
#sidebar .nav-link:hover { background: rgba(255,255,255,.06); color: #e2e8f0; }
#sidebar .nav-link.active { background: var(--sidebar-active); color: #fff; }
#sidebar .nav-link i { font-size: 1rem; width: 1.2rem; text-align: center; }

/* ── Main ── */
#main { margin-left: var(--sidebar-w); min-height: 100vh; }

/* ── Topbar ── */
.topbar {
  background: #fff;
  border-bottom: 1px solid #e2e8f0;
  padding: .75rem 1.5rem;
  display: flex; align-items: center; justify-content: space-between;
  position: sticky; top: 0; z-index: 999;
}
.topbar .page-title { font-weight: 600; font-size: 1rem; color: #1e293b; }

/* ── Cards ── */
.stat-card {
  background: #fff; border-radius: 12px;
  padding: 1.25rem 1.5rem; border: 1px solid #e2e8f0;
  box-shadow: var(--card-shadow); transition: transform .2s;
}
.stat-card:hover { transform: translateY(-2px); }
.stat-card .icon-box {
  width: 48px; height: 48px; border-radius: 12px;
  display: flex; align-items: center; justify-content: center; font-size: 1.4rem;
}
.stat-card .value { font-size: 1.8rem; font-weight: 700; color: #1e293b; }
.stat-card .label { font-size: .8rem; color: #64748b; font-weight: 500; }

.card { border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: var(--card-shadow); }
.card-header { background: #fff; border-bottom: 1px solid #f1f5f9; font-weight: 600; }

/* ── Badges ── */
.badge-valid   { background: #dcfce7; color: #16a34a; padding: .35em .75em; border-radius: 6px; font-size: .78rem; font-weight: 600; }
.badge-invalid { background: #fee2e2; color: #dc2626; padding: .35em .75em; border-radius: 6px; font-size: .78rem; font-weight: 600; }
.badge-modified{ background: #fef3c7; color: #d97706; padding: .35em .75em; border-radius: 6px; font-size: .78rem; font-weight: 600; }

/* ── Buttons ── */
.btn-primary { background: var(--primary); border-color: var(--primary); }
.btn-primary:hover { background: var(--primary-dark); border-color: var(--primary-dark); }

/* ── Table ── */
.table th { font-size: .78rem; font-weight: 600; color: #64748b; text-transform: uppercase; letter-spacing: .04em; border-bottom: 2px solid #f1f5f9; }
.table td { vertical-align: middle; font-size: .875rem; }

/* ── Upload zone ── */
.upload-zone {
  border: 2px dashed #c7d2fe; border-radius: 12px;
  background: #f8f9ff; padding: 2.5rem; text-align: center;
  cursor: pointer; transition: all .2s;
}
.upload-zone:hover, .upload-zone.drag { border-color: var(--primary); background: #eef2ff; }

/* ── Sidebar user ── */
.sidebar-user {
  margin-top: auto; padding: 1rem 1.25rem;
  border-top: 1px solid rgba(255,255,255,.06);
  display: flex; align-items: center; gap: .75rem;
}
.sidebar-user .avatar {
  width: 38px; height: 38px; border-radius: 50%;
  background: var(--primary); display: flex; align-items: center; justify-content: center;
  color: #fff; font-weight: 700; font-size: .95rem; flex-shrink: 0;
}
.sidebar-user .name { color: #e2e8f0; font-size: .82rem; font-weight: 600; }
.sidebar-user .role { color: var(--sidebar-text); font-size: .72rem; }

@media (max-width: 768px) {
  #sidebar { transform: translateX(-100%); }
  #sidebar.show { transform: translateX(0); }
  #main { margin-left: 0; }
}
</style>
</head>
<body>

<!-- Sidebar -->
<nav id="sidebar">
  <div class="brand">
    <h4><i class="bi bi-shield-check me-2" style="color:#818cf8"></i><?= APP_NAME ?></h4>
    <small>Digital Signature System v<?= APP_VERSION ?></small>
  </div>

  <div class="mt-2">
    <div class="nav-section">Main</div>
    <a href="<?= APP_URL ?>/dashboard.php"  class="nav-link <?= $page==='dashboard'  ? 'active' : '' ?>"><i class="bi bi-grid-1x2"></i> Dashboard</a>
    <a href="<?= APP_URL ?>/upload.php"     class="nav-link <?= $page==='upload'     ? 'active' : '' ?>"><i class="bi bi-cloud-arrow-up"></i> Upload Dokumen</a>
    <a href="<?= APP_URL ?>/sign.php"       class="nav-link <?= $page==='sign'       ? 'active' : '' ?>"><i class="bi bi-pen"></i> Tanda Tangani</a>
    <a href="<?= APP_URL ?>/verify.php"     class="nav-link <?= $page==='verify'     ? 'active' : '' ?>"><i class="bi bi-patch-check"></i> Verifikasi</a>

    <div class="nav-section">Riwayat</div>
    <a href="<?= APP_URL ?>/documents.php"  class="nav-link <?= $page==='documents'  ? 'active' : '' ?>"><i class="bi bi-file-earmark-text"></i> Dokumen Saya</a>
    <a href="<?= APP_URL ?>/signatures.php" class="nav-link <?= $page==='signatures' ? 'active' : '' ?>"><i class="bi bi-vector-pen"></i> Riwayat Tanda Tangan</a>

    <div class="nav-section">Akun</div>
    <a href="<?= APP_URL ?>/profile.php"    class="nav-link <?= $page==='profile'    ? 'active' : '' ?>"><i class="bi bi-person-circle"></i> Profil & Kunci</a>
    <a href="<?= APP_URL ?>/logout.php"     class="nav-link text-danger"><i class="bi bi-box-arrow-left"></i> Logout</a>
  </div>

  <div class="sidebar-user">
    <div class="avatar"><?= strtoupper(substr($user['full_name'] ?? 'U', 0, 1)) ?></div>
    <div>
      <div class="name"><?= htmlspecialchars($user['full_name'] ?? '') ?></div>
      <div class="role">@<?= htmlspecialchars($user['username'] ?? '') ?></div>
    </div>
  </div>
</nav>

<!-- Main -->
<div id="main">
  <!-- Topbar -->
  <div class="topbar">
    <div class="d-flex align-items-center gap-3">
      <button class="btn btn-sm btn-outline-secondary d-md-none" onclick="document.getElementById('sidebar').classList.toggle('show')">
        <i class="bi bi-list"></i>
      </button>
      <span class="page-title"><?= htmlspecialchars($pageTitle ?? 'Dashboard') ?></span>
    </div>
    <div class="d-flex align-items-center gap-2">
      <span class="badge bg-light text-dark border"><i class="bi bi-shield-lock-fill text-primary me-1"></i>RSA 2048 + AES-256</span>
    </div>
  </div>

  <!-- Content -->
  <div class="p-4">

  <?php if ($flash): ?>
    <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : ($flash['type'] === 'danger' ? 'danger' : 'info') ?> alert-dismissible fade show" role="alert">
      <i class="bi bi-<?= $flash['type'] === 'success' ? 'check-circle' : 'exclamation-triangle' ?>-fill me-2"></i>
      <?= htmlspecialchars($flash['msg']) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>
