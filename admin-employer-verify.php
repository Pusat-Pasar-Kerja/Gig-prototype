<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/admin-auth.php';
require_once __DIR__ . '/includes/admin-store.php';
require_once __DIR__ . '/includes/feature-access.php';
require_once __DIR__ . '/includes/project-vacancies.php';

$empId = trim((string)($_GET['id'] ?? $_GET['name'] ?? '01a22a8d'));
$flash = (string)($_GET['msg'] ?? '');
$flashType = (string)($_GET['type'] ?? 'success');

// Handle Decision Submission (Approve / Reject / Revision & Special Feature Access)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'submit_employer_verification_decision') {
        $targetId = trim((string)($_POST['employer_id'] ?? $empId));
        $targetEmpName = trim((string)($_POST['employer_name'] ?? ''));
        $decision = trim((string)($_POST['decision'] ?? 'approve'));
        $adminNote = trim((string)($_POST['admin_note'] ?? ''));
        $grantSpecialAccess = !empty($_POST['grant_special_access']);

        // 1. Process non-compliance reasons
        if (!empty($_POST['compliance_reasons']) && is_array($_POST['compliance_reasons'])) {
            $compList = array_filter(array_map('trim', $_POST['compliance_reasons']));
            if (!empty($compList)) {
                $compStr = 'Ketidakpatuhan: ' . implode(', ', $compList);
                $adminNote = ($adminNote !== '') ? ($compStr . '. ' . $adminNote) : $compStr;
            }
        }

        // 2. Map decision to status
        $newStatus = 'terverifikasi';
        if ($decision === 'reject') {
            $newStatus = 'ditolak';
            $flash = "Pengajuan verifikasi pemberi kerja \"{$targetEmpName}\" telah ditolak.";
            $flashType = 'error';
        } elseif ($decision === 'revision') {
            $newStatus = 'perlu_revisi';
            $flash = "Pengajuan pemberi kerja \"{$targetEmpName}\" dikembalikan untuk perbaikan/revisi data.";
            $flashType = 'success';
        } else {
            $newStatus = 'terverifikasi';
            $flash = "Pemberi kerja \"{$targetEmpName}\" berhasil diverifikasi dan disetujui.";
            $flashType = 'success';
        }

        // Update verification status in directory and session
        gig_employer_set_verification_status($targetId, $newStatus, $adminNote, 'Admin KarirHub');

        // 3. Process feature access choice ("and/or give access to the feature")
        if ($grantSpecialAccess) {
            gig_employer_set_special_req_access($targetEmpName, true, 'Admin KarirHub');
            $flash .= " Izin akses fitur Kualifikasi Khusus juga berhasil diaktifkan.";
        } else {
            // Keep or set standard
            gig_employer_set_special_req_access($targetEmpName, false, 'Admin KarirHub');
        }

        header('Location: admin-employer-verify.php?id=' . urlencode($targetId) . '&msg=' . urlencode($flash) . '&type=' . urlencode($flashType));
        exit;
    }
}

// Load Employer Details
$employer = gig_get_employer_detail($empId);
if ($employer === null) {
    $allEmp = gig_get_all_employers_with_access();
    $employer = $allEmp[0] ?? [
        'id'           => '01a22a8d',
        'name'         => 'PT Karawang Prima Sejahtera Steel',
        'industry'     => 'Manufaktur & Baja',
        'email'        => 'yinni7710@126.com',
        'phone'        => '0267601517',
        'nib'          => '-',
        'pic'          => 'FIAN HERIYANTO',
        'pic_email'    => 'mekar6288@gmail.com',
        'location'     => 'Tamanmekar, Pangkalan, Kab. Karawang, Jawa Barat',
        'address'      => 'Kp. Kereteg Desa Tamanmekar, Kel. Tamanmekar, Kec. Pangkalan, Kab. Karawang, Prov. Jawa Barat',
        'status'       => 'dikirim',
        'status_label' => 'Dikirim',
    ];
}

$employerName = (string)($employer['name'] ?? 'PT Karawang Prima Sejahtera Steel');
$hasAccess = gig_employer_has_special_req_access($employerName);
$statusKey = strtolower((string)($employer['status'] ?? 'dikirim'));
$isVerified = ($statusKey === 'terverifikasi');
$isRejected = ($statusKey === 'ditolak');
$isRevision = ($statusKey === 'perlu_revisi');

// OSS Comparison Data Resolution
$hasNIB = !empty($employer['nib']) && trim((string)$employer['nib']) !== '-';
$isWlkpRegistered = !isset($employer['nib_registered_wlkp']) || !empty($employer['nib_registered_wlkp']);

$empProvince = (string)($employer['province'] ?? 'Jawa Barat');
$empCity = (string)($employer['city'] ?? 'Kab. Karawang');
$empDistrict = (string)($employer['district'] ?? 'Pangkalan');
$empVillage = (string)($employer['village'] ?? 'Tamanmekar');
$empPostal = (string)($employer['postal_code'] ?? '41362');
$empWebsite = (string)($employer['website'] ?? '-');
$empDesc = (string)($employer['description'] ?? 'ADALAH PERUSAHAAN YANG BERGERAK DI BIDANG INDUSTRI BAJA');

// Audit logs
$auditLogs = gig_feature_audit_get_logs($employerName, 20);

$pageTitle = 'Verifikasi Pemberi Kerja #' . htmlspecialchars((string)$employer['id']) . ' - ' . htmlspecialchars($employerName);
$adminTab = 'verification';
$breadcrumbLinks = [
    ['label' => 'Beranda', 'url' => 'karirhub-home.php'],
    ['label' => 'Verifikasi Pemberi Kerja', 'url' => 'dashboard-admin.php?tab=verification'],
    ['label' => '#' . $employer['id'], 'url' => ''],
];

require __DIR__ . '/includes/admin-layout-start.php';
?>

<style>
/* Verification Details Styles matching KarirHub Images 1, 2, 3, 4 */
.verify-container {
  max-width: 1280px;
  margin: 0 auto;
  padding: 18px 24px 60px;
}

.back-link-btn {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  font-size: 0.86rem;
  font-weight: 700;
  color: #334155;
  text-decoration: none;
  margin-bottom: 16px;
  transition: color 0.15s ease;
}
.back-link-btn:hover {
  color: #0284c7;
}

