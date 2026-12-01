<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/admin-auth.php';
require_once __DIR__ . '/includes/admin-store.php';
require_once __DIR__ . '/includes/feature-access.php';
require_once __DIR__ . '/includes/project-vacancies.php';

$empId = trim((string)($_GET['id'] ?? $_GET['name'] ?? '01a22a8d'));
$flash = (string)($_GET['msg'] ?? '');
$flashType = (string)($_GET['type'] ?? 'success');

// Handle AJAX or POST toggle access
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'toggle_employer_special_access') {
        $targetEmp = trim((string)($_POST['employer_name'] ?? ''));
        $targetAccess = !empty($_POST['has_access']);
        $ok = gig_employer_set_special_req_access($targetEmp, $targetAccess, 'Admin KarirHub');
        if ($ok) {
            if ($targetAccess) {
                $flash = "Akses fitur Kualifikasi Khusus berhasil diberikan kepada \"{$targetEmp}\".";
            } else {
                $flash = "Akses fitur Kualifikasi Khusus untuk \"{$targetEmp}\" telah dicabut (kembali ke fitur standar).";
            }
            $flashType = 'success';
        } else {
            $flash = "Gagal memperbarui status hak akses fitur untuk \"{$targetEmp}\".";
            $flashType = 'error';
        }

        if (!empty($_POST['is_ajax'])) {
            $latestLogs = gig_feature_audit_get_logs($targetEmp, 5);
            $newestLog = $latestLogs[0] ?? null;
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'ok'            => $ok,
                'has_access'    => $targetAccess,
                'employer_name' => $targetEmp,
                'flash'         => $flash,
                'flash_type'    => $flashType,
                'log_entry'     => $newestLog,
            ]);
            exit;
        }

        header('Location: admin-employer-detail.php?id=' . urlencode($empId) . '&msg=' . urlencode($flash) . '&type=' . urlencode($flashType));
        exit;
    }
}

$employer = gig_get_employer_detail($empId);
if ($employer === null) {
    // Fallback to first employer if not found
    $allEmp = gig_get_all_employers_with_access();
    $employer = $allEmp[0] ?? null;
}

if ($employer === null) {
    $adminTab = 'employers';
    $pageTitle = 'Detail Perusahaan';
    $breadcrumbCurrent = 'Perusahaan';
    require __DIR__ . '/includes/admin-layout-start.php';
    echo '<div class="empty-state">Data perusahaan tidak ditemukan. <a href="dashboard-admin.php?tab=employers">Kembali ke daftar perusahaan</a>.</div>';
    require __DIR__ . '/includes/admin-layout-end.php';
    exit;
}

$adminTab = 'employers';
$pageTitle = $employer['name'] . ' - Detail Perusahaan';
$breadcrumbLinks = [
    ['label' => 'Beranda', 'url' => 'karirhub-home.php'],
    ['label' => 'Perusahaan', 'url' => 'dashboard-admin.php?tab=employers'],
    ['label' => '#' . ($employer['id'] ?? '01a22a8d')],
];

$hasAccess = !empty($employer['has_access']);
$statusStr = strtolower((string)($employer['status'] ?? 'dikirim'));
$isVerified = in_array($statusStr, ['terverifikasi', 'approved'], true);

$auditLogs = (array)($employer['audit_logs'] ?? []);
$vacancies = (array)($employer['vacancies'] ?? []);

require __DIR__ . '/includes/admin-layout-start.php';
?>

