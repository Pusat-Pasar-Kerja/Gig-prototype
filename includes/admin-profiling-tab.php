<?php
/**
 * Progressive Profiling SIAPKerja — Admin Module View
 * Di-include oleh dashboard-admin.php ketika $tab === 'profiling'.
 *
 * Sub-tab:
 * - users    (default): Daftar Pengguna SIAPKerja (paginasi 20/halaman) & Detail Pengguna
 * - settings          : Pengaturan Kemunculan Pop-up, Tambah Pertanyaan, Tambah Kategori, Daftar Pertanyaan (20/halaman)
 */
declare(strict_types=1);

require_once __DIR__ . '/progressive-profiling-v2.php';

$ppSubtab = strtolower(trim((string)($_GET['subtab'] ?? 'users')));
if (!in_array($ppSubtab, ['users', 'settings'], true)) {
    $ppSubtab = 'users';
}
$ppView = strtolower(trim((string)($_GET['view'] ?? 'list')));
if (!in_array($ppView, ['list', 'detail'], true)) {
    $ppView = 'list';
}

$ppPerPage = 20;
$totalColumns = 8;

$ppSettings = gig_profiling_get_settings($pdo);
$ppV2TargetLabels = gig_profiling_v2_target_labels();
$ppV2TargetCategories = gig_profiling_v2_target_default_categories();
$ppV2TargetKeysSql = implode("','", array_map(static fn(string $k): string => str_replace("'", "''", $k), gig_profiling_v2_target_keys()));

// Helper lokal untuk membangun URL tab Progressive Profiling
$ppUrl = static function (array $params = []): string {
    $base = ['tab' => 'profiling'];
    foreach ($params as $k => $v) {
        if ($v !== '' && $v !== null) {
            $base[$k] = $v;
        }
    }
    return 'dashboard-admin.php?' . http_build_query($base);
};

$ppEvaluateUserMetrics = static function (array $userRow) use ($pdo, $ppSettings): array {
    return gig_profile_v2_admin_user_metrics($pdo, (int)($userRow['id'] ?? 0), $userRow, $ppSettings);
};
?>