/* HERO SECTION */
.verify-hero-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 14px;
  padding: 22px 26px;
  margin-bottom: 22px;
  box-shadow: 0 1px 3px rgba(0,0,0,0.03);
}

.verify-hero-top {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 20px;
  flex-wrap: wrap;
}

.verify-hero-left {
  display: flex;
  align-items: flex-start;
  gap: 16px;
  flex: 1;
}

.verify-logo-box {
  width: 52px;
  height: 52px;
  border-radius: 12px;
  background: #f1f5f9;
  border: 1px solid #e2e8f0;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  padding: 4px;
  text-align: center;
}
.verify-logo-box svg {
  color: #0284c7;
}
.verify-logo-box span {
  font-size: 0.58rem;
  font-weight: 800;
  color: #1e3a8a;
  line-height: 1.1;
  text-transform: uppercase;
  margin-top: 2px;
}

.verify-kicker {
  font-size: 0.72rem;
  font-weight: 800;
  text-transform: uppercase;
  color: #64748b;
  letter-spacing: 0.04em;
  margin-bottom: 4px;
}

.verify-title {
  font-size: 1.45rem;
  font-weight: 700;
  color: #0f172a;
  margin: 0 0 8px 0;
  line-height: 1.25;
}

.verify-badges-row {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}

.pill-badge {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 3px 10px;
  border-radius: 9999px;
  font-size: 0.76rem;
  font-weight: 700;
}
.pill-badge.blue {
  background: #e0f2fe;
  color: #0284c7;
  border: 1px solid #bae6fd;
}
.pill-badge.green {
  background: #ecfdf5;
  color: #059669;
  border: 1px solid #a7f3d0;
}
.pill-badge.red {
  background: #fef2f2;
  color: #dc2626;
  border: 1px solid #fecaca;
}
.pill-badge.orange {
  background: #fffbeb;
  color: #d97706;
  border: 1px solid #fde68a;
}
.pill-badge.gray {
  background: #f1f5f9;
  color: #475569;
  border: 1px solid #e2e8f0;
}
.pill-dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: currentColor;
}

/* ACTION BUTTON */
.btn-ambil-pengajuan {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 9px 18px;
  border-radius: 10px;
  border: 1.5px solid #0284c7;
  background: #ffffff;
  color: #0284c7;
  font-size: 0.88rem;
  font-weight: 700;
  cursor: pointer;
  transition: all 0.16s ease;
  box-shadow: 0 1px 2px rgba(2, 132, 199, 0.05);
}
.btn-ambil-pengajuan:hover {
  background: #f0f9ff;
  border-color: #0369a1;
  color: #0369a1;
}

/* META BAR */
.verify-meta-bar {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 20px;
  margin-top: 20px;
  padding-top: 18px;
  border-top: 1px solid #f1f5f9;
}
.verify-meta-item .label {
  font-size: 0.74rem;
  color: #64748b;
  font-weight: 600;
  margin-bottom: 3px;
}
.verify-meta-item .val {
  font-size: 0.88rem;
  color: #0f172a;
  font-weight: 700;
}

/* MAIN TWO-COLUMN GRID */
.verify-main-grid {
  display: grid;
  grid-template-columns: 1fr 360px;
  gap: 22px;
}
@media (max-width: 1024px) {
  .verify-main-grid {
    grid-template-columns: 1fr;
  }
}

.verify-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 14px;
  padding: 20px 22px;
  margin-bottom: 20px;
  box-shadow: 0 1px 3px rgba(0,0,0,0.02);
}
.verify-card h3 {
  font-size: 0.96rem;
  font-weight: 700;
  color: #0f172a;
  margin: 0 0 16px 0;
}