<style>
  .emp-back-link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 0.84rem;
    font-weight: 700;
    color: #475569;
    margin-bottom: 14px;
    text-decoration: none;
    transition: color 0.15s ease;
  }
  .emp-back-link:hover {
    color: #0284c7;
  }
  .emp-hero-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    padding: 22px 24px;
    margin-bottom: 18px;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
  }
  .emp-hero-top {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 16px;
    flex-wrap: wrap;
  }
  .emp-hero-left {
    display: flex;
    gap: 18px;
    align-items: flex-start;
  }
  .emp-logo-box {
    width: 64px;
    height: 64px;
    border-radius: 12px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    font-weight: 800;
    font-size: 1.25rem;
    color: #0284c7;
    overflow: hidden;
  }
  .emp-logo-box img {
    width: 100%;
    height: 100%;
    object-fit: cover;
  }
  .emp-kicker {
    font-size: 0.72rem;
    font-weight: 800;
    color: #64748b;
    letter-spacing: 0.05em;
    text-transform: uppercase;
    margin-bottom: 4px;
  }
  .emp-title {
    font-size: 1.42rem;
    font-weight: 800;
    color: #0f172a;
    line-height: 1.25;
    margin: 0 0 8px 0;
  }
  .emp-badges-row {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
    margin-bottom: 16px;
  }
  .pill-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 3px 12px;
    border-radius: 999px;
    font-size: 0.76rem;
    font-weight: 700;
    line-height: 1.4;
  }
  .pill-badge.blue {
    background: #eff6ff;
    color: #2563eb;
    border: 1px solid #dbeafe;
  }
  .pill-badge.green {
    background: #ecfdf5;
    color: #059669;
    border: 1px solid #a7f3d0;
  }
  .pill-badge.gray {
    background: #f1f5f9;
    color: #475569;
    border: 1px solid #e2e8f0;
  }
  .pill-badge.amber {
    background: #fffbeb;
    color: #b45309;
    border: 1px solid #fde68a;
  }
  .pill-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: currentColor;
  }
  .emp-hero-btn {
    border: 1px solid #cbd5e1;
    background: #fff;
    color: #0f172a;
    border-radius: 10px;
    padding: 8px 16px;
    font-weight: 700;
    font-size: 0.82rem;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
    transition: all 0.15s ease;
  }
  .emp-hero-btn:hover {
    border-color: #94a3b8;
    background: #f8fafc;
  }
  .emp-meta-bar {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 16px;
    padding-top: 16px;
    border-top: 1px solid #f1f5f9;
  }
  .emp-meta-item .label {
    font-size: 0.72rem;
    font-weight: 700;
    color: #64748b;
    margin-bottom: 2px;
  }
  .emp-meta-item .val {
    font-size: 0.85rem;
    font-weight: 700;
    color: #0f172a;
  }
  .emp-subtabs {
    display: flex;
    gap: 28px;
    border-bottom: 1px solid #e2e8f0;
    margin-bottom: 20px;
  }
  .emp-subtab {
    padding: 10px 0;
    font-size: 0.90rem;
    font-weight: 700;
    color: #64748b;
    text-decoration: none;
    position: relative;
    cursor: pointer;
    transition: color 0.15s ease;
  }
  .emp-subtab:hover {
    color: #0f172a;
  }
  .emp-subtab.active {
    color: #0284c7;
  }
  .emp-subtab.active::after {
    content: '';
    position: absolute;
    bottom: -1px;
    left: 0;
    right: 0;
    height: 3px;
    background: #0284c7;
    border-radius: 3px 3px 0 0;
  }
  .emp-detail-grid {
    display: grid;
    grid-template-columns: 1.6fr 1fr;
    gap: 20px;
    align-items: flex-start;
  }
  .emp-detail-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 20px 22px;
    margin-bottom: 20px;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
  }
  .emp-detail-card h3 {
    font-size: 0.96rem;
    font-weight: 800;
    color: #0f172a;
    margin: 0 0 16px 0;
  }
  .emp-info-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px 20px;
  }
  .emp-info-row {
    display: flex;
    gap: 12px;
    align-items: flex-start;
  }
  .emp-info-icon {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    background: #f1f5f9;
    color: #64748b;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
  }
  .emp-info-content .label {
    font-size: 0.72rem;
    font-weight: 700;
    color: #64748b;
    margin-bottom: 2px;
  }
  .emp-info-content .val {
    font-size: 0.84rem;
    font-weight: 600;
    color: #0f172a;
    line-height: 1.4;
    word-break: break-word;
  }
  .emp-map-box {
    margin-top: 14px;
    border-radius: 12px;
    overflow: hidden;
    border: 1px solid #e2e8f0;
    height: 180px;
    position: relative;
    background: #f8fafc;
  }
  .emp-map-visual {
    width: 100%;
    height: 100%;
    background: #eef2f6 url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="300" height="180" viewBox="0 0 300 180"><rect width="300" height="180" fill="%23edf2f7"/><path d="M 0 50 Q 80 40 140 70 T 300 90" stroke="%23cbd5e1" stroke-width="12" fill="none"/><path d="M 120 0 Q 150 90 200 180" stroke="%23e2e8f0" stroke-width="16" fill="none"/><path d="M 50 180 L 100 0" stroke="%23ffffff" stroke-width="6" fill="none"/><path d="M 0 120 Q 120 130 300 110" stroke="%23ffffff" stroke-width="6" fill="none"/><circle cx="160" cy="85" r="16" fill="%23ef4444" opacity="0.2"/><circle cx="160" cy="85" r="7" fill="%23ef4444"/></svg>') center center/cover no-repeat;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
  }
  .map-pin-pulse {
    position: absolute;
    width: 24px;
    height: 24px;
    border-radius: 50%;
    background: rgba(239, 68, 68, 0.25);
    animation: pulsePin 2s infinite;
  }
  @keyframes pulsePin {
    0% { transform: scale(0.9); opacity: 0.9; }
    50% { transform: scale(1.6); opacity: 0.4; }
    100% { transform: scale(0.9); opacity: 0.9; }
  }
  .emp-map-pin {
    position: relative;
    z-index: 2;
    color: #ef4444;
  }
  .map-poi-badge {
    position: absolute;
    background: #fff;
    padding: 3px 8px;
    border-radius: 6px;
    box-shadow: 0 2px 6px rgba(0,0,0,0.12);
    font-size: 0.68rem;
    font-weight: 700;
    color: #334155;
    white-space: nowrap;
    display: flex;
    align-items: center;
    gap: 4px;
  }
  .map-attribution {
    position: absolute;
    bottom: 6px;
    left: 8px;
    font-size: 0.65rem;
    font-weight: 700;
    color: #64748b;
    background: rgba(255,255,255,0.85);
    padding: 2px 6px;
    border-radius: 4px;
  }
  .feature-switch-card {
    border-left: 4px solid #0284c7;
    background: #f8fafc;
  }
  .switch-toggle-label {
    position: relative;
    display: inline-block;
    width: 48px;
    height: 26px;
    cursor: pointer;
  }
  .switch-toggle-label input {
    opacity: 0;
    width: 0;
    height: 0;
  }
  .switch-slider {
    position: absolute;
    top: 0; left: 0; right: 0; bottom: 0;
    background-color: #cbd5e1;
    transition: .25s ease;
    border-radius: 999px;
  }
  .switch-slider:before {
    position: absolute;
    content: "";
    height: 20px;
    width: 20px;
    left: 3px;
    bottom: 3px;
    background-color: white;
    transition: .25s ease;
    border-radius: 50%;
    box-shadow: 0 1px 3px rgba(0,0,0,0.2);
  }
  input:checked + .switch-slider {
    background-color: #0284c7;
  }
  input:checked + .switch-slider:before {
    transform: translateX(22px);
  }
  .account-user-card {
    display: flex;
    align-items: center;
    gap: 14px;
    margin-bottom: 12px;
  }
  .account-avatar {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    background: #e2e8f0;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #64748b;
    flex-shrink: 0;
  }
  .audit-timeline {
    position: relative;
    padding-left: 18px;
    margin-top: 10px;
  }
  .audit-timeline::before {
    content: '';
    position: absolute;
    left: 4px;
    top: 6px;
    bottom: 6px;
    width: 2px;
    background: #e2e8f0;
  }
  .audit-timeline-item {
    position: relative;
    margin-bottom: 16px;
  }
  .audit-timeline-item:last-child {
    margin-bottom: 0;
  }
  .audit-timeline-dot {
    position: absolute;
    left: -18px;
    top: 4px;
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background: #94a3b8;
    border: 2px solid #fff;
    box-shadow: 0 0 0 2px #e2e8f0;
  }
  .audit-timeline-dot.is-grant {
    background: #059669;
    box-shadow: 0 0 0 2px #a7f3d0;
  }
  .audit-timeline-dot.is-revoke {
    background: #dc2626;
    box-shadow: 0 0 0 2px #fecaca;
  }
  .audit-time {
    font-size: 0.72rem;
    font-weight: 700;
    color: #64748b;
    margin-bottom: 2px;
  }
  .audit-desc {
    font-size: 0.82rem;
    font-weight: 600;
    color: #0f172a;
    line-height: 1.4;
  }
  .audit-sub {
    font-size: 0.75rem;
    color: #64748b;
    margin-top: 2px;
    line-height: 1.4;
  }
  @media (max-width: 960px) {
    .emp-detail-grid {
      grid-template-columns: 1fr;
    }
    .emp-info-grid {
      grid-template-columns: 1fr;
    }
  }

  /* CONFIRMATION MODAL FOR FEATURE ACCESS TOGGLE */
  .confirm-access-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.5);
    backdrop-filter: blur(2px);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 99999;
    padding: 16px;
  }
  .confirm-access-backdrop.show {
    display: flex;
  }
  .confirm-access-dialog {
    background: #ffffff;
    border-radius: 16px;
    width: 100%;
    max-width: 440px;
    box-shadow: 0 20px 45px rgba(15, 23, 42, 0.22);
    border: 1px solid #e2e8f0;
    overflow: hidden;
    animation: confirmPopIn 0.2s cubic-bezier(0.16, 1, 0.3, 1);
  }
  @keyframes confirmPopIn {
    0% { transform: scale(0.95); opacity: 0; }
    100% { transform: scale(1); opacity: 1; }
  }
  .confirm-access-body {
    padding: 24px 24px 18px;
  }
  .confirm-access-icon {
    width: 46px;
    height: 46px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 14px;
  }
  .confirm-access-icon.is-grant {
    background: #ecfdf5;
    color: #059669;
    border: 1px solid #a7f3d0;
  }
  .confirm-access-icon.is-revoke {
    background: #fef2f2;
    color: #dc2626;
    border: 1px solid #fecaca;
  }
  .confirm-access-title {
    margin: 0 0 8px 0;
    font-size: 1.08rem;
    font-weight: 800;
    color: #0f172a;
    line-height: 1.3;
  }
  .confirm-access-desc {
    margin: 0 0 12px 0;
    font-size: 0.84rem;
    color: #475569;
    line-height: 1.5;
  }
  .confirm-access-note {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 10px 12px;
    font-size: 0.76rem;
    color: #64748b;
    line-height: 1.45;
  }
  .confirm-access-footer {
    padding: 14px 24px;
    background: #f8fafc;
    border-top: 1px solid #e2e8f0;
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 10px;
  }
  .btn-confirm-cancel {
    padding: 9px 16px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #334155;
    border-radius: 10px;
    font-size: 0.84rem;
    font-weight: 700;
    cursor: pointer;
    transition: background 0.15s ease;
  }
  .btn-confirm-cancel:hover {
    background: #f1f5f9;
  }
  .btn-confirm-submit {
    padding: 9px 18px;
    border: none;
    color: #ffffff;
    border-radius: 10px;
    font-size: 0.84rem;
    font-weight: 700;
    cursor: pointer;
    transition: opacity 0.15s ease, background 0.15s ease;
  }
  .btn-confirm-submit.is-grant {
    background: #00a2b9;
  }
  .btn-confirm-submit.is-grant:hover {
    background: #0284c7;
  }
  .btn-confirm-submit.is-revoke {
    background: #dc2626;
  }
  .btn-confirm-submit.is-revoke:hover {
    background: #b91c1c;
  }
  .btn-confirm-submit:disabled {
    opacity: 0.6;
    cursor: not-allowed;
  }