<style>
  .pp-module-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    flex-wrap: wrap;
    margin-bottom: 18px;
  }
  .pp-module-identity {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    min-width: 0;
  }
  .pp-module-icon {
    width: 40px;
    height: 40px;
    border-radius: 12px;
    background: #e8f1ff;
    color: #2563eb;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
  }
  .pp-module-copy {
    min-width: 0;
    padding-top: 1px;
  }
  .pp-module-copy h1 {
    margin: 0;
    font-size: 1.35rem;
    font-weight: 800;
    color: #0f172a;
    letter-spacing: -0.02em;
    line-height: 1.2;
  }
  .pp-module-sub {
    font-size: 0.875rem;
    color: #64748b;
    margin: 4px 0 0;
    line-height: 1.45;
  }
  .pp-top-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    align-items: center;
  }
  .pp-btn-outline {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 8px 14px;
    border-radius: 10px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    font-size: 0.82rem;
    font-weight: 700;
    color: #1e293b;
    cursor: pointer;
    transition: background-color 0.15s ease, border-color 0.15s ease;
  }
  .pp-btn-outline:hover {
    background: #f8fafc;
    border-color: #94a3b8;
  }

  /* Sub-tabs Progressive Profiling (Pengaturan & Pertanyaan | Daftar Pengguna) */
  .pp-subtabs {
    display: flex;
    align-items: center;
    gap: 24px;
    border-bottom: 1px solid #e2e8f0;
    margin-bottom: 20px;
  }
  .pp-subtabs a {
    position: relative;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 2px 12px;
    font-size: 0.9rem;
    font-weight: 600;
    color: #64748b;
    border-bottom: 2.5px solid transparent;
    margin-bottom: -1px;
    transition: color 0.15s ease, border-color 0.15s ease;
  }
  .pp-subtabs a:hover {
    color: #0f172a;
  }
  .pp-subtabs a.active {
    color: #0f172a;
    font-weight: 800;
    border-bottom-color: #2563eb;
  }

  /* Card & Header Styles */
  .pp-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 20px 22px;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    margin-bottom: 20px;
  }
  .pp-card-flush {
    padding: 0;
    overflow: hidden;
  }
  .pp-card-head {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 14px;
    flex-wrap: wrap;
    margin-bottom: 16px;
  }
  .pp-card-flush .pp-card-head {
    padding: 18px 22px 14px;
    margin-bottom: 0;
    border-bottom: 1px solid #eef2f7;
  }
  .pp-card-title-wrap {
    display: flex;
    align-items: flex-start;
    gap: 12px;
  }
  .pp-icon-badge {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    background: #eff6ff;
    color: #2563eb;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
  }
  .pp-card-title {
    font-size: 1.02rem;
    font-weight: 800;
    color: #0f172a;
    margin: 0 0 2px;
    display: flex;
    align-items: center;
    gap: 6px;
  }
  .pp-card-desc {
    font-size: 0.82rem;
    color: #64748b;
    margin: 0;
    line-height: 1.4;
  }

  /* Settings Bar */
  .pp-settings-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 12px;
    align-items: center;
  }
  .pp-setting-box {
    display: flex;
    align-items: center;
    gap: 10px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 11px;
    padding: 9px 12px;
  }
  .pp-setting-box-icon {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    color: #2563eb;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
  }
  .pp-setting-box-body {
    flex: 1;
    min-width: 0;
  }
  .pp-setting-box-label {
    display: block;
    font-size: 0.72rem;
    font-weight: 700;
    color: #64748b;
    margin-bottom: 2px;
  }
  .pp-setting-value {
    display: block;
    font-size: 0.98rem;
    font-weight: 800;
    color: #0f172a;
    line-height: 1.25;
    letter-spacing: -0.01em;
  }
  .pp-appearance-card {
    width: 100%;
    max-width: none;
    box-sizing: border-box;
    padding: 14px 16px;
  }
  .pp-appearance-card .pp-card-head {
    margin-bottom: 10px;
  }
  .pp-appearance-card .pp-card-title-wrap {
    align-items: center;
  }
  .pp-appearance-card .pp-card-title {
    margin: 0;
  }
  .pp-appearance-card .pp-icon-badge {
    width: 32px;
    height: 32px;
  }
  .pp-appearance-card form {
    margin: 0;
  }
  .pp-appearance-card .pp-settings-layout {
    display: flex;
    align-items: center;
    gap: 12px;
    width: 100%;
    min-height: 0;
  }
  .pp-appearance-card .pp-settings-metrics {
    display: flex;
    align-items: center;
    gap: 12px;
    flex: 1 1 auto;
    min-width: 0;
  }
  .pp-appearance-card .pp-settings-metrics .pp-setting-box {
    flex: 1 1 180px;
    width: auto;
    max-width: 280px;
    min-width: 0;
    min-height: 0;
    padding: 8px 12px;
  }
  .pp-appearance-card .pp-settings-controls {
    display: flex;
    align-items: center;
    gap: 14px;
    flex: 0 0 auto;
    margin-left: auto;
    min-height: 0;
  }
  .pp-appearance-card .pp-settings-controls .pp-checks-stack {
    padding: 0;
    gap: 6px;
  }
  .pp-appearance-card .pp-settings-divider {
    width: 1px;
    align-self: stretch;
    background: #e2e8f0;
    flex: 0 0 1px;
  }
  .pp-appearance-card .pp-appearance-save {
    width: auto;
    max-width: 196px;
    min-height: 0;
    align-self: stretch;
    padding: 8px 14px;
    line-height: 1.25;
    white-space: normal;
    text-align: left;
  }
  .pp-setting-select,
  .pp-setting-input {
    width: 100%;
    border: none;
    background: transparent;
    font: inherit;
    font-size: 0.86rem;
    font-weight: 800;
    color: #0f172a;
    padding: 0;
    cursor: pointer;
  }
  .pp-setting-select:focus,
  .pp-setting-input:focus {
    outline: none;
  }
  .pp-checks-stack {
    display: flex;
    flex-direction: column;
    gap: 8px;
    padding: 2px 4px;
  }
  .pp-check-item {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 0.82rem;
    font-weight: 700;
    color: #1e293b;
    cursor: pointer;
  }
  .pp-check-item input[type="checkbox"] {
    width: 16px;
    height: 16px;
    accent-color: #16a34a;
    cursor: pointer;
  }

  /* Forms Grid (Tambah Pertanyaan & Tambah Kategori) */
  .pp-forms-grid {
    display: grid;
    grid-template-columns: 1.28fr 0.82fr;
    gap: 20px;
    align-items: stretch;
    margin-bottom: 20px;
  }
  .pp-forms-grid > .pp-card {
    margin-bottom: 0;
    display: flex;
    flex-direction: column;
  }
  .pp-forms-grid > .pp-card form {
    display: flex;
    flex-direction: column;
    flex: 1;
  }
  .pp-form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
  }
  .pp-form-group {
    margin-bottom: 13px;
  }
  .pp-form-label {
    display: block;
    font-size: 0.81rem;
    font-weight: 700;
    color: #1e293b;
    margin-bottom: 5px;
  }
  .pp-req {
    color: #dc2626;
  }
  .pp-form-control {
    width: 100%;
    padding: 9px 12px;
    border: 1px solid #cbd5e1;
    border-radius: 10px;
    font: inherit;
    font-size: 0.85rem;
    color: #0f172a;
    background: #ffffff;
    box-sizing: border-box;
  }
  .pp-form-control:focus {
    outline: none;
    border-color: #2563eb;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
  }
  .pp-form-hint {
    font-size: 0.74rem;
    color: #64748b;
    margin-top: 4px;
  }
  .pp-btn-primary {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
    color: #ffffff;
    border: none;
    border-radius: 10px;
    padding: 10px 18px;
    font: inherit;
    font-size: 0.84rem;
    font-weight: 700;
    cursor: pointer;
    box-shadow: 0 2px 6px rgba(37, 99, 235, 0.22);
    transition: transform 0.12s ease, box-shadow 0.15s ease, opacity 0.15s ease;
  }
  .pp-btn-primary:hover {
    box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);
    opacity: 0.96;
  }

  /* Filter & Search Bar */
  .pp-filter-bar {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
  }
  .pp-search-wrap {
    position: relative;
    display: inline-flex;
    align-items: center;
  }
  .pp-search-wrap svg {
    position: absolute;
    left: 11px;
    color: #94a3b8;
    pointer-events: none;
  }
  .pp-search-input {
    padding: 8px 12px 8px 34px;
    border: 1px solid #cbd5e1;
    border-radius: 10px;
    font: inherit;
    font-size: 0.83rem;
    color: #0f172a;
    background: #ffffff;
    min-width: 230px;
  }
  .pp-search-input:focus {
    outline: none;
    border-color: #2563eb;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
  }
  .pp-filter-select {
    padding: 8px 12px;
    border: 1px solid #cbd5e1;
    border-radius: 10px;
    font: inherit;
    font-size: 0.82rem;
    font-weight: 600;
    color: #334155;
    background: #ffffff;
    cursor: pointer;
  }

  /* Chips, Code, Badges, Action Buttons */
  .pp-code {
    background: #f1f5f9;
    padding: 2px 7px;
    border-radius: 6px;
    font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
    font-size: 0.77rem;
    font-weight: 700;
    color: #0f172a;
    display: inline-block;
  }
  .pp-chip {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 4px 11px;
    border-radius: 999px;
    font-size: 0.74rem;
    font-weight: 800;
    white-space: nowrap;
  }
  .pp-chip-cat {
    background: #eff6ff;
    color: #1d4ed8;
    border: 1px solid #dbeafe;
  }
  .pp-chip-active,
  .pp-chip-verify,
  .pp-chip-answered {
    background: #dcfce7;
    color: #15803d;
    border: 1px solid #bbf7d0;
  }
  .pp-chip-inactive {
    background: #f1f5f9;
    color: #64748b;
    border: 1px solid #e2e8f0;
  }
  .pp-chip-new,
  .pp-chip-pending {
    background: #fef3c7;
    color: #b45309;
    border: 1px solid #fde68a;
  }
  .pp-chip-pending-red {
    background: #fee2e2;
    color: #b91c1c;
    border: 1px solid #fecaca;
  }
  .pp-chip-pct-high {
    background: #dcfce7;
    color: #15803d;
    border: 1px solid #bbf7d0;
  }
  .pp-chip-pct-mid {
    background: #dbeafe;
    color: #1d4ed8;
    border: 1px solid #bfdbfe;
  }
  .pp-sim-ready {
    display: inline-flex;
    align-items: center;
    padding: 5px 12px;
    border-radius: 8px;
    background: #f1f5f9;
    color: #64748b;
    border: 1px solid #e2e8f0;
    font-size: 0.76rem;
    font-weight: 700;
    white-space: nowrap;
  }
  .pp-btn-sm {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 11px;
    border-radius: 8px;
    font-size: 0.76rem;
    font-weight: 700;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #1e293b;
    cursor: pointer;
    font-family: inherit;
    white-space: nowrap;
    transition: background-color 0.15s ease, border-color 0.15s ease;
  }
  .pp-btn-sm:hover {
    background: #f8fafc;
    border-color: #94a3b8;
  }
  .pp-btn-sm.danger {
    background: #fff5f5;
    color: #dc2626;
    border-color: #fca5a5;
  }
  .pp-btn-sm.danger:hover {
    background: #fee2e2;
  }
  .pp-btn-icon-danger {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 31px;
    height: 31px;
    border-radius: 8px;
    border: 1px solid #fecaca;
    background: #fff5f5;
    color: #dc2626;
    cursor: pointer;
  }
  .pp-btn-icon-danger:hover {
    background: #fee2e2;
  }

  /* Tables */
  .pp-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    font-size: 0.84rem;
  }
  .pp-table th {
    text-align: left;
    color: #475569;
    font-size: 0.75rem;
    font-weight: 800;
    padding: 12px 16px;
    border-bottom: 1px solid #e2e8f0;
    background: #f8fafc;
    white-space: nowrap;
  }
  .pp-table td {
    padding: 13px 16px;
    border-bottom: 1px solid #f1f5f9;
    vertical-align: middle;
    color: #1e293b;
    line-height: 1.45;
  }
  .pp-table tbody tr:hover {
    background: #f8fafc;
  }
  .pp-table tbody tr:last-child td {
    border-bottom: none;
  }
  .pp-questions-table {
    table-layout: fixed;
    width: 100%;
  }
  .pp-questions-table th,
  .pp-questions-table td {
    padding-left: 10px;
    padding-right: 10px;
  }
  .pp-questions-table th:first-child,
  .pp-questions-table td:first-child {
    padding-left: 14px;
  }
  .pp-questions-table th.pp-q-actions-head,
  .pp-questions-table td.pp-q-actions-cell {
    padding-left: 0.5rem;
    padding-right: max(1.125rem, 1.4em);
    box-sizing: border-box;
  }
  .pp-questions-table th {
    white-space: normal;
    line-height: 1.35;
    vertical-align: bottom;
  }
  .pp-questions-table td {
    vertical-align: top;
    overflow: hidden;
  }
  .pp-questions-table .pp-q-cat-cell {
    overflow: hidden;
  }
  .pp-questions-table .pp-chip-cat {
    max-width: 100%;
    box-sizing: border-box;
    display: inline-block;
    white-space: normal;
    word-wrap: break-word;
    overflow-wrap: break-word;
    line-height: 1.35;
    text-align: left;
    hyphens: auto;
  }
  .pp-questions-table .pp-q-text-cell {
    font-size: 0.83rem;
    line-height: 1.5;
    word-wrap: break-word;
    overflow-wrap: anywhere;
    white-space: normal;
  }
  .pp-questions-table .pp-q-target-cell {
    font-size: 0.78rem;
    line-height: 1.45;
    word-wrap: break-word;
    overflow-wrap: break-word;
    white-space: normal;
  }
  .pp-questions-table td.pp-q-actions-cell {
    overflow: visible;
  }
  .pp-questions-table .pp-q-actions {
    display: inline-flex;
    flex-wrap: nowrap;
    align-items: center;
    justify-content: flex-start;
    gap: 0.55em;
    max-width: 100%;
    vertical-align: middle;
  }
  .pp-questions-table .pp-q-actions form {
    flex: 0 0 auto;
    margin: 0;
    display: inline-flex;
  }
  .pp-questions-table .pp-q-actions .pp-btn-sm {
    padding: 0.4em 0.65em;
    font-size: 0.72rem;
    gap: 0.35em;
    flex: 0 0 auto;
  }
  .pp-questions-table .pp-q-actions .pp-btn-icon-danger {
    flex: 0 0 auto;
    width: 1.85em;
    height: 1.85em;
    min-width: 1.85em;
    min-height: 1.85em;
  }
  @media (max-width: 1280px) {
    .pp-questions-table th:not(.pp-q-actions-head),
    .pp-questions-table td:not(.pp-q-actions-cell) {
      padding-left: 8px;
      padding-right: 8px;
    }
    .pp-questions-table th.pp-q-actions-head,
    .pp-questions-table td.pp-q-actions-cell {
      padding-right: max(1rem, 1.25em);
    }
    .pp-questions-table .pp-q-actions .pp-btn-sm {
      padding: 0.38em 0.55em;
      font-size: 0.7rem;
    }
  }
  @media (min-width: 901px) and (max-width: 1180px) {
    .pp-questions-table .pp-q-actions .pp-btn-action-label {
      position: absolute;
      width: 1px;
      height: 1px;
      padding: 0;
      margin: -1px;
      overflow: hidden;
      clip: rect(0, 0, 0, 0);
      white-space: nowrap;
      border: 0;
    }
    .pp-questions-table .pp-q-actions .pp-btn-sm {
      padding: 0.45em;
    }
  }
  .verify-table-wrap.pp-questions-wrap {
    width: 100%;
    max-width: 100%;
    overflow-x: hidden;
  }
  .pp-confirm-modal-backdrop {
    position: fixed;
    inset: 0;
    z-index: 12000;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 20px;
    background: rgba(15, 23, 42, 0.45);
  }
  .pp-confirm-modal-backdrop.is-open {
    display: flex;
  }
  .pp-confirm-modal {
    width: min(440px, 100%);
    background: #ffffff;
    border-radius: 14px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 18px 44px rgba(15, 23, 42, 0.18);
    padding: 22px 22px 18px;
  }
  .pp-confirm-modal h3 {
    margin: 0 0 10px;
    font-size: 1.05rem;
    color: #0f172a;
  }
  .pp-confirm-modal p {
    margin: 0 0 18px;
    font-size: 0.88rem;
    line-height: 1.55;
    color: #475569;
  }
  .pp-confirm-modal-actions {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    flex-wrap: wrap;
  }
  .pp-confirm-btn-primary {
    border: none;
    border-radius: 10px;
    padding: 9px 14px;
    font-weight: 700;
    font-size: 0.82rem;
    cursor: pointer;
    background: #2563eb;
    color: #fff;
  }
  .pp-confirm-btn-danger {
    background: #dc2626;
  }
  .pp-confirm-btn-ghost {
    border: 1px solid #cbd5e1;
    border-radius: 10px;
    padding: 9px 14px;
    font-weight: 700;
    font-size: 0.82rem;
    cursor: pointer;
    background: #fff;
    color: #334155;
  }
  @media (max-width: 900px) {
    .pp-questions-table thead {
      display: none;
    }
    .pp-questions-table,
    .pp-questions-table tbody,
    .pp-questions-table tr,
    .pp-questions-table td {
      display: block;
      width: 100%;
      overflow: visible;
    }
    .pp-questions-table tr {
      padding: 14px 16px;
      border-bottom: 1px solid #eef2f7;
    }
    .pp-questions-table td {
      border: none;
      padding: 4px 0 8px;
    }
    .pp-questions-table td::before {
      display: block;
      font-size: 0.72rem;
      font-weight: 800;
      color: #64748b;
      text-transform: uppercase;
      letter-spacing: 0.03em;
      margin-bottom: 4px;
    }
    .pp-questions-table td:nth-child(1)::before { content: 'No'; }
    .pp-questions-table td:nth-child(2)::before { content: 'Kategori'; }
    .pp-questions-table td:nth-child(3)::before { content: 'Target Data Profil'; }
    .pp-questions-table td:nth-child(4)::before { content: 'Pertanyaan Baru'; }
    .pp-questions-table td:nth-child(5)::before { content: 'Pertanyaan Verifikasi'; }
    .pp-questions-table td:nth-child(6)::before { content: 'Status'; }
    .pp-questions-table td:nth-child(7)::before { content: 'Aksi'; }
    .pp-questions-table td.pp-q-actions-cell {
      padding-right: 1rem;
      padding-top: 6px;
    }
    .pp-questions-table td.pp-q-actions-cell .pp-q-actions {
      gap: 0.65em;
    }
  }

  /* Pagination Footer */
  .pp-pagination-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
    padding: 14px 22px;
    border-top: 1px solid #eef2f7;
    background: #ffffff;
    font-size: 0.82rem;
    color: #64748b;
  }
  .pp-pagination-controls {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
  }
  .pp-perpage-pill {
    padding: 5px 11px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    font-size: 0.78rem;
    font-weight: 700;
    color: #334155;
    background: #f8fafc;
  }
  .pp-page-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 32px;
    height: 32px;
    padding: 0 9px;
    border-radius: 8px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #334155;
    font-size: 0.8rem;
    font-weight: 700;
  }
  .pp-page-btn:hover {
    background: #f8fafc;
  }
  .pp-page-btn.active {
    background: #2563eb;
    border-color: #2563eb;
    color: #ffffff;
  }
  .pp-page-btn.disabled {
    opacity: 0.45;
    pointer-events: none;
  }

  /* User Detail Page */
  .pp-back-link {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    font-size: 0.86rem;
    font-weight: 700;
    color: #1d4ed8;
    margin-bottom: 14px;
  }
  .pp-back-link:hover {
    color: #1e40af;
  }
  .pp-user-summary-card {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    flex-wrap: wrap;
  }
  .pp-user-identity {
    display: flex;
    align-items: center;
    gap: 14px;
  }
  .pp-user-avatar {
    width: 48px;
    height: 48px;
    border-radius: 12px;
    background: #eff6ff;
    border: 1px solid #dbeafe;
    color: #2563eb;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
  }
  .pp-user-name {
    font-size: 1.08rem;
    font-weight: 800;
    color: #0f172a;
    margin: 0 0 2px;
  }
  .pp-user-email {
    font-size: 0.84rem;
    color: #64748b;
  }
  .pp-user-metrics {
    display: flex;
    align-items: center;
    gap: 22px;
    flex-wrap: wrap;
  }
  .pp-user-metric {
    padding-left: 18px;
    border-left: 1px solid #e2e8f0;
  }
  .pp-user-metric-label {
    font-size: 0.74rem;
    font-weight: 600;
    color: #64748b;
    margin-bottom: 5px;
  }
  .pp-user-metric-val {
    font-size: 0.96rem;
    font-weight: 800;
    color: #0f172a;
  }
  .pp-user-reset-wrap {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    gap: 5px;
  }
  .pp-reset-caption {
    font-size: 0.72rem;
    color: #64748b;
    text-align: right;
  }
  .pp-detail-foot-note {
    padding: 12px 22px;
    border-top: 1px solid #eef2f7;
    background: #f8fafc;
    font-size: 0.78rem;
    color: #475569;
  }
  .pp-col-pill-wrap {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 4px;
  }
  .pp-val-text {
    font-size: 0.83rem;
    font-weight: 600;
    color: #0f172a;
    word-break: break-word;
    max-width: 360px;
    display: inline-block;
  }
  .pp-empty-val {
    color: #94a3b8;
    font-style: italic;
    font-size: 0.82rem;
  }

  @media (max-width: 1024px) {
    .pp-forms-grid {
      grid-template-columns: 1fr;
    }
    .pp-user-reset-wrap {
      align-items: flex-start;
    }
    .pp-reset-caption {
      text-align: left;
    }
  }
  @media (max-width: 1080px) {
    .pp-appearance-card .pp-settings-layout,
    .pp-appearance-card .pp-settings-controls {
      flex-direction: column;
      align-items: stretch;
    }
    .pp-appearance-card .pp-settings-metrics,
    .pp-appearance-card .pp-settings-controls {
      width: 100%;
      margin-left: 0;
    }
    .pp-appearance-card .pp-settings-metrics .pp-setting-box,
    .pp-appearance-card .pp-appearance-save {
      max-width: none;
      width: 100%;
    }
    .pp-appearance-card .pp-settings-divider {
      width: 100%;
      height: 1px;
      flex-basis: auto;
      align-self: auto;
    }
  }
  @media (max-width: 680px) {
    .pp-form-row {
      grid-template-columns: 1fr;
    }
    .pp-user-metric {
      padding-left: 0;
      border-left: none;
    }
    .pp-search-input {
      min-width: 180px;
      width: 100%;
    }
  }