/* SUMMARY STATS GRID */
.verify-stat-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 16px;
}
.verify-stat-item {
  display: flex;
  align-items: center;
  gap: 12px;
}
.verify-stat-icon {
  width: 38px;
  height: 38px;
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}
.verify-stat-icon.blue { background: #e0f2fe; color: #0284c7; }
.verify-stat-icon.orange { background: #fef3c7; color: #d97706; }
.verify-stat-icon.green { background: #dcfce7; color: #16a34a; }

.verify-stat-label {
  font-size: 0.74rem;
  color: #64748b;
  font-weight: 600;
}
.verify-stat-value {
  font-size: 0.88rem;
  color: #0f172a;
  font-weight: 700;
  margin-top: 1px;
}

/* OSS COMPARISON SECTION */
.oss-header-row {
  margin-bottom: 12px;
}
.oss-subtitle {
  font-size: 0.78rem;
  color: #64748b;
  margin-top: 3px;
}

.wlkp-warning-text {
  color: #ef4444;
  font-size: 0.82rem;
  font-weight: 600;
  margin-bottom: 14px;
  line-height: 1.4;
}

.oss-table-container {
  overflow-x: auto;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
}
.oss-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.82rem;
  text-align: left;
}
.oss-table th {
  background: #f8fafc;
  padding: 10px 14px;
  font-weight: 700;
  color: #475569;
  border-bottom: 1px solid #e2e8f0;
}
.oss-table td {
  padding: 12px 14px;
  border-bottom: 1px solid #f1f5f9;
  color: #0f172a;
  vertical-align: middle;
}
.oss-table tr:last-child td {
  border-bottom: none;
}
.oss-var-name {
  font-weight: 700;
  color: #334155;
  width: 140px;
}
.oss-badge-missing {
  display: inline-block;
  background: #f1f5f9;
  color: #475569;
  font-size: 0.74rem;
  font-weight: 700;
  padding: 3px 10px;
  border-radius: 6px;
  white-space: nowrap;
}
.oss-badge-ok {
  display: inline-block;
  background: #ecfdf5;
  color: #059669;
  font-size: 0.74rem;
  font-weight: 700;
  padding: 3px 10px;
  border-radius: 6px;
  white-space: nowrap;
}

/* INFORMASI PEMBERI KERJA DETAIL */
.emp-info-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 16px;
}
.link-detail-emp {
  font-size: 0.82rem;
  color: #0284c7;
  font-weight: 700;
  text-decoration: none;
  display: inline-flex;
  align-items: center;
  gap: 4px;
}
.link-detail-emp:hover {
  text-decoration: underline;
}

.emp-info-grid-2 {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 16px;
  margin-bottom: 14px;
}
.emp-meta-entry {
  display: flex;
  align-items: flex-start;
  gap: 8px;
  font-size: 0.82rem;
  color: #334155;
}
.emp-meta-entry svg {
  color: #94a3b8;
  flex-shrink: 0;
  margin-top: 2px;
}

/* MAP VIEW BOX */
.verify-map-box {
  position: relative;
  height: 200px;
  border-radius: 12px;
  overflow: hidden;
  border: 1px solid #e2e8f0;
  background: #f1f5f9;
  margin: 16px 0;
}
.verify-map-bg {
  width: 100%;
  height: 100%;
  background: linear-gradient(135deg, #e2e8f0 0%, #cbd5e1 100%);
  position: relative;
}
.verify-map-bg::before {
  content: "";
  position: absolute;
  inset: 0;
  background-image: 
    radial-gradient(#94a3b8 1px, transparent 1px),
    linear-gradient(to right, rgba(255,255,255,0.7) 1px, transparent 1px),
    linear-gradient(to bottom, rgba(255,255,255,0.7) 1px, transparent 1px);
  background-size: 24px 24px, 48px 48px, 48px 48px;
  opacity: 0.7;
}
.verify-map-pin {
  position: absolute;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -100%);
  z-index: 2;
  filter: drop-shadow(0 4px 6px rgba(0,0,0,0.3));
}
.verify-map-pin-pulse {
  position: absolute;
  top: 50%;
  left: 50%;
  width: 16px;
  height: 16px;
  background: rgba(239, 68, 68, 0.4);
  border-radius: 50%;
  transform: translate(-50%, -50%);
  animation: mapPulse 2s infinite ease-out;
}
@keyframes mapPulse {
  0% { transform: translate(-50%, -50%) scale(0.8); opacity: 1; }
  100% { transform: translate(-50%, -50%) scale(3.5); opacity: 0; }
}
.verify-map-tag {
  position: absolute;
  top: 40%;
  left: 54%;
  background: #ffffff;
  padding: 3px 8px;
  border-radius: 6px;
  font-size: 0.68rem;
  font-weight: 700;
  color: #334155;
  box-shadow: 0 2px 4px rgba(0,0,0,0.1);
  display: flex;
  align-items: center;
  gap: 4px;
}

/* RIGHT COLUMN WIDGETS */
.account-user-card {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px 14px;
  border: 1px solid #f1f5f9;
  background: #f8fafc;
  border-radius: 12px;
  margin-bottom: 12px;
}
.account-avatar {
  width: 44px;
  height: 44px;
  border-radius: 50%;
  background: #e2e8f0;
  color: #64748b;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

/* AUDIT LOG TIMELINE */
.audit-timeline {
  position: relative;
  padding-left: 20px;
}
.audit-timeline::before {
  content: "";
  position: absolute;
  top: 8px;
  bottom: 8px;
  left: 6px;
  width: 2px;
  background: #e2e8f0;
}
.audit-timeline-item {
  position: relative;
  padding-bottom: 18px;
}
.audit-timeline-item:last-child {
  padding-bottom: 0;
}
.audit-timeline-dot {
  position: absolute;
  left: -20px;
  top: 4px;
  width: 14px;
  height: 14px;
  border-radius: 50%;
  background: #cbd5e1;
  border: 2px solid #ffffff;
  box-shadow: 0 0 0 1px #e2e8f0;
}
.audit-timeline-dot.is-verified {
  background: #10b981;
}
.audit-timeline-dot.is-special {
  background: #0284c7;
}
.audit-time {
  font-size: 0.72rem;
  color: #94a3b8;
  font-weight: 600;
  margin-bottom: 2px;
}
.audit-desc {
  font-size: 0.82rem;
  color: #1e293b;
  font-weight: 600;
  line-height: 1.4;
}
.audit-sub {
  font-size: 0.72rem;
  color: #64748b;
  margin-top: 2px;
}

/* DECISION MODAL STYLES (MATCHING KARIRHUB SIDE SHEET DESIGN IN MEDIA 89affb3e) */
.modal-backdrop-verify {
  position: fixed;
  inset: 0;
  background: rgba(15, 23, 42, 0.45);
  backdrop-filter: blur(2px);
  display: none;
  justify-content: flex-end;
  align-items: stretch;
  z-index: 99999;
  padding: 16px 20px;
}
.modal-backdrop-verify.show {
  display: flex;
}
.modal-window-verify {
  background: #ffffff;
  border-radius: 20px;
  width: 100%;
  max-width: 550px;
  height: calc(100vh - 32px);
  max-height: calc(100vh - 32px);
  display: flex;
  flex-direction: column;
  box-shadow: -10px 20px 45px rgba(0, 0, 0, 0.25);
  animation: modalSlideInRight 0.25s cubic-bezier(0.16, 1, 0.3, 1);
  overflow: hidden;
}
@keyframes modalSlideInRight {
  0% { transform: translateX(40px); opacity: 0; }
  100% { transform: translateX(0); opacity: 1; }
}

.modal-form-verify {
  display: flex;
  flex-direction: column;
  flex: 1;
  height: 100%;
  min-height: 0;
  overflow: hidden;
  margin: 0;
}

.modal-head-verify {
  padding: 24px 28px 16px;
  border-bottom: 1px solid #f1f5f9;
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
  flex-shrink: 0;
}
.modal-title-verify {
  font-size: 1.2rem;
  font-weight: 700;
  color: #0f172a;
}
.modal-sub-verify {
  font-size: 0.82rem;
  color: #64748b;
  margin-top: 4px;
  line-height: 1.45;
}
.modal-close-verify {
  background: transparent;
  border: none;
  font-size: 1.4rem;
  color: #94a3b8;
  cursor: pointer;
  padding: 0;
  line-height: 1;
}
.modal-close-verify:hover {
  color: #0f172a;
}

.modal-body-verify {
  padding: 20px 28px;
  overflow-y: auto;
  flex: 1;
  min-height: 0;
}

/* Non-compliance toggle list */
.verify-toggle-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 12px 16px;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  margin-bottom: 8px;
  cursor: pointer;
  user-select: none;
  transition: all 0.15s ease;
}
.verify-toggle-row:hover {
  border-color: #cbd5e1;
}
.verify-toggle-row.active {
  background: #ffffff;
  border-color: #cbd5e1;
}
.verify-toggle-label {
  font-size: 0.84rem;
  font-weight: 600;
  color: #1e293b;
}

/* Switch toggle styling */
.switch-box {
  width: 38px;
  height: 22px;
  background: #e2e8f0;
  border-radius: 9999px;
  position: relative;
  transition: background 0.2s ease;
}
.switch-box::after {
  content: "";
  position: absolute;
  top: 2px;
  left: 2px;
  width: 18px;
  height: 18px;
  border-radius: 50%;
  background: #ffffff;
  transition: transform 0.2s ease;
  box-shadow: 0 1px 3px rgba(0,0,0,0.15);
}
.verify-toggle-row.active .switch-box,
.switch-box.active {
  background: #00a2b9;
}
.verify-toggle-row.active .switch-box::after,
.switch-box.active::after {
  transform: translateX(16px);
}

/* Decision Radio Cards matching Image media_1795747623342_89affb3e */
.decision-card-option {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px 16px;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  background: #ffffff;
  margin-bottom: 8px;
  cursor: pointer;
  transition: all 0.15s ease;
  min-height: 48px;
}
.decision-card-option:hover {
  border-color: #cbd5e1;
}
.decision-card-option.selected {
  border-color: #00a2b9;
  box-shadow: 0 0 0 1px #00a2b9;
}
.decision-circle {
  width: 18px;
  height: 18px;
  border-radius: 50%;
  border: 1.5px solid #cbd5e1;
  display: flex;
  align-items: center;
  justify-content: center;
  background: #fff;
  flex-shrink: 0;
}
.decision-card-option.selected .decision-circle {
  border-color: #00a2b9;
  background: #ffffff;
}
.decision-card-option.selected .decision-circle::after {
  content: "";
  width: 9px;
  height: 9px;
  border-radius: 50%;
  background: #00a2b9;
}
.decision-icon {
  width: 20px;
  height: 20px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  color: #64748b;
}
.decision-card-option.selected .decision-icon {
  color: #0f172a;
}
.decision-label {
  font-size: 0.88rem;
  font-weight: 700;
  color: #0f172a;
}

/* SPECIAL FEATURE ACCESS CARD IN MODAL */
.feature-access-modal-card {
  background: #f8fafc;
  border: 1.5px solid #e2e8f0;
  border-radius: 12px;
  padding: 14px 16px;
  margin-top: 18px;
  margin-bottom: 14px;
}
.feature-access-modal-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 12px;
}

.modal-foot-verify {
  padding: 16px 28px;
  border-top: 1px solid #f1f5f9;
  background: #ffffff;
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 12px;
  flex-shrink: 0;
}
.btn-verify-cancel {
  padding: 10px 20px;
  border: 1px solid #e2e8f0;
  background: #ffffff;
  color: #0f172a;
  border-radius: 10px;
  font-size: 0.88rem;
  font-weight: 700;
  cursor: pointer;
  transition: background 0.15s ease;
}
.btn-verify-cancel:hover {
  background: #f8fafc;
}
.btn-verify-confirm {
  padding: 10px 24px;
  border: none;
  background: #00a2b9;
  color: #ffffff;
  border-radius: 10px;
  font-size: 0.88rem;
  font-weight: 700;
  cursor: pointer;
  transition: background 0.15s ease;
  box-shadow: 0 2px 6px rgba(0, 162, 185, 0.25);
}
.btn-verify-confirm:hover {
  background: #008fa4;
}
</style>

<div class="verify-container">
  <!-- BACK BUTTON -->
  <a href="admin-employer-detail.php?id=<?php echo urlencode((string)$employer['id']); ?>" class="back-link-btn">
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"/></svg>
    Kembali
  </a>

  <!-- FLASH ALERT -->
  <?php if ($flash !== ''): ?>
    <div class="flash <?php echo htmlspecialchars($flashType, ENT_QUOTES, 'UTF-8'); ?>">
      <?php echo htmlspecialchars($flash, ENT_QUOTES, 'UTF-8'); ?>
    </div>
  <?php endif; ?>

  <!-- HERO SECTION -->
  <article class="verify-hero-card">
    <div class="verify-hero-top">
      <div class="verify-hero-left">
        <div class="verify-logo-box">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
          <span>KPSS</span>
        </div>
        <div>
          <div class="verify-kicker">DETAIL PENGAJUAN VERIFIKASI</div>
          <h1 class="verify-title"><?php echo htmlspecialchars($employerName, ENT_QUOTES, 'UTF-8'); ?></h1>
          <div class="verify-badges-row">
            <?php if ($isVerified): ?>
              <span class="pill-badge green"><span class="pill-dot"></span> Terverifikasi</span>
            <?php elseif ($isRejected): ?>
              <span class="pill-badge red"><span class="pill-dot"></span> Ditolak</span>
            <?php elseif ($isRevision): ?>
              <span class="pill-badge orange"><span class="pill-dot"></span> Perlu Revisi</span>
            <?php else: ?>
              <span class="pill-badge blue"><span class="pill-dot"></span> Dikirim</span>
            <?php endif; ?>

            <span class="pill-badge blue">
              <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
              <?php echo htmlspecialchars((string)($employer['sla_label'] ?? '3 hari lagi'), ENT_QUOTES, 'UTF-8'); ?>
            </span>

            <span class="pill-badge gray">Perusahaan</span>

            <?php if ($hasAccess): ?>
              <span class="pill-badge green">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                Kualifikasi Khusus: Aktif
              </span>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- AMBIL PENGAJUAN BUTTON -->
      <div>
        <button type="button" class="btn-ambil-pengajuan" onclick="openEmployerVerificationModal()">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
          Ambil Pengajuan
        </button>
      </div>
    </div>

    <!-- META BAR -->
    <div class="verify-meta-bar">
      <div class="verify-meta-item">
        <div class="label">Tanggal daftar</div>
        <div class="val"><?php echo htmlspecialchars((string)($employer['created_at'] ?? '30 November 2026, 10.44'), ENT_QUOTES, 'UTF-8'); ?></div>
      </div>
      <div class="verify-meta-item">
        <div class="label">Deadline verifikasi</div>
        <div class="val"><?php echo htmlspecialchars((string)($employer['deadline_at'] ?? '3 Desember 2026, 15.30'), ENT_QUOTES, 'UTF-8'); ?></div>
      </div>
      <div class="verify-meta-item">
        <div class="label">Pemeriksa</div>
        <div class="val"><?php echo htmlspecialchars((string)($employer['verifier_name'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></div>
      </div>
    </div>
  </article>

  <!-- MAIN TWO-COLUMN GRID -->
  <div class="verify-main-grid">
    <!-- LEFT COLUMN -->
    <div>
      <!-- RINGKASAN PENGAJUAN -->
      <article class="verify-card">
        <h3>Ringkasan Pengajuan</h3>
        <div class="verify-stat-grid">
          <div class="verify-stat-item">
            <div class="verify-stat-icon blue">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/></svg>
            </div>
            <div>
              <div class="verify-stat-label">Sumber Data</div>
              <div class="verify-stat-value"><?php echo htmlspecialchars((string)($employer['source_data'] ?? 'Registrasi Platform'), ENT_QUOTES, 'UTF-8'); ?></div>
            </div>
          </div>

          <div class="verify-stat-item">
            <div class="verify-stat-icon orange">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
            </div>
            <div>
              <div class="verify-stat-label">Tanggal Pengajuan</div>
              <div class="verify-stat-value"><?php echo htmlspecialchars((string)($employer['submission_date'] ?? '30 Nov 2026, 10:44'), ENT_QUOTES, 'UTF-8'); ?></div>
            </div>
          </div>
        </div>
      </article>

      <!-- INFORMASI PENUGASAN DAN VERIFIKATOR -->
      <article class="verify-card">
        <h3>Informasi Penugasan dan Verifikator</h3>
        <div class="verify-stat-grid">
          <div class="verify-stat-item">
            <div class="verify-stat-icon green">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
            </div>
            <div>
              <div class="verify-stat-label">Status Penugasan</div>
              <div class="verify-stat-value"><?php echo !empty($employer['verifier_name']) ? ('Ditugaskan ke ' . htmlspecialchars((string)$employer['verifier_name'])) : '-'; ?></div>
            </div>
          </div>

          <div class="verify-stat-item">
            <div class="verify-stat-icon orange">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
            </div>
            <div>
              <div class="verify-stat-label">Ditugaskan Pada</div>
              <div class="verify-stat-value"><?php echo !empty($employer['verified_at']) ? htmlspecialchars((string)$employer['verified_at']) : '-'; ?></div>
            </div>
          </div>
        </div>
      </article>

      <!-- PERBANDINGAN DATA PEMBERI KERJA DAN OSS -->
      <article class="verify-card">
        <div class="oss-header-row">
          <h3 style="margin-bottom:2px;">Perbandingan Data Pemberi Kerja dan OSS</h3>
          <div class="oss-subtitle">Data OSS diambil otomatis berdasarkan NIB perusahaan.</div>
        </div>

        <?php if (!$hasNIB || !$isWlkpRegistered): ?>
          <div class="wlkp-warning-text">Data pemberi kerja ini tidak dapat ditemukan karena NIB tidak terdaftar di WLKP</div>
        <?php endif; ?>

        <div class="oss-table-container">
          <table class="oss-table">
            <thead>
              <tr>
                <th style="width: 140px;">Variabel</th>
                <th>Data Pemberi Kerja</th>
                <th>Data OSS</th>
                <th style="width: 130px;">Status</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td class="oss-var-name">NIB</td>
                <td><?php echo htmlspecialchars((string)($employer['nib'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo $hasNIB ? htmlspecialchars((string)$employer['nib']) : '-'; ?></td>
                <td>
                  <?php if ($hasNIB && $isWlkpRegistered): ?>
                    <span class="oss-badge-ok">Sesuai</span>
                  <?php else: ?>
                    <span class="oss-badge-missing">Tidak Ditemukan</span>
                  <?php endif; ?>
                </td>
              </tr>
              <tr>
                <td class="oss-var-name">Email</td>
                <td><?php echo htmlspecialchars((string)($employer['email'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo ($hasNIB && $isWlkpRegistered) ? htmlspecialchars((string)$employer['email']) : '-'; ?></td>
                <td>
                  <?php if ($hasNIB && $isWlkpRegistered): ?>
                    <span class="oss-badge-ok">Sesuai</span>
                  <?php else: ?>
                    <span class="oss-badge-missing">Tidak Ditemukan</span>
                  <?php endif; ?>
                </td>
              </tr>
              <tr>
                <td class="oss-var-name">Telepon</td>
                <td><?php echo htmlspecialchars((string)($employer['phone'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo ($hasNIB && $isWlkpRegistered) ? htmlspecialchars((string)$employer['phone']) : '-'; ?></td>
                <td>
                  <?php if ($hasNIB && $isWlkpRegistered): ?>
                    <span class="oss-badge-ok">Sesuai</span>
                  <?php else: ?>
                    <span class="oss-badge-missing">Tidak Ditemukan</span>
                  <?php endif; ?>
                </td>
              </tr>
              <tr>
                <td class="oss-var-name">Alamat</td>
                <td><?php echo htmlspecialchars((string)($employer['address'] ?? ($employer['location'] ?? '-')), ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo ($hasNIB && $isWlkpRegistered) ? htmlspecialchars((string)$employer['address']) : '-'; ?></td>
                <td>
                  <?php if ($hasNIB && $isWlkpRegistered): ?>
                    <span class="oss-badge-ok">Sesuai</span>
                  <?php else: ?>
                    <span class="oss-badge-missing">Tidak Ditemukan</span>
                  <?php endif; ?>
                </td>
              </tr>
              <tr>
                <td class="oss-var-name">Provinsi</td>
                <td><?php echo htmlspecialchars($empProvince, ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo ($hasNIB && $isWlkpRegistered) ? htmlspecialchars($empProvince) : '-'; ?></td>
                <td>
                  <?php if ($hasNIB && $isWlkpRegistered): ?>
                    <span class="oss-badge-ok">Sesuai</span>
                  <?php else: ?>
                    <span class="oss-badge-missing">Tidak Ditemukan</span>
                  <?php endif; ?>
                </td>
              </tr>
              <tr>
                <td class="oss-var-name">Kota/Kabupaten</td>
                <td><?php echo htmlspecialchars($empCity, ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo ($hasNIB && $isWlkpRegistered) ? htmlspecialchars($empCity) : '-'; ?></td>
                <td>
                  <?php if ($hasNIB && $isWlkpRegistered): ?>
                    <span class="oss-badge-ok">Sesuai</span>
                  <?php else: ?>
                    <span class="oss-badge-missing">Tidak Ditemukan</span>
                  <?php endif; ?>
                </td>
              </tr>
              <tr>
                <td class="oss-var-name">Kecamatan</td>
                <td><?php echo htmlspecialchars($empDistrict, ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo ($hasNIB && $isWlkpRegistered) ? htmlspecialchars($empDistrict) : '-'; ?></td>
                <td>
                  <?php if ($hasNIB && $isWlkpRegistered): ?>
                    <span class="oss-badge-ok">Sesuai</span>
                  <?php else: ?>
                    <span class="oss-badge-missing">Tidak Ditemukan</span>
                  <?php endif; ?>
                </td>
              </tr>
              <tr>
                <td class="oss-var-name">Kelurahan/Desa</td>
                <td><?php echo htmlspecialchars($empVillage, ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo ($hasNIB && $isWlkpRegistered) ? htmlspecialchars($empVillage) : '-'; ?></td>
                <td>
                  <?php if ($hasNIB && $isWlkpRegistered): ?>
                    <span class="oss-badge-ok">Sesuai</span>
                  <?php else: ?>
                    <span class="oss-badge-missing">Tidak Ditemukan</span>
                  <?php endif; ?>
                </td>
              </tr>
              <tr>
                <td class="oss-var-name">Kode Pos</td>
                <td><?php echo htmlspecialchars($empPostal, ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo ($hasNIB && $isWlkpRegistered) ? htmlspecialchars($empPostal) : '-'; ?></td>
                <td>
                  <?php if ($hasNIB && $isWlkpRegistered): ?>
                    <span class="oss-badge-ok">Sesuai</span>
                  <?php else: ?>
                    <span class="oss-badge-missing">Tidak Ditemukan</span>
                  <?php endif; ?>
                </td>
              </tr>
              <tr>
                <td class="oss-var-name">Website</td>
                <td><?php echo htmlspecialchars($empWebsite, ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo ($hasNIB && $isWlkpRegistered) ? htmlspecialchars($empWebsite) : '-'; ?></td>
                <td>
                  <?php if ($hasNIB && $isWlkpRegistered): ?>
                    <span class="oss-badge-ok">Sesuai</span>
                  <?php else: ?>
                    <span class="oss-badge-missing">Tidak Ditemukan</span>
                  <?php endif; ?>
                </td>
              </tr>
              <tr>
                <td class="oss-var-name">Deskripsi</td>
                <td><?php echo htmlspecialchars($empDesc, ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo ($hasNIB && $isWlkpRegistered) ? htmlspecialchars($empDesc) : '-'; ?></td>
                <td>
                  <?php if ($hasNIB && $isWlkpRegistered): ?>
                    <span class="oss-badge-ok">Sesuai</span>
                  <?php else: ?>
                    <span class="oss-badge-missing">Tidak Ditemukan</span>
                  <?php endif; ?>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </article>

      <!-- INFORMASI PEMBERI KERJA DETAIL -->
      <article class="verify-card">
        <div class="emp-info-header">
          <h3 style="margin-bottom:0;">Informasi Pemberi Kerja</h3>
          <a href="admin-employer-detail.php?id=<?php echo urlencode((string)$employer['id']); ?>" class="link-detail-emp">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
            Lihat Detail Pemberi Kerja
          </a>
        </div>

        <div class="emp-info-grid-2">
          <div class="emp-meta-entry">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
            <div>
              <div style="font-size:0.74rem;color:#64748b;">Wilayah</div>
              <div style="font-weight:700;"><?php echo htmlspecialchars((string)($employer['location'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></div>
            </div>
          </div>

          <div class="emp-meta-entry">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
            <div>
              <div style="font-size:0.74rem;color:#64748b;">Email</div>
              <div style="font-weight:700;"><?php echo htmlspecialchars((string)($employer['email'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></div>
            </div>
          </div>

          <div class="emp-meta-entry">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
            <div>
              <div style="font-size:0.74rem;color:#64748b;">Telepon</div>
              <div style="font-weight:700;"><?php echo htmlspecialchars((string)($employer['phone'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></div>
            </div>
          </div>

          <div class="emp-meta-entry">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="4" y="2" width="16" height="20" rx="2" ry="2"/><line x1="9" y1="22" x2="9" y2="22.01"/><line x1="15" y1="22" x2="15.01" y2="22"/></svg>
            <div>
              <div style="font-size:0.74rem;color:#64748b;">Alamat</div>
              <div style="font-weight:700;"><?php echo htmlspecialchars((string)($employer['address'] ?? ($employer['location'] ?? '-')), ENT_QUOTES, 'UTF-8'); ?></div>
              <div style="font-size:0.74rem;color:#64748b;margin-top:2px;">Kode Pos: <?php echo htmlspecialchars($empPostal, ENT_QUOTES, 'UTF-8'); ?></div>
            </div>
          </div>
        </div>

        <!-- MAP PREVIEW BOX (IMAGE 4) -->
        <div class="verify-map-box">
          <div class="verify-map-bg"></div>
          <div class="verify-map-pin-pulse"></div>
          <div class="verify-map-pin">
            <svg width="34" height="34" viewBox="0 0 24 24" fill="#ef4444" stroke="#991b1b" stroke-width="1.5"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/></svg>
          </div>
          <div class="verify-map-tag">
            <svg width="12" height="12" viewBox="0 0 24 24" fill="#ef4444"><circle cx="12" cy="12" r="10"/></svg>
            <?php echo htmlspecialchars($empVillage); ?>, <?php echo htmlspecialchars($empDistrict); ?>
          </div>
        </div>

        <div>
          <div style="font-size:0.74rem;color:#64748b;font-weight:700;margin-bottom:3px;">Deskripsi</div>
          <div style="font-size:0.86rem;color:#334155;line-height:1.45;"><?php echo nl2br(htmlspecialchars($empDesc, ENT_QUOTES, 'UTF-8')); ?></div>
        </div>
      </article>
    </div>

    <!-- RIGHT COLUMN -->
    <div>
      <!-- AKUN PEMBERI KERJA -->
      <article class="verify-card">
        <h3>Akun Pemberi Kerja</h3>
        <div class="account-user-card">
          <div class="account-avatar">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
          </div>
          <div style="flex:1;">
            <div style="display:flex;align-items:center;gap:8px;">
              <strong style="font-size:0.9rem;color:#0f172a;"><?php echo htmlspecialchars((string)($employer['pic'] ?: $employer['name']), ENT_QUOTES, 'UTF-8'); ?></strong>
              <span class="pill-badge green" style="padding:1px 8px;font-size:0.68rem;">Aktif</span>
            </div>
            <div style="font-size:0.78rem;color:#64748b;margin-top:2px;">
              <?php echo htmlspecialchars((string)($employer['pic_email'] ?? $employer['email'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?>
            </div>
          </div>
        </div>
      </article>

      <!-- AKTIVITAS & AUDIT LOG -->
      <article class="verify-card">
        <h3>Aktivitas &amp; Audit Log</h3>
        <div class="audit-timeline" id="verifyAuditTimeline">
          <?php if (!empty($auditLogs)): ?>
            <?php foreach ($auditLogs as $log): 
              $isGrant = ($log['action'] ?? '') === 'grant' || ($log['action'] ?? '') === 'verify_approve';
            ?>
              <div class="audit-timeline-item">
                <div class="audit-timeline-dot <?php echo $isGrant ? 'is-verified' : 'is-special'; ?>"></div>
                <div class="audit-time"><?php echo htmlspecialchars((string)($log['timestamp'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
                <div class="audit-desc"><?php echo htmlspecialchars((string)($log['action_label'] ?? 'Aktivitas'), ENT_QUOTES, 'UTF-8'); ?></div>
                <div class="audit-sub"><?php echo htmlspecialchars((string)($log['detail'] ?? ''), ENT_QUOTES, 'UTF-8'); ?> &bull; <em><?php echo htmlspecialchars((string)($log['admin_name'] ?? 'Admin'), ENT_QUOTES, 'UTF-8'); ?></em></div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>

          <!-- DEFAULT BASE EVENTS MATCHING IMAGE 2 -->
          <div class="audit-timeline-item">
            <div class="audit-timeline-dot"></div>
            <div class="audit-time">30 Nov 2026, 10:44</div>
            <div class="audit-desc"><?php echo htmlspecialchars((string)($employer['pic'] ?: 'Petugas')); ?> - Mengirim Data: Membuat &rarr; Dikirim</div>
            <div class="audit-sub">Pengajuan berkas registrasi pemberi kerja &bull; <em>Platform</em></div>
          </div>

          <div class="audit-timeline-item">
            <div class="audit-timeline-dot"></div>
            <div class="audit-time">30 Nov 2026, 10:44</div>
            <div class="audit-desc">Data pemberi kerja dikirim untuk verifikasi.</div>
            <div class="audit-sub">Menunggu verifikasi admin pusat &bull; <em>Sistem</em></div>
          </div>

          <div class="audit-timeline-item">
            <div class="audit-timeline-dot"></div>
            <div class="audit-time">30 Nov 2026, 10:44</div>
            <div class="audit-desc">Pemberi kerja mendaftar di platform.</div>
            <div class="audit-sub">Akun registrasi baru &bull; <em>Platform</em></div>
          </div>
        </div>
      </article>
    </div>
  </div>
</div>

<!-- DECISION MODAL (AMBIL KEPUTUSAN VERIFIKASI) -->
<div id="modalEmployerDecision" class="modal-backdrop-verify" onclick="if(event.target===this)closeEmployerVerificationModal()">
  <div class="modal-window-verify" onclick="event.stopPropagation()">
    <div class="modal-head-verify">
      <div>
        <div class="modal-title-verify">Ambil Keputusan Verifikasi</div>
        <div class="modal-sub-verify">Pilih keputusan untuk pemberi kerja ini. Pastikan Anda telah memeriksa seluruh data profil dan legalitas perusahaan dengan seksama.</div>
      </div>
      <button type="button" class="modal-close-verify" onclick="closeEmployerVerificationModal()" aria-label="Tutup">&times;</button>
    </div>

    <form method="POST" action="admin-employer-verify.php?id=<?php echo urlencode((string)$employer['id']); ?>" class="modal-form-verify">
      <input type="hidden" name="action" value="submit_employer_verification_decision" />
      <input type="hidden" name="employer_id" value="<?php echo htmlspecialchars((string)$employer['id'], ENT_QUOTES, 'UTF-8'); ?>" />
      <input type="hidden" name="employer_name" value="<?php echo htmlspecialchars($employerName, ENT_QUOTES, 'UTF-8'); ?>" />
      <input type="hidden" name="decision" id="inputDecisionChoice" value="approve" />

      <div class="modal-body-verify">
        <!-- 1. KETIDAKPATUHAN (TOGGLES) -->
        <div style="margin-bottom: 18px;">
          <div style="font-size:0.86rem;font-weight:700;color:#0f172a;margin-bottom:8px;">Ketidakpatuhan</div>
          <div class="verify-toggle-row" onclick="toggleComplianceRow(this)">
            <span class="verify-toggle-label">Data tidak lengkap</span>
            <div class="switch-box"></div>
            <input type="checkbox" name="compliance_reasons[]" value="Data tidak lengkap" style="display:none;" />
          </div>

          <div class="verify-toggle-row" onclick="toggleComplianceRow(this)">
            <span class="verify-toggle-label">Tidak sesuai substansi</span>
            <div class="switch-box"></div>
            <input type="checkbox" name="compliance_reasons[]" value="Tidak sesuai substansi" style="display:none;" />
          </div>

          <div class="verify-toggle-row" onclick="toggleComplianceRow(this)">
            <span class="verify-toggle-label">Tidak sesuai dengan aturan</span>
            <div class="switch-box"></div>
            <input type="checkbox" name="compliance_reasons[]" value="Tidak sesuai dengan aturan" style="display:none;" />
          </div>

          <div class="verify-toggle-row" onclick="toggleComplianceRow(this)">
            <span class="verify-toggle-label">Tidak sesuai dengan aturan anti diskriminasi</span>
            <div class="switch-box"></div>
            <input type="checkbox" name="compliance_reasons[]" value="Tidak sesuai dengan aturan anti diskriminasi" style="display:none;" />
          </div>
        </div>

        <!-- 2. KEPUTUSAN (MATCHING KARIRHUB IMAGE media_1795747623342_89affb3e) -->
        <div style="margin-top: 18px; margin-bottom: 18px;">
          <div style="display:flex; align-items:center; gap:10px; margin-bottom:12px;">
            <div style="width:36px; height:36px; border-radius:10px; background:#e0f2fe; color:#0284c7; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="m14 13 5 5m-4-2 3 3m-7-7 2.5-2.5a2.121 2.121 0 0 1 3 3L14 13Zm-5 5 1.5 1.5M3 21l3-3m0 0L3.5 15.5l5.5-5.5 2.5 2.5L6 18Z"></path>
              </svg>
            </div>
            <div>
              <div style="font-size:0.92rem; font-weight:700; color:#0f172a;">Keputusan</div>
              <div style="font-size:0.75rem; color:#64748b;">Tentukan keputusan sebelum memverifikasi pemberi kerja ini</div>
            </div>
          </div>

          <div class="decision-card-option selected" id="optApprove" onclick="selectDecisionOpt('approve')">
            <div class="decision-circle"></div>
            <div class="decision-icon">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="16 10 11 15 8 12"></polyline></svg>
            </div>
            <span class="decision-label">Setujui</span>
          </div>

          <div class="decision-card-option" id="optReject" onclick="selectDecisionOpt('reject')">
            <div class="decision-circle"></div>
            <div class="decision-icon">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
            </div>
            <span class="decision-label">Tolak</span>
          </div>

          <div class="decision-card-option" id="optRevision" onclick="selectDecisionOpt('revision')">
            <div class="decision-circle"></div>
            <div class="decision-icon">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg>
            </div>
            <span class="decision-label">Revisi</span>
          </div>
        </div>

        <!-- 3. HAK AKSES FITUR KHUSUS (AS REQUESTED) -->
        <div class="feature-access-modal-card">
          <div class="feature-access-modal-head">
            <div>
              <div style="display:flex;align-items:center;gap:6px;margin-bottom:2px;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#0284c7" stroke-width="2.5"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                <strong style="font-size:0.88rem;color:#0f172a;">Hak Akses Fitur Kualifikasi Khusus</strong>
              </div>
              <div style="font-size:0.76rem;color:#64748b;line-height:1.4;">
                Berikan hak kepada perusahaan ini untuk mewajibkan kualifikasi khusus (sertifikasi, portofolio resmi, &amp; dokumen) saat membuka lowongan proyek.
              </div>
            </div>

            <label class="switch-toggle-label" style="display:inline-flex;align-items:center;cursor:pointer;margin:0;">
              <input type="checkbox" name="grant_special_access" value="1" id="chkModalGrantAccess" <?php echo $hasAccess ? 'checked' : ''; ?> style="display:none;" onchange="updateModalAccessBadge(this.checked)" />
              <div class="switch-box" id="modalAccessSwitchBox" style="<?php echo $hasAccess ? 'background:#0284c7;' : ''; ?>"></div>
            </label>
          </div>
          <div style="margin-top:8px;display:flex;align-items:center;justify-content:space-between;">
            <span style="font-size:0.72rem;color:#64748b;">Status Hak Akses Lowongan Proyek:</span>
            <span class="pill-badge <?php echo $hasAccess ? 'green' : 'gray'; ?>" id="modalAccessBadge">
              <?php echo $hasAccess ? 'Akses Aktif' : 'Fitur Standar'; ?>
            </span>
          </div>
        </div>

        <!-- 4. CATATAN ADMIN -->
        <div>
          <label style="display:block;font-size:0.84rem;font-weight:700;color:#0f172a;margin-bottom:4px;">Catatan Admin</label>
          <textarea name="admin_note" id="verifyAdminNote" rows="3" placeholder="Masukkan catatan hasil pemeriksaan data legalitas pemberi kerja..." style="width:100%;padding:10px 12px;border:1px solid #cbd5e1;border-radius:10px;font-size:0.84rem;font-family:inherit;resize:vertical;"></textarea>
        </div>
      </div>

      <div class="modal-foot-verify">
        <button type="button" class="btn-verify-cancel" onclick="closeEmployerVerificationModal()">Batalkan</button>
        <button type="submit" id="btnVerifySubmit" class="btn-verify-confirm">Konfirmasi</button>
      </div>
    </form>
  </div>
</div>

<script>
function openEmployerVerificationModal() {
  const modal = document.getElementById('modalEmployerDecision');
  if (!modal) return;
  modal.classList.add('show');
}

function closeEmployerVerificationModal() {
  const modal = document.getElementById('modalEmployerDecision');
  if (!modal) return;
  modal.classList.remove('show');
}

function toggleComplianceRow(rowEl) {
  const cb = rowEl.querySelector('input[type="checkbox"]');
  if (!cb) return;
  cb.checked = !cb.checked;
  if (cb.checked) {
    rowEl.classList.add('active');
  } else {
    rowEl.classList.remove('active');
  }

  // Update notes automatically
  const activeToggles = Array.from(document.querySelectorAll('.verify-toggle-row input[type="checkbox"]:checked'));
  const noteEl = document.getElementById('verifyAdminNote');
  if (activeToggles.length > 0) {
    selectDecisionOpt('revision');
    const reasons = activeToggles.map(c => c.value).join(', ');
    if (noteEl && (noteEl.value.trim() === '' || noteEl.value.startsWith('Ketidakpatuhan:'))) {
      noteEl.value = 'Ketidakpatuhan: ' + reasons + '.';
    }
  }
}

function selectDecisionOpt(choice) {
  const hiddenInput = document.getElementById('inputDecisionChoice');
  if (hiddenInput) hiddenInput.value = choice;
  document.querySelectorAll('.decision-card-option').forEach(el => el.classList.remove('selected'));

  const submitBtn = document.getElementById('btnVerifySubmit');
  if (choice === 'approve') {
    document.getElementById('optApprove')?.classList.add('selected');
  } else if (choice === 'reject') {
    document.getElementById('optReject')?.classList.add('selected');
  } else if (choice === 'revision') {
    document.getElementById('optRevision')?.classList.add('selected');
  }
  if (submitBtn) {
    submitBtn.innerText = 'Konfirmasi';
    submitBtn.style.background = '#00a2b9';
  }
}

function updateModalAccessBadge(isChecked) {
  const badge = document.getElementById('modalAccessBadge');
  const box = document.getElementById('modalAccessSwitchBox');
  if (isChecked) {
    if (badge) {
      badge.className = 'pill-badge green';
      badge.textContent = 'Akses Aktif';
    }
    if (box) {
      box.classList.add('active');
    }
  } else {
    if (badge) {
      badge.className = 'pill-badge gray';
      badge.textContent = 'Fitur Standar';
    }
    if (box) {
      box.classList.remove('active');
    }
  }
}
</script>

<?php require __DIR__ . '/includes/admin-layout-end.php'; ?>