</style>

<a href="dashboard-admin.php?tab=employers" class="emp-back-link">
  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"/></svg>
  Kembali
</a>

<?php if ($flash !== ''): ?>
  <div class="flash <?php echo htmlspecialchars($flashType, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($flash, ENT_QUOTES, 'UTF-8'); ?></div>
<?php endif; ?>

<!-- HERO BANNER -->
<article class="emp-hero-card">
  <div class="emp-hero-top">
    <div class="emp-hero-left">
      <div class="emp-logo-box">
        <?php
          $initials = strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', (string)$employer['name']) ?: 'PT', 0, 2));
          echo htmlspecialchars($initials, ENT_QUOTES, 'UTF-8');
        ?>
      </div>
      <div>
        <div class="emp-kicker">DETAIL PERUSAHAAN</div>
        <h1 class="emp-title"><?php echo htmlspecialchars((string)$employer['name'], ENT_QUOTES, 'UTF-8'); ?></h1>
        <div class="emp-badges-row">
          <?php if ($isVerified): ?>
            <span class="pill-badge green"><span class="pill-dot"></span> Terverifikasi</span>
          <?php else: ?>
            <span class="pill-badge blue"><span class="pill-dot"></span> <?php echo htmlspecialchars((string)($employer['status_label'] ?? 'Dikirim'), ENT_QUOTES, 'UTF-8'); ?></span>
          <?php endif; ?>

          <span class="pill-badge gray">
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            <?php echo htmlspecialchars((string)($employer['sla_label'] ?? '3 hari lagi'), ENT_QUOTES, 'UTF-8'); ?>
          </span>

          <span class="pill-badge <?php echo $hasAccess ? 'green' : 'gray'; ?>" id="heroAccessBadge">
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
            <?php echo $hasAccess ? 'Kualifikasi Khusus: Aktif' : 'Fitur Standar'; ?>
          </span>
        </div>
      </div>
    </div>
    <div>
      <a href="admin-employer-verify.php?id=<?php echo urlencode((string)$employer['id']); ?>" class="emp-hero-btn" style="text-decoration:none; display:inline-flex; align-items:center; gap:8px;">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
        Lihat Rincian Verifikasi
      </a>
    </div>
  </div>

  <div class="emp-meta-bar">
    <div class="emp-meta-item">
      <div class="label">Tanggal daftar</div>
      <div class="val"><?php echo htmlspecialchars((string)($employer['created_at'] ?? '30 November 2026, 10.44'), ENT_QUOTES, 'UTF-8'); ?></div>
    </div>
    <div class="emp-meta-item">
      <div class="label">Deadline verifikasi</div>
      <div class="val"><?php echo htmlspecialchars((string)($employer['deadline_at'] ?? '3 Desember 2026, 15.30'), ENT_QUOTES, 'UTF-8'); ?></div>
    </div>
    <div class="emp-meta-item">
      <div class="label">Lokasi</div>
      <div class="val"><?php echo htmlspecialchars((string)($employer['location'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></div>
    </div>
  </div>
</article>

<!-- SUBTABS NAVIGATION -->
<nav class="emp-subtabs" aria-label="Tab Detail Perusahaan">
  <a class="emp-subtab active" id="tabLinkProfil" onclick="switchEmpTab('profil', this)">Profil</a>
  <a class="emp-subtab" id="tabLinkLowongan" onclick="switchEmpTab('lowongan', this)">Lowongan (<?php echo count($vacancies); ?>)</a>
  <a class="emp-subtab" id="tabLinkLamaran" onclick="switchEmpTab('lamaran', this)">Lamaran</a>
  <a class="emp-subtab" id="tabLinkTransfer" onclick="switchEmpTab('transfer', this)">Transfer Pengelola</a>
</nav>

<!-- TAB PANE: PROFIL -->
<div id="paneProfil" class="emp-tab-content">
  <div class="emp-detail-grid">
    <!-- LEFT COLUMN -->
    <div>
      <!-- INFORMASI UMUM -->
      <article class="emp-detail-card">
        <h3>Informasi Umum</h3>
        <div class="emp-info-grid">
          <div class="emp-info-row">
            <div class="emp-info-icon">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
            </div>
            <div class="emp-info-content">
              <div class="label">Email</div>
              <div class="val"><?php echo htmlspecialchars((string)($employer['email'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></div>
            </div>
          </div>

          <div class="emp-info-row">
            <div class="emp-info-icon">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
            </div>
            <div class="emp-info-content">
              <div class="label">Telepon</div>
              <div class="val"><?php echo htmlspecialchars((string)($employer['phone'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></div>
            </div>
          </div>
        </div>

        <div style="margin-top: 18px;">
          <div class="emp-info-row">
            <div class="emp-info-icon">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
            </div>
            <div class="emp-info-content" style="flex:1;">
              <div class="label">Alamat</div>
              <div class="val"><?php echo htmlspecialchars((string)($employer['address'] ?? ($employer['location'] ?? '-')), ENT_QUOTES, 'UTF-8'); ?></div>
              <?php if (!empty($employer['postal_code'])): ?>
                <div style="font-size:0.78rem; color:#64748b; margin-top:2px;">Kode Pos: <?php echo htmlspecialchars((string)$employer['postal_code'], ENT_QUOTES, 'UTF-8'); ?></div>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <div style="margin-top: 18px;">
          <div class="emp-info-row">
            <div class="emp-info-icon">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
            </div>
            <div class="emp-info-content">
              <div class="label">Koordinat</div>
              <div class="val"><?php echo htmlspecialchars((string)($employer['coordinates'] ?? '-6.1184, 106.512'), ENT_QUOTES, 'UTF-8'); ?></div>
            </div>
          </div>

          <!-- MAP PREVIEW BOX -->
          <div class="emp-map-box">
            <div class="emp-map-visual">
              <div class="map-pin-pulse"></div>
              <div class="emp-map-pin">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="#ef4444" stroke="#991b1b" stroke-width="1.5"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/></svg>
              </div>
              <div class="map-poi-badge" style="top: 24px; right: 28px;">
                <span style="color:#ef4444;">📍</span> Rajeg rajawali
              </div>
              <div class="map-poi-badge" style="bottom: 34px; right: 40px;">
                <span style="color:#f59e0b;">☕</span> Kopi Kenangan
              </div>
              <div class="map-attribution">Google &bull; Map data &copy;2026</div>
            </div>
          </div>
        </div>
      </article>

      <!-- INFORMASI PERUSAHAAN -->
      <article class="emp-detail-card">
        <h3>Informasi Perusahaan</h3>
        <div class="emp-info-grid">
          <div class="emp-info-row">
            <div class="emp-info-icon">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
            </div>
            <div class="emp-info-content">
              <div class="label">Tanggal Berdiri</div>
              <div class="val"><?php echo htmlspecialchars((string)($employer['founded_date'] ?? '08 Agt 2008'), ENT_QUOTES, 'UTF-8'); ?></div>
            </div>
          </div>

          <div class="emp-info-row">
            <div class="emp-info-icon">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            </div>
            <div class="emp-info-content">
              <div class="label">Nama PIC</div>
              <div class="val"><?php echo htmlspecialchars((string)($employer['pic'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></div>
            </div>
          </div>

          <div class="emp-info-row">
            <div class="emp-info-icon">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
            </div>
            <div class="emp-info-content">
              <div class="label">Email PIC</div>
              <div class="val"><?php echo htmlspecialchars((string)($employer['pic_email'] ?? $employer['email'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></div>
            </div>
          </div>

          <div class="emp-info-row">
            <div class="emp-info-icon">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
            </div>
            <div class="emp-info-content">
              <div class="label">Telepon PIC</div>
              <div class="val"><?php echo htmlspecialchars((string)($employer['pic_phone'] ?? $employer['phone'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></div>
            </div>
          </div>
        </div>

        <div style="margin-top: 18px;">
          <div class="emp-info-row">
            <div class="emp-info-icon">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
            </div>
            <div class="emp-info-content">
              <div class="label">Kode WLKP</div>
              <div class="val"><?php echo htmlspecialchars((string)($employer['wlkp_code'] ?? '41362.24102.20220517.0-001'), ENT_QUOTES, 'UTF-8'); ?></div>
            </div>
          </div>
        </div>
      </article>
    </div>

    <!-- RIGHT COLUMN -->
    <div>
      <!-- HAK AKSES FITUR KHUSUS -->
      <article class="emp-detail-card feature-switch-card" id="cardFeatureAccess">
        <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:12px; margin-bottom:12px;">
          <div>
            <h3 style="margin-bottom:4px; display:flex; align-items:center; gap:8px;">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#0284c7" stroke-width="2.5"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
              Hak Akses Fitur Khusus
            </h3>
            <div style="font-size:0.76rem; color:#64748b; line-height:1.4;">
              Fitur <strong>Wajibkan Kualifikasi Khusus</strong> (sertifikasi, portofolio, &amp; dokumen).
            </div>
          </div>
          <span class="pill-badge <?php echo $hasAccess ? 'green' : 'gray'; ?>" id="statusAccessBadge">
            <?php echo $hasAccess ? 'Akses Aktif' : 'Standar'; ?>
          </span>
        </div>

        <div style="padding: 12px; background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; display: flex; align-items: center; justify-content: space-between; gap: 12px;">
          <div>
            <strong style="font-size: 0.84rem; color: #0f172a; display: block;">Wajibkan Kualifikasi Khusus</strong>
            <span style="font-size: 0.74rem; color: #64748b;" id="accessStatusText">
              <?php echo $hasAccess ? 'Perusahaan diizinkan menambah kualifikasi khusus lowongan.' : 'Perusahaan menggunakan formulir lowongan standar.'; ?>
            </span>
          </div>

          <form method="POST" id="formToggleDetailAccess" style="margin:0;">
            <input type="hidden" name="action" value="toggle_employer_special_access" />
            <input type="hidden" name="employer_name" value="<?php echo htmlspecialchars((string)$employer['name'], ENT_QUOTES, 'UTF-8'); ?>" />
            <label class="switch-toggle-label">
              <input type="checkbox" name="has_access" value="1" id="switchDetailAccess" <?php echo $hasAccess ? 'checked' : ''; ?> onchange="handleDetailAccessToggle(this)" />
              <span class="switch-slider"></span>
            </label>
          </form>
        </div>

        <div style="margin-top: 10px; font-size: 0.73rem; color: #64748b; line-height: 1.45;">
          Perubahan hak akses akan otomatis dicatat ke dalam <em>Audit Log</em> dengan stempel waktu dan identitas admin.
        </div>
      </article>

      <!-- AKUN PEMBERI KERJA -->
      <article class="emp-detail-card">
        <h3>Akun Pemberi Kerja</h3>
        <div class="account-user-card">
          <div class="account-avatar">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
          </div>
          <div style="flex:1;">
            <div style="display:flex; align-items:center; gap:8px;">
              <strong style="font-size:0.88rem; color:#0f172a;"><?php echo htmlspecialchars((string)($employer['pic'] ?: $employer['name']), ENT_QUOTES, 'UTF-8'); ?></strong>
              <span class="pill-badge green" style="padding: 1px 8px; font-size: 0.70rem;">Aktif</span>
            </div>
            <div style="font-size:0.78rem; color:#64748b; margin-top:2px; display:flex; align-items:center; gap:4px;">
              <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
              Email Akun: <?php echo htmlspecialchars((string)($employer['pic_email'] ?? $employer['email'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?>
            </div>
          </div>
        </div>
      </article>

      <!-- AKTIVITAS & AUDIT LOG -->
      <article class="emp-detail-card">
        <h3>Aktivitas &amp; Audit Log</h3>
        <div class="audit-timeline" id="detailAuditTimeline">
          <!-- Live audit logs first -->
          <?php foreach ($auditLogs as $log):
            $isGrant = ($log['action'] ?? '') === 'grant';
          ?>
            <div class="audit-timeline-item">
              <div class="audit-timeline-dot <?php echo $isGrant ? 'is-grant' : 'is-revoke'; ?>"></div>
              <div class="audit-time"><?php echo htmlspecialchars((string)$log['timestamp'], ENT_QUOTES, 'UTF-8'); ?></div>
              <div class="audit-desc"><?php echo htmlspecialchars((string)($log['action_label'] ?? 'Akses Diperbarui'), ENT_QUOTES, 'UTF-8'); ?></div>
              <div class="audit-sub"><?php echo htmlspecialchars((string)($log['detail'] ?? ''), ENT_QUOTES, 'UTF-8'); ?> &bull; <em><?php echo htmlspecialchars((string)($log['admin_name'] ?? 'Admin KarirHub'), ENT_QUOTES, 'UTF-8'); ?></em></div>
            </div>
          <?php endforeach; ?>

          <!-- Base registration events -->
          <div class="audit-timeline-item">
            <div class="audit-timeline-dot"></div>
            <div class="audit-time"><?php echo htmlspecialchars((string)($employer['created_at'] ?? '30 Nov 2026, 10:44'), ENT_QUOTES, 'UTF-8'); ?></div>
            <div class="audit-desc"><?php echo htmlspecialchars((string)($employer['pic'] ?: 'Admin Perusahaan'), ENT_QUOTES, 'UTF-8'); ?> - Mengirim Data: Membuat &rarr; Dikirim</div>
            <div class="audit-sub">Pemberi kerja menyelesaikan pengisian formulir pendaftaran.</div>
          </div>

          <div class="audit-timeline-item">
            <div class="audit-timeline-dot"></div>
            <div class="audit-time"><?php echo htmlspecialchars((string)($employer['created_at'] ?? '30 Nov 2026, 10:44'), ENT_QUOTES, 'UTF-8'); ?></div>
            <div class="audit-desc">Data pemberi kerja dikirim untuk verifikasi.</div>
            <div class="audit-sub">Sistem mendaftarkan berkas verifikasi ke antrean verifikator pusat.</div>
          </div>

          <div class="audit-timeline-item">
            <div class="audit-timeline-dot"></div>
            <div class="audit-time"><?php echo htmlspecialchars((string)($employer['created_at'] ?? '30 Nov 2026, 10:44'), ENT_QUOTES, 'UTF-8'); ?></div>
            <div class="audit-desc">Pemberi kerja mendaftar di platform.</div>
            <div class="audit-sub">Akun SIAPKerja berhasil terhubung dengan ekosistem KarirHub.</div>
          </div>
        </div>
      </article>
    </div>
  </div>
</div>

<!-- TAB PANE: LOWONGAN -->
<div id="paneLowongan" class="emp-tab-content" style="display: none;">
  <article class="emp-detail-card">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
      <h3 style="margin:0;">Daftar Lowongan Proyek</h3>
      <span style="font-size:0.82rem; color:#64748b;">Total: <?php echo count($vacancies); ?> lowongan</span>
    </div>

    <?php if ($vacancies === []): ?>
      <div style="padding: 30px; text-align: center; color: #64748b; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 12px;">
        <p style="margin: 0; font-size: 0.88rem; font-weight: 600;">Belum ada lowongan proyek yang diajukan oleh perusahaan ini.</p>
      </div>
    <?php else: ?>
      <div style="overflow-x: auto;">
        <table class="verify-table">
          <thead>
            <tr>
              <th>Judul Lowongan</th>
              <th>Kategori / Bidang</th>
              <th>Status</th>
              <th>Tanggal Tayang / Pengajuan</th>
              <th style="text-align: center;">Kualifikasi Khusus</th>
              <th style="text-align: center;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($vacancies as $job):
              $hasSpecialReq = !empty($job['special_requirements']) || !empty($job['special_requirement']);
            ?>
              <tr>
                <td>
                  <strong style="color: #0f172a; font-size: 0.88rem; display: block;"><?php echo htmlspecialchars((string)$job['title'], ENT_QUOTES, 'UTF-8'); ?></strong>
                  <span style="font-size: 0.74rem; color: #64748b;">ID: <?php echo htmlspecialchars((string)$job['id'], ENT_QUOTES, 'UTF-8'); ?></span>
                </td>
                <td><?php echo htmlspecialchars((string)($job['category'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo function_exists('admin_status_badge') ? admin_status_badge((string)($job['status'] ?? 'active')) : (string)($job['status'] ?? 'active'); ?></td>
                <td><?php echo htmlspecialchars((string)($job['posted'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></td>
                <td style="text-align: center;">
                  <?php if ($hasSpecialReq): ?>
                    <span class="pill-badge blue">Wajib Khusus</span>
                  <?php else: ?>
                    <span class="pill-badge gray">Standar</span>
                  <?php endif; ?>
                </td>
                <td style="text-align: center;">
                  <a href="admin-project-detail.php?id=<?php echo urlencode((string)$job['id']); ?>" class="emp-hero-btn" style="padding: 4px 10px; font-size: 0.76rem;">Lihat Detail</a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </article>
</div>

<!-- TAB PANE: LAMARAN -->
<div id="paneLamaran" class="emp-tab-content" style="display: none;">
  <article class="emp-detail-card" style="text-align:center; padding: 40px; color:#64748b;">
    <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="1.5" style="margin-bottom:12px;"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
    <h3 style="margin-bottom:6px; color:#334155;">Daftar Lamaran Masuk</h3>
    <p style="margin:0; font-size:0.86rem;">Pemberi kerja mengelola seluruh lamaran langsung melalui dasbor rekrutmen perusahaan.</p>
  </article>
</div>

<!-- TAB PANE: TRANSFER PENGELOLA -->
<div id="paneTransfer" class="emp-tab-content" style="display: none;">
  <article class="emp-detail-card" style="text-align:center; padding: 40px; color:#64748b;">
    <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="1.5" style="margin-bottom:12px;"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
    <h3 style="margin-bottom:6px; color:#334155;">Transfer Pengelola Perusahaan</h3>
    <p style="margin:0; font-size:0.86rem;">Belum ada permintaan transfer kepemilikan atau pengelola akun perusahaan yang diajukan.</p>
  </article>
</div>

<!-- MODAL KONFIRMASI HAK AKSES FITUR KHUSUS -->
<div class="confirm-access-backdrop" id="modalConfirmFeatureAccess" onclick="if (event.target === this) closeAccessConfirmModal();">
  <div class="confirm-access-dialog" role="dialog" aria-modal="true" aria-labelledby="confirmAccessTitle">
    <div class="confirm-access-body">
      <div class="confirm-access-icon is-grant" id="confirmAccessIcon">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
        </svg>
      </div>
      <h3 class="confirm-access-title" id="confirmAccessTitle">Konfirmasi Perubahan Hak Akses</h3>
      <p class="confirm-access-desc" id="confirmAccessDesc"></p>
      <div class="confirm-access-note" id="confirmAccessNote">
        Perubahan status hak akses akan langsung berlaku dan dicatat ke dalam <strong>Audit Log</strong> beserta identitas admin dan stempel waktu.
      </div>
    </div>
    <div class="confirm-access-footer">
      <button type="button" class="btn-confirm-cancel" id="btnConfirmAccessCancel" onclick="closeAccessConfirmModal()">Batalkan</button>
      <button type="button" class="btn-confirm-submit is-grant" id="btnConfirmAccessSubmit" onclick="confirmAccessModalSubmit()">Konfirmasi</button>
    </div>
  </div>
</div>

<script>
function switchEmpTab(tabKey, linkEl) {
  document.querySelectorAll('.emp-subtab').forEach(t => t.classList.remove('active'));
  document.querySelectorAll('.emp-tab-content').forEach(p => p.style.display = 'none');

  linkEl.classList.add('active');
  const targetPane = document.getElementById('pane' + tabKey.charAt(0).toUpperCase() + tabKey.slice(1));
  if (targetPane) {
    targetPane.style.display = 'block';
  }
}

function updateDetailAccessUI(active) {
  const statusBadge = document.getElementById('statusAccessBadge');
  const heroBadge = document.getElementById('heroAccessBadge');
  const statusText = document.getElementById('accessStatusText');

  if (active) {
    if (statusBadge) {
      statusBadge.className = 'pill-badge green';
      statusBadge.textContent = 'Akses Aktif';
    }
    if (heroBadge) {
      heroBadge.className = 'pill-badge green';
      heroBadge.innerHTML = '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg> Kualifikasi Khusus: Aktif';
    }
    if (statusText) {
      statusText.textContent = 'Perusahaan diizinkan menambah kualifikasi khusus lowongan.';
    }
  } else {
    if (statusBadge) {
      statusBadge.className = 'pill-badge gray';
      statusBadge.textContent = 'Standar';
    }
    if (heroBadge) {
      heroBadge.className = 'pill-badge gray';
      heroBadge.innerHTML = '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg> Fitur Standar';
    }
    if (statusText) {
      statusText.textContent = 'Perusahaan menggunakan formulir lowongan standar.';
    }
  }
}

function showDetailToast(msg, isSuccess = true) {
  let toast = document.getElementById('empDetailToastNotification');
  if (!toast) {
    toast = document.createElement('div');
    toast.id = 'empDetailToastNotification';
    toast.style.cssText = 'position:fixed; bottom:24px; right:24px; background:#0f172a; color:#fff; padding:12px 18px; border-radius:10px; font-size:0.84rem; font-weight:600; box-shadow:0 10px 25px rgba(0,0,0,0.25); display:none; align-items:center; gap:10px; z-index:9999; animation:fadeIn 0.2s ease;';
    toast.innerHTML = '<span id="detailToastIcon" style="font-size:1.1rem; line-height:1;">✓</span><span id="detailToastMsg"></span>';
    document.body.appendChild(toast);
  }
  const msgEl = document.getElementById('detailToastMsg');
  const iconEl = document.getElementById('detailToastIcon');
  if (msgEl) msgEl.innerText = msg;
  if (iconEl) {
    iconEl.innerText = isSuccess ? '✓' : '⚠️';
    iconEl.style.color = isSuccess ? '#4ade80' : '#f87171';
  }
  toast.style.display = 'flex';
  clearTimeout(toast._timeout);
  toast._timeout = setTimeout(() => {
    toast.style.display = 'none';
  }, 3500);
}

let pendingAccessToggle = null;

function openAccessConfirmModal(targetAccess, checkbox) {
  const modal = document.getElementById('modalConfirmFeatureAccess');
  const iconEl = document.getElementById('confirmAccessIcon');
  const titleEl = document.getElementById('confirmAccessTitle');
  const descEl = document.getElementById('confirmAccessDesc');
  const submitBtn = document.getElementById('btnConfirmAccessSubmit');
  const employerName = <?php echo json_encode((string)$employer['name'], JSON_UNESCAPED_UNICODE); ?>;

  if (!modal || !descEl || !submitBtn) return;

  pendingAccessToggle = { targetAccess: !!targetAccess, checkbox: checkbox };

  descEl.textContent = '';
  const prefix = document.createTextNode(
    targetAccess
      ? 'Apakah Anda yakin ingin memberikan hak akses fitur "Wajibkan Kualifikasi Khusus" kepada '
      : 'Apakah Anda yakin ingin mencabut hak akses fitur "Wajibkan Kualifikasi Khusus" dari '
  );
  const strongName = document.createElement('strong');
  strongName.textContent = employerName;
  const suffix = document.createTextNode(
    targetAccess
      ? '? Perusahaan akan dapat menambahkan maksimal 10 kualifikasi khusus pada lowongan proyek (dikecualikan dari proses Fiktif Positif).'
      : '? Perusahaan akan dikembalikan ke formulir lowongan standar dan tidak lagi dapat menambahkan kualifikasi khusus baru.'
  );
  descEl.appendChild(prefix);
  descEl.appendChild(strongName);
  descEl.appendChild(suffix);

  if (targetAccess) {
    if (iconEl) {
      iconEl.className = 'confirm-access-icon is-grant';
      iconEl.innerHTML = '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>';
    }
    if (titleEl) titleEl.textContent = 'Aktifkan Hak Akses Fitur Khusus?';
    submitBtn.className = 'btn-confirm-submit is-grant';
    submitBtn.textContent = 'Ya, Aktifkan Akses';
  } else {
    if (iconEl) {
      iconEl.className = 'confirm-access-icon is-revoke';
      iconEl.innerHTML = '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>';
    }
    if (titleEl) titleEl.textContent = 'Cabut Hak Akses Fitur Khusus?';
    submitBtn.className = 'btn-confirm-submit is-revoke';
    submitBtn.textContent = 'Ya, Cabut Akses';
  }

  submitBtn.disabled = false;
  modal.classList.add('show');
}

function closeAccessConfirmModal() {
  const modal = document.getElementById('modalConfirmFeatureAccess');
  if (modal) modal.classList.remove('show');
  pendingAccessToggle = null;
}

document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') {
    const modal = document.getElementById('modalConfirmFeatureAccess');
    if (modal && modal.classList.contains('show')) {
      closeAccessConfirmModal();
    }
  }
});

function handleDetailAccessToggle(checkbox) {
  const targetAccess = checkbox.checked;
  // Revert toggle visually until admin confirms
  checkbox.checked = !targetAccess;
  openAccessConfirmModal(targetAccess, checkbox);
}

function confirmAccessModalSubmit() {
  if (!pendingAccessToggle) return;
  const { targetAccess, checkbox } = pendingAccessToggle;
  const employerName = <?php echo json_encode((string)$employer['name'], JSON_UNESCAPED_UNICODE); ?>;
  const submitBtn = document.getElementById('btnConfirmAccessSubmit');
  const cancelBtn = document.getElementById('btnConfirmAccessCancel');

  if (submitBtn) {
    submitBtn.disabled = true;
    submitBtn.textContent = 'Menyimpan...';
  }
  if (cancelBtn) cancelBtn.disabled = true;

  // Apply confirmed visual state immediately
  checkbox.checked = targetAccess;
  updateDetailAccessUI(targetAccess);

  // Send AJAX request
  const formData = new FormData();
  formData.append('action', 'toggle_employer_special_access');
  formData.append('employer_name', employerName);
  if (targetAccess) {
    formData.append('has_access', '1');
  }
  formData.append('is_ajax', '1');

  fetch('admin-employer-detail.php?id=<?php echo urlencode($empId); ?>', {
    method: 'POST',
    body: formData
  })
  .then(res => res.json())
  .then(data => {
    if (cancelBtn) cancelBtn.disabled = false;
    closeAccessConfirmModal();
    if (data && data.ok) {
      if (data.log_entry) {
        prependDetailAuditLog(data.log_entry);
      }
      showDetailToast(data.flash || 'Status hak akses fitur berhasil diperbarui.', true);
    } else {
      checkbox.checked = !targetAccess;
      updateDetailAccessUI(!targetAccess);
      showDetailToast(data && data.flash ? data.flash : 'Gagal memperbarui status hak akses.', false);
    }
  })
  .catch(err => {
    console.error('Toggle error:', err);
    if (cancelBtn) cancelBtn.disabled = false;
    closeAccessConfirmModal();
    checkbox.checked = !targetAccess;
    updateDetailAccessUI(!targetAccess);
    showDetailToast('Koneksi terputus saat memperbarui status hak akses.', false);
  });
}

function prependDetailAuditLog(log) {
  const timeline = document.getElementById('detailAuditTimeline');
  if (!timeline) return;

  const isGrant = (log.action || '') === 'grant';
  const item = document.createElement('div');
  item.className = 'audit-timeline-item';
  item.style.animation = 'fadeIn 0.3s ease';
  item.innerHTML = `
    <div class="audit-timeline-dot ${isGrant ? 'is-grant' : 'is-revoke'}"></div>
    <div class="audit-time">${log.timestamp || 'Baru saja'}</div>
    <div class="audit-desc">${log.action_label || (isGrant ? 'Akses Diberikan' : 'Akses Dicabut')}</div>
    <div class="audit-sub">${log.detail || ''} &bull; <em>${log.admin_name || 'Admin KarirHub'}</em></div>
  `;
  timeline.insertBefore(item, timeline.firstChild);
}
</script>

<?php require __DIR__ . '/includes/admin-layout-end.php'; ?>