</style>

<header class="pp-module-top">
  <div class="pp-module-identity">
    <span class="pp-module-icon" aria-hidden="true">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
    </span>
    <div class="pp-module-copy">
      <h1>Progressive Profiling SIAPKerja</h1>
      <p class="pp-module-sub">Pengelolaan pertanyaan untuk mendorong kelengkapan data profil pengguna SIAPKerja di Karirhub.</p>
    </div>
  </div>
  <div class="pp-top-actions">
    <a href="get_nudge.php?scope=v2" target="_blank" class="pp-btn-outline">
      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>
      Cek respons pertanyaan aktif
    </a>
    <a href="profil.php" class="pp-btn-outline">
      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
      Lihat Pop-up di Profil SIAPKerja
    </a>
  </div>
</header>

<!-- Sub-tabs Modul Progressive Profiling -->
<nav class="pp-subtabs" aria-label="Sub-tab Progressive Profiling">
  <a href="<?php echo htmlspecialchars($ppUrl(['subtab' => 'settings']), ENT_QUOTES, 'UTF-8'); ?>"
     class="<?php echo $ppSubtab === 'settings' ? 'active' : ''; ?>">
    Pengaturan &amp; Pertanyaan
  </a>
  <a href="<?php echo htmlspecialchars($ppUrl(['subtab' => 'users']), ENT_QUOTES, 'UTF-8'); ?>"
     class="<?php echo $ppSubtab === 'users' ? 'active' : ''; ?>">
    Daftar Pengguna
  </a>
</nav>

<?php if ($ppSubtab === 'settings'): ?>
  <?php
    $ppCsrfToken = gig_profiling_admin_csrf_token();
    if ($pdo !== null) {
        gig_profiling_v2_prune_retired_list_rows($pdo);
    }

    // Query kategori & pertanyaan untuk Tab Pengaturan & Pertanyaan
    $profilingCategories = $pdo !== null
        ? $pdo->query('SELECT * FROM `profiling_categories` ORDER BY `id` ASC')->fetchAll(PDO::FETCH_ASSOC)
        : [];
    $allProfilingQuestions = $pdo !== null
        ? $pdo->query("
            SELECT q.*, c.`name` AS `category_name`
            FROM `profiling_questions` q
            INNER JOIN `profiling_categories` c ON c.`id` = q.`category_id`
            WHERE q.`is_v2` = 1
              AND COALESCE(q.`is_archived`, 0) = 0
              AND q.`target_column` IN ('{$ppV2TargetKeysSql}')
            ORDER BY q.`is_catalog_default` DESC, FIELD(q.`target_column`, '{$ppV2TargetKeysSql}'), q.`id` ASC
          ")->fetchAll(PDO::FETCH_ASSOC)
        : [];

    $totalQuestionsAll = count($allProfilingQuestions);

    // Filter parameter untuk Daftar Pertanyaan
    $qSearch = trim((string)($_GET['q_search'] ?? ''));
    if ($qSearch === '' && $searchQ !== '') {
        $qSearch = $searchQ;
    }
    $qCatFilter    = trim((string)($_GET['q_cat'] ?? 'all'));
    $qStatusFilter = trim((string)($_GET['q_status'] ?? 'all'));
    if (!in_array($qStatusFilter, ['all', 'active', 'inactive'], true)) {
        $qStatusFilter = 'all';
    }

    $filteredQuestions = array_values(array_filter(
        $allProfilingQuestions,
        static function (array $r) use ($qSearch, $qCatFilter, $qStatusFilter): bool {
            if ($qCatFilter !== 'all' && ctype_digit($qCatFilter) && (int)$r['category_id'] !== (int)$qCatFilter) {
                return false;
            }
            if ($qStatusFilter === 'active' && empty($r['is_active'])) {
                return false;
            }
            if ($qStatusFilter === 'inactive' && !empty($r['is_active'])) {
                return false;
            }
            if ($qSearch !== '') {
                $needle = strtolower($qSearch);
                $haystack = strtolower(
                    (string)($r['category_name'] ?? '') . ' ' .
                    (string)($r['target_column'] ?? '') . ' ' .
                    (string)($r['question_new'] ?? '') . ' ' .
                    (string)($r['question_verify'] ?? '') . ' ' .
                    (string)($r['input_type'] ?? '')
                );
                if (!str_contains($haystack, $needle)) {
                    return false;
                }
            }
            return true;
        }
    ));

    $qTotalFiltered = count($filteredQuestions);
    $qTotalPages    = max(1, (int)ceil($qTotalFiltered / $ppPerPage));
    $qPage          = max(1, min($qTotalPages, (int)($_GET['q_page'] ?? 1)));
    $qOffset        = ($qPage - 1) * $ppPerPage;
    $pagedQuestions = array_slice($filteredQuestions, $qOffset, $ppPerPage);
    $qShowStart     = $qTotalFiltered > 0 ? $qOffset + 1 : 0;
    $qShowEnd       = $qTotalFiltered > 0 ? min($qTotalFiltered, $qOffset + count($pagedQuestions)) : 0;
  ?>

  <!-- 1. PENGATURAN KEMUNCULAN POP-UP PERTANYAAN -->
  <section class="pp-card pp-appearance-card">
    <div class="pp-card-head">
      <div class="pp-card-title-wrap">
        <span class="pp-icon-badge" aria-hidden="true">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
        </span>
        <div>
          <h2 class="pp-card-title">
            Pengaturan Kemunculan Pop-up Pertanyaan
            <span title="Atur seberapa sering pop-up pertanyaan muncul kepada pengguna (Default: 1x dalam sehari dengan 1 pertanyaan)." style="color:#94a3b8;display:inline-flex;cursor:help;">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
            </span>
          </h2>
        </div>
      </div>
    </div>

    <form method="POST" action="dashboard-admin.php?tab=profiling">
      <input type="hidden" name="tab" value="profiling" />
      <input type="hidden" name="action" value="save_profiling_settings" />
      <input type="hidden" name="return_subtab" value="settings" />
      <input type="hidden" name="q_search" value="<?php echo htmlspecialchars($qSearch, ENT_QUOTES, 'UTF-8'); ?>" />
      <input type="hidden" name="q_cat" value="<?php echo htmlspecialchars($qCatFilter, ENT_QUOTES, 'UTF-8'); ?>" />
      <input type="hidden" name="q_status" value="<?php echo htmlspecialchars($qStatusFilter, ENT_QUOTES, 'UTF-8'); ?>" />
      <input type="hidden" name="q_page" value="<?php echo (int)$qPage; ?>" />
      <input type="hidden" name="frequency_mode" value="<?php echo htmlspecialchars((string)$ppSettings['frequency_mode'], ENT_QUOTES, 'UTF-8'); ?>" />
      <input type="hidden" name="interval_hours" value="<?php echo (int)$ppSettings['interval_hours']; ?>" />
      <input type="hidden" name="max_questions_per_show" value="<?php echo (int)$ppSettings['max_questions_per_show']; ?>" />

      <div class="pp-settings-layout">
        <div class="pp-settings-metrics">
          <div class="pp-setting-box">
            <span class="pp-setting-box-icon" aria-hidden="true">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
            </span>
            <div class="pp-setting-box-body">
              <span class="pp-setting-box-label">Frekuensi Kemunculan</span>
              <span class="pp-setting-value">1 Kali Sehari</span>
            </div>
          </div>

          <div class="pp-setting-box">
            <span class="pp-setting-box-icon" aria-hidden="true">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
            </span>
            <div class="pp-setting-box-body">
              <span class="pp-setting-box-label">Jumlah Pertanyaan</span>
              <span class="pp-setting-value">1 Pertanyaan</span>
            </div>
          </div>
        </div>

        <div class="pp-settings-controls">
          <div class="pp-checks-stack">
            <label class="pp-check-item">
              <input type="checkbox" name="is_enabled" value="1" <?php echo !empty($ppSettings['is_enabled']) ? 'checked' : ''; ?> />
              <span>Aktifkan Pop-up Otomatis</span>
            </label>
            <label class="pp-check-item">
              <input type="checkbox" name="show_fab_button" value="1" <?php echo !empty($ppSettings['show_fab_button']) ? 'checked' : ''; ?> />
              <span>Tampilkan Tombol Floating "Lengkapi Profil"</span>
            </label>
          </div>
          <span class="pp-settings-divider" aria-hidden="true"></span>
          <button type="submit" class="pp-btn-primary pp-appearance-save">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
            Simpan Pengaturan Kemunculan
          </button>
        </div>
      </div>
    </form>
  </section>

  <!-- 2. FORM TAMBAH PERTANYAAN & TAMBAH KATEGORI BERDAMPINGAN -->
  <div class="pp-forms-grid">
    <!-- Tambah Pertanyaan Profiling Baru -->
    <section class="pp-card">
      <div class="pp-card-head" style="margin-bottom:14px;">
        <div class="pp-card-title-wrap">
          <span class="pp-icon-badge" aria-hidden="true">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><line x1="12" y1="8" x2="12" y2="14"/><line x1="9" y1="11" x2="15" y2="11"/></svg>
          </span>
          <div>
            <h2 class="pp-card-title">Tambah Pertanyaan Profiling Baru</h2>
            <p class="pp-card-desc">Buat pertanyaan baru untuk melengkapi atau memverifikasi data profil pengguna. Formulir pengisian disesuaikan secara otomatis dengan data profil yang dipilih.</p>
          </div>
        </div>
      </div>

      <form method="POST" action="dashboard-admin.php?tab=profiling">
        <input type="hidden" name="tab" value="profiling" />
        <input type="hidden" name="action" value="create_question" />
        <input type="hidden" name="return_subtab" value="settings" />

        <div class="pp-form-row">
          <div class="pp-form-group">
            <label class="pp-form-label" for="category_id">Kategori Pertanyaan <span class="pp-req">*</span></label>
            <select name="category_id" id="category_id" class="pp-form-control" required>
              <option value="">Pilih Kategori</option>
              <?php foreach ($profilingCategories as $cat): ?>
                <option value="<?php echo (int)$cat['id']; ?>">
                  <?php echo htmlspecialchars((string)$cat['name'], ENT_QUOTES, 'UTF-8'); ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="pp-form-group">
            <label class="pp-form-label" for="target_column">Target Data Profil <span class="pp-req">*</span></label>
            <select name="target_column" id="target_column" class="pp-form-control" required>
              <option value="">Pilih Target Data</option>
              <?php foreach ($ppV2TargetLabels as $colKey => $colLabel): ?>
                <option value="<?php echo htmlspecialchars($colKey, ENT_QUOTES, 'UTF-8'); ?>">
                  <?php echo htmlspecialchars($colLabel, ENT_QUOTES, 'UTF-8'); ?>
                </option>
              <?php endforeach; ?>
            </select>
            <div class="pp-form-hint" style="margin-top:6px;">Pilih target — kategori default akan disarankan dan jenis formulir pengisian ditetapkan otomatis.</div>
          </div>
        </div>

        <div class="pp-form-group">
          <label class="pp-form-label" for="question_new">Teks Pertanyaan Baru (question_new) <span class="pp-req">*</span></label>
          <textarea name="question_new" id="question_new" rows="2" class="pp-form-control" placeholder="Contoh: Apa tingkat kemahiran Bahasa Inggris Anda saat ini?" required></textarea>
          <div class="pp-form-hint">Pertanyaan ditampilkan ketika data profil yang dipilih belum terisi.</div>
        </div>

        <div class="pp-form-group">
          <label class="pp-form-label" for="question_verify">Teks Pertanyaan Verifikasi (question_verify) <span class="pp-req">*</span></label>
          <textarea name="question_verify" id="question_verify" rows="2" class="pp-form-control" placeholder="Contoh: Apakah tingkat kemahiran Bahasa Inggris Anda masih di level {value}?" required></textarea>
          <div class="pp-form-hint">Pertanyaan ditampilkan ketika target profil sudah memiliki data. Gunakan <code class="pp-code">{value}</code> untuk menampilkan nilai profil yang sedang diverifikasi. Khusus target Bahasa, gunakan <code class="pp-code">{language}</code> untuk nama bahasa dan <code class="pp-code">{value}</code> untuk tingkat kemahirannya. Nilai tersebut diambil secara otomatis dari Profil SIAPKerja pengguna.</div>
        </div>

        <div style="margin-top:auto;padding-top:4px;">
          <button type="submit" class="pp-btn-primary">
            <span>+ Simpan Pertanyaan Baru</span>
          </button>
        </div>
      </form>
    </section>

    <!-- Tambah Kategori Baru -->
    <section class="pp-card">
      <div class="pp-card-head" style="margin-bottom:14px;">
        <div class="pp-card-title-wrap">
          <span class="pp-icon-badge" aria-hidden="true">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>
          </span>
          <div>
            <h2 class="pp-card-title">Tambah Kategori Baru</h2>
            <p class="pp-card-desc">Buat kategori baru untuk mengelompokkan pertanyaan profiling.</p>
          </div>
        </div>
      </div>

      <form method="POST" action="dashboard-admin.php?tab=profiling">
        <input type="hidden" name="tab" value="profiling" />
        <input type="hidden" name="action" value="create_category" />
        <input type="hidden" name="return_subtab" value="settings" />

        <div class="pp-form-group">
          <label class="pp-form-label" for="category_name">Nama Kategori <span class="pp-req">*</span></label>
          <input type="text" name="category_name" id="category_name" class="pp-form-control" placeholder="Contoh: Sertifikasi / Keahlian" required />
        </div>

        <div class="pp-form-group" style="flex:1;display:flex;flex-direction:column;">
          <label class="pp-form-label" for="category_desc">Deskripsi Singkat</label>
          <textarea name="category_desc" id="category_desc" rows="4" class="pp-form-control" style="flex:1;min-height:110px;" placeholder="Contoh: Pertanyaan terkait sertifikat kompetensi, pelatihan, dan keahlian."></textarea>
        </div>

        <div style="margin-top:auto;padding-top:4px;">
          <button type="submit" class="pp-btn-primary">
            <span>+ Tambah Kategori</span>
          </button>
        </div>
      </form>
    </section>
  </div>

  <!-- 3. TABEL DAFTAR PERTANYAAN -->
  <section class="pp-card pp-card-flush">
    <div class="pp-card-head">
      <div class="pp-card-title-wrap">
        <span class="pp-icon-badge" aria-hidden="true">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
        </span>
        <div>
          <h2 class="pp-card-title">Daftar Pertanyaan (Total: <?php echo (int)$totalQuestionsAll; ?>)</h2>
          <p class="pp-card-desc">Katalog pertanyaan profil SIAPKerja (20 data per halaman). Pertanyaan aktif dipilih sesuai kebutuhan kelengkapan pengguna.</p>
        </div>
      </div>

      <form method="GET" action="dashboard-admin.php" class="pp-filter-bar">
        <input type="hidden" name="tab" value="profiling" />
        <input type="hidden" name="subtab" value="settings" />
        <div class="pp-search-wrap">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
          <input type="text" name="q_search" class="pp-search-input" placeholder="Cari pertanyaan..." value="<?php echo htmlspecialchars($qSearch, ENT_QUOTES, 'UTF-8'); ?>" />
        </div>
        <select name="q_cat" class="pp-filter-select" onchange="this.form.submit();" aria-label="Filter kategori pertanyaan">
          <option value="all">Semua Kategori</option>
          <?php foreach ($profilingCategories as $cat): ?>
            <option value="<?php echo (int)$cat['id']; ?>" <?php echo $qCatFilter === (string)(int)$cat['id'] ? 'selected' : ''; ?>>
              <?php echo htmlspecialchars((string)$cat['name'], ENT_QUOTES, 'UTF-8'); ?>
            </option>
          <?php endforeach; ?>
        </select>
        <select name="q_status" class="pp-filter-select" onchange="this.form.submit();" aria-label="Filter status pertanyaan">
          <option value="all" <?php echo $qStatusFilter === 'all' ? 'selected' : ''; ?>>Semua Status</option>
          <option value="active" <?php echo $qStatusFilter === 'active' ? 'selected' : ''; ?>>Aktif</option>
          <option value="inactive" <?php echo $qStatusFilter === 'inactive' ? 'selected' : ''; ?>>Nonaktif</option>
        </select>
        <?php if ($qSearch !== '' || $qCatFilter !== 'all' || $qStatusFilter !== 'all'): ?>
          <a href="<?php echo htmlspecialchars($ppUrl(['subtab' => 'settings']), ENT_QUOTES, 'UTF-8'); ?>" class="pp-btn-sm">Reset</a>
        <?php endif; ?>
      </form>
    </div>

    <div class="verify-table-wrap pp-questions-wrap" style="border-top:none;">
      <table class="pp-table pp-questions-table">
        <colgroup>
          <col style="width:4%;" />
          <col style="width:13%;" />
          <col style="width:14%;" />
          <col style="width:21.5%;" />
          <col style="width:21.5%;" />
          <col style="width:7%;" />
          <col class="pp-q-col-actions" style="width:19%;" />
        </colgroup>
        <thead>
          <tr>
            <th>No</th>
            <th>Kategori</th>
            <th>Target Data Profil</th>
            <th>Pertanyaan Baru (question_new)</th>
            <th>Pertanyaan Verifikasi (question_verify)</th>
            <th>Status</th>
            <th class="pp-q-actions-head" scope="col">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($pagedQuestions === []): ?>
            <tr>
              <td colspan="7">
                <div class="empty-state" style="margin:12px;">
                  <?php echo $totalQuestionsAll === 0 ? 'Belum ada pertanyaan profiling yang terdaftar.' : 'Tidak ada pertanyaan yang cocok dengan filter pencarian.'; ?>
                </div>
              </td>
            </tr>
          <?php endif; ?>
          <?php foreach ($pagedQuestions as $idx => $q): ?>
            <tr>
              <td style="font-weight:700;color:#475569;"><?php echo (int)($qOffset + $idx + 1); ?></td>
              <td class="pp-q-cat-cell"><span class="pp-chip pp-chip-cat"><?php echo htmlspecialchars((string)$q['category_name'], ENT_QUOTES, 'UTF-8'); ?></span></td>
              <td class="pp-q-target-cell"><?php echo htmlspecialchars((string)($ppV2TargetLabels[$q['target_column']] ?? $q['target_column']), ENT_QUOTES, 'UTF-8'); ?></td>
              <td class="pp-q-text-cell"><?php echo htmlspecialchars((string)$q['question_new'], ENT_QUOTES, 'UTF-8'); ?></td>
              <td class="pp-q-text-cell"><?php echo htmlspecialchars((string)$q['question_verify'], ENT_QUOTES, 'UTF-8'); ?></td>
              <td>
                <?php if (!empty($q['is_active'])): ?>
                  <span class="pp-chip pp-chip-active">Aktif</span>
                <?php else: ?>
                  <span class="pp-chip pp-chip-inactive">Nonaktif</span>
                <?php endif; ?>
              </td>
              <td class="pp-q-actions-cell">
                <div class="pp-q-actions">
                  <form method="POST" action="dashboard-admin.php?tab=profiling" class="pp-question-confirm-form" style="display:inline;margin:0;" data-confirm="<?php echo !empty($q['is_active']) ? 'deactivate' : 'activate'; ?>">
                    <input type="hidden" name="tab" value="profiling" />
                    <input type="hidden" name="pp_csrf" value="<?php echo htmlspecialchars($ppCsrfToken, ENT_QUOTES, 'UTF-8'); ?>" />
                    <input type="hidden" name="action" value="toggle_question" />
                    <input type="hidden" name="question_id" value="<?php echo (int)$q['id']; ?>" />
                    <input type="hidden" name="return_subtab" value="settings" />
                    <input type="hidden" name="q_search" value="<?php echo htmlspecialchars($qSearch, ENT_QUOTES, 'UTF-8'); ?>" />
                    <input type="hidden" name="q_cat" value="<?php echo htmlspecialchars($qCatFilter, ENT_QUOTES, 'UTF-8'); ?>" />
                    <input type="hidden" name="q_status" value="<?php echo htmlspecialchars($qStatusFilter, ENT_QUOTES, 'UTF-8'); ?>" />
                    <input type="hidden" name="q_page" value="<?php echo (int)$qPage; ?>" />
                    <button
                      type="submit"
                      class="pp-btn-sm"
                      title="<?php echo !empty($q['is_active']) ? 'Nonaktifkan pertanyaan' : 'Aktifkan pertanyaan'; ?>"
                      aria-label="<?php echo !empty($q['is_active']) ? 'Nonaktifkan pertanyaan' : 'Aktifkan pertanyaan'; ?>"
                    >
                      <?php if (!empty($q['is_active'])): ?>
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="10" y1="15" x2="10" y2="9"/><line x1="14" y1="15" x2="14" y2="9"/></svg>
                        <span class="pp-btn-action-label">Nonaktifkan</span>
                      <?php else: ?>
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polygon points="5 3 19 12 5 21 5 3"/></svg>
                        <span class="pp-btn-action-label">Aktifkan</span>
                      <?php endif; ?>
                    </button>
                  </form>
                  <form method="POST" action="dashboard-admin.php?tab=profiling" class="pp-question-confirm-form" style="display:inline;margin:0;" data-confirm="delete">
                    <input type="hidden" name="tab" value="profiling" />
                    <input type="hidden" name="pp_csrf" value="<?php echo htmlspecialchars($ppCsrfToken, ENT_QUOTES, 'UTF-8'); ?>" />
                    <input type="hidden" name="action" value="delete_question" />
                    <input type="hidden" name="question_id" value="<?php echo (int)$q['id']; ?>" />
                    <input type="hidden" name="return_subtab" value="settings" />
                    <input type="hidden" name="q_search" value="<?php echo htmlspecialchars($qSearch, ENT_QUOTES, 'UTF-8'); ?>" />
                    <input type="hidden" name="q_cat" value="<?php echo htmlspecialchars($qCatFilter, ENT_QUOTES, 'UTF-8'); ?>" />
                    <input type="hidden" name="q_status" value="<?php echo htmlspecialchars($qStatusFilter, ENT_QUOTES, 'UTF-8'); ?>" />
                    <input type="hidden" name="q_page" value="<?php echo (int)$qPage; ?>" />
                    <button type="submit" class="pp-btn-icon-danger" title="Hapus pertanyaan" aria-label="Hapus pertanyaan">
                      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                    </button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div class="pp-pagination-bar">
      <div>
        <?php if ($qTotalFiltered > 0): ?>
          Menampilkan <?php echo (int)$qShowStart; ?>&ndash;<?php echo (int)$qShowEnd; ?> dari <?php echo (int)$qTotalFiltered; ?> pertanyaan
        <?php else: ?>
          Menampilkan 0 dari 0 pertanyaan
        <?php endif; ?>
      </div>
      <div class="pp-pagination-controls">
        <span class="pp-perpage-pill">20 per halaman</span>
        <?php
          $qPageLink = static function (int $p) use ($ppUrl, $qSearch, $qCatFilter, $qStatusFilter): string {
              return $ppUrl([
                  'subtab'   => 'settings',
                  'q_search' => $qSearch,
                  'q_cat'    => $qCatFilter !== 'all' ? $qCatFilter : '',
                  'q_status' => $qStatusFilter !== 'all' ? $qStatusFilter : '',
                  'q_page'   => $p,
              ]);
          };
        ?>
        <a href="<?php echo htmlspecialchars($qPageLink(max(1, $qPage - 1)), ENT_QUOTES, 'UTF-8'); ?>"
           class="pp-page-btn <?php echo $qPage <= 1 ? 'disabled' : ''; ?>" aria-label="Halaman sebelumnya">&lsaquo;</a>
        <?php for ($p = 1; $p <= $qTotalPages; $p++): ?>
          <a href="<?php echo htmlspecialchars($qPageLink($p), ENT_QUOTES, 'UTF-8'); ?>"
             class="pp-page-btn <?php echo $p === $qPage ? 'active' : ''; ?>"><?php echo $p; ?></a>
        <?php endfor; ?>
        <a href="<?php echo htmlspecialchars($qPageLink(min($qTotalPages, $qPage + 1)), ENT_QUOTES, 'UTF-8'); ?>"
           class="pp-page-btn <?php echo $qPage >= $qTotalPages ? 'disabled' : ''; ?>" aria-label="Halaman berikutnya">&rsaquo;</a>
      </div>
    </div>
  </section>

  <div class="pp-confirm-modal-backdrop" id="ppConfirmModalBackdrop" role="dialog" aria-modal="true" aria-labelledby="ppConfirmModalTitle" aria-hidden="true">
    <div class="pp-confirm-modal">
      <h3 id="ppConfirmModalTitle">Konfirmasi</h3>
      <p id="ppConfirmModalMessage"></p>
      <div class="pp-confirm-modal-actions">
        <button type="button" class="pp-confirm-btn-ghost" id="ppConfirmModalCancel">Batal</button>
        <button type="button" class="pp-confirm-btn-primary" id="ppConfirmModalOk">Lanjutkan</button>
      </div>
    </div>
  </div>

  <?php
    $ppCategoryIdByName = [];
    foreach ($profilingCategories as $catRow) {
        $ppCategoryIdByName[(string)$catRow['name']] = (int)$catRow['id'];
    }
  ?>
  <script>
    (function () {
      var confirmCopy = {
        delete: {
          title: 'Hapus Pertanyaan',
          message: 'Apakah Anda yakin ingin menghapus pertanyaan ini? Pertanyaan yang dihapus tidak akan digunakan lagi pada Progressive Profiling.',
          ok: 'Ya, Hapus Pertanyaan',
          danger: true
        },
        deactivate: {
          title: 'Nonaktifkan Pertanyaan',
          message: 'Apakah Anda yakin ingin menonaktifkan pertanyaan ini? Pertanyaan tidak akan ditampilkan pada Pop-up Progressive Profiling selama berstatus nonaktif.',
          ok: 'Ya, Nonaktifkan',
          danger: false
        },
        activate: {
          title: 'Aktifkan Pertanyaan',
          message: 'Apakah Anda yakin ingin mengaktifkan pertanyaan ini? Pertanyaan dapat kembali dipilih oleh Pop-up Progressive Profiling sesuai kondisi profil pengguna.',
          ok: 'Ya, Aktifkan',
          danger: false
        }
      };
      var backdrop = document.getElementById('ppConfirmModalBackdrop');
      var titleEl = document.getElementById('ppConfirmModalTitle');
      var messageEl = document.getElementById('ppConfirmModalMessage');
      var cancelBtn = document.getElementById('ppConfirmModalCancel');
      var okBtn = document.getElementById('ppConfirmModalOk');
      var pendingForm = null;

      function closeModal() {
        if (!backdrop) return;
        backdrop.classList.remove('is-open');
        backdrop.setAttribute('aria-hidden', 'true');
        pendingForm = null;
      }

      function openModal(kind, form) {
        if (!backdrop || !confirmCopy[kind]) return;
        pendingForm = form;
        var copy = confirmCopy[kind];
        titleEl.textContent = copy.title;
        messageEl.textContent = copy.message;
        okBtn.textContent = copy.ok;
        okBtn.classList.toggle('pp-confirm-btn-danger', !!copy.danger);
        backdrop.classList.add('is-open');
        backdrop.setAttribute('aria-hidden', 'false');
      }

      document.querySelectorAll('.pp-question-confirm-form').forEach(function (form) {
        form.addEventListener('submit', function (event) {
          event.preventDefault();
          openModal(form.getAttribute('data-confirm') || 'delete', form);
        });
      });

      if (cancelBtn) {
        cancelBtn.addEventListener('click', closeModal);
      }
      if (backdrop) {
        backdrop.addEventListener('click', function (event) {
          if (event.target === backdrop) closeModal();
        });
      }
      if (okBtn) {
        okBtn.addEventListener('click', function () {
          if (pendingForm) {
            var submitForm = pendingForm;
            closeModal();
            submitForm.submit();
          }
        });
      }
    })();
  </script>
  <script>
    (function () {
      var meta = {
        categories: <?php echo json_encode($ppV2TargetCategories, JSON_UNESCAPED_UNICODE); ?>,
        categoryIds: <?php echo json_encode($ppCategoryIdByName, JSON_UNESCAPED_UNICODE); ?>
      };
      var targetSel = document.getElementById('target_column');
      var categorySel = document.getElementById('category_id');
      if (!targetSel || !categorySel) return;

      function applyTargetDefaults() {
        var target = targetSel.value;
        if (!target || !meta.categories[target]) {
          return;
        }
        var catName = meta.categories[target];
        if (meta.categoryIds[catName]) {
          categorySel.value = String(meta.categoryIds[catName]);
        }
      }

      targetSel.addEventListener('change', applyTargetDefaults);
      applyTargetDefaults();
    })();
  </script>

<?php elseif ($ppSubtab === 'users' && $ppView === 'detail'): ?>
  <?php
    // =========================================================================
    // HALAMAN DETAIL PENGGUNA SIAPKERJA (Gambar 4)
    // =========================================================================
    $requestedUserId = filter_input(INPUT_GET, 'user_id', FILTER_VALIDATE_INT);
    if (!$requestedUserId && $pdo !== null) {
        $requestedUserId = gig_profiling_resolve_user_id($pdo);
    }

    $detailUserRow = null;
    if ($pdo !== null && $requestedUserId) {
        $stmtDetail = $pdo->prepare('SELECT * FROM `users` WHERE `id` = :id LIMIT 1');
        $stmtDetail->execute([':id' => (int)$requestedUserId]);
        $detailUserRow = $stmtDetail->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    $dSearch = trim((string)($_GET['d_search'] ?? ''));
    $backUsersUrl = $ppUrl(['subtab' => 'users']);
  ?>

  <a href="<?php echo htmlspecialchars($backUsersUrl, ENT_QUOTES, 'UTF-8'); ?>" class="pp-back-link">
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
    Kembali ke Daftar Pengguna
  </a>

  <?php if (!$detailUserRow): ?>
    <section class="pp-card">
      <div class="empty-state">
        Data pengguna SIAPKerja tidak ditemukan atau koneksi database belum aktif.
      </div>
    </section>
  <?php else: ?>
    <?php
      $detailMetrics  = $ppEvaluateUserMetrics($detailUserRow);
      $detailSchedule = $detailMetrics['schedule'];
      $detailUserId   = (int)$detailUserRow['id'];
      $pctBadgeClass  = $detailMetrics['percent'] >= 80 ? 'pp-chip-pct-high' : 'pp-chip-pct-mid';
      $detailTargets  = gig_profile_v2_admin_target_snapshot($pdo, $detailUserId, $detailUserRow);
      $detailClearBackupCount = 0;
      foreach ($detailTargets as $tr) {
          if (!empty($tr['clear_backup_id'])) {
              $detailClearBackupCount++;
          }
      }
      $detailTestUser = gig_profiling_is_test_user_row($detailUserRow);
    ?>

    <!-- Card Ringkasan Pengguna & Kontrol Reset Jatah Hari Ini -->
    <section class="pp-card">
      <div class="pp-user-summary-card">
        <div class="pp-user-identity">
          <span class="pp-user-avatar" aria-hidden="true">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
          </span>
          <div>
            <h2 class="pp-user-name"><?php echo htmlspecialchars((string)$detailUserRow['name'], ENT_QUOTES, 'UTF-8'); ?></h2>
            <div class="pp-user-email"><?php echo htmlspecialchars((string)$detailUserRow['email'], ENT_QUOTES, 'UTF-8'); ?></div>
          </div>
        </div>

        <div class="pp-user-metrics">
          <div class="pp-user-metric">
            <div class="pp-user-metric-label">Kelengkapan Profil</div>
            <div>
              <span class="pp-chip <?php echo $pctBadgeClass; ?>"><?php echo (int)$detailMetrics['percent']; ?>%</span>
            </div>
          </div>
          <div class="pp-user-metric">
            <div class="pp-user-metric-label">Terisi</div>
            <div class="pp-user-metric-val"><?php echo (int)$detailMetrics['filled']; ?>/<?php echo (int)$detailMetrics['total']; ?></div>
          </div>
          <div class="pp-user-metric">
            <div class="pp-user-metric-label">Status Hari Ini</div>
            <div>
              <?php if ($detailMetrics['is_answered_today']): ?>
                <span class="pp-chip pp-chip-answered" title="<?php echo htmlspecialchars((string)$detailSchedule['reason'], ENT_QUOTES, 'UTF-8'); ?>">Sudah Menjawab</span>
              <?php else: ?>
                <span class="pp-chip pp-chip-pending-red" title="<?php echo htmlspecialchars((string)$detailSchedule['reason'], ENT_QUOTES, 'UTF-8'); ?>">Belum Menjawab</span>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <?php if ($detailTestUser): ?>
          <div class="pp-user-reset-wrap">
            <form method="POST" action="dashboard-admin.php?tab=profiling" style="margin:0;">
              <input type="hidden" name="tab" value="profiling" />
              <input type="hidden" name="action" value="reset_nudge_cooldown" />
              <input type="hidden" name="user_id" value="<?php echo $detailUserId; ?>" />
              <input type="hidden" name="return_subtab" value="users" />
              <input type="hidden" name="return_view" value="detail" />
              <input type="hidden" name="return_user_id" value="<?php echo $detailUserId; ?>" />
              <button type="submit" class="pp-btn-primary" title="Reset agar pop-up bisa langsung muncul lagi saat dites">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg>
                Reset Jatah Hari Ini
              </button>
            </form>
            <?php if ($detailClearBackupCount > 0): ?>
              <form
                method="POST"
                action="dashboard-admin.php?tab=profiling"
                style="margin:0;"
                onsubmit="return confirm('Pulihkan <?php echo (int)$detailClearBackupCount; ?> cadangan Set NULL? Data profil akan dikembalikan dari cadangan terakhir per target.');"
              >
                <input type="hidden" name="tab" value="profiling" />
                <input type="hidden" name="action" value="restore_clear_backup_all" />
                <input type="hidden" name="user_id" value="<?php echo $detailUserId; ?>" />
                <input type="hidden" name="return_subtab" value="users" />
                <input type="hidden" name="return_view" value="detail" />
                <input type="hidden" name="return_user_id" value="<?php echo $detailUserId; ?>" />
                <button type="submit" class="pp-btn-sm" title="Kembalikan semua target dari cadangan Set NULL">
                  Pulihkan Semua Cadangan (<?php echo (int)$detailClearBackupCount; ?>)
                </button>
              </form>
            <?php endif; ?>
            <span class="pp-reset-caption">Set NULL mengosongkan data profil prototipe (dengan cadangan DB). Hanya akun pengujian.</span>
          </div>
        <?php endif; ?>
      </div>
    </section>

    <!-- Tabel Status Kolom Tabel users / Status Data Profil SIAPKerja -->
    <section class="pp-card pp-card-flush">
      <div class="pp-card-head">
        <div class="pp-card-title-wrap">
          <span class="pp-icon-badge" aria-hidden="true">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
          </span>
          <div>
            <h2 class="pp-card-title">Status Data Profil SIAPKerja</h2>
            <p class="pp-card-desc">Delapan target data profil SIAPKerja, mode pertanyaan (NEW/VERIFY), dan keterangan kelengkapan.</p>
          </div>
        </div>

        <div class="pp-filter-bar">
          <div class="pp-search-wrap">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" id="ppDetailSearchInput" class="pp-search-input" placeholder="Cari data profil..." value="<?php echo htmlspecialchars($dSearch, ENT_QUOTES, 'UTF-8'); ?>" aria-label="Cari data profil" />
          </div>
        </div>
      </div>

      <div class="verify-table-wrap" style="border-top:none;">
        <table class="pp-table" id="ppDetailProfileTable">
          <thead>
            <tr>
              <th style="width:54px;">No</th>
              <th style="min-width:220px;">Data Profil</th>
              <th style="min-width:220px;">Nilai Saat Ini</th>
              <th style="width:105px;">Mode</th>
              <th style="min-width:210px;">Keterangan</th>
              <?php if ($detailTestUser): ?>
                <th style="width:155px;">Simulasi</th>
              <?php endif; ?>
            </tr>
          </thead>
          <tbody>
            <?php $rowNo = 0; ?>
            <?php foreach ($detailTargets as $targetRow): ?>
              <?php
                $rowNo++;
                $colKey = (string)$targetRow['key'];
                $friendlyLabel = (string)$targetRow['label'];
                $val = (string)$targetRow['value'];
                $modeLabel = (string)$targetRow['mode'];
                $clearBackupId = (int)($targetRow['clear_backup_id'] ?? 0);
                $isEmpty = $modeLabel === 'NEW' || $val === '' || $val === '—' || $val === 'Belum ada data';
                $displayVal = $isEmpty ? 'Belum ada data' : $val;
                $searchHaystack = strtolower($colKey . ' ' . $friendlyLabel . ' ' . $modeLabel . ' ' . ($isEmpty ? 'new kosong' : 'verify ' . $val));
              ?>
              <tr data-search="<?php echo htmlspecialchars($searchHaystack, ENT_QUOTES, 'UTF-8'); ?>">
                <td style="font-weight:700;color:#475569;"><?php echo $rowNo; ?></td>
                <td>
                  <div class="pp-col-pill-wrap">
                    <span class="pp-chip pp-chip-cat"><?php echo htmlspecialchars($friendlyLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                    <code class="pp-code"><?php echo htmlspecialchars($colKey, ENT_QUOTES, 'UTF-8'); ?></code>
                  </div>
                </td>
                <td>
                  <?php if ($isEmpty): ?>
                    <span class="pp-empty-val"><?php echo htmlspecialchars($displayVal, ENT_QUOTES, 'UTF-8'); ?></span>
                  <?php else: ?>
                    <span class="pp-val-text"><?php echo htmlspecialchars($displayVal, ENT_QUOTES, 'UTF-8'); ?></span>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if ($modeLabel === 'NEW'): ?>
                    <span class="pp-chip pp-chip-new">NEW</span>
                  <?php else: ?>
                    <span class="pp-chip pp-chip-verify">VERIFY</span>
                  <?php endif; ?>
                </td>
                <td style="font-size:0.83rem;color:#334155;">
                  <?php echo htmlspecialchars((string)$targetRow['note'], ENT_QUOTES, 'UTF-8'); ?>
                </td>
                <?php if ($detailTestUser): ?>
                  <td>
                    <?php if ($clearBackupId > 0): ?>
                      <form
                        method="POST"
                        action="dashboard-admin.php?tab=profiling"
                        style="display:inline;margin:0;"
                        onsubmit="return confirm('Pulihkan cadangan #<?php echo $clearBackupId; ?> untuk <?php echo htmlspecialchars($friendlyLabel, ENT_QUOTES, 'UTF-8'); ?>? Data saat ini pada target ini akan diganti isi cadangan.');"
                      >
                        <input type="hidden" name="tab" value="profiling" />
                        <input type="hidden" name="action" value="restore_clear_backup" />
                        <input type="hidden" name="user_id" value="<?php echo $detailUserId; ?>" />
                        <input type="hidden" name="column_name" value="<?php echo htmlspecialchars($colKey, ENT_QUOTES, 'UTF-8'); ?>" />
                        <input type="hidden" name="return_subtab" value="users" />
                        <input type="hidden" name="return_view" value="detail" />
                        <input type="hidden" name="return_user_id" value="<?php echo $detailUserId; ?>" />
                        <button type="submit" class="pp-btn-sm" title="Kembalikan data dari cadangan Set NULL">Pulihkan Cadangan</button>
                      </form>
                    <?php elseif ($isEmpty || $modeLabel === 'NEW'): ?>
                      <span class="pp-sim-ready">Siap Ditanyakan</span>
                    <?php else: ?>
                      <form
                        method="POST"
                        action="dashboard-admin.php?tab=profiling"
                        style="display:inline;margin:0;"
                        onsubmit="return confirm('Hapus semua data <?php echo htmlspecialchars($friendlyLabel, ENT_QUOTES, 'UTF-8'); ?> dari profil pengujian ini? Tindakan tidak dapat dibatalkan kecuali lewat Pulihkan Cadangan. Cadangan otomatis dibuat sebelum penghapusan.');"
                      >
                        <input type="hidden" name="tab" value="profiling" />
                        <input type="hidden" name="action" value="clear_user_column" />
                        <input type="hidden" name="user_id" value="<?php echo $detailUserId; ?>" />
                        <input type="hidden" name="column_name" value="<?php echo htmlspecialchars($colKey, ENT_QUOTES, 'UTF-8'); ?>" />
                        <input type="hidden" name="return_subtab" value="users" />
                        <input type="hidden" name="return_view" value="detail" />
                        <input type="hidden" name="return_user_id" value="<?php echo $detailUserId; ?>" />
                        <button type="submit" class="pp-btn-sm danger" title="Kosongkan target di profil (akun pengujian, dengan cadangan)">Set NULL</button>
                      </form>
                    <?php endif; ?>
                  </td>
                <?php endif; ?>
              </tr>
            <?php endforeach; ?>
            <tr id="ppDetailNoMatchRow" style="display:none;">
              <td colspan="6">
                <div class="empty-state" style="margin:12px;">Tidak ada data profil yang cocok dengan pencarian.</div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="pp-detail-foot-note">
        <strong>Catatan:</strong> <em>Kontrol simulasi ini hanya untuk keperluan prototype dan tidak tersedia di sistem operasional.</em>
      </div>
    </section>

    <script>
      (function () {
        var searchInput = document.getElementById('ppDetailSearchInput');
        var table = document.getElementById('ppDetailProfileTable');
        var emptyRow = document.getElementById('ppDetailNoMatchRow');
        if (!searchInput || !table) return;

        function applyDetailFilter() {
          var q = (searchInput.value || '').trim().toLowerCase();
          var rows = table.querySelectorAll('tbody tr[data-search]');
          var visibleCount = 0;
          rows.forEach(function (tr) {
            var hay = tr.getAttribute('data-search') || '';
            var match = q === '' || hay.indexOf(q) !== -1;
            tr.style.display = match ? '' : 'none';
            if (match) visibleCount++;
          });
          if (emptyRow) {
            emptyRow.style.display = visibleCount === 0 ? '' : 'none';
          }
        }

        searchInput.addEventListener('input', applyDetailFilter);
        if (searchInput.value) applyDetailFilter();
      })();
    </script>
  <?php endif; ?>

<?php else: ?>
  <?php
    // =========================================================================
    // TAB DAFTAR PENGGUNA SIAPKERJA (DEFAULT, Gambar 3)
    // =========================================================================
    $allUsers = $pdo !== null
        ? $pdo->query('SELECT * FROM `users` ORDER BY `id` ASC')->fetchAll(PDO::FETCH_ASSOC)
        : [];

    $uSearch = trim((string)($_GET['u_search'] ?? ''));
    if ($uSearch === '' && $searchQ !== '') {
        $uSearch = $searchQ;
    }

    $filteredUsers = array_values(array_filter(
        $allUsers,
        static function (array $u) use ($uSearch): bool {
            if ($uSearch === '') {
                return true;
            }
            $needle = strtolower($uSearch);
            return str_contains(strtolower((string)($u['name'] ?? '')), $needle)
                || str_contains(strtolower((string)($u['email'] ?? '')), $needle);
        }
    ));

    $uTotalFiltered = count($filteredUsers);
    $uTotalPages    = max(1, (int)ceil($uTotalFiltered / $ppPerPage));
    $uPage          = max(1, min($uTotalPages, (int)($_GET['u_page'] ?? 1)));
    $uOffset        = ($uPage - 1) * $ppPerPage;
    $pagedUsers     = array_slice($filteredUsers, $uOffset, $ppPerPage);
    $uShowStart     = $uTotalFiltered > 0 ? $uOffset + 1 : 0;
    $uShowEnd       = $uTotalFiltered > 0 ? min($uTotalFiltered, $uOffset + count($pagedUsers)) : 0;
  ?>

  <section class="pp-card pp-card-flush">
    <div class="pp-card-head">
      <div class="pp-card-title-wrap">
        <span class="pp-icon-badge" aria-hidden="true">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
        </span>
        <div>
          <h2 class="pp-card-title">Daftar Pengguna SIAPKerja</h2>
          <p class="pp-card-desc">Kelengkapan profil berdasarkan delapan target data SIAPKerja (selaras dengan pop-up dan halaman Profil).</p>
        </div>
      </div>

      <form method="GET" action="dashboard-admin.php" class="pp-filter-bar">
        <input type="hidden" name="tab" value="profiling" />
        <input type="hidden" name="subtab" value="users" />
        <div class="pp-search-wrap">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
          <input type="text" name="u_search" class="pp-search-input" placeholder="Cari pengguna (nama atau email)..." value="<?php echo htmlspecialchars($uSearch, ENT_QUOTES, 'UTF-8'); ?>" />
        </div>
        <?php if ($uSearch !== ''): ?>
          <a href="<?php echo htmlspecialchars($ppUrl(['subtab' => 'users']), ENT_QUOTES, 'UTF-8'); ?>" class="pp-btn-sm">Reset</a>
        <?php endif; ?>
      </form>
    </div>

    <div class="verify-table-wrap" style="border-top:none;">
      <table class="pp-table">
        <thead>
          <tr>
            <th style="width:54px;">No</th>
            <th>Nama Pengguna</th>
            <th>Email</th>
            <th style="width:155px;">Kelengkapan Profil</th>
            <th style="width:95px;">Terisi</th>
            <th style="width:165px;">Status Hari Ini</th>
            <th style="width:150px;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($pagedUsers === []): ?>
            <tr>
              <td colspan="7">
                <div class="empty-state" style="margin:12px;">
                  <?php if ($pdo === null): ?>
                    Koneksi database tidak tersedia saat ini.
                  <?php elseif ($uSearch !== ''): ?>
                    Tidak ada pengguna SIAPKerja yang cocok dengan pencarian &ldquo;<?php echo htmlspecialchars($uSearch, ENT_QUOTES, 'UTF-8'); ?>&rdquo;.
                  <?php else: ?>
                    Belum ada pengguna SIAPKerja yang terdaftar di tabel <code class="pp-code">users</code>.
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endif; ?>
          <?php foreach ($pagedUsers as $idx => $uRow): ?>
            <?php
              $uMetrics = $ppEvaluateUserMetrics($uRow);
              $pctClass = $uMetrics['percent'] >= 80 ? 'pp-chip-pct-high' : 'pp-chip-pct-mid';
              $detailUrl = $ppUrl([
                  'subtab'  => 'users',
                  'view'    => 'detail',
                  'user_id' => (int)$uRow['id'],
              ]);
            ?>
            <tr>
              <td style="font-weight:700;color:#475569;"><?php echo (int)($uOffset + $idx + 1); ?></td>
              <td><strong style="color:#0f172a;"><?php echo htmlspecialchars((string)$uRow['name'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
              <td style="color:#475569;"><?php echo htmlspecialchars((string)$uRow['email'], ENT_QUOTES, 'UTF-8'); ?></td>
              <td>
                <span class="pp-chip <?php echo $pctClass; ?>"><?php echo (int)$uMetrics['percent']; ?>%</span>
              </td>
              <td style="font-weight:700;color:#1e293b;">
                <?php echo (int)$uMetrics['filled']; ?>/<?php echo (int)$uMetrics['total']; ?>
              </td>
              <td>
                <?php if ($uMetrics['is_answered_today']): ?>
                  <span class="pp-chip pp-chip-answered">Sudah Menjawab</span>
                <?php else: ?>
                  <span class="pp-chip pp-chip-pending">Belum Menjawab</span>
                <?php endif; ?>
              </td>
              <td>
                <a href="<?php echo htmlspecialchars($detailUrl, ENT_QUOTES, 'UTF-8'); ?>" class="pp-btn-sm">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                  Lihat Detail
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div class="pp-pagination-bar">
      <div>
        <?php if ($uTotalFiltered > 0): ?>
          Menampilkan <?php echo (int)$uShowStart; ?>&ndash;<?php echo (int)$uShowEnd; ?> dari <?php echo (int)$uTotalFiltered; ?> pengguna
        <?php else: ?>
          Menampilkan 0 dari 0 pengguna
        <?php endif; ?>
      </div>
      <div class="pp-pagination-controls">
        <span class="pp-perpage-pill">20 per halaman</span>
        <?php
          $uPageLink = static function (int $p) use ($ppUrl, $uSearch): string {
              return $ppUrl([
                  'subtab'   => 'users',
                  'u_search' => $uSearch,
                  'u_page'   => $p,
              ]);
          };
        ?>
        <a href="<?php echo htmlspecialchars($uPageLink(max(1, $uPage - 1)), ENT_QUOTES, 'UTF-8'); ?>"
           class="pp-page-btn <?php echo $uPage <= 1 ? 'disabled' : ''; ?>" aria-label="Halaman sebelumnya">&lsaquo;</a>
        <?php for ($p = 1; $p <= $uTotalPages; $p++): ?>
          <a href="<?php echo htmlspecialchars($uPageLink($p), ENT_QUOTES, 'UTF-8'); ?>"
             class="pp-page-btn <?php echo $p === $uPage ? 'active' : ''; ?>"><?php echo $p; ?></a>
        <?php endfor; ?>
        <a href="<?php echo htmlspecialchars($uPageLink(min($uTotalPages, $uPage + 1)), ENT_QUOTES, 'UTF-8'); ?>"
           class="pp-page-btn <?php echo $uPage >= $uTotalPages ? 'disabled' : ''; ?>" aria-label="Halaman berikutnya">&rsaquo;</a>
      </div>
    </div>
  </section>
<?php endif; ?>
