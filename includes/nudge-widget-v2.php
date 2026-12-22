<?php
/**
 * PREVIEW COMPONENT ONLY: Pop-up Progressive Profiling SIAPKerja V2
 *
 * Komponen preview interaktif terpisah dari `includes/nudge-widget.php` (V1).
 * Mode preview memakai data simulasi di sisi klien.
 * Mode live ($pp2LiveMode) membaca dan menyimpan profile_v2_records
 * lewat get_nudge.php?scope=v2 dan save_nudge.php.
 */
declare(strict_types=1);

$pp2DisableWidget = $pp2DisableWidget ?? false;
if (!empty($pp2DisableWidget)) {
    return;
}

require_once __DIR__ . '/profile-v2-location-picker.php';
require_once __DIR__ . '/profile-v2.php';
require_once __DIR__ . '/profile-v2-education-rules.php';
gig_profile_v2_location_picker_assets();
gig_profile_v2_education_rules_assets();
$pp2LanguageLevels = gig_profile_v2_language_levels();
$pp2LanguageLevelLegacy = gig_profile_v2_language_level_legacy_aliases();
$pp2LanguageOptions = gig_profile_v2_language_options();
?>
<style>
  /* =========================================================================
     POP-UP PROGRESSIVE PROFILING SIAPKERJA V2 (FLOATING ~480px KANAN BAWAH)
     ========================================================================= */
  .pp2-fab {
    position: fixed;
    right: 24px;
    bottom: 20px;
    z-index: 1090;
    display: none;
    align-items: center;
    justify-content: center;
    gap: 10px;
    box-sizing: border-box;
    max-width: 22rem;
    overflow: hidden;
    white-space: nowrap;
    background: linear-gradient(135deg, #09b8a7 0%, #0ea5e9 100%);
    color: #ffffff;
    border: none;
    border-radius: 999px;
    padding: 11px 18px;
    font-family: 'Plus Jakarta Sans', 'Inter', system-ui, -apple-system, sans-serif;
    font-size: 0.85rem;
    font-weight: 800;
    cursor: pointer;
    box-shadow: 0 10px 25px rgba(14, 165, 233, 0.35);
    transition:
      max-width 0.3s ease,
      width 0.3s ease,
      height 0.3s ease,
      min-height 0.3s ease,
      padding 0.3s ease,
      gap 0.3s ease,
      border-radius 0.3s ease,
      transform 0.18s ease,
      box-shadow 0.18s ease;
  }
  .pp2-fab.is-visible {
    display: inline-flex;
  }
  .pp2-fab:hover {
    transform: translateY(-2px);
    box-shadow: 0 14px 30px rgba(14, 165, 233, 0.45);
  }
  .pp2-fab-icon {
    flex-shrink: 0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    line-height: 0;
    transition: opacity 0.3s ease, transform 0.3s ease;
  }
  .pp2-fab-icon svg {
    display: block;
  }
  .pp2-fab.is-collapsed .pp2-fab-icon svg {
    width: 22px;
    height: 22px;
  }
  .pp2-fab-label,
  .pp2-fab-pct {
    transition: opacity 0.3s ease, max-width 0.3s ease, padding 0.3s ease, margin 0.3s ease;
  }
  .pp2-fab-label {
    max-width: 12rem;
  }
  .pp2-fab-pct {
    background: rgba(255, 255, 255, 0.24);
    padding: 2px 9px;
    border-radius: 999px;
    font-size: 0.75rem;
    font-weight: 800;
    max-width: 4.5rem;
  }
  .pp2-fab.is-collapsed {
    width: 52px;
    height: 52px;
    min-width: 52px;
    min-height: 52px;
    max-width: 52px;
    padding: 0;
    gap: 0;
    border-radius: 50%;
  }
  .pp2-fab.is-collapsed .pp2-fab-label,
  .pp2-fab.is-collapsed .pp2-fab-pct {
    opacity: 0;
    max-width: 0;
    margin: 0;
    padding: 0;
    overflow: hidden;
    pointer-events: none;
  }

  .pp2-popup {
    position: fixed;
    right: 24px;
    bottom: 76px;
    z-index: 1100;
    width: 480px;
    max-width: calc(100vw - 32px);
    max-height: calc(100vh - 96px);
    background: #ffffff;
    border: 1px solid #dbe4f0;
    border-radius: 18px;
    box-shadow: 0 22px 56px rgba(15, 23, 42, 0.22);
    font-family: 'Plus Jakarta Sans', 'Inter', system-ui, -apple-system, sans-serif;
    color: #0f172a;
    display: none;
    flex-direction: column;
    overflow: hidden;
    box-sizing: border-box;
    animation: pp2SlideUp 0.22s cubic-bezier(0.16, 1, 0.3, 1);
  }
  .pp2-popup.is-open {
    display: flex;
  }
  .pp2-popup *,
  .pp2-popup *::before,
  .pp2-popup *::after {
    box-sizing: border-box;
  }
  @keyframes pp2SlideUp {
    from { opacity: 0; transform: translateY(14px); }
    to { opacity: 1; transform: translateY(0); }
  }

  /* Header (Pinned Top) */
  .pp2-header {
    padding: 16px 18px 12px;
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
    background: #ffffff;
    flex-shrink: 0;
  }
  .pp2-header-left {
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 0;
  }
  .pp2-app-icon {
    width: 40px;
    height: 40px;
    border-radius: 11px;
    background: linear-gradient(135deg, #2563eb 0%, #4f46e5 100%);
    color: #ffffff;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    box-shadow: 0 6px 14px rgba(37, 99, 235, 0.28);
  }
  .pp2-title {
    font-size: 0.98rem;
    font-weight: 800;
    color: #0f172a;
    line-height: 1.25;
    margin: 0;
  }
  .pp2-subtitle {
    font-size: 0.78rem;
    color: #64748b;
    margin: 2px 0 0;
    line-height: 1.35;
  }
  .pp2-close-btn {
    width: 30px;
    height: 30px;
    border-radius: 9px;
    border: 1px solid #e2e8f0;
    background: #f8fafc;
    color: #334155;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    flex-shrink: 0;
    font-size: 1rem;
    font-weight: 700;
    transition: background-color 0.15s ease, color 0.15s ease;
  }
  .pp2-close-btn:hover {
    background: #e2e8f0;
    color: #0f172a;
  }

  /* Progress Indicator (Pinned Top) */
  .pp2-top-pinned {
    padding: 0 18px 12px;
    background: #ffffff;
    border-bottom: 1px solid #eef2f7;
    flex-shrink: 0;
  }
  .pp2-progress-card {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 9px 12px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
  }
  .pp2-progress-text {
    font-size: 0.78rem;
    font-weight: 800;
    color: #0f172a;
    white-space: nowrap;
  }
  .pp2-progress-track {
    flex: 1;
    height: 8px;
    background: #e2e8f0;
    border-radius: 999px;
    overflow: hidden;
    min-width: 60px;
  }
  .pp2-progress-fill {
    height: 100%;
    border-radius: 999px;
    background: linear-gradient(90deg, #0ea5e9 0%, #2563eb 45%, #7c3aed 100%);
    transition: width 0.3s ease;
  }
  .pp2-progress-pct {
    background: #eff6ff;
    color: #1d4ed8;
    font-size: 0.76rem;
    font-weight: 800;
    padding: 3px 9px;
    border-radius: 999px;
    white-space: nowrap;
  }

  /* Badges & Identity Row */
  .pp2-identity-row {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
    margin-top: 11px;
  }
  .pp2-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 11px;
    border-radius: 999px;
    font-size: 0.74rem;
    font-weight: 700;
    line-height: 1.3;
  }
  .pp2-pill-cat {
    background: #eff6ff;
    color: #1d4ed8;
    border: 1px solid #dbeafe;
  }
  .pp2-pill-mode-new {
    background: #f1f5f9;
    color: #1e293b;
    border: 1px solid #e2e8f0;
  }
  .pp2-pill-mode-verify {
    background: #ecfeff;
    color: #0f766e;
    border: 1px solid #cffafe;
  }

  /* Stepper (Pinned when inside multi-step form) */
  .pp2-stepper {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    margin-top: 12px;
    padding: 2px 4px 0;
    position: relative;
  }
  .pp2-step {
    flex: 1;
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    position: relative;
    z-index: 1;
  }
  .pp2-step:not(:last-child)::after {
    content: "";
    position: absolute;
    top: 13px;
    left: calc(50% + 15px);
    right: calc(-50% + 15px);
    height: 2px;
    background: #cbd5e1;
    z-index: 0;
  }
  .pp2-step.is-done:not(:last-child)::after {
    background: #2563eb;
  }
  .pp2-step-num {
    width: 26px;
    height: 26px;
    border-radius: 50%;
    border: 1.5px solid #cbd5e1;
    background: #ffffff;
    color: #64748b;
    font-size: 0.74rem;
    font-weight: 800;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    position: relative;
    z-index: 1;
  }
  .pp2-step.is-active .pp2-step-num {
    background: linear-gradient(135deg, #2563eb 0%, #4f46e5 100%);
    border-color: #2563eb;
    color: #ffffff;
    box-shadow: 0 3px 10px rgba(37, 99, 235, 0.28);
  }
  .pp2-step.is-done .pp2-step-num {
    background: #2563eb;
    border-color: #2563eb;
    color: #ffffff;
  }
  .pp2-step-label {
    font-size: 0.71rem;
    font-weight: 600;
    color: #64748b;
    margin-top: 5px;
    line-height: 1.25;
    padding: 0 3px;
  }
  .pp2-step.is-active .pp2-step-label {
    color: #1d4ed8;
    font-weight: 800;
  }

  /* Scrollable Body */
  .pp2-body {
    flex: 1 1 auto;
    min-height: 0;
    overflow-y: auto;
    overflow-x: hidden;
    padding: 15px 18px;
    background: #ffffff;
  }
  .pp2-body::-webkit-scrollbar {
    width: 6px;
  }
  .pp2-body::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 999px;
  }

  .pp2-question {
    font-size: 0.96rem;
    font-weight: 800;
    color: #0f172a;
    line-height: 1.42;
    margin: 0 0 14px;
  }

  /* Inner Form Card */
  .pp2-inner-card {
    border: 1px solid #e2e8f0;
    border-radius: 13px;
    padding: 14px 15px;
    background: #ffffff;
  }
  .pp2-inner-title {
    font-size: 0.92rem;
    font-weight: 800;
    color: #0f172a;
    margin: 0 0 2px;
  }
  .pp2-inner-sub {
    font-size: 0.76rem;
    color: #64748b;
    margin: 0 0 12px;
    line-height: 1.38;
  }

  /* Form Controls */
  .pp2-field {
    margin-bottom: 11px;
  }
  .pp2-field:last-child {
    margin-bottom: 0;
  }
  .pp2-field-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
  }
  .pp2-field-row-wide {
    display: grid;
    grid-template-columns: 1.55fr 0.75fr;
    gap: 10px;
  }
  .pp2-label {
    display: block;
    font-size: 0.78rem;
    font-weight: 700;
    color: #1e293b;
    margin-bottom: 5px;
  }
  .pp2-req {
    color: #dc2626;
  }
  .pp2-opt {
    font-weight: 500;
    color: #64748b;
  }
  .pp2-input,
  .pp2-select,
  .pp2-textarea {
    width: 100%;
    padding: 9px 11px;
    border: 1px solid #cbd5e1;
    border-radius: 10px;
    font: inherit;
    font-size: 0.84rem;
    color: #0f172a;
    background: #ffffff;
    outline: none;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
  }
  .pp2-textarea {
    resize: vertical;
    min-height: 76px;
    line-height: 1.45;
  }
  .pp2-input:focus,
  .pp2-select:focus,
  .pp2-textarea:focus {
    border-color: #2563eb;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
  }
  .pp2-input:disabled,
  .pp2-select:disabled {
    background: #f1f5f9;
    color: #94a3b8;
    cursor: not-allowed;
  }
  .pp2-field-hint {
    font-size: 0.71rem;
    color: #64748b;
    margin-top: 4px;
    line-height: 1.35;
  }
  .pp2-field-err {
    font-size: 0.73rem;
    color: #dc2626;
    font-weight: 600;
    margin-top: 4px;
  }
  .pp2-preview-tag {
    display: inline-block;
    background: #fef3c7;
    color: #92400e;
    border: 1px solid #fde68a;
    border-radius: 6px;
    padding: 1px 6px;
    font-size: 0.66rem;
    font-weight: 800;
    vertical-align: middle;
    margin-left: 4px;
  }

  /* Choice Cards (Ya, saya punya | Belum memiliki) */
  .pp2-choice-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
  }
  .pp2-choice-card {
    display: flex;
    align-items: center;
    gap: 9px;
    padding: 12px 11px;
    border: 1.5px solid #dbe4f0;
    border-radius: 12px;
    background: #ffffff;
    cursor: pointer;
    font: inherit;
    text-align: left;
    color: #0f172a;
    transition: border-color 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
  }
  .pp2-choice-card:hover {
    border-color: #2563eb;
    background: #f8fbff;
    box-shadow: 0 4px 12px rgba(37, 99, 235, 0.08);
  }
  .pp2-choice-radio {
    width: 17px;
    height: 17px;
    border-radius: 50%;
    border: 1.5px solid #1e3a8a;
    flex-shrink: 0;
  }
  .pp2-choice-icon {
    width: 30px;
    height: 30px;
    border-radius: 8px;
    background: #eff6ff;
    color: #1d4ed8;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
  }
  .pp2-choice-text {
    font-size: 0.84rem;
    font-weight: 800;
    color: #0f172a;
  }

  /* Radio Pills (Tipe Lokasi) */
  .pp2-radio-pills {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
  }
  .pp2-radio-pill {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 7px 13px;
    border: 1px solid #cbd5e1;
    border-radius: 10px;
    background: #ffffff;
    font-size: 0.81rem;
    font-weight: 600;
    color: #334155;
    cursor: pointer;
  }
  .pp2-radio-pill.is-checked {
    border-color: #2563eb;
    background: #eff6ff;
    color: #1d4ed8;
    font-weight: 700;
  }
  .pp2-radio-pill input {
    accent-color: #2563eb;
    margin: 0;
  }

  /* Creatable & Searchable Select */
  .pp2-combo {
    position: relative;
  }
  .pp2-combo-menu {
    position: absolute;
    top: calc(100% + 4px);
    left: 0;
    right: 0;
    max-height: 175px;
    overflow-y: auto;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 10px;
    box-shadow: 0 12px 26px rgba(15, 23, 42, 0.14);
    z-index: 30;
    display: none;
  }
  .pp2-combo-menu.is-open {
    display: block;
  }
  .pp2-combo-item {
    display: block;
    width: 100%;
    text-align: left;
    padding: 8px 11px;
    border: none;
    background: transparent;
    font: inherit;
    font-size: 0.82rem;
    color: #0f172a;
    cursor: pointer;
  }
  .pp2-combo-item:hover {
    background: #eff6ff;
    color: #1d4ed8;
  }
  .pp2-combo-item.is-create {
    font-weight: 700;
    color: #1d4ed8;
    border-bottom: 1px solid #eef2f7;
    background: #f8fbff;
  }
  .pp2-combo-empty {
    padding: 9px 11px;
    font-size: 0.78rem;
    color: #64748b;
  }

  .pp2-lang-combo .pp2-combo-menu.pp2-lang-menu {
    max-height: none;
    padding: 0;
    overflow: hidden;
    display: none;
  }
  .pp2-lang-combo .pp2-combo-menu.pp2-lang-menu.is-open {
    display: flex;
    flex-direction: column;
  }
  .pp2-lang-trigger {
    width: 100%;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 9px 11px;
    border: 1px solid #cbd5e1;
    border-radius: 10px;
    background: #fff;
    font: inherit;
    font-size: 0.84rem;
    font-weight: 400;
    line-height: 1.45;
    text-align: left;
    cursor: pointer;
    color: #0f172a;
  }
  .pp2-lang-trigger:hover { border-color: #0ea5e9; }
  .pp2-lang-trigger:focus-visible {
    outline: 2px solid #0ea5e9;
    outline-offset: 2px;
  }
  .pp2-lang-trigger-label {
    font-size: 0.84rem;
    font-weight: 400;
    line-height: 1.45;
    color: #0f172a;
  }
  .pp2-lang-trigger-chevron {
    color: #64748b;
    font-size: 1.2rem;
    line-height: 1;
    transform: rotate(90deg);
    flex-shrink: 0;
  }
  .pp2-lang-search-wrap {
    padding: 8px;
    border-bottom: 1px solid #e2e8f0;
    flex: 0 0 auto;
  }
  .pp2-lang-search-wrap .pp2-lang-search {
    width: 100%;
    box-sizing: border-box;
  }
  .pp2-lang-search-wrap .pp2-lang-search::placeholder {
    color: #0f172a;
    opacity: 1;
    font-size: 0.84rem;
    font-weight: 400;
  }
  .pp2-lang-options {
    max-height: 220px;
    overflow-y: auto;
    padding: 4px 0 6px;
  }
  .pp2-lang-option {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 8px 12px;
    cursor: pointer;
    font-size: 0.82rem;
    color: #0f172a;
    line-height: 1.35;
  }
  .pp2-lang-option:hover { background: #f8fafc; }
  .pp2-lang-option input {
    margin: 3px 0 0;
    accent-color: #2563eb;
    flex-shrink: 0;
  }

  /* Location Hierarchy Box */
  .pp2-loc-box {
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 10px;
    background: #f8fafc;
  }
  .pp2-loc-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 8px;
  }
  .pp2-loc-summary {
    margin-top: 7px;
    font-size: 0.74rem;
    color: #334155;
    font-weight: 600;
  }

  /* Skills Chips */
  .pp2-chip-box {
    display: flex;
    flex-wrap: wrap;
    gap: 7px;
    margin-bottom: 10px;
  }
  .pp2-skill-chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 10px;
    border-radius: 999px;
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    color: #1e40af;
    font-size: 0.78rem;
    font-weight: 700;
    max-width: 100%;
    word-break: break-word;
  }
  .pp2-skill-chip button {
    border: none;
    background: rgba(30, 64, 175, 0.12);
    color: #1e40af;
    width: 17px;
    height: 17px;
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    font-size: 0.75rem;
    font-weight: 800;
    line-height: 1;
    padding: 0;
  }
  .pp2-skill-chip button:hover {
    background: #dc2626;
    color: #ffffff;
  }

  /* File Upload SIAPKerja Style */
  .pp2-existing-file {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding: 8px 11px;
    border: 1px solid #cbd5e1;
    border-radius: 10px;
    background: #f8fafc;
    font-size: 0.79rem;
    font-weight: 700;
    color: #1e293b;
    margin-bottom: 8px;
  }
  .pp2-existing-file-actions {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    flex-shrink: 0;
  }
  .pp2-mini-link {
    border: none;
    background: none;
    color: #2563eb;
    font: inherit;
    font-size: 0.74rem;
    font-weight: 700;
    cursor: pointer;
    padding: 2px 4px;
  }
  .pp2-mini-link.danger {
    color: #dc2626;
  }
  .pp2-doc-attached-label {
    margin: 0 0 8px;
    font-size: 0.76rem;
    font-weight: 600;
    color: #64748b;
  }
  .pp2-doc-icon-btn {
    border: none;
    background: transparent;
    width: 32px;
    height: 32px;
    border-radius: 8px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    color: #475569;
    padding: 0;
    text-decoration: none;
  }
  .pp2-doc-icon-btn:hover {
    background: #f1f5f9;
    color: #0f172a;
  }
  .pp2-doc-icon-btn.danger:hover {
    background: #fef2f2;
    color: #b42318;
  }
  .pp2-dropzone {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 10px 12px;
    border: 1.5px dashed #cbd5e1;
    border-radius: 10px;
    background: #ffffff;
    cursor: pointer;
    transition: border-color 0.15s ease, background-color 0.15s ease;
  }
  .pp2-dropzone:hover {
    border-color: #2563eb;
    background: #f8fbff;
  }
  .pp2-dropzone-text {
    font-size: 0.79rem;
    color: #64748b;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }
  .pp2-upload-btn {
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #0f172a;
    border-radius: 8px;
    padding: 5px 12px;
    font: inherit;
    font-size: 0.77rem;
    font-weight: 700;
    cursor: pointer;
    flex-shrink: 0;
  }

  /* Verify Summary Card */
  .pp2-summary-card {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 13px 14px;
    border: 1px solid #dbe4f0;
    border-radius: 13px;
    background: #ffffff;
    margin-bottom: 13px;
  }
  .pp2-summary-icon {
    width: 44px;
    height: 44px;
    border-radius: 11px;
    background: #eff6ff;
    color: #2563eb;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
  }
  .pp2-summary-main {
    font-size: 0.94rem;
    font-weight: 800;
    color: #0f172a;
    margin: 0 0 3px;
    line-height: 1.3;
  }
  .pp2-summary-line {
    font-size: 0.8rem;
    color: #334155;
    line-height: 1.45;
    margin: 1px 0;
  }
  .pp2-summary-muted {
    font-size: 0.77rem;
    color: #64748b;
    line-height: 1.4;
    margin-top: 3px;
  }
  .pp2-verify-actions {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
  }

  /* Error Banner Inside Body */
  .pp2-alert-err {
    margin-top: 10px;
    padding: 8px 11px;
    border-radius: 9px;
    background: #fee2e2;
    color: #991b1b;
    border: 1px solid #fecaca;
    font-size: 0.78rem;
    font-weight: 700;
  }
  .pp2-alert-info {
    margin-top: 10px;
    padding: 8px 11px;
    border-radius: 9px;
    background: #eff6ff;
    color: #1e3a8a;
    border: 1px solid #bfdbfe;
    font-size: 0.78rem;
    font-weight: 700;
  }
  .pp2-alert-info .pp2-thanks-profile-link {
    color: #1d4ed8;
    font-weight: 800;
    text-decoration: underline;
    text-underline-offset: 2px;
  }
  .pp2-alert-info .pp2-thanks-profile-link:hover,
  .pp2-alert-info .pp2-thanks-profile-link:focus {
    color: #1e40af;
  }
  .pp2-footer .pp2-btn-random {
    flex: 1 1 100%;
  }

  /* Thank You Screen */
  .pp2-thanks {
    text-align: center;
    padding: 16px 12px 10px;
  }
  .pp2-thanks-icon {
    width: 62px;
    height: 62px;
    border-radius: 50%;
    background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);
    color: #ffffff;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 14px;
    box-shadow: 0 10px 24px rgba(22, 163, 74, 0.28);
  }
  .pp2-thanks-title {
    font-size: 1.35rem;
    font-weight: 800;
    color: #0f172a;
    margin: 0 0 8px;
  }
  .pp2-thanks-msg {
    font-size: 0.86rem;
    color: #475569;
    line-height: 1.5;
    margin: 0 0 18px;
  }

  /* Footer (Pinned Bottom) */
  .pp2-footer {
    padding: 12px 18px;
    border-top: 1px solid #eef2f7;
    background: #ffffff;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    flex-wrap: wrap;
    flex-shrink: 0;
  }
  .pp2-footer-meta {
    font-size: 0.78rem;
    font-weight: 700;
    color: #475569;
  }
  .pp2-footer-right {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-left: auto;
  }

  /* Buttons */
  .pp2-btn {
    border: none;
    border-radius: 10px;
    padding: 9px 15px;
    font: inherit;
    font-size: 0.82rem;
    font-weight: 700;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    line-height: 1.25;
    transition: all 0.15s ease;
    white-space: nowrap;
  }
  .pp2-btn:disabled {
    opacity: 0.45;
    cursor: not-allowed;
  }
  .pp2-btn-primary {
    background: linear-gradient(135deg, #0ea5e9 0%, #2563eb 55%, #5b21b6 100%);
    color: #ffffff;
    box-shadow: 0 6px 16px rgba(37, 99, 235, 0.25);
  }
  .pp2-btn-primary:hover:not(:disabled) {
    filter: brightness(1.04);
  }
  .pp2-btn-secondary {
    background: #ffffff;
    color: #1e293b;
    border: 1px solid #cbd5e1;
  }
  .pp2-btn-secondary:hover:not(:disabled) {
    background: #f8fafc;
    border-color: #94a3b8;
  }
  .pp2-btn-random {
    background: #eff6ff;
    color: #1d4ed8;
    border: 1px solid #dbeafe;
  }
  .pp2-btn-random:hover:not(:disabled) {
    background: #dbeafe;
  }
  .pp2-btn-verify-ok {
    background: #bbf7d0;
    color: #14532d;
    border: 1px solid #86efac;
  }
  .pp2-btn-verify-ok:hover {
    background: #86efac;
  }
  .pp2-btn-verify-edit {
    background: #ffffff;
    color: #1d4ed8;
    border: 1.5px solid #2563eb;
  }
  .pp2-btn-verify-edit:hover {
    background: #eff6ff;
  }
  .pp2-btn-ghost {
    background: transparent;
    color: #64748b;
    padding: 9px 12px;
  }
  .pp2-btn-ghost:hover {
    color: #0f172a;
    background: #f1f5f9;
  }

  /* Mobile Responsive */
  @media (max-width: 560px) {
    .pp2-popup {
      right: 12px;
      left: 12px;
      bottom: 68px;
      width: auto;
      max-width: none;
      max-height: calc(100vh - 84px);
    }
    .pp2-fab {
      right: 12px;
      bottom: 14px;
      max-width: calc(100vw - 24px);
    }
    .pp2-fab.is-collapsed {
      width: 48px;
      height: 48px;
      min-width: 48px;
      min-height: 48px;
      max-width: 48px;
    }
    .pp2-field-row,
    .pp2-field-row-wide,
    .pp2-choice-grid,
    .pp2-verify-actions,
    .pp2-loc-grid {
      grid-template-columns: 1fr;
    }
  }
</style>

<!-- FAB Lengkapi Profil (V2). Mode live tidak menampilkan preset 7/8. -->
<button type="button" class="pp2-fab" id="pp2FabBtn" title="Buka pertanyaan pelengkapan profil" aria-label="Lengkapi Profil">
  <span class="pp2-fab-icon" id="pp2FabIcon" aria-hidden="true"></span>
  <span class="pp2-fab-label">Lengkapi Profil</span>
  <span class="pp2-fab-pct" id="pp2FabPct"><?php echo !empty($pp2LiveMode) ? '0%' : '88%'; ?></span>
</button>

<!-- Floating Pop-up Container V2 (~480px pojok kanan bawah) -->
<aside class="pp2-popup" id="pp2Popup" role="dialog" aria-modal="false" aria-labelledby="pp2Title">
  <div class="pp2-header" id="pp2Header">
    <div class="pp2-header-left">
      <div class="pp2-app-icon" id="pp2HeaderIcon" aria-hidden="true"></div>
      <div>
        <h2 class="pp2-title" id="pp2Title">Progressive Profiling SIAPKerja</h2>
        <p class="pp2-subtitle" id="pp2Subtitle">Bantu kami melengkapi profil Anda</p>
      </div>
    </div>
    <button type="button" class="pp2-close-btn" id="pp2CloseBtn" aria-label="Tutup pop-up">&times;</button>
  </div>

  <div class="pp2-top-pinned" id="pp2TopPinned">
    <div class="pp2-progress-card">
      <span class="pp2-progress-text" id="pp2ProgressText">Profil: <?php echo !empty($pp2LiveMode) ? '0/8' : '7/8'; ?> terisi</span>
      <div class="pp2-progress-track">
        <div class="pp2-progress-fill" id="pp2ProgressFill" style="width: <?php echo !empty($pp2LiveMode) ? '0%' : '88%'; ?>;"></div>
      </div>
      <span class="pp2-progress-pct" id="pp2ProgressPct"><?php echo !empty($pp2LiveMode) ? '0%' : '88%'; ?></span>
    </div>
    <div id="pp2IdentityOrStepper"></div>
  </div>

  <div class="pp2-body" id="pp2Body"></div>

  <div class="pp2-footer" id="pp2Footer"></div>
</aside>

<?php if (!empty($pp2LiveMode)): ?>
<script>
window.PP2_LIVE = {
  enabled: true,
  autoPopupHome: <?php echo !empty($pp2AutoPopupHome) ? 'true' : 'false'; ?>,
  autoDelayMs: <?php echo (int)($pp2AutoDelayMs ?? 3000); ?>
};
</script>
<?php endif; ?>
<script>
(function () {
  'use strict';

  var liveMode = Boolean(window.PP2_LIVE && window.PP2_LIVE.enabled);

  // ===========================================================================
  // 1. KATALOG 8 TARGET FINAL (TEKS PERSIS SESUAI SPESIFIKASI BAGIAN E)
  // ===========================================================================
  var TARGET_KEYS = [
    'marital_status',
    'certification',
    'achievement',
    'language',
    'education',
    'training',
    'work_experience',
    'skills'
  ];

  var CATALOG = {
    marital_status: {
      key: 'marital_status',
      no: 1,
      category: 'Biodata',
      targetLabel: 'Biodata: Status Perkawinan',
      shortLabel: 'Status Perkawinan',
      questionNew: 'Apa status perkawinan Anda saat ini?',
      questionVerify: 'Apakah status perkawinan Anda masih {value}?',
      inputType: 'select',
      isHistoryChoice: false,
      isArrayHistory: false
    },
    certification: {
      key: 'certification',
      no: 2,
      category: 'Pendidikan & Pelatihan',
      targetLabel: 'Sertifikasi: Riwayat Sertifikasi',
      shortLabel: 'Sertifikasi',
      questionNew: 'Apakah Anda memiliki sertifikasi kompetensi yang ingin ditambahkan ke profil SIAPKerja?',
      questionVerify: 'Apakah informasi sertifikasi berikut masih sesuai: {value}?',
      inputType: 'certification_form',
      isHistoryChoice: true,
      isArrayHistory: true
    },
    achievement: {
      key: 'achievement',
      no: 3,
      category: 'Pendidikan & Pelatihan',
      targetLabel: 'Pencapaian: Riwayat Pencapaian',
      shortLabel: 'Pencapaian',
      questionNew: 'Apakah Anda memiliki pencapaian atau penghargaan yang ingin ditambahkan ke profil SIAPKerja?',
      questionVerify: 'Apakah informasi pencapaian berikut masih sesuai: {value}?',
      inputType: 'achievement_form',
      isHistoryChoice: true,
      isArrayHistory: true
    },
    language: {
      key: 'language',
      no: 4,
      category: 'Bahasa',
      targetLabel: 'Bahasa: Bahasa dan Tingkat Kemahiran',
      shortLabel: 'Bahasa',
      questionNew: 'Bahasa apa yang Anda kuasai? Pilih bahasa dan tingkat kemahirannya untuk ditambahkan ke profil SIAPKerja.',
      questionVerify: 'Apakah tingkat kemahiran Anda dalam Bahasa {language} masih {value}?',
      inputType: 'language_form',
      isHistoryChoice: false,
      isArrayHistory: true
    },
    education: {
      key: 'education',
      no: 5,
      category: 'Pendidikan & Pelatihan',
      targetLabel: 'Pendidikan: Riwayat Pendidikan',
      shortLabel: 'Pendidikan',
      questionNew: 'Apa jenjang pendidikan terakhir atau yang sedang Anda tempuh? Lengkapi riwayat pendidikan Anda di profil SIAPKerja.',
      questionVerify: 'Apakah informasi pendidikan berikut masih sesuai: {value}?',
      inputType: 'education_form',
      isHistoryChoice: false,
      isArrayHistory: true
    },
    training: {
      key: 'training',
      no: 6,
      category: 'Pendidikan & Pelatihan',
      targetLabel: 'Pelatihan: Riwayat Pelatihan',
      shortLabel: 'Pelatihan',
      questionNew: 'Apakah Anda pernah mengikuti pelatihan atau kursus untuk meningkatkan keterampilan? Tambahkan riwayatnya ke profil SIAPKerja.',
      questionVerify: 'Apakah informasi pelatihan berikut masih sesuai: {value}?',
      inputType: 'training_form',
      isHistoryChoice: true,
      isArrayHistory: true
    },
    work_experience: {
      key: 'work_experience',
      no: 7,
      category: 'Keahlian & Karir',
      targetLabel: 'Pengalaman Kerja: Riwayat Pekerjaan',
      shortLabel: 'Pengalaman Kerja',
      questionNew: 'Apakah Anda memiliki pengalaman kerja, baik sebelumnya maupun saat ini, yang ingin ditambahkan ke profil SIAPKerja?',
      questionVerify: 'Apakah informasi pengalaman kerja berikut masih sesuai: {value}?',
      inputType: 'work_experience_form',
      isHistoryChoice: true,
      isArrayHistory: true
    },
    skills: {
      key: 'skills',
      no: 8,
      category: 'Keahlian & Karir',
      targetLabel: 'Keahlian: Daftar Keahlian',
      shortLabel: 'Keahlian',
      questionNew: 'Keahlian atau keterampilan apa saja yang Anda kuasai? Tambahkan keahlian yang relevan ke profil SIAPKerja.',
      questionVerify: 'Apakah daftar keahlian Anda masih sesuai: {value}?',
      inputType: 'multi_select_creatable',
      isHistoryChoice: false,
      isArrayHistory: false
    }
  };

  // ===========================================================================
  // 2. DATA REFERENSI (SIAPKERJA + DATA CONTOH / PREVIEW)
  // ===========================================================================
  var MARITAL_OPTIONS = ['Kawin', 'Belum Kawin', 'Cerai Hidup', 'Cerai Mati'];

  var EDUCATION_LEVELS = [
    'Tidak Tamat SD/Tidak Sekolah',
    'SD atau Sederajat',
    'SMP atau Sederajat',
    'SMK',
    'SMA atau Sederajat',
    'D1',
    'D3',
    'D4',
    'D2',
    'S1',
    'Profesi',
    'S2',
    'S3'
  ];

  var WORK_TYPES = [
    'Magang Sekolah / Internship',
    'Magang Kerja',
    'Penuh Waktu / Full-time',
    'Paruh Waktu / Part-time',
    'Kontrak / Contract',
    'Pekerja Lepas / Freelance',
    'Jarak Jauh / Remote'
  ];

  var LANGUAGE_LEVELS = <?php echo json_encode($pp2LanguageLevels, JSON_UNESCAPED_UNICODE); ?>;
  window.PP2_LANG_LEVEL_LEGACY = <?php echo json_encode($pp2LanguageLevelLegacy, JSON_UNESCAPED_UNICODE); ?>;

  function normalizeLangLevel(level) {
    level = String(level || '').trim();
    if (!level) return '';
    if (LANGUAGE_LEVELS.indexOf(level) !== -1) return level;
    var legacy = window.PP2_LANG_LEVEL_LEGACY || {};
    return legacy[level] || level;
  }

  var LANGUAGE_OPTIONS = <?php echo json_encode($pp2LanguageOptions, JSON_UNESCAPED_UNICODE); ?>;

  var SAMPLE_SCHOOLS = [
    'Universitas Bung Karno',
    'Universitas Indonesia',
    'Institut Teknologi Bandung',
    'Universitas Gadjah Mada',
    'Universitas Airlangga',
    'Politeknik Negeri Jakarta',
    'Universitas Bina Nusantara',
    'SMK Negeri 1 Jakarta'
  ];

  var SAMPLE_MAJORS = [
    'Sistem Informasi',
    'Ilmu Komputer',
    'Teknik Informatika',
    'Desain Komunikasi Visual',
    'Manajemen',
    'Akuntansi',
    'Ilmu Komunikasi',
    'Rekayasa Perangkat Lunak'
  ];

  var SAMPLE_SKILLS = [
    'UI/UX Design',
    'Figma',
    'Design System',
    'Usability Testing',
    'Wireframing',
    'HTML/CSS',
    'JavaScript',
    'PHP',
    'SQL',
    'Teliti',
    'Komunikasi Publik',
    'Manajemen Proyek'
  ];

  // Referensi Kejuruan / Sub Kejuruan belum tersedia di proyek -> ditandai Data Contoh / Preview
  var KEJURUAN_MAP_PREVIEW = {
    'Teknologi Informasi dan Komunikasi': [
      'Desain Grafis & Multimedia',
      'Pengembangan Web & Aplikasi',
      'Desain Antarmuka (UI/UX)',
      'Analisis Data & Database'
    ],
    'Bisnis dan Manajemen': [
      'Administrasi Perkantoran',
      'Pemasaran Digital',
      'Akuntansi & Keuangan',
      'Manajemen Sumber Daya Manusia'
    ],
    'Teknik Manufaktur & Otomasi': [
      'Operator Mesin CNC',
      'Teknik Pengelasan',
      'Otomasi Industri'
    ],
    'Pariwisata & Perhotelan': [
      'Tata Boga',
      'Front Office & Layanan Pelanggan'
    ]
  };

  // Struktur lokasi bertingkat contoh (Data Contoh / Preview)
  var LOCATION_DOMESTIC_PREVIEW = {
    'DKI Jakarta': {
      'Kota Adm. Jakarta Pusat': {
        'Menteng': ['Pegangsaan', 'Menteng', 'Cikini'],
        'Tanah Abang': ['Bendungan Hilir', 'Karet Tengsin', 'Gelora']
      },
      'Kota Adm. Jakarta Selatan': {
        'Kebayoran Baru': ['Senayan', 'Melawai', 'Selong'],
        'Setiabudi': ['Karet', 'Kuningan Timur', 'Karet Semanggi']
      }
    },
    'Jawa Barat': {
      'Kota Depok': {
        'Beji': ['Pondok Cina', 'Beji', 'Kemiri Muka']
      },
      'Kota Bandung': {
        'Coblong': ['Lebak Siliwangi', 'Dago', 'Sadang Serang']
      }
    },
    'Jawa Timur': {
      'Kota Surabaya': {
        'Gubeng': ['Airlangga', 'Gubeng', 'Kertajaya']
      }
    }
  };

  var LOCATION_OVERSEAS_PREVIEW = {
    'Singapura': ['Central Region', 'West Region', 'East Region'],
    'Jepang': ['Tokyo', 'Osaka', 'Aichi (Nagoya)'],
    'Malaysia': ['Kuala Lumpur', 'Selangor', 'Penang'],
    'Australia': ['Sydney (NSW)', 'Melbourne (VIC)']
  };

  var MONTHS = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
  ];

  // ===========================================================================
  // 3. DATA SIMULASI AWAL (PRESET AMAN, TIDAK TERHUBUNG DATABASE)
  // ===========================================================================
  function cloneDeep(obj) {
    return JSON.parse(JSON.stringify(obj));
  }

  function createSampleEntry(key, index) {
    if (key === 'certification') {
      if (index === 1) {
        return {
          id: 'cert-2',
          program: 'Google UX Design Professional Certificate',
          issuer: 'Google Career Certificates',
          score: '',
          issueMonth: 'Oktober',
          issueYear: '2024',
          expiryMonth: '',
          expiryYear: '',
          hasExpiry: false,
          documentName: 'Sertifikat_Google_UX.pdf',
          documentSize: 1240000
        };
      }
      return {
        id: 'cert-1',
        program: 'BNSP Certified UI/UX Designer',
        issuer: 'Badan Nasional Sertifikasi Profesi (BNSP)',
        score: '92.5',
        issueMonth: 'Januari',
        issueYear: '2025',
        expiryMonth: 'Januari',
        expiryYear: '2028',
        hasExpiry: true,
        documentName: 'Sertifikat_BNSP_UIUX.pdf',
        documentSize: 845000
      };
    }
    if (key === 'achievement') {
      if (index === 1) {
        return {
          id: 'ach-2',
          title: 'Finalis Nasional Inovasi Layanan Digital Publik',
          issuer: 'Kementerian PANRB',
          month: 'November',
          year: '2024',
          description: 'Merancang alur layanan terpadu ramah disabilitas.',
          documentName: ''
        };
      }
      return {
        id: 'ach-1',
        title: 'Juara 2 Lomba Desain Antarmuka Layanan Publik',
        issuer: 'Kementerian Ketenagakerjaan RI',
        month: 'Agustus',
        year: '2025',
        description: 'Kontribusi perancangan design system layanan ketenagakerjaan digital.',
        documentName: 'Piagam_Penghargaan_2025.pdf',
        documentSize: 640000
      };
    }
    if (key === 'language') {
      if (index === 1) {
        return {
          id: 'lang-2',
          language: 'Bahasa Indonesia',
          level: 'Tingkat Fasih atau Bahasa Ahli'
        };
      }
      return {
        id: 'lang-1',
        language: 'English (Bahasa Inggris)',
        level: 'Tingkat Profesional Mahir'
      };
    }
    if (key === 'education') {
      if (index === 1) {
        return {
          id: 'edu-2',
          level: 'SMA atau Sederajat',
          school: 'SMA Negeri 8 Jakarta',
          major: 'IPA',
          gpa: '',
          startYear: '2017',
          endYear: '2020',
          locationType: 'Dalam Negeri',
          province: 'DKI Jakarta',
          city: 'Kota Adm. Jakarta Selatan',
          district: 'Kebayoran Baru',
          village: 'Senayan',
          country: '',
          foreignCity: '',
          locationDisplay: 'Senayan, Kebayoran Baru, Kota Adm. Jakarta Selatan, DKI Jakarta',
          description: '',
          activities: 'Aktif di klub desain grafis sekolah.',
          documentName: ''
        };
      }
      return {
        id: 'edu-1',
        level: 'S1',
        school: 'Universitas Bung Karno',
        major: 'Sistem Informasi',
        gpa: '3.77',
        startYear: '2021',
        endYear: '2025',
        locationType: 'Dalam Negeri',
        province: 'DKI Jakarta',
        city: 'Kota Adm. Jakarta Pusat',
        district: 'Menteng',
        village: 'Pegangsaan',
        country: '',
        foreignCity: '',
        locationDisplay: 'Pegangsaan, Menteng, Kota Adm. Jakarta Pusat, DKI Jakarta',
        description: 'Selama perkuliahan, mempelajari konsep dan penerapan teknologi informasi untuk mendukung proses bisnis dan efisiensi operasional.',
        activities: '',
        documentName: 'Ijazah Pendidikan (berkas terlampir)',
        documentSize: 1120000
      };
    }
    if (key === 'training') {
      if (index === 1) {
        return {
          id: 'trn-2',
          provider: 'Digital Talent Scholarship (DTS)',
          program: 'UX Research & Usability Testing Bootcamp',
          kejuruan: 'Teknologi Informasi dan Komunikasi',
          subKejuruan: 'Desain Antarmuka (UI/UX)',
          locationType: 'Dalam Negeri',
          province: 'DKI Jakarta',
          city: 'Kota Adm. Jakarta Pusat',
          district: 'Menteng',
          village: 'Pegangsaan',
          country: '',
          foreignCity: '',
          locationDisplay: 'Pegangsaan, Menteng, Kota Adm. Jakarta Pusat, DKI Jakarta',
          startMonth: 'Agustus',
          startYear: '2023',
          endMonth: 'September',
          endYear: '2023',
          description: 'Metodologi riset pengguna dan usability testing.',
          documentName: ''
        };
      }
      return {
        id: 'trn-1',
        provider: 'BBPVP Kemnaker RI',
        program: 'Advanced Design System & UI/UX Accessibility',
        kejuruan: 'Teknologi Informasi dan Komunikasi',
        subKejuruan: 'Desain Antarmuka (UI/UX)',
        locationType: 'Dalam Negeri',
        province: 'DKI Jakarta',
        city: 'Kota Adm. Jakarta Selatan',
        district: 'Setiabudi',
        village: 'Karet',
        country: '',
        foreignCity: '',
        locationDisplay: 'Karet, Setiabudi, Kota Adm. Jakarta Selatan, DKI Jakarta',
        startMonth: 'Mei',
        startYear: '2024',
        endMonth: 'Juni',
        endYear: '2024',
        description: 'Perancangan design system berbasis komponen dan aksesibilitas WCAG 2.1.',
        documentName: 'Sertifikat_Pelatihan_BBPVP.pdf',
        documentSize: 920000
      };
    }
    if (key === 'work_experience') {
      if (index === 1) {
        return {
          id: 'exp-2',
          jobTitle: 'UI/UX Designer Intern',
          company: 'PT Kreatif Nusantara',
          workType: 'Magang Kerja',
          locationType: 'Dalam Negeri',
          province: 'Jawa Barat',
          city: 'Kota Depok',
          district: 'Beji',
          village: 'Pondok Cina',
          country: '',
          foreignCity: '',
          locationDisplay: 'Pondok Cina, Beji, Kota Depok, Jawa Barat',
          startMonth: 'Juni',
          startYear: '2023',
          endMonth: 'Desember',
          endYear: '2023',
          isCurrent: false,
          description: 'Membantu penyusunan wireframe aplikasi layanan masyarakat.',
          documentName: ''
        };
      }
      return {
        id: 'exp-1',
        jobTitle: 'Frontend & UI/UX Designer',
        company: 'PT KarirHub Digital Indonesia',
        workType: 'Penuh Waktu / Full-time',
        locationType: 'Dalam Negeri',
        province: 'DKI Jakarta',
        city: 'Kota Adm. Jakarta Selatan',
        district: 'Kebayoran Baru',
        village: 'Senayan',
        country: '',
        foreignCity: '',
        locationDisplay: 'Senayan, Kebayoran Baru, Kota Adm. Jakarta Selatan, DKI Jakarta',
        startMonth: 'Januari',
        startYear: '2024',
        endMonth: '',
        endYear: '',
        isCurrent: true,
        description: 'Merancang design system dan antarmuka responsif ekosistem layanan karir.',
        documentName: 'Surat_Keterangan_Kerja.pdf',
        documentSize: 780000
      };
    }
    return null;
  }

  function buildInitialSimProfile(preset) {
    var base = {
      marital_status: 'Belum Kawin',
      certification: [createSampleEntry('certification', 0)],
      achievement: [createSampleEntry('achievement', 0)],
      language: [createSampleEntry('language', 0)],
      education: [createSampleEntry('education', 0)],
      training: [createSampleEntry('training', 0)],
      work_experience: [], // 7/8 terisi -> default 1 kosong untuk contoh question_new
      skills: ['UI/UX Design', 'Figma', 'Design System', 'Usability Testing']
    };
    if (preset === '4_of_8') {
      base.marital_status = '';
      base.certification = [];
      base.achievement = [];
      base.work_experience = [];
    } else if (preset === '0_of_8') {
      base = {
        marital_status: '',
        certification: [],
        achievement: [],
        language: [],
        education: [],
        training: [],
        work_experience: [],
        skills: []
      };
    } else if (preset === '8_of_8') {
      base.work_experience = [createSampleEntry('work_experience', 0)];
    }
    return base;
  }

  // State simulasi global untuk preview V2
  var state = {
    isOpen: !liveMode,
    showFab: true,
    profile: buildInitialSimProfile(liveMode ? '0_of_8' : '7_of_8'),
    snoozed: {}, // targetKey -> "Ditunda 1 bulan (Belum memiliki)"
    verifyRotation: {
      certification: 0,
      achievement: 0,
      language: 0,
      education: 0,
      training: 0,
      work_experience: 0
    },
    quotaReached: false,
    answeredTodayCount: 0,
    screen: 'question', // 'question' | 'form' | 'thanks'
    activeTarget: liveMode ? 'marital_status' : 'work_experience',
    serverQuestion: null,
    liveCanAutoShow: false,
    thanksMessage: '',
    liveCompletion: null,
    activeMode: 'new', // 'new' | 'verify'
    isEditingExisting: false,
    editingEntryIndex: 0,
    step: 1,
    formError: '',
    switchNotice: '',
    switchPending: false,
    drafts: {}, // draftKey -> formData
    logs: []
  };

  // ===========================================================================
  // 4. UTILITAS PERHITUNGAN 8 TARGET & RINGKASAN
  // ===========================================================================
  function isTargetFilled(key) {
    var val = state.profile[key];
    if (key === 'marital_status') {
      return typeof val === 'string' && val.trim() !== '';
    }
    if (key === 'skills') {
      return Array.isArray(val) && val.length > 0;
    }
    return Array.isArray(val) && val.length > 0;
  }

  function getCompletionStats() {
    if (liveMode && state.liveCompletion) {
      var c = state.liveCompletion;
      var filledLive = Number(c.filled) || 0;
      var totalLive = Number(c.total) || 8;
      var pctLive = Number(c.percent);
      if (isNaN(pctLive)) {
        pctLive = Math.round((filledLive / totalLive) * 100);
      }
      return { filled: filledLive, total: totalLive, pct: pctLive };
    }
    var filled = 0;
    TARGET_KEYS.forEach(function (k) {
      if (isTargetFilled(k)) filled++;
    });
    var pct = Math.round((filled / 8) * 100);
    return { filled: filled, total: 8, pct: pct };
  }

  function getSelectedVerifyEntryIndex(key) {
    var list = state.profile[key];
    if (!Array.isArray(list) || list.length === 0) return 0;
    var idx = state.verifyRotation[key] || 0;
    if (idx >= list.length) idx = 0;
    return idx;
  }

  function joinParts() {
    var parts = [];
  for (var i = 0; i < arguments.length; i++) {
      var p = arguments[i];
      if (p && String(p).trim() !== '') parts.push(String(p).trim());
    }
    return parts.join(' — ');
  }

  function formatEntrySummaryText(key, entry) {
    if (!entry) return '';
    if (key === 'certification') return joinParts(entry.program, entry.issuer);
    if (key === 'achievement') return joinParts(entry.title, entry.issuer);
    if (key === 'language') return entry.language && entry.level ? (entry.language + ' — ' + entry.level) : (entry.language || entry.level || '');
    if (key === 'education') {
      var eduHead = joinParts(entry.level, entry.major);
      var line = eduHead;
      if (entry.school) line = line ? (line + ', ' + entry.school) : entry.school;
      var period = entry.startYear && entry.endYear ? (entry.startYear + '–' + entry.endYear) : (entry.startYear || entry.endYear || '');
      if (period) line = line ? (line + ', ' + period) : period;
      return line;
    }
    if (key === 'training') return joinParts(entry.program, entry.provider || entry.issuer);
    if (key === 'work_experience') {
      var work = joinParts(entry.jobTitle, entry.company);
      var wPeriod = entry.startYear && entry.endYear ? (entry.startYear + '–' + entry.endYear) : (entry.startYear || entry.endYear || '');
      if (wPeriod) work = work ? (work + ', ' + wPeriod) : wPeriod;
      return work;
    }
    return '';
  }

  function questionTemplatesForKey(key) {
    var cfg = CATALOG[key] || {};
    var fromServer = null;
    if (liveMode && state.serverQuestion && state.serverQuestion.target_key === key) {
      fromServer = state.serverQuestion;
    }
    return {
      questionNew: (fromServer && fromServer.question_new) ? String(fromServer.question_new) : (cfg.questionNew || ''),
      questionVerify: (fromServer && fromServer.question_verify) ? String(fromServer.question_verify) : (cfg.questionVerify || '')
    };
  }

  function getQuestionText(key, mode) {
    var tpl = questionTemplatesForKey(key);
    if (mode === 'new') {
      return tpl.questionNew || (CATALOG[key] && CATALOG[key].questionNew) || '';
    }
    var verifyTpl = tpl.questionVerify || (CATALOG[key] && CATALOG[key].questionVerify) || '';
    if (liveMode && state.serverQuestion && state.serverQuestion.target_key === key && state.serverQuestion.mode === 'verify' && state.serverQuestion.question_text) {
      var srvRef = state.serverQuestion.source_ref || '';
      var localRef = liveRecordRef(key);
      if (srvRef !== '' && localRef !== '' && srvRef === localRef) {
        return state.serverQuestion.question_text;
      }
    }
    if (key === 'marital_status') {
      var maritalVal = (state.profile.marital_status || '').trim();
      return maritalVal ? verifyTpl.replace('{value}', maritalVal) : verifyTpl;
    }
    if (key === 'skills') {
      var list = state.profile.skills || [];
      var skillText = list.join(', ').trim();
      return skillText ? verifyTpl.replace('{value}', skillText) : verifyTpl;
    }
    if (key === 'language') {
      var lList = state.profile.language || [];
      var lEntry = lList[getSelectedVerifyEntryIndex('language')] || {};
      var langName = (lEntry.language || '').trim();
      var langLevel = normalizeLangLevel(lEntry.level || '');
      if (!langName || !langLevel) return verifyTpl;
      return verifyTpl.replace('{language}', langName).replace('{value}', langLevel);
    }
    var arr = state.profile[key] || [];
    var idx = getSelectedVerifyEntryIndex(key);
    var entry = arr[idx];
    var summary = formatEntrySummaryText(key, entry);
    return summary ? verifyTpl.replace('{value}', summary) : verifyTpl;
  }

  function legacySourceRefSuffix(legacyKey) {
    var lk = String(legacyKey || '').trim();
    if (!lk || lk === 'legacy') return 'legacy';
    var safe = lk.replace(/[^a-zA-Z0-9_-]+/g, '');
    return safe ? ('legacy:' + safe) : 'legacy';
  }

  function recordRefForEntry(key, entry) {
    if (!entry) return '';
    var entryId = Number(entry.id || 0);
    if (entryId > 0) return key + ':' + entryId;
    var legacyKey = entry.legacy_key || entry.legacyKey || '';
    if (!legacyKey) return '';
    if (key === 'marital_status') return 'marital_status:legacy';
    if (key === 'skills') return 'skills:legacy';
    return key + ':' + legacySourceRefSuffix(legacyKey);
  }

  function liveRecordRef(key) {
    if (key === 'marital_status') {
      var maritalId = Number(state.profile.marital_id || 0);
      if (maritalId > 0) return 'marital_status:' + maritalId;
      var maritalVal = (state.profile.marital_status || '').trim();
      return maritalVal ? 'marital_status:legacy' : '';
    }
    if (key === 'skills') {
      var refs = Array.isArray(state.profile.skill_refs) ? state.profile.skill_refs : [];
      var found = null;
      refs.forEach(function (item) {
        if (!found && Number(item && item.id) > 0) found = item;
      });
      if (found) return 'skills:' + found.id;
      var skillList = state.profile.skills || [];
      return skillList.length > 0 ? 'skills:legacy' : '';
    }
    var list = state.profile[key];
    if (!Array.isArray(list) || list.length === 0) return '';
    var entry = list[getSelectedVerifyEntryIndex(key)] || list[0];
    return recordRefForEntry(key, entry);
  }

  function currentQuestionIdentity() {
    if (state.activeMode === 'verify') {
      if (state.activeTarget === 'skills') return 'verify:skills';
      if (liveMode) {
        var ref = (state.serverQuestion && state.serverQuestion.source_ref) || liveRecordRef(state.activeTarget);
        return 'verify:' + (ref || state.activeTarget);
      }
      return 'verify:' + state.activeTarget + ':' + getSelectedVerifyEntryIndex(state.activeTarget);
    }
    return 'new:' + state.activeTarget;
  }

  function profileNeedsVerification() {
    if (!liveMode) {
      return TARGET_KEYS.some(function (k) { return isTargetFilled(k); });
    }
    return TARGET_KEYS.some(function (k) { return liveRecordRef(k) !== ''; });
  }

  function questionChoices(mode) {
    if (mode === 'new') {
      return TARGET_KEYS.filter(function (k) {
        return !isTargetFilled(k) && !state.snoozed[k];
      }).map(function (k) {
        return { key: k, sourceRef: '', identity: 'new:' + k, index: 0 };
      });
    }
    if (mode !== 'verify' || !profileNeedsVerification()) return [];
    var choices = [];
    TARGET_KEYS.forEach(function (k) {
      if (!isTargetFilled(k)) return;
      if (k === 'skills') {
        var skillRef = liveMode ? liveRecordRef(k) : 'skills:legacy';
        if (liveMode && skillRef === '') return;
        choices.push({ key: k, sourceRef: skillRef, identity: 'verify:' + (skillRef || 'skills'), index: 0 });
        return;
      }
      if (k === 'marital_status') {
        var maritalRef = liveMode ? liveRecordRef(k) : 'marital_status:preview';
        if (liveMode && maritalRef === '') return;
        choices.push({ key: k, sourceRef: maritalRef, identity: 'verify:' + (maritalRef || k), index: 0 });
        return;
      }
      var list = state.profile[k];
      if (!Array.isArray(list) || list.length === 0) return;
      list.forEach(function (entry, index) {
        var ref = liveMode ? recordRefForEntry(k, entry) : (Number(entry && entry.id || 0) > 0 ? (k + ':' + entry.id) : ('verify:' + k + ':' + index));
        if (liveMode) {
          if (!ref) return;
          choices.push({
            key: k,
            sourceRef: ref,
            identity: 'verify:' + ref,
            index: index
          });
          return;
        }
        choices.push({
          key: k,
          sourceRef: ref,
          identity: 'verify:' + k + ':' + index,
          index: index
        });
      });
    });
    return choices;
  }

  function alternativeChoices(mode) {
    var current = currentQuestionIdentity();
    return questionChoices(mode).filter(function (choice) { return choice.identity !== current; });
  }

  function noAlternativeMessage(mode) {
    if (mode === 'verify') {
      return 'Tidak ada riwayat lain yang dapat diverifikasi. Pertanyaan ini tetap ditampilkan.';
    }
    return 'Belum ada pertanyaan lain yang tersedia. Anda dapat melanjutkan pertanyaan yang sedang ditampilkan untuk melengkapi profil SIAPKerja.';
  }

  function renderSwitchNotice() {
    if (!state.switchNotice) return '';
    return '<div class="pp2-alert-info">' + esc(state.switchNotice) + '</div>';
  }

  function randomButtonHtml() {
    return '<button type="button" class="pp2-btn pp2-btn-random" id="pp2RandomBtn">' +
      iconSvg('shuffle', 15) + ' Pertanyaan Acak Lainnya</button>';
  }

  function shouldShowRandomButton() {
    return state.screen === 'question';
  }

  function renderRandomFooterHtml() {
    return shouldShowRandomButton() ? randomButtonHtml() : '';
  }

  function isSingleStepIntroTarget(key) {
    return key === 'marital_status' || key === 'language' || key === 'skills';
  }

  function sameAsCurrentQuestion(question) {
    if (!question || !CATALOG[question.target_key]) return false;
    var mode = question.mode === 'verify' ? 'verify' : 'new';
    if (mode !== state.activeMode || question.target_key !== state.activeTarget) return false;
    if (mode === 'new') return true;
    var currentRef = (state.serverQuestion && state.serverQuestion.source_ref) || liveRecordRef(state.activeTarget) || '';
    return String(question.source_ref || '') === String(currentRef || '');
  }

  function initialScreen(key, mode) {
    if (mode === 'verify') return 'question';
    if (CATALOG[key].isHistoryChoice || key === 'education' || isSingleStepIntroTarget(key)) return 'question';
    return 'form';
  }

  function applySwitchedQuestion(question) {
    var nextKey = question.target_key;
    state.activeMode = question.mode === 'verify' ? 'verify' : 'new';
    state.activeTarget = nextKey;
    state.isEditingExisting = false;
    state.editingEntryIndex = 0;
    state.step = 1;
    state.formError = '';
    state.switchNotice = '';
    var entryId = Number(question.entry_id || 0);
    if (liveMode) {
      var tpl = questionTemplatesForKey(nextKey);
      state.serverQuestion = {
        mode: state.activeMode,
        target_key: nextKey,
        source_ref: question.source_ref || null,
        entry_id: entryId,
        question_id: Number(question.question_id || 0),
        question_new: question.question_new || tpl.questionNew,
        question_verify: question.question_verify || tpl.questionVerify,
        question_text: question.question_text || (state.activeMode === 'new' ? (question.question_new || tpl.questionNew) : '')
      };
    }
    if (entryId > 0 && Array.isArray(state.profile[nextKey])) {
      state.profile[nextKey].forEach(function (entry, index) {
        if (String(entry.id) === String(entryId)) state.verifyRotation[nextKey] = index;
      });
    }
    state.screen = initialScreen(nextKey, state.activeMode);
  }

  function getDraftKey() {
    return state.activeTarget + ':' + state.activeMode + ':' + (state.isEditingExisting ? 'edit_' + state.editingEntryIndex : 'new');
  }

  function createEmptyFormState(key) {
    if (key === 'marital_status') {
      return { value: '' };
    }
    if (key === 'skills') {
      return { items: [], inputText: '' };
    }
    if (key === 'language') {
      return { language: '', level: '' };
    }
    if (key === 'education') {
      return {
        level: '', school: '', major: '', gpa: '',
        startYear: '', endYear: '',
        locationType: 'Dalam Negeri',
        province: '', city: '', district: '', village: '',
        country: '', foreignCity: '', locationDisplay: '',
        description: '', activities: '', documentName: '', documentSize: 0
      };
    }
    if (key === 'work_experience') {
      return {
        jobTitle: '', company: '', workType: '',
        locationType: 'Dalam Negeri',
        province: '', city: '', district: '', village: '',
        country: '', foreignCity: '', locationDisplay: '',
        startMonth: '', startYear: '', endMonth: '', endYear: '',
        isCurrent: false,
        description: '', documentName: '', documentSize: 0
      };
    }
    if (key === 'training') {
      return {
        provider: '', program: '', kejuruan: '', subKejuruan: '',
        locationType: 'Dalam Negeri',
        province: '', city: '', district: '', village: '',
        country: '', foreignCity: '', locationDisplay: '',
        startMonth: '', startYear: '', endMonth: '', endYear: '',
        description: '', documentName: '', documentSize: 0
      };
    }
    if (key === 'certification') {
      return {
        program: '', issuer: '', score: '',
        issueMonth: '', issueYear: '',
        expiryMonth: '', expiryYear: '',
        hasExpiry: false,
        documentName: '', documentSize: 0, documentPath: '',
        pendingDocList: [], removeStoredDoc: false
      };
    }
    if (key === 'achievement') {
      return {
        title: '', issuer: '', month: '', year: '',
        description: '', documentName: '', documentSize: 0
      };
    }
    return {};
  }

  function getActiveDraft() {
    var dk = getDraftKey();
    if (!state.drafts[dk]) {
      var key = state.activeTarget;
      if (state.isEditingExisting) {
        if (key === 'marital_status') {
          state.drafts[dk] = { value: state.profile.marital_status || '' };
        } else if (key === 'skills') {
          state.drafts[dk] = { items: cloneDeep(state.profile.skills || []), inputText: '' };
        } else {
          var arr = state.profile[key] || [];
          var item = arr[state.editingEntryIndex] || createEmptyFormState(key);
          state.drafts[dk] = cloneDeep(item);
          if (key === 'language' && state.drafts[dk].level) {
            state.drafts[dk].level = normalizeLangLevel(state.drafts[dk].level);
          }
        }
      } else {
        state.drafts[dk] = createEmptyFormState(key);
      }
    }
    return state.drafts[dk];
  }

  function clearActiveDraft() {
    delete state.drafts[getDraftKey()];
  }

  function logAction(text) {
    var now = new Date();
    var hh = String(now.getHours()).padStart(2, '0');
    var mm = String(now.getMinutes()).padStart(2, '0');
    var ss = String(now.getSeconds()).padStart(2, '0');
    state.logs.unshift('[' + hh + ':' + mm + ':' + ss + '] ' + text);
    if (state.logs.length > 15) state.logs.pop();
    if (typeof window.PPNudgeV2OnStateChange === 'function') {
      window.PPNudgeV2OnStateChange(getSnapshot());
    }
  }

  function notifyHost() {
    if (typeof window.PPNudgeV2OnStateChange === 'function') {
      window.PPNudgeV2OnStateChange(getSnapshot());
    }
  }

  // ===========================================================================
  // 5. IKON SVG HELPER
  // ===========================================================================
  function iconSvg(name, size) {
    var s = size || 18;
    var map = {
      layers: '<svg width="' + s + '" height="' + s + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>',
      user: '<svg width="' + s + '" height="' + s + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>',
      briefcase: '<svg width="' + s + '" height="' + s + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>',
      briefcaseOff: '<svg width="' + s + '" height="' + s + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/><line x1="3" y1="21" x2="21" y2="3"/></svg>',
      gradCap: '<svg width="' + s + '" height="' + s + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>',
      award: '<svg width="' + s + '" height="' + s + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="7"/><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"/></svg>',
      book: '<svg width="' + s + '" height="' + s + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>',
      globe: '<svg width="' + s + '" height="' + s + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>',
      sparkle: '<svg width="' + s + '" height="' + s + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>',
      sparkles: '<svg width="' + s + '" height="' + s + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11.017 2.814a1 1 0 0 1 1.966 0l1.051 5.558a2 2 0 0 0 1.594 1.594l5.558 1.051a1 1 0 0 1 0 1.966l-5.558 1.051a2 2 0 0 0-1.594 1.594l-1.051 5.558a1 1 0 0 1-1.966 0l-1.051-5.558a2 2 0 0 0-1.594-1.594l-5.558-1.051a1 1 0 0 1 0-1.966l5.558-1.051a2 2 0 0 0 1.594-1.594z"/><path d="M20 2v4"/><path d="M22 4h-4"/><circle cx="4" cy="20" r="2"/></svg>',
      userRoundPen: '<svg width="' + s + '" height="' + s + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 21a8 8 0 0 1 10.821-7.487"/><path d="M21.378 16.626a1 1 0 0 0-3.004-3.004l-4.01 4.012a2 2 0 0 0-.506.854l-.837 2.87a.5.5 0 0 0 .62.62l2.87-.837a2 2 0 0 0 .854-.506z"/><circle cx="10" cy="8" r="5"/></svg>',
      shuffle: '<svg width="' + s + '" height="' + s + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="16 3 21 3 21 8"/><line x1="4" y1="20" x2="21" y2="3"/><polyline points="21 16 21 21 16 21"/><line x1="15" y1="15" x2="21" y2="21"/><line x1="4" y1="4" x2="9" y2="9"/></svg>',
      save: '<svg width="' + s + '" height="' + s + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>',
      checkCircle: '<svg width="' + s + '" height="' + s + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>',
      edit: '<svg width="' + s + '" height="' + s + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>',
      refresh: '<svg width="' + s + '" height="' + s + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg>',
      check: '<svg width="' + s + '" height="' + s + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8"><polyline points="20 6 9 17 4 12"/></svg>',
      file: '<svg width="' + s + '" height="' + s + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>',
      download: '<svg width="' + s + '" height="' + s + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>',
      close: '<svg width="' + s + '" height="' + s + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>'
    };
    return map[name] || map.layers;
  }

  function getTargetIconName(key) {
    var map = {
      marital_status: 'user',
      certification: 'award',
      achievement: 'award',
      language: 'globe',
      education: 'gradCap',
      training: 'book',
      work_experience: 'briefcase',
      skills: 'sparkle'
    };
    return map[key] || 'layers';
  }

  function esc(str) {
    return String(str == null ? '' : str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  // ===========================================================================
  // 6. STEPPER DEFINITIONS PER FORMULIR BERTAHAP
  // ===========================================================================
  function getStepsMeta(key) {
    if (key === 'education') {
      return ['Data Pendidikan', 'Periode & Lokasi', 'Keterangan & Dokumen'];
    }
    if (key === 'work_experience') {
      return ['Data Pekerjaan', 'Lokasi & Periode', 'Deskripsi & Bukti'];
    }
    if (key === 'training') {
      return ['Data Pelatihan', 'Lokasi & Periode', 'Deskripsi & Sertifikat'];
    }
    if (key === 'certification') {
      return ['Data Sertifikasi', 'Masa Berlaku & Dokumen'];
    }
    if (key === 'achievement') {
      return ['Data Pencapaian', 'Deskripsi & Dokumen'];
    }
    return [];
  }

  // ===========================================================================
  // 7. DOM REFERENCES & RENDER PIPELINE
  // ===========================================================================
  var fabBtn = document.getElementById('pp2FabBtn');
  var fabIconEl = document.getElementById('pp2FabIcon');
  var fabPct = document.getElementById('pp2FabPct');
  var popup = document.getElementById('pp2Popup');
  var headerEl = document.getElementById('pp2Header');
  var headerIcon = document.getElementById('pp2HeaderIcon');
  var subtitleEl = document.getElementById('pp2Subtitle');
  var topPinnedEl = document.getElementById('pp2TopPinned');
  var progressTextEl = document.getElementById('pp2ProgressText');
  var progressFillEl = document.getElementById('pp2ProgressFill');
  var progressPctEl = document.getElementById('pp2ProgressPct');
  var identityOrStepperEl = document.getElementById('pp2IdentityOrStepper');
  var bodyEl = document.getElementById('pp2Body');
  var footerEl = document.getElementById('pp2Footer');
  var closeBtn = document.getElementById('pp2CloseBtn');

  function renderHeaderAndTop() {
    var stats = getCompletionStats();
    fabPct.textContent = stats.pct + '%';
    progressTextEl.textContent = 'Profil: ' + stats.filled + '/' + stats.total + ' terisi';
    progressFillEl.style.width = stats.pct + '%';
    progressPctEl.textContent = stats.pct + '%';

    // FAB visibility rule (C.4 & J)
    var canShowFab = state.showFab && !state.quotaReached;
    fabBtn.classList.toggle('is-visible', canShowFab);
    popup.classList.toggle('is-open', state.isOpen);
    syncFabShapeAfterRender(canShowFab);

    if (state.screen === 'thanks') {
      var headerLeft = document.querySelector('.pp2-header-left');
      headerEl.style.display = 'flex';
      headerEl.style.justifyContent = 'space-between';
      if (headerLeft) headerLeft.style.display = 'flex';
      headerIcon.innerHTML = iconSvg('check', 20);
      subtitleEl.textContent = 'Jawaban tersimpan untuk hari ini';
      topPinnedEl.style.display = 'block';
      identityOrStepperEl.innerHTML =
        '<div class="pp2-identity-row">' +
          '<span class="pp2-pill pp2-pill-mode-new">' + iconSvg('check', 13) + ' Selesai Hari Ini</span>' +
        '</div>';
      return;
    }

    headerEl.style.justifyContent = 'space-between';
    document.querySelector('.pp2-header-left').style.display = 'flex';
    topPinnedEl.style.display = 'block';

    var cfg = CATALOG[state.activeTarget];
    headerIcon.innerHTML = iconSvg(getTargetIconName(state.activeTarget), 20);

    // D.1 Context subtitle
    if (state.isEditingExisting) {
      subtitleEl.textContent = 'Perbarui data ' + cfg.shortLabel + ' Anda';
    } else if (state.activeMode === 'verify') {
      subtitleEl.textContent = 'Mohon konfirmasi data profil Anda';
    } else {
      subtitleEl.textContent = 'Bantu kami melengkapi profil Anda';
    }

    // D.3 Identity badges vs Pinned Stepper
    var stepsMeta = getStepsMeta(state.activeTarget);
    if (state.screen === 'form' && stepsMeta.length > 0) {
      var stHtml = '<div class="pp2-stepper">';
      stepsMeta.forEach(function (label, i) {
        var stepNo = i + 1;
        var cls = 'pp2-step';
        if (stepNo < state.step) cls += ' is-done';
        else if (stepNo === state.step) cls += ' is-active';
        stHtml += '<div class="' + cls + '">' +
          '<span class="pp2-step-num">' + (stepNo < state.step ? iconSvg('check', 13) : stepNo) + '</span>' +
          '<span class="pp2-step-label">' + esc(label) + '</span>' +
          '</div>';
      });
      stHtml += '</div>';
      identityOrStepperEl.innerHTML = stHtml;
    } else {
      var modePill = state.activeMode === 'verify'
        ? '<span class="pp2-pill pp2-pill-mode-verify">' + iconSvg('refresh', 13) + ' Memeriksa Data</span>'
        : '<span class="pp2-pill pp2-pill-mode-new">' + iconSvg('layers', 13) + ' Melengkapi Data</span>';
      identityOrStepperEl.innerHTML =
        '<div class="pp2-identity-row">' +
          '<span class="pp2-pill pp2-pill-cat">' + iconSvg(getTargetIconName(state.activeTarget), 13) + ' ' + esc(cfg.shortLabel) + '</span>' +
          modePill +
        '</div>';
    }
  }

  function draftToLocState(d) {
    d = d || {};
    var base = {
      location_type: d.locationType || '',
      province: d.province || '',
      city: d.city || '',
      district: d.district || '',
      village: d.village || '',
      country: d.country || '',
      foreign_city: d.foreignCity || '',
      location_display: d.locationDisplay || ''
    };
    if (window.GigPv2LocationPicker && GigPv2LocationPicker.resolveLocationType) {
      base.location_type = GigPv2LocationPicker.resolveLocationType(base) || 'Dalam Negeri';
    } else {
      base.location_type = d.locationType || 'Dalam Negeri';
    }
    return base;
  }

  function applyLocStateToDraft(d, loc) {
    d.locationType = loc.location_type || 'Dalam Negeri';
    d.province = loc.province || '';
    d.city = loc.city || '';
    d.district = loc.district || '';
    d.village = loc.village || '';
    d.country = loc.country || '';
    d.foreignCity = loc.foreign_city || '';
    d.locationDisplay = loc.location_display || '';
    updateLocationDisplay(d);
  }

  function validateDraftLocation(d, required) {
    if (window.GigPv2LocationPicker && GigPv2LocationPicker.validateLocation) {
      return GigPv2LocationPicker.validateLocation(draftToLocState(d), required);
    }
    if (window.GigPv2LocationPicker) {
      return GigPv2LocationPicker.validateDomestic(draftToLocState(d), required);
    }
    if (!required && !d.province && !d.city && !d.district && !d.village && !d.country && !d.foreignCity) return '';
    if (d.locationType === 'Luar Negeri' || (d.country && !d.province)) {
      if (d.country) return '';
      return required ? 'Silakan pilih lokasi negara.' : '';
    }
    if (d.province && d.city && d.district && d.village) return '';
    return required
      ? 'Silakan pilih lokasi lengkap (Kelurahan/Desa, Kecamatan, Kabupaten/Kota, Provinsi).'
      : 'Lengkapi pemilihan lokasi hingga tingkat Kelurahan/Desa, atau kosongkan lokasi.';
  }

  function renderLocationFieldsHtml(d, fieldOpts) {
    fieldOpts = fieldOpts || {};
    var optional = state.activeTarget === 'education';
    var key = state.activeTarget;
    var showLocationType = fieldOpts.showLocationType !== undefined
      ? !!fieldOpts.showLocationType
      : (key === 'education' || key === 'work_experience' || key === 'training');
    if (window.GigPv2LocationPicker && typeof GigPv2LocationPicker.fieldHtml === 'function') {
      return GigPv2LocationPicker.fieldHtml('pp2LocFieldRoot', optional, false, { showLocationType: showLocationType });
    }
    return '';
  }

  function buildMonthYearHtml(label, monthId, yearId, monthVal, yearVal, required, disabled, useYearSelect) {
    var html = '<div class="pp2-field">' +
      '<label class="pp2-label">' + esc(label) + (required ? ' <span class="pp2-req">*</span>' : '') + '</label>' +
      '<div class="pp2-field-row">' +
        '<select class="pp2-select" id="' + monthId + '"' + (disabled ? ' disabled' : '') + '>' +
          '<option value="">Pilih bulan</option>' +
          MONTHS.map(function (m) {
            return '<option value="' + esc(m) + '"' + (monthVal === m ? ' selected' : '') + '>' + esc(m) + '</option>';
          }).join('') +
        '</select>';

    if (useYearSelect) {
      var years = [];
      for (var y = 2030; y >= 1980; y--) years.push(String(y));
      html += '<select class="pp2-select" id="' + yearId + '"' + (disabled ? ' disabled' : '') + '>' +
        '<option value="">Pilih tahun</option>' +
        years.map(function (yr) {
          return '<option value="' + yr + '"' + (String(yearVal) === yr ? ' selected' : '') + '>' + yr + '</option>';
        }).join('') +
      '</select>';
    } else {
      html += '<input type="number" min="1960" max="2035" class="pp2-input" id="' + yearId + '" placeholder="Tahun (mis. 2024)" value="' + esc(yearVal || '') + '"' + (disabled ? ' disabled' : '') + ' />';
    }
    html += '</div></div>';
    return html;
  }

  function renderFileUploadHtml(label, fileId, docName, docSize, hint, optional) {
    var html = '<div class="pp2-field">' +
      '<label class="pp2-label">' + esc(label) + (optional ? ' <span class="pp2-opt">(opsional)</span>' : '') + '</label>';

    if (docName) {
      var sizeLabel = docSize ? ' (' + (docSize >= 1048576 ? (docSize / 1048576).toFixed(2) + ' MB' : Math.round(docSize / 1024) + ' KB') + ')' : '';
      html += '<div class="pp2-existing-file">' +
        '<span style="display:inline-flex;align-items:center;gap:6px;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">' +
          iconSvg('file', 15) + ' <span>' + esc(docName) + esc(sizeLabel) + '</span>' +
        '</span>' +
        '<span class="pp2-existing-file-actions">' +
          '<button type="button" class="pp2-mini-link" id="pp2PreviewDocBtn">Lihat</button>' +
          '<button type="button" class="pp2-mini-link danger" id="pp2RemoveDocBtn">Hapus</button>' +
        '</span>' +
      '</div>';
    }

    html += '<label class="pp2-dropzone" for="' + fileId + '">' +
        '<span class="pp2-dropzone-text">' + (docName ? 'Klik untuk mengganti file...' : 'Klik untuk meng-upload file kesini') + '</span>' +
        '<span class="pp2-upload-btn">Upload</span>' +
      '</label>' +
      '<input type="file" id="' + fileId + '" style="display:none;" />';

    if (hint) {
      html += '<div class="pp2-field-hint">' + esc(hint) + '</div>';
    }
    html += '</div>';
    return html;
  }

  function renderCertificationDocsHtml(d, hint) {
    d.pendingDocList = Array.isArray(d.pendingDocList) ? d.pendingDocList : [];
  if (d.removeStoredDoc == null) d.removeStoredDoc = false;
    var rows = [];
    if (d.documentName && !d.removeStoredDoc) {
      rows.push({ kind: 'stored', name: d.documentName, path: d.documentPath || '' });
    }
    d.pendingDocList.forEach(function (item, index) {
      rows.push({ kind: 'pending', name: item.name, index: index });
    });
    var html = '<div class="pp2-field">' +
      '<label class="pp2-label">Dokumen Sertifikasi <span class="pp2-opt">(opsional)</span></label>';
    if (rows.length) {
      html += '<p class="pp2-doc-attached-label">Dokumen-dokumen yang sudah terlampir</p>' +
        '<div id="pp2CertDocList">';
      rows.forEach(function (row) {
        var download = row.path
          ? '<a class="pp2-doc-icon-btn" href="' + esc(row.path) + '" target="_blank" rel="noopener" aria-label="Unduh dokumen">' + iconSvg('download', 18) + '</a>'
          : '<button type="button" class="pp2-doc-icon-btn" data-pp2-cert-doc-dl="' + row.index + '" aria-label="Lihat dokumen">' + iconSvg('download', 18) + '</button>';
        html += '<div class="pp2-existing-file">' +
          '<span style="display:inline-flex;align-items:center;gap:6px;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;flex:1;">' +
            '<span>' + esc(row.name) + '</span>' +
          '</span>' +
          '<span class="pp2-existing-file-actions">' +
            download +
            '<button type="button" class="pp2-doc-icon-btn danger" data-pp2-cert-doc-rm="' + row.kind + '" data-pp2-cert-doc-idx="' + (row.index == null ? '' : row.index) + '" aria-label="Hapus dokumen">' + iconSvg('close', 18) + '</button>' +
          '</span></div>';
      });
      html += '</div>';
    }
    html += '<label class="pp2-dropzone" for="pp2CertFile">' +
        '<span class="pp2-dropzone-text">Klik untuk meng-upload file kesini</span>' +
        '<span class="pp2-upload-btn">Upload</span>' +
      '</label>' +
      '<input type="file" id="pp2CertFile" style="display:none;" />';
    if (hint) html += '<div class="pp2-field-hint">' + esc(hint) + '</div>';
    html += '</div>';
    return html;
  }

  function renderCreatableComboHtml(id, label, value, placeholder, required, optionalLabel) {
    return '<div class="pp2-field">' +
      '<label class="pp2-label" for="' + id + '">' + esc(label) +
        (required ? ' <span class="pp2-req">*</span>' : (optionalLabel ? ' <span class="pp2-opt">(opsional)</span>' : '')) +
      '</label>' +
      '<div class="pp2-combo" data-combo="' + id + '">' +
        '<input type="text" class="pp2-input" id="' + id + '" value="' + esc(value || '') + '" placeholder="' + esc(placeholder) + '" autocomplete="off" />' +
        '<div class="pp2-combo-menu" id="' + id + 'Menu"></div>' +
      '</div>' +
    '</div>';
  }

  // ===========================================================================
  // 8. RENDER BODY & FOOTER BERDASARKAN TARGET & SCREEN
  // ===========================================================================
  function renderVerificationSummary(key) {
    var html = '<p class="pp2-question">' + esc(getQuestionText(key, 'verify')) + '</p>';

    if (key === 'marital_status') {
      html += '<div class="pp2-summary-card">' +
        '<span class="pp2-summary-icon">' + iconSvg('user', 22) + '</span>' +
        '<div>' +
          '<div class="pp2-summary-main">' + esc(state.profile.marital_status || '-') + '</div>' +
          '<div class="pp2-summary-muted">Status perkawinan yang tercatat pada Biodata SIAPKerja</div>' +
        '</div>' +
      '</div>';
    } else if (key === 'skills') {
      var skills = state.profile.skills || [];
      html += '<div class="pp2-summary-card">' +
        '<span class="pp2-summary-icon">' + iconSvg('sparkle', 22) + '</span>' +
        '<div style="flex:1;min-width:0;">' +
          '<div class="pp2-summary-main">Daftar Keahlian (' + skills.length + ')</div>' +
          '<div class="pp2-chip-box" style="margin-top:8px;margin-bottom:0;">' +
            skills.map(function (s) {
              return '<span class="pp2-skill-chip">' + esc(s) + '</span>';
            }).join('') +
          '</div>' +
        '</div>' +
      '</div>';
    } else if (key === 'language') {
      var lList = state.profile.language || [];
      var lIdx = getSelectedVerifyEntryIndex('language');
      var lItem = lList[lIdx] || {};
      html += '<div class="pp2-summary-card">' +
        '<span class="pp2-summary-icon">' + iconSvg('globe', 22) + '</span>' +
        '<div>' +
          '<div class="pp2-summary-main">Bahasa: ' + esc(lItem.language || '-') + '</div>' +
          '<div class="pp2-summary-line">Tingkat Kemahiran: <strong>' + esc(lItem.level || '-') + '</strong></div>' +
          (lList.length > 1 ? '<div class="pp2-summary-muted">Entri ' + (lIdx + 1) + ' dari ' + lList.length + ' bahasa tersimpan</div>' : '') +
        '</div>' +
      '</div>';
    } else if (key === 'education') {
      var eList = state.profile.education || [];
      var eIdx = getSelectedVerifyEntryIndex('education');
      var edu = eList[eIdx] || {};
      // Urutan wajib F.2: Sekolah/Universitas -> Tingkat -> Bidang Studi (jika ada) -> IPK (jika ada) -> Periode -> Lokasi (jika ada)
      var line2Parts = [];
      if (edu.level) line2Parts.push(esc(edu.level));
      if (edu.major && edu.major.trim() !== '') line2Parts.push(esc(edu.major));
      if (edu.gpa && String(edu.gpa).trim() !== '') {
        var gpaLbl = window.GigPv2EducationRules ? GigPv2EducationRules.gpaSummaryPrefix(edu.level || '') : 'IPK';
        line2Parts.push(esc(gpaLbl) + ' ' + esc(edu.gpa));
      }
      var periodStr = (edu.startYear || '?') + ' - ' + (edu.endYear || 'Sekarang');

      html += '<div class="pp2-summary-card">' +
        '<span class="pp2-summary-icon">' + iconSvg('gradCap', 22) + '</span>' +
        '<div>' +
          '<div class="pp2-summary-main">' + esc(edu.school || '-') + '</div>' +
          (line2Parts.length ? '<div class="pp2-summary-line">' + line2Parts.join(' &bull; ') + '</div>' : '') +
          '<div class="pp2-summary-line">' + esc(periodStr) + '</div>' +
          (edu.locationDisplay ? '<div class="pp2-summary-muted">' + esc(edu.locationDisplay) + '</div>' : '') +
          (eList.length > 1 ? '<div class="pp2-summary-muted">Entri ' + (eIdx + 1) + ' dari ' + eList.length + ' riwayat pendidikan</div>' : '') +
        '</div>' +
      '</div>';
    } else if (key === 'work_experience') {
      var wList = state.profile.work_experience || [];
      var wIdx = getSelectedVerifyEntryIndex('work_experience');
      var w = wList[wIdx] || {};
      var wPeriod = (w.startMonth ? w.startMonth + ' ' : '') + (w.startYear || '') + ' - ' +
        (w.isCurrent ? 'Sekarang (Masih Bekerja)' : ((w.endMonth ? w.endMonth + ' ' : '') + (w.endYear || '')));

      html += '<div class="pp2-summary-card">' +
        '<span class="pp2-summary-icon">' + iconSvg('briefcase', 22) + '</span>' +
        '<div>' +
          '<div class="pp2-summary-main">' + esc(w.jobTitle || '-') + '</div>' +
          '<div class="pp2-summary-line"><strong>' + esc(w.company || '-') + '</strong>' + (w.workType ? ' &bull; ' + esc(w.workType) : '') + '</div>' +
          '<div class="pp2-summary-line">' + esc(wPeriod) + '</div>' +
          (w.locationDisplay ? '<div class="pp2-summary-muted">' + esc(w.locationDisplay) + '</div>' : '') +
          (wList.length > 1 ? '<div class="pp2-summary-muted">Entri ' + (wIdx + 1) + ' dari ' + wList.length + ' pengalaman kerja</div>' : '') +
        '</div>' +
      '</div>';
    } else if (key === 'training') {
      var tList = state.profile.training || [];
      var tIdx = getSelectedVerifyEntryIndex('training');
      var t = tList[tIdx] || {};
      var tPeriod = (t.startMonth ? t.startMonth + ' ' : '') + (t.startYear || '') + ' - ' + (t.endMonth ? t.endMonth + ' ' : '') + (t.endYear || '');
      html += '<div class="pp2-summary-card">' +
        '<span class="pp2-summary-icon">' + iconSvg('book', 22) + '</span>' +
        '<div>' +
          '<div class="pp2-summary-main">' + esc(t.program || '-') + '</div>' +
          '<div class="pp2-summary-line">' + esc(t.provider || '-') + '</div>' +
          (t.kejuruan ? '<div class="pp2-summary-muted">' + esc(t.kejuruan) + (t.subKejuruan ? ' &bull; ' + esc(t.subKejuruan) : '') + '</div>' : '') +
          '<div class="pp2-summary-line">' + esc(tPeriod) + '</div>' +
          (t.locationDisplay ? '<div class="pp2-summary-muted">' + esc(t.locationDisplay) + '</div>' : '') +
          (tList.length > 1 ? '<div class="pp2-summary-muted">Entri ' + (tIdx + 1) + ' dari ' + tList.length + ' pelatihan</div>' : '') +
        '</div>' +
      '</div>';
    } else if (key === 'certification') {
      var cList = state.profile.certification || [];
      var cIdx = getSelectedVerifyEntryIndex('certification');
      var c = cList[cIdx] || {};
      var cPeriod = 'Dikeluarkan: ' + (c.issueMonth ? c.issueMonth + ' ' : '') + (c.issueYear || '-');
      if (c.expiryMonth || c.expiryYear) {
        cPeriod += ' &bull; Berlaku s.d. ' + (c.expiryMonth ? c.expiryMonth + ' ' : '') + (c.expiryYear || '');
      }
      html += '<div class="pp2-summary-card">' +
        '<span class="pp2-summary-icon">' + iconSvg('award', 22) + '</span>' +
        '<div>' +
          '<div class="pp2-summary-main">' + esc(c.program || '-') + '</div>' +
          '<div class="pp2-summary-line">' + esc(c.issuer || '-') + (c.score ? ' &bull; Nilai: ' + esc(c.score) : '') + '</div>' +
          '<div class="pp2-summary-line">' + cPeriod + '</div>' +
          (cList.length > 1 ? '<div class="pp2-summary-muted">Entri ' + (cIdx + 1) + ' dari ' + cList.length + ' sertifikasi</div>' : '') +
        '</div>' +
      '</div>';
    } else if (key === 'achievement') {
      var aList = state.profile.achievement || [];
      var aIdx = getSelectedVerifyEntryIndex('achievement');
      var a = aList[aIdx] || {};
      html += '<div class="pp2-summary-card">' +
        '<span class="pp2-summary-icon">' + iconSvg('award', 22) + '</span>' +
        '<div>' +
          '<div class="pp2-summary-main">' + esc(a.title || '-') + '</div>' +
          '<div class="pp2-summary-line">' + esc(a.issuer || '-') + '</div>' +
          '<div class="pp2-summary-line">' + esc((a.month ? a.month + ' ' : '') + (a.year || '')) + '</div>' +
          (a.description ? '<div class="pp2-summary-muted">' + esc(a.description) + '</div>' : '') +
          (aList.length > 1 ? '<div class="pp2-summary-muted">Entri ' + (aIdx + 1) + ' dari ' + aList.length + ' pencapaian</div>' : '') +
        '</div>' +
      '</div>';
    }

    html += '<div class="pp2-verify-actions">' +
      '<button type="button" class="pp2-btn pp2-btn-verify-ok" id="pp2VerifyOkBtn">' + iconSvg('checkCircle', 16) + ' Ya, Masih Benar</button>' +
      '<button type="button" class="pp2-btn pp2-btn-verify-edit" id="pp2VerifyEditBtn">' + iconSvg('edit', 16) + ' Perbarui Data</button>' +
    '</div>';

    return html;
  }

  function renderFormHtml(key) {
    var d = getActiveDraft();
    var html = '';

    if (key === 'marital_status') {
      if (state.isEditingExisting) {
        html += '<p class="pp2-question">' + esc(getQuestionText(key, 'verify')) + '</p>';
      }
      html += '<div class="pp2-field">' +
        '<select class="pp2-select" id="pp2MaritalSelect">' +
          '<option value="">-- Pilih Jawaban --</option>' +
          MARITAL_OPTIONS.map(function (opt) {
            return '<option value="' + esc(opt) + '"' + (d.value === opt ? ' selected' : '') + '>' + esc(opt) + '</option>';
          }).join('') +
        '</select>' +
      '</div>';
    } else if (key === 'skills') {
      if (state.isEditingExisting) {
        html += '<p class="pp2-question">' + esc(getQuestionText(key, 'verify')) + '</p>';
      }
      html += '<div class="pp2-inner-card">' +
        '<div class="pp2-inner-title">Daftar Keahlian</div>' +
        '<div class="pp2-inner-sub">Ketik keahlian lalu pilih opsi yang muncul atau tambah keahlian baru.</div>' +
        '<div class="pp2-chip-box" id="pp2SkillsChips">' +
          (d.items.length === 0
            ? '<span class="pp2-field-hint" style="margin:0;">Belum ada keahlian ditambahkan.</span>'
            : d.items.map(function (sk, idx) {
                return '<span class="pp2-skill-chip">' + esc(sk) +
                  '<button type="button" data-remove-skill="' + idx + '" aria-label="Hapus ' + esc(sk) + '">&times;</button>' +
                '</span>';
              }).join('')) +
        '</div>' +
        renderCreatableComboHtml('pp2SkillInput', 'Tambah Keahlian', d.inputText || '', 'Contoh: teliti, Figma, UI/UX...', false, false) +
        '<button type="button" class="pp2-btn pp2-btn-secondary" id="pp2AddAnotherSkillBtn" style="width:100%;margin-top:4px;">+ Tambah Keahlian Lainnya</button>' +
      '</div>';
    } else if (key === 'language') {
      if (state.isEditingExisting) {
        html += '<p class="pp2-question">' + esc(getQuestionText(key, 'verify')) + '</p>';
      }
      html += '<div class="pp2-inner-card">' +
        '<div class="pp2-field">' +
          '<label class="pp2-label" for="pp2LangTrigger">Bahasa <span class="pp2-req">*</span></label>' +
          '<div class="pp2-combo pp2-lang-combo" data-combo="pp2LangSearch">' +
            '<button type="button" class="pp2-lang-trigger" id="pp2LangTrigger" aria-haspopup="listbox" aria-expanded="false">' +
              '<span class="pp2-lang-trigger-label' + (d.language ? '' : ' is-placeholder') + '" id="pp2LangTriggerLabel">' + esc(d.language || 'Pilih Bahasa') + '</span>' +
              '<span class="pp2-lang-trigger-chevron" aria-hidden="true">&#8250;</span>' +
            '</button>' +
            '<div class="pp2-combo-menu pp2-lang-menu" id="pp2LangSearchMenu" role="listbox">' +
              '<div class="pp2-lang-search-wrap">' +
                '<input type="text" class="pp2-input pp2-lang-search" id="pp2LangSearch" placeholder="Pilih Bahasa" autocomplete="off" aria-label="Cari bahasa" />' +
              '</div>' +
              '<div class="pp2-lang-options" id="pp2LangOptions"></div>' +
            '</div>' +
          '</div>' +
        '</div>' +
        '<div class="pp2-field">' +
          '<label class="pp2-label" for="pp2LangLevel">Tingkat Kemahiran <span class="pp2-req">*</span></label>' +
          '<select class="pp2-select" id="pp2LangLevel">' +
            '<option value="">-- Pilih Tingkat Kemahiran --</option>' +
            LANGUAGE_LEVELS.map(function (lv) {
              return '<option value="' + esc(lv) + '"' + (d.level === lv ? ' selected' : '') + '>' + esc(lv) + '</option>';
            }).join('') +
          '</select>' +
        '</div>' +
      '</div>';
    } else if (key === 'education') {
      var eduRules = window.GigPv2EducationRules ? GigPv2EducationRules.rules(d.level || '') : {
        show_major: true,
        show_gpa: true,
        gpa_label: 'IPK',
        gpa_mode: 'ipk',
        school_required: true,
        start_year_required: true,
        end_year_required: true,
        major_required: false,
        gpa_required: false
      };
      var gpaPlaceholder = eduRules.gpa_mode === 'ipk' ? 'Contoh: 3.77' : 'Tambahkan, apabila desimal';
      var gpaFieldHtml = eduRules.show_gpa
        ? '<div class="pp2-field">' +
            '<label class="pp2-label" for="pp2EduGpa">' + esc(eduRules.gpa_label) +
              (eduRules.gpa_required ? ' <span class="pp2-req">*</span>' : ' <span class="pp2-opt">(opsional)</span>') +
            '</label>' +
            '<input type="text" inputmode="decimal" class="pp2-input" id="pp2EduGpa" placeholder="' + esc(gpaPlaceholder) + '" value="' + esc(d.gpa || '') + '" />' +
          '</div>'
        : '';
      if (state.step === 1) {
        var majorScoreRow = '';
        if (eduRules.show_major && eduRules.show_gpa) {
          majorScoreRow = '<div class="pp2-field-row-wide">' +
            renderCreatableComboHtml('pp2EduMajor', 'Bidang studi', d.major, 'Ketik bidang studi...', eduRules.major_required, !eduRules.major_required) +
            gpaFieldHtml +
          '</div>';
        } else if (eduRules.show_major) {
          majorScoreRow = renderCreatableComboHtml('pp2EduMajor', 'Bidang studi', d.major, 'Ketik bidang studi...', eduRules.major_required, !eduRules.major_required);
        } else if (eduRules.show_gpa) {
          majorScoreRow = gpaFieldHtml;
        }
        html += '<div class="pp2-inner-card">' +
          '<div class="pp2-inner-title">Data Pendidikan</div>' +
          '<div class="pp2-inner-sub">' + (state.isEditingExisting ? 'Periksa atau perbarui informasi pendidikan yang tersimpan.' : 'Lengkapi data pendidikan terakhir atau yang sedang ditempuh.') + '</div>' +
          '<div class="pp2-field">' +
            '<label class="pp2-label" for="pp2EduLevel">Tingkat pendidikan <span class="pp2-req">*</span></label>' +
            '<select class="pp2-select" id="pp2EduLevel">' +
              '<option value="">-- Pilih Tingkat Pendidikan --</option>' +
              EDUCATION_LEVELS.map(function (lv) {
                return '<option value="' + esc(lv) + '"' + (d.level === lv ? ' selected' : '') + '>' + esc(lv) + '</option>';
              }).join('') +
            '</select>' +
          '</div>' +
          renderCreatableComboHtml('pp2EduSchool', 'Sekolah atau universitas', d.school, 'Ketik nama sekolah/universitas...', eduRules.school_required, !eduRules.school_required) +
          majorScoreRow +
        '</div>';
      } else if (state.step === 2) {
        var startReq = eduRules.start_year_required ? ' <span class="pp2-req">*</span>' : ' <span class="pp2-opt">(opsional)</span>';
        var endReq = eduRules.end_year_required ? ' <span class="pp2-req">*</span>' : ' <span class="pp2-opt">(opsional)</span>';
        html += '<div class="pp2-inner-card">' +
          '<div class="pp2-inner-title">Periode &amp; Lokasi</div>' +
          '<div class="pp2-inner-sub">Lengkapi atau perbarui waktu dan lokasi pendidikan Anda.</div>' +
          '<div class="pp2-field-row">' +
            '<div class="pp2-field">' +
              '<label class="pp2-label" for="pp2EduStart">Tahun mulai' + startReq + '</label>' +
              '<input type="number" min="1960" max="2035" class="pp2-input" id="pp2EduStart" placeholder="Masukan tahun mulai" value="' + esc(d.startYear || '') + '" />' +
            '</div>' +
            '<div class="pp2-field">' +
              '<label class="pp2-label" for="pp2EduEnd">Tahun selesai atau perkiraan' + endReq + '</label>' +
              '<input type="number" min="1960" max="2040" class="pp2-input" id="pp2EduEnd" placeholder="Masukan tahun selesai" value="' + esc(d.endYear || '') + '" />' +
            '</div>' +
          '</div>' +
          renderLocationFieldsHtml(d) +
        '</div>';
      } else {
        html += '<div class="pp2-inner-card">' +
          '<div class="pp2-inner-title">Keterangan &amp; Dokumen</div>' +
          '<div class="pp2-inner-sub">Tambahkan keterangan dan dokumen ijazah pendidikan Anda.</div>' +
          '<div class="pp2-field">' +
            '<label class="pp2-label" for="pp2EduDesc">Deskripsi <span class="pp2-opt">(opsional)</span></label>' +
            '<textarea class="pp2-textarea" id="pp2EduDesc" placeholder="Tuliskan fokus studi atau pencapaian akademik...">' + esc(d.description || '') + '</textarea>' +
          '</div>' +
          '<div class="pp2-field">' +
            '<label class="pp2-label" for="pp2EduAct">Aktivitas dan kegiatan sosial <span class="pp2-opt">(opsional)</span></label>' +
            '<textarea class="pp2-textarea" id="pp2EduAct" style="min-height:58px;" placeholder="Tulis aktivitas dan kegiatan sosial Anda...">' + esc(d.activities || '') + '</textarea>' +
          '</div>' +
          renderFileUploadHtml('Ijazah', 'pp2EduFile', d.documentName, d.documentSize, liveMode ? 'Berkas diunggah ke profil. JPG, JPEG, PNG, atau PDF, maksimal 5 MB.' : 'Simulasi lokal — berkas tidak diunggah ke server.', true) +
        '</div>';
      }
    } else if (key === 'work_experience') {
      if (state.step === 1) {
        html += '<div class="pp2-inner-card">' +
          '<div class="pp2-inner-title">Data Pekerjaan</div>' +
          '<div class="pp2-inner-sub">Isi informasi dasar sesuai pengalaman kerja Anda di SIAPKerja.</div>' +
          '<div class="pp2-field">' +
            '<label class="pp2-label" for="pp2WorkTitle">Pekerjaan <span class="pp2-req">*</span></label>' +
            '<input type="text" class="pp2-input" id="pp2WorkTitle" placeholder="Contoh: Frontend Developer" value="' + esc(d.jobTitle || '') + '" />' +
          '</div>' +
          '<div class="pp2-field">' +
            '<label class="pp2-label" for="pp2WorkCompany">Nama Perusahaan <span class="pp2-req">*</span></label>' +
            '<input type="text" class="pp2-input" id="pp2WorkCompany" placeholder="Contoh: PT ABC Indonesia" value="' + esc(d.company || '') + '" />' +
          '</div>' +
          '<div class="pp2-field">' +
            '<label class="pp2-label" for="pp2WorkType">Tipe Pekerjaan <span class="pp2-req">*</span></label>' +
            '<select class="pp2-select" id="pp2WorkType">' +
              '<option value="">Pilih tipe pekerjaan</option>' +
              WORK_TYPES.map(function (wt) {
                return '<option value="' + esc(wt) + '"' + (d.workType === wt ? ' selected' : '') + '>' + esc(wt) + '</option>';
              }).join('') +
            '</select>' +
          '</div>' +
        '</div>';
      } else if (state.step === 2) {
        html += '<div class="pp2-inner-card">' +
          '<div class="pp2-inner-title">Lokasi &amp; Periode Kerja</div>' +
          '<div class="pp2-inner-sub">Lengkapi lokasi dan masa kerja sesuai riwayat yang Anda miliki.</div>' +
          renderLocationFieldsHtml(d, { showLocationType: true }) +
          buildMonthYearHtml('Tanggal Mulai', 'pp2WorkStartM', 'pp2WorkStartY', d.startMonth, d.startYear, true, false, false) +
          buildMonthYearHtml('Tanggal Berakhir', 'pp2WorkEndM', 'pp2WorkEndY', d.endMonth, d.endYear, !d.isCurrent, !!d.isCurrent, false) +
          '<label class="pp2-check-inline" style="display:inline-flex;align-items:center;gap:8px;font-size:0.8rem;font-weight:700;color:#1e293b;cursor:pointer;margin-top:2px;">' +
            '<input type="checkbox" id="pp2WorkCurrent" ' + (d.isCurrent ? 'checked' : '') + ' style="width:15px;height:15px;accent-color:#2563eb;" />' +
            '<span>Masih bekerja hingga sekarang</span>' +
          '</label>' +
        '</div>';
      } else {
        html += '<div class="pp2-inner-card">' +
          '<div class="pp2-inner-title">Deskripsi &amp; Bukti Riwayat Pekerjaan</div>' +
          '<div class="pp2-inner-sub">Lengkapi keterangan dan dokumen pendukung sesuai formulir SIAPKerja.</div>' +
          '<div class="pp2-field">' +
            '<label class="pp2-label" for="pp2WorkDesc">Deskripsi <span class="pp2-opt">(opsional)</span></label>' +
            '<textarea class="pp2-textarea" id="pp2WorkDesc" placeholder="Masukkan deskripsi tanggung jawab, pencapaian, atau hal penting lainnya...">' + esc(d.description || '') + '</textarea>' +
          '</div>' +
          renderFileUploadHtml('Bukti Riwayat Pekerjaan', 'pp2WorkFile', d.documentName, d.documentSize, liveMode ? 'Berkas diunggah ke profil. JPG, JPEG, PNG, atau PDF, maksimal 5 MB.' : 'Simulasi unggah dokumen lokal — berkas tidak dikirim ke server.', true) +
        '</div>';
      }
    } else if (key === 'training') {
      if (state.step === 1) {
        var kejuruanKeys = Object.keys(KEJURUAN_MAP_PREVIEW);
        var subList = d.kejuruan && KEJURUAN_MAP_PREVIEW[d.kejuruan] ? KEJURUAN_MAP_PREVIEW[d.kejuruan] : [];
        html += '<div class="pp2-inner-card">' +
          '<div class="pp2-inner-title">Data Pelatihan</div>' +
          '<div class="pp2-inner-sub">Lengkapi informasi pelatihan yang pernah Anda ikuti.</div>' +
          '<div class="pp2-field">' +
            '<label class="pp2-label" for="pp2TrnProvider">Lembaga Pelatihan <span class="pp2-req">*</span></label>' +
            '<input type="text" class="pp2-input" id="pp2TrnProvider" placeholder="Contoh: BBPVP Kemnaker RI" value="' + esc(d.provider || '') + '" />' +
          '</div>' +
          '<div class="pp2-field">' +
            '<label class="pp2-label" for="pp2TrnProgram">Program Pelatihan <span class="pp2-req">*</span></label>' +
            '<input type="text" class="pp2-input" id="pp2TrnProgram" placeholder="Contoh: UI/UX Design & Accessibility" value="' + esc(d.program || '') + '" />' +
          '</div>' +
          '<div class="pp2-field">' +
            '<label class="pp2-label" for="pp2TrnKej">Kejuruan <span class="pp2-req">*</span></label>' +
            '<select class="pp2-select" id="pp2TrnKej">' +
              '<option value="">-- Pilih Kejuruan --</option>' +
              kejuruanKeys.map(function (kj) {
                return '<option value="' + esc(kj) + '"' + (d.kejuruan === kj ? ' selected' : '') + '>' + esc(kj) + '</option>';
              }).join('') +
            '</select>' +
          '</div>' +
          '<div class="pp2-field">' +
            '<label class="pp2-label" for="pp2TrnSubKej">Sub Kejuruan <span class="pp2-req">*</span></label>' +
            '<select class="pp2-select" id="pp2TrnSubKej"' + (subList.length === 0 ? ' disabled' : '') + '>' +
              '<option value="">-- Pilih Sub Kejuruan --</option>' +
              subList.map(function (skj) {
                return '<option value="' + esc(skj) + '"' + (d.subKejuruan === skj ? ' selected' : '') + '>' + esc(skj) + '</option>';
              }).join('') +
            '</select>' +
            '<div class="pp2-field-hint">Daftar kejuruan/sub-kejuruan menunggu referensi resmi SIAPKerja pada tahap integrasi.</div>' +
          '</div>' +
        '</div>';
      } else if (state.step === 2) {
        html += '<div class="pp2-inner-card">' +
          '<div class="pp2-inner-title">Lokasi &amp; Periode Pelatihan</div>' +
          '<div class="pp2-inner-sub">Lengkapi lokasi dan rentang waktu pelatihan Anda.</div>' +
          renderLocationFieldsHtml(d) +
          buildMonthYearHtml('Tanggal Mulai', 'pp2TrnStartM', 'pp2TrnStartY', d.startMonth, d.startYear, true, false, false) +
          buildMonthYearHtml('Tanggal Berakhir', 'pp2TrnEndM', 'pp2TrnEndY', d.endMonth, d.endYear, true, false, false) +
        '</div>';
      } else {
        html += '<div class="pp2-inner-card">' +
          '<div class="pp2-inner-title">Deskripsi &amp; Sertifikat</div>' +
          '<div class="pp2-inner-sub">Tambahkan keterangan dan sertifikat pelatihan bila ada.</div>' +
          '<div class="pp2-field">' +
            '<label class="pp2-label" for="pp2TrnDesc">Deskripsi <span class="pp2-opt">(opsional)</span></label>' +
            '<textarea class="pp2-textarea" id="pp2TrnDesc" placeholder="Tuliskan materi atau kompetensi yang dipelajari...">' + esc(d.description || '') + '</textarea>' +
          '</div>' +
          renderFileUploadHtml('Sertifikat Pelatihan', 'pp2TrnFile', d.documentName, d.documentSize, liveMode ? 'Berkas diunggah ke profil. JPG, JPEG, PNG, atau PDF, maksimal 5 MB.' : 'Simulasi unggah lokal sesuai ketentuan SIAPKerja.', true) +
        '</div>';
      }
    } else if (key === 'certification') {
      if (state.step === 1) {
        html += '<div class="pp2-inner-card">' +
          '<div class="pp2-inner-title">Data Sertifikasi</div>' +
          '<div class="pp2-inner-sub">Masukkan informasi sertifikasi kompetensi yang Anda miliki.</div>' +
          '<div class="pp2-field">' +
            '<label class="pp2-label" for="pp2CertProgram">Program Sertifikasi <span class="pp2-req">*</span></label>' +
            '<input type="text" class="pp2-input" id="pp2CertProgram" placeholder="Contoh: BNSP Certified UI/UX Designer" value="' + esc(d.program || '') + '" />' +
          '</div>' +
          '<div class="pp2-field">' +
            '<label class="pp2-label" for="pp2CertIssuer">Lembaga Sertifikasi <span class="pp2-req">*</span></label>' +
            '<input type="text" class="pp2-input" id="pp2CertIssuer" placeholder="Contoh: Badan Nasional Sertifikasi Profesi (BNSP)" value="' + esc(d.issuer || '') + '" />' +
          '</div>' +
          '<div class="pp2-field">' +
            '<label class="pp2-label" for="pp2CertScore">Nilai <span class="pp2-opt">(opsional)</span></label>' +
            '<input type="text" inputmode="decimal" class="pp2-input" id="pp2CertScore" placeholder="Contoh: 92.5" value="' + esc(d.score || '') + '" />' +
          '</div>' +
        '</div>';
      } else {
        html += '<div class="pp2-inner-card">' +
          '<div class="pp2-inner-title">Tanggal &amp; Dokumen</div>' +
          '<div class="pp2-inner-sub">Lengkapi tanggal dikeluarkan, tanggal berakhir (opsional), dan dokumen sertifikasi.</div>' +
          buildMonthYearHtml('Tanggal dikeluarkan', 'pp2CertIssueM', 'pp2CertIssueY', d.issueMonth, d.issueYear, true, false, false) +
          buildMonthYearHtml('Tanggal berakhir (opsional)', 'pp2CertExpM', 'pp2CertExpY', d.expiryMonth, d.expiryYear, false, false, false) +
          renderCertificationDocsHtml(d, liveMode ? 'Berkas diunggah ke profil. JPG, JPEG, PNG, atau PDF, maksimal 5 MB.' : 'Format: JPG/JPEG/PNG/PDF, maksimal 5 MB (Simulasi lokal, tidak diunggah ke server).') +
        '</div>';
      }
    } else if (key === 'achievement') {
      if (state.step === 1) {
        html += '<div class="pp2-inner-card">' +
          '<div class="pp2-inner-title">Data Pencapaian</div>' +
          '<div class="pp2-inner-sub">Catat pencapaian atau penghargaan profesional Anda.</div>' +
          '<div class="pp2-field">' +
            '<label class="pp2-label" for="pp2AchTitle">Nama Pencapaian <span class="pp2-req">*</span></label>' +
            '<input type="text" class="pp2-input" id="pp2AchTitle" placeholder="Contoh: Juara 2 Lomba UI/UX Nasional" value="' + esc(d.title || '') + '" />' +
          '</div>' +
          '<div class="pp2-field">' +
            '<label class="pp2-label" for="pp2AchIssuer">Penerbit/Penyelenggara <span class="pp2-req">*</span></label>' +
            '<input type="text" class="pp2-input" id="pp2AchIssuer" placeholder="Contoh: Kementerian Ketenagakerjaan RI" value="' + esc(d.issuer || '') + '" />' +
          '</div>' +
          buildMonthYearHtml('Tanggal Pencapaian', 'pp2AchMonth', 'pp2AchYear', d.month, d.year, true, false, true) +
        '</div>';
      } else {
        html += '<div class="pp2-inner-card">' +
          '<div class="pp2-inner-title">Deskripsi &amp; Dokumen</div>' +
          '<div class="pp2-inner-sub">Tambahkan deskripsi atau dokumen pendukung pencapaian Anda.</div>' +
          '<div class="pp2-field">' +
            '<label class="pp2-label" for="pp2AchDesc">Deskripsi <span class="pp2-opt">(opsional)</span></label>' +
            '<textarea class="pp2-textarea" id="pp2AchDesc" placeholder="Tuliskan detail pencapaian atau kontribusi Anda...">' + esc(d.description || '') + '</textarea>' +
          '</div>' +
          renderFileUploadHtml('Dokumen terkait pencapaian', 'pp2AchFile', d.documentName, d.documentSize, liveMode ? 'Berkas diunggah ke profil. Hanya PDF, maksimal 5 MB.' : 'Format: Hanya PDF, maksimal 5 MB (Simulasi lokal, opsional).', true) +
        '</div>';
      }
    }

    if (state.formError) {
      html += '<div class="pp2-alert-err">' + esc(state.formError) + '</div>';
    }
    html += renderSwitchNotice();
    return html;
  }

  function renderBodyAndFooter() {
    var key = state.activeTarget;
    var cfg = CATALOG[key];
    var stepsMeta = getStepsMeta(key);

    if (state.screen === 'thanks') {
      var thanksDefault = 'Jawaban Anda telah disimpan. Sampai jumpa di pertanyaan berikutnya.';
      var thanksText = (state.thanksMessage && String(state.thanksMessage).trim())
        ? String(state.thanksMessage).trim()
        : thanksDefault;
      if (thanksText === 'Baik, pertanyaan ini ditunda selama satu bulan.') {
        thanksText = 'Jawaban Anda berhasil dicatat. Kami akan menanyakan kembali informasi ini bulan depan.';
      }
      bodyEl.innerHTML =
        '<div class="pp2-inner-card">' +
          '<div class="pp2-thanks">' +
            '<div class="pp2-thanks-icon">' + iconSvg('check', 30) + '</div>' +
            '<h3 class="pp2-thanks-title">Terima kasih!</h3>' +
            '<p class="pp2-thanks-msg">' + esc(thanksText) + '</p>' +
            (state.quotaReached
              ? '<div class="pp2-alert-info" style="text-align:left;margin:0 0 16px;">Pertanyaan hari ini selesai. Lanjutkan besok atau <a class="pp2-thanks-profile-link" href="profil.php">lengkapi profil langsung di SIAPKerja</a>.</div>'
              : '') +
            '<button type="button" class="pp2-btn pp2-btn-primary" id="pp2ThanksCloseBtn" style="width:100%;padding:12px 18px;font-size:0.9rem;">Tutup</button>' +
          '</div>' +
        '</div>';
      footerEl.style.display = 'none';
      return;
    }

    footerEl.style.display = 'flex';

    // Mode Verify Summary Screen
    if (state.screen === 'question' && state.activeMode === 'verify') {
      bodyEl.innerHTML = renderVerificationSummary(key) + (state.formError ? '<div class="pp2-alert-err">' + esc(state.formError) + '</div>' : '') + renderSwitchNotice();
      footerEl.innerHTML = renderRandomFooterHtml();
      return;
    }

    if (state.screen === 'question' && state.activeMode === 'new' && key === 'education') {
      bodyEl.innerHTML =
        '<p class="pp2-question">' + esc(getQuestionText(key, 'new')) + '</p>' +
        '<button type="button" class="pp2-btn pp2-btn-primary" id="pp2EducationContinue" style="width:100%;padding:12px 18px;">Lengkapi data pendidikan</button>' +
        (state.formError ? '<div class="pp2-alert-err">' + esc(state.formError) + '</div>' : '') +
        renderSwitchNotice();
      footerEl.innerHTML = renderRandomFooterHtml();
      return;
    }

    if (state.screen === 'question' && state.activeMode === 'new' && isSingleStepIntroTarget(key)) {
      bodyEl.innerHTML =
        '<p class="pp2-question">' + esc(getQuestionText(key, 'new')) + '</p>' +
        '<button type="button" class="pp2-btn pp2-btn-primary" id="pp2DirectFormContinue" style="width:100%;padding:12px 18px;">Lanjut mengisi</button>' +
        (state.formError ? '<div class="pp2-alert-err">' + esc(state.formError) + '</div>' : '') +
        renderSwitchNotice();
      footerEl.innerHTML = renderRandomFooterHtml();
      return;
    }

    // History Choice Screen (Ya, saya punya | Belum memiliki)
    if (state.screen === 'question' && state.activeMode === 'new' && cfg.isHistoryChoice) {
      bodyEl.innerHTML =
        '<p class="pp2-question">' + esc(getQuestionText(key, 'new')) + '</p>' +
        '<div class="pp2-choice-grid">' +
          '<button type="button" class="pp2-choice-card" id="pp2ChoiceYes">' +
            '<span class="pp2-choice-radio"></span>' +
            '<span class="pp2-choice-icon">' + iconSvg(getTargetIconName(key), 17) + '</span>' +
            '<span class="pp2-choice-text">Ya, saya punya</span>' +
          '</button>' +
          '<button type="button" class="pp2-choice-card" id="pp2ChoiceNo">' +
            '<span class="pp2-choice-radio"></span>' +
            '<span class="pp2-choice-icon">' + iconSvg('briefcaseOff', 17) + '</span>' +
            '<span class="pp2-choice-text">Belum memiliki</span>' +
          '</button>' +
        '</div>' +
        (state.formError ? '<div class="pp2-alert-err">' + esc(state.formError) + '</div>' : '') +
        renderSwitchNotice();

      footerEl.innerHTML = renderRandomFooterHtml();
      return;
    }

    // Form Screen (Single-step or Multi-step)
    bodyEl.innerHTML = renderFormHtml(key);

    if (stepsMeta.length > 0) {
      var totalSteps = stepsMeta.length;
      var leftMeta = '<span class="pp2-footer-meta">' + state.step + ' dari ' + totalSteps + '</span>';
      var rightBtns = '';

      if (state.step === 1) {
        if (state.isEditingExisting || key === 'education' || cfg.isHistoryChoice) {
          rightBtns += '<button type="button" class="pp2-btn pp2-btn-ghost" id="pp2CancelFormBtn">Batal</button>';
        }
        rightBtns += '<button type="button" class="pp2-btn pp2-btn-primary" id="pp2NextStepBtn">Lanjut &rarr;</button>';
      } else if (state.step < totalSteps) {
        rightBtns += '<button type="button" class="pp2-btn pp2-btn-secondary" id="pp2PrevStepBtn">&larr; Sebelumnya</button>';
        rightBtns += '<button type="button" class="pp2-btn pp2-btn-primary" id="pp2NextStepBtn">Lanjut &rarr;</button>';
      } else {
        rightBtns += '<button type="button" class="pp2-btn pp2-btn-secondary" id="pp2PrevStepBtn">&larr; Sebelumnya</button>';
        rightBtns += '<button type="button" class="pp2-btn pp2-btn-primary" id="pp2SaveFormBtn">' + iconSvg('save', 15) + ' ' + (state.isEditingExisting ? 'Simpan Perubahan' : 'Simpan Jawaban') + '</button>';
      }

      footerEl.innerHTML = leftMeta + '<div class="pp2-footer-right">' + rightBtns + '</div>';
    } else {
      // Single-step forms: marital_status, language, skills
      if (state.isEditingExisting) {
        footerEl.innerHTML =
          '<button type="button" class="pp2-btn pp2-btn-secondary" id="pp2CancelFormBtn">Batal</button>' +
          '<button type="button" class="pp2-btn pp2-btn-primary" id="pp2SaveFormBtn">' + iconSvg('save', 15) + ' Simpan Perubahan</button>';
      } else {
        var singleFooter =
          '<div class="pp2-footer-right"><button type="button" class="pp2-btn pp2-btn-primary" id="pp2SaveFormBtn">' + iconSvg('save', 15) + ' Simpan Jawaban</button></div>';
        if (isSingleStepIntroTarget(key)) {
          singleFooter =
            '<button type="button" class="pp2-btn pp2-btn-ghost" id="pp2CancelFormBtn">Batal</button>' + singleFooter;
        }
        footerEl.innerHTML = singleFooter;
      }
    }
  }

  // ===========================================================================
  // 9. VALIDASI FORM & PENYIMPANAN SIMULASI
  // ===========================================================================
  function validateCurrentStep() {
    var key = state.activeTarget;
    var d = getActiveDraft();

    if (key === 'marital_status') {
      if (!d.value || !MARITAL_OPTIONS.includes(d.value)) {
        return 'Silakan pilih status perkawinan terlebih dahulu.';
      }
      return '';
    }
    if (key === 'skills') {
      if (!Array.isArray(d.items) || d.items.length === 0) {
        return 'Tambahkan minimal satu keahlian sebelum menyimpan.';
      }
      return '';
    }
    if (key === 'language') {
      if (!d.language || !d.language.trim()) return 'Silakan pilih bahasa terlebih dahulu.';
      if (!d.level || !d.level.trim() || LANGUAGE_LEVELS.indexOf(d.level.trim()) === -1) {
        return 'Silakan pilih tingkat kemahiran bahasa.';
      }
      return '';
    }
    if (key === 'education') {
      if (window.GigPv2EducationRules) {
        var eduFieldErr = GigPv2EducationRules.validateDraft(d, state.step);
        if (eduFieldErr) return eduFieldErr;
      }
      if (state.step === 2) {
        var eduLocErr = validateDraftLocation(d, false);
        if (eduLocErr) return eduLocErr;
      }
      return '';
    }
    if (key === 'work_experience') {
      if (state.step === 1) {
        if (!d.jobTitle || !d.jobTitle.trim()) return 'Nama pekerjaan/jabatan wajib diisi.';
        if (!d.company || !d.company.trim()) return 'Nama perusahaan wajib diisi.';
        if (!d.workType) return 'Tipe pekerjaan wajib dipilih.';
      } else if (state.step === 2) {
        var workLocErr = validateDraftLocation(d, true);
        if (workLocErr) return workLocErr;
        if (!d.startMonth || !d.startYear) return 'Tanggal mulai (bulan dan tahun) wajib diisi.';
        if (!d.isCurrent && (!d.endMonth || !d.endYear)) {
          return 'Tanggal berakhir wajib diisi kecuali Anda masih bekerja.';
        }
      }
      return '';
    }
    if (key === 'training') {
      if (state.step === 1) {
        if (!d.provider || !d.provider.trim()) return 'Lembaga pelatihan wajib diisi.';
        if (!d.program || !d.program.trim()) return 'Program pelatihan wajib diisi.';
        if (!d.kejuruan) return 'Kejuruan wajib dipilih.';
        if (!d.subKejuruan) return 'Sub Kejuruan wajib dipilih.';
      } else if (state.step === 2) {
        var trnLocErr = validateDraftLocation(d, true);
        if (trnLocErr) return trnLocErr;
        if (!d.startMonth || !d.startYear) return 'Tanggal mulai (bulan dan tahun) wajib diisi.';
        if (!d.endMonth || !d.endYear) return 'Tanggal berakhir (bulan dan tahun) wajib diisi.';
      }
      return '';
    }
    if (key === 'certification') {
      if (state.step === 1) {
        if (!d.program || !d.program.trim()) return 'Program sertifikasi wajib diisi.';
        if (!d.issuer || !d.issuer.trim()) return 'Lembaga sertifikasi wajib diisi.';
        if (d.score && String(d.score).trim() !== '') {
          var normalizedScore = Number(String(d.score).trim().replace(',', '.'));
          if (isNaN(normalizedScore) || normalizedScore < 0) {
            return 'Nilai sertifikasi harus berupa angka desimal yang valid.';
          }
        }
      } else if (state.step === 2) {
        if (!d.issueMonth || !d.issueYear) return 'Tanggal dikeluarkan (bulan dan tahun) wajib diisi.';
        if ((d.expiryMonth && !d.expiryYear) || (!d.expiryMonth && d.expiryYear)) {
          return 'Jika diisi, tanggal berakhir (bulan dan tahun) harus lengkap.';
        }
      }
      return '';
    }
    if (key === 'achievement') {
      if (state.step === 1) {
        if (!d.title || !d.title.trim()) return 'Nama pencapaian wajib diisi.';
        if (!d.issuer || !d.issuer.trim()) return 'Penerbit/Penyelenggara wajib diisi.';
        if (!d.month || !d.year) return 'Tanggal pencapaian (bulan dan tahun) wajib diisi.';
      }
      return '';
    }
    return '';
  }

  function postLive(fields, file) {
    var body = new FormData();
    Object.keys(fields).forEach(function (key) {
      var value = fields[key];
      if (value === undefined || value === null) return;
      body.append(key, typeof value === 'boolean' ? (value ? '1' : '') : String(value));
    });
    if (file) body.append('document', file, file.name);
    return fetch('save_nudge.php', { method: 'POST', credentials: 'same-origin', body: body })
      .then(function (res) { return res.json(); });
  }

  function applyLivePayload(data, opts) {
    opts = opts || {};
    if (!data) return;
    if (state.screen === 'thanks' && !opts.forceReset) {
      if (data.profile) state.profile = data.profile;
      if (data.completion) state.liveCompletion = data.completion;
      state.quotaReached = true;
      state.showFab = false;
      state.liveCanAutoShow = false;
      return;
    }
    if (data.completion) state.liveCompletion = data.completion;
    if (data.profile) state.profile = data.profile;
    state.snoozed = {};
    if (data.snoozed) {
      Object.keys(data.snoozed).forEach(function (key) {
        state.snoozed[key] = 'Ditunda 1 bulan (Belum memiliki)';
      });
    }
    state.serverQuestion = data.data || null;
    state.quotaReached = Boolean(data.schedule && data.schedule.quota_reached) || data.status === 'completed_today';
    state.showFab = scheduleShowFab(data.schedule);
    if (!state.serverQuestion) {
      if (!opts.keepPopupOpen) {
        state.isOpen = false;
      }
      state.showFab = false;
    }
    if (state.serverQuestion && CATALOG[state.serverQuestion.target_key]) {
      state.activeTarget = state.serverQuestion.target_key;
      state.activeMode = state.serverQuestion.mode === 'verify' ? 'verify' : 'new';
      state.isEditingExisting = false;
      state.step = 1;
      if (state.serverQuestion.entry_id && Array.isArray(state.profile[state.activeTarget])) {
        state.profile[state.activeTarget].forEach(function (entry, index) {
          if (String(entry.id) === String(state.serverQuestion.entry_id)) {
            state.verifyRotation[state.activeTarget] = index;
          }
        });
      }
      if (!state.quotaReached) {
        state.screen = initialScreen(state.activeTarget, state.activeMode);
      }
    }
  }

  function finishLiveSuccess(resp) {
    if (resp.profile) state.profile = resp.profile;
    if (resp.completion) state.liveCompletion = resp.completion;
    if (resp.snoozed) {
      state.snoozed = {};
      Object.keys(resp.snoozed).forEach(function (key) {
        state.snoozed[key] = 'Ditunda 1 bulan (Belum memiliki)';
      });
    }
    state.pendingFiles = {};
    state.quotaReached = true;
    state.answeredTodayCount += 1;
    state.thanksMessage = resp.message || '';
    state.serverQuestion = null;
    state.showFab = false;
    state.liveCanAutoShow = false;
    cancelAutoPopup();
    state.screen = 'thanks';
    state.formError = '';
    state.isOpen = true;
    clearActiveDraft();
    logAction(resp.message || 'Jawaban tersimpan ke profil');
    renderAll();
    if (document.querySelector('.profile-shell')) {
      window.setTimeout(function () { window.location.reload(); }, 700);
    }
  }

  function commitSimulatedSave() {
    if (liveMode) {
      var keyLive = state.activeTarget;
      var draftLive = cloneDeep(getActiveDraft());
      var fields = { scope: 'v2', action_type: 'save', target_key: keyLive };
      if (state.isEditingExisting && draftLive.id) fields.entry_id = draftLive.id;
      if (state.serverQuestion && state.serverQuestion.source_ref) {
        fields.source_ref = state.serverQuestion.source_ref;
      } else if (state.isEditingExisting) {
        var editRef = liveRecordRef(keyLive);
        if (editRef) fields.source_ref = editRef;
      }
      Object.keys(draftLive).forEach(function (field) {
        if (field === 'id' || field === 'documentPath' || field === 'documentSize') return;
        var value = draftLive[field];
        if (typeof value === 'boolean') fields[field] = value ? '1' : '';
        else if (value !== undefined && value !== null && typeof value !== 'object') fields[field] = value;
      });
      if (keyLive === 'skills') fields.skills = JSON.stringify(draftLive.items || []);
      var file = null;
      if (keyLive === 'certification') {
        if (draftLive.removeStoredDoc && (!draftLive.pendingDocList || !draftLive.pendingDocList.length)) {
          fields.remove_document = '1';
        }
        if (draftLive.pendingDocList && draftLive.pendingDocList.length) {
          file = draftLive.pendingDocList[draftLive.pendingDocList.length - 1].file;
        }
      } else if (!draftLive.documentName) {
        fields.remove_document = '1';
      }
      if (!file) {
        file = state.pendingFiles && state.pendingFiles[keyLive] ? state.pendingFiles[keyLive] : null;
      }
      postLive(fields, file).then(function (resp) {
        if (resp && resp.status === 'success') {
          finishLiveSuccess(resp);
          return;
        }
        state.formError = (resp && resp.message) ? resp.message : 'Data belum disimpan.';
        renderAll();
      }).catch(function () {
        state.formError = 'Terjadi kesalahan jaringan saat menyimpan.';
        renderAll();
      });
      return;
    }
    var key = state.activeTarget;
    var d = cloneDeep(getActiveDraft());

    if (key === 'marital_status') {
      state.profile.marital_status = d.value;
    } else if (key === 'skills') {
      state.profile.skills = d.items || [];
    } else {
      if (!Array.isArray(state.profile[key])) state.profile[key] = [];
      if (state.isEditingExisting) {
        state.profile[key][state.editingEntryIndex] = d;
      } else {
        d.id = key + '-' + Date.now();
        state.profile[key].push(d);
      }
    }

    delete state.snoozed[key];
    clearActiveDraft();
    state.quotaReached = true;
    state.answeredTodayCount += 1;
    state.thanksMessage = state.isEditingExisting
      ? 'Informasi profil Anda berhasil diverifikasi.'
      : 'Data profil berhasil disimpan.';
    state.screen = 'thanks';
    state.formError = '';

    logAction((state.isEditingExisting ? 'Simpan Perubahan: ' : 'Simpan Jawaban: ') + CATALOG[key].shortLabel + ' (kuota harian selesai)');
    renderAll();
  }

  // ===========================================================================
  // 10. EVENT BINDINGS INSIDE POP-UP
  // ===========================================================================
  function setupCombo(inputId, options, currentVal, onSelect, allowCreate) {
    var inp = document.getElementById(inputId);
    var menu = document.getElementById(inputId + 'Menu');
    if (!inp || !menu) return;

    function rebuildMenu() {
      var q = (inp.value || '').trim();
      var qLow = q.toLowerCase();
      var itemsHtml = '';
      var exactExists = false;

      if (allowCreate && q !== '') {
        exactExists = options.some(function (o) { return o.toLowerCase() === qLow; });
        if (!exactExists) {
          itemsHtml += '<button type="button" class="pp2-combo-item is-create" data-val="' + esc(q) + '">Pilih &ldquo;' + esc(q) + '&rdquo;</button>';
        }
      }

      var filtered = options.filter(function (o) {
        return qLow === '' || o.toLowerCase().indexOf(qLow) !== -1;
      });
      filtered.forEach(function (opt) {
        itemsHtml += '<button type="button" class="pp2-combo-item" data-val="' + esc(opt) + '">' + esc(opt) + '</button>';
      });

      if (itemsHtml === '') {
        itemsHtml = '<div class="pp2-combo-empty">Tidak ada opsi yang cocok.</div>';
      }
      menu.innerHTML = itemsHtml;

      menu.querySelectorAll('.pp2-combo-item').forEach(function (btn) {
        btn.addEventListener('mousedown', function (e) {
          e.preventDefault();
          var picked = btn.getAttribute('data-val') || '';
          inp.value = picked;
          menu.classList.remove('is-open');
          onSelect(picked);
        });
      });
    }

    inp.addEventListener('focus', function () {
      rebuildMenu();
      menu.classList.add('is-open');
    });
    inp.addEventListener('input', function () {
      onSelect(inp.value, true);
      rebuildMenu();
      menu.classList.add('is-open');
    });
    inp.addEventListener('blur', function () {
      setTimeout(function () { menu.classList.remove('is-open'); }, 150);
    });
    inp.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' && allowCreate) {
        e.preventDefault();
        var v = inp.value.trim();
        if (v !== '') {
          menu.classList.remove('is-open');
          onSelect(v, false);
        }
      }
    });
  }

  function setupLanguagePicker(options, currentVal, onSelect) {
    var trigger = document.getElementById('pp2LangTrigger');
    var triggerLabel = document.getElementById('pp2LangTriggerLabel');
    var menu = document.getElementById('pp2LangSearchMenu');
    var search = document.getElementById('pp2LangSearch');
    var list = document.getElementById('pp2LangOptions');
    var root = trigger ? trigger.closest('.pp2-lang-combo') : null;
    if (!trigger || !menu || !search || !list || !root) return;

    var selected = String(currentVal || '').trim();

    function closeMenu() {
      menu.classList.remove('is-open');
      trigger.setAttribute('aria-expanded', 'false');
    }

    function openMenu() {
      menu.classList.add('is-open');
      trigger.setAttribute('aria-expanded', 'true');
      search.value = selected || '';
      rebuildList();
      setTimeout(function () {
        search.focus();
        if (search.value) {
          try { search.setSelectionRange(search.value.length, search.value.length); } catch (err) { /* ignore */ }
        }
      }, 0);
    }

    function applySelected(val) {
      selected = String(val || '').trim();
      if (triggerLabel) {
        if (selected) {
          triggerLabel.textContent = selected;
          triggerLabel.classList.remove('is-placeholder');
        } else {
          triggerLabel.textContent = 'Pilih Bahasa';
          triggerLabel.classList.add('is-placeholder');
        }
      }
      onSelect(selected);
      rebuildList();
    }

    function rebuildList() {
      var q = (search.value || '').trim().toLowerCase();
      var opts = (options || []).slice();
      if (selected && opts.indexOf(selected) === -1) {
        opts.unshift(selected);
      }
      var filtered = opts.filter(function (o) {
        return !q || String(o).toLowerCase().indexOf(q) !== -1;
      });
      var html = '';
      filtered.forEach(function (opt) {
        var safe = esc(opt);
        html += '<label class="pp2-lang-option">' +
          '<input type="radio" name="pp2LangRadio" value="' + safe + '"' + (opt === selected ? ' checked' : '') + ' />' +
          '<span>' + safe + '</span></label>';
      });
      if (!html) {
        html = '<div class="pp2-combo-empty">Tidak ada bahasa yang cocok.</div>';
      }
      list.innerHTML = html;
      list.querySelectorAll('input[type="radio"]').forEach(function (radio) {
        radio.addEventListener('change', function () {
          applySelected(radio.value);
          search.value = selected;
          closeMenu();
        });
      });
    }

    trigger.addEventListener('click', function () {
      if (menu.classList.contains('is-open')) closeMenu();
      else openMenu();
    });
    search.addEventListener('input', function () {
      if ((search.value || '').trim() === '' && selected) {
        applySelected('');
      }
      rebuildList();
    });
    search.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') closeMenu();
    });
    if (!root.__pp2LangOutsideBound) {
      root.__pp2LangOutsideBound = true;
      document.addEventListener('mousedown', function (e) {
        if (!menu.classList.contains('is-open')) return;
        if (!root.contains(e.target)) closeMenu();
      });
    }

    applySelected(selected);
  }

  function updateLocationDisplay(d) {
    var loc = draftToLocState(d);
    if (window.GigPv2LocationPicker && loc.location_type === 'Luar Negeri') {
      var fc = String(d.foreignCity || loc.foreign_city || '').trim();
      var co = String(d.country || loc.country || '').trim();
      d.locationDisplay = fc && co ? fc + ', ' + co : co;
      return;
    }
    if (window.GigPv2LocationPicker && GigPv2LocationPicker.isForeignLegacy(loc)) {
      if (!d.locationDisplay) {
        d.locationDisplay = GigPv2LocationPicker.formatDisplay(d.foreignCity, '', '', d.country);
      }
      return;
    }
    if (window.GigPv2LocationPicker) {
      d.locationDisplay = GigPv2LocationPicker.formatDisplay(d.village, d.district, d.city, d.province);
      return;
    }
    var partsDom = [d.village, d.district, d.city, d.province].filter(Boolean);
    d.locationDisplay = partsDom.join(', ');
  }

  function bindDynamicEvents() {
    var key = state.activeTarget;
    var d = state.screen === 'form' ? getActiveDraft() : null;

    // Choice cards (Ya, saya punya | Belum memiliki)
    function continueFromQuestionIntro(logLabel) {
      state.isEditingExisting = false;
      state.step = 1;
      state.screen = 'form';
      state.formError = '';
      state.switchNotice = '';
      logAction(logLabel);
      renderAll(true);
    }

    var educationContinue = document.getElementById('pp2EducationContinue');
    if (educationContinue) {
      educationContinue.addEventListener('click', function () {
        continueFromQuestionIntro('Lanjutkan mengisi data Pendidikan');
      });
    }

    var directFormContinue = document.getElementById('pp2DirectFormContinue');
    if (directFormContinue) {
      directFormContinue.addEventListener('click', function () {
        continueFromQuestionIntro('Lanjut mengisi ' + CATALOG[key].shortLabel + ' dari layar pertanyaan');
      });
    }

    var yesBtn = document.getElementById('pp2ChoiceYes');
    if (yesBtn) {
      yesBtn.addEventListener('click', function () {
        state.isEditingExisting = false;
        state.step = 1;
        state.screen = 'form';
        state.formError = '';
        state.switchNotice = '';
        logAction('Pilih "Ya, saya punya" untuk ' + CATALOG[key].shortLabel);
        renderAll(true);
      });
    }

    var noBtn = document.getElementById('pp2ChoiceNo');
    if (noBtn) {
      noBtn.addEventListener('click', function () {
        if (liveMode) {
          postLive({ scope: 'v2', action_type: 'snooze', target_key: key }).then(function (resp) {
            if (resp && resp.status === 'success') {
              finishLiveSuccess(resp);
              return;
            }
            state.formError = (resp && resp.message) ? resp.message : 'Penundaan belum disimpan.';
            renderAll();
          }).catch(function () {
            state.formError = 'Terjadi kesalahan jaringan saat menyimpan.';
            renderAll();
          });
          return;
        }
        state.snoozed[key] = 'Ditunda 1 bulan (Belum memiliki)';
        clearActiveDraft();
        state.quotaReached = true;
        state.answeredTodayCount += 1;
        state.thanksMessage = 'Jawaban Anda berhasil dicatat. Kami akan menanyakan kembali informasi ini bulan depan.';
        state.screen = 'thanks';
        logAction('Pilih "Belum memiliki" untuk ' + CATALOG[key].shortLabel + ' -> ditunda 1 bulan, tidak mengisi profil');
        renderAll();
      });
    }

    // Verify actions
    var verifyOkBtn = document.getElementById('pp2VerifyOkBtn');
    if (verifyOkBtn) {
      verifyOkBtn.addEventListener('click', function () {
        if (liveMode) {
          postLive({
            scope: 'v2',
            action_type: 'verify_ok',
            target_key: key,
            source_ref: (state.serverQuestion && state.serverQuestion.source_ref)
              || liveRecordRef(key)
              || '',
            entry_id: state.serverQuestion ? (state.serverQuestion.entry_id || 0) : 0
          }).then(function (resp) {
            if (resp && resp.status === 'success') {
              finishLiveSuccess(resp);
              return;
            }
            state.formError = (resp && resp.message) ? resp.message : 'Konfirmasi belum disimpan.';
            renderAll();
          }).catch(function () {
            state.formError = 'Terjadi kesalahan jaringan saat menyimpan.';
            renderAll();
          });
          return;
        }
        if (CATALOG[key].isArrayHistory && Array.isArray(state.profile[key]) && state.profile[key].length > 1) {
          state.verifyRotation[key] = ((state.verifyRotation[key] || 0) + 1) % state.profile[key].length;
        }
        state.quotaReached = true;
        state.answeredTodayCount += 1;
        state.thanksMessage = 'Informasi profil Anda berhasil diverifikasi.';
        state.screen = 'thanks';
        logAction('Konfirmasi "Ya, Masih Benar" untuk ' + CATALOG[key].shortLabel + ' (kuota harian selesai)');
        renderAll();
      });
    }

    var verifyEditBtn = document.getElementById('pp2VerifyEditBtn');
    if (verifyEditBtn) {
      verifyEditBtn.addEventListener('click', function () {
        state.isEditingExisting = true;
        state.editingEntryIndex = getSelectedVerifyEntryIndex(key);
        state.step = 1;
        state.screen = 'form';
        state.formError = '';
        logAction('Pilih "Perbarui Data" untuk ' + CATALOG[key].shortLabel);
        renderAll(true);
      });
    }

    // Thank you close
    var thanksClose = document.getElementById('pp2ThanksCloseBtn');
    if (thanksClose) {
      thanksClose.addEventListener('click', function () {
        state.isOpen = false;
        logAction('Menutup layar Terima kasih! (simulasi hari ini selesai)');
        renderAll();
      });
    }

    // Footer buttons
    var randomBtn = document.getElementById('pp2RandomBtn');
    if (randomBtn) {
      randomBtn.addEventListener('click', function () {
        if (state.switchPending) return;
        var choices = alternativeChoices(state.activeMode);
        if (!liveMode) {
          if (choices.length === 0) {
            state.switchNotice = noAlternativeMessage(state.activeMode);
            renderAll();
            return;
          }
          var nextChoice = choices[Math.floor(Math.random() * choices.length)];
          if (typeof nextChoice.index === 'number') state.verifyRotation[nextChoice.key] = nextChoice.index;
          applySwitchedQuestion({
            mode: state.activeMode,
            target_key: nextChoice.key,
            source_ref: nextChoice.sourceRef,
            entry_id: 0,
            question_text: ''
          });
          logAction('Pertanyaan Acak Lainnya (' + state.activeMode + ') -> ' + CATALOG[nextChoice.key].shortLabel);
          renderAll(true);
          return;
        }
        if (choices.length === 0) {
          state.switchNotice = noAlternativeMessage(state.activeMode);
          renderAll();
          return;
        }
        state.switchPending = true;
        randomBtn.disabled = true;
        postLive({
          scope: 'v2',
          action_type: 'switch_question',
          target_key: state.activeTarget,
          mode: state.activeMode,
          source_ref: (state.serverQuestion && state.serverQuestion.source_ref) || '',
          question_id: (state.serverQuestion && state.serverQuestion.question_id) || 0
        }).then(function (resp) {
          state.switchPending = false;
          if (!resp || resp.status === 'no_alternative' || sameAsCurrentQuestion(resp.data)) {
            state.switchNotice = (resp && resp.message) ? resp.message : noAlternativeMessage(state.activeMode);
            renderAll();
            return;
          }
          if (resp.status !== 'success' || !resp.data || !CATALOG[resp.data.target_key]) {
            state.switchNotice = (resp && resp.message) ? resp.message : 'Pertanyaan tidak diganti.';
            renderAll();
            return;
          }
          var nextMode = resp.data.mode === 'verify' ? 'verify' : 'new';
          if (nextMode !== state.activeMode) {
            state.switchNotice = noAlternativeMessage(state.activeMode);
            renderAll();
            return;
          }
          var answeredBefore = state.answeredTodayCount;
          applySwitchedQuestion(resp.data);
          state.answeredTodayCount = answeredBefore;
          state.quotaReached = false;
          logAction('Pertanyaan Acak Lainnya (' + resp.data.mode + ') -> ' + CATALOG[resp.data.target_key].shortLabel + ' (bukan jawaban, kuota tetap)');
          renderAll(true);
        }).catch(function () {
          state.switchPending = false;
          state.switchNotice = 'Pertanyaan tidak diganti karena jaringan bermasalah.';
          renderAll();
        });
      });
    }

    var cancelBtn = document.getElementById('pp2CancelFormBtn');
    if (cancelBtn) {
      cancelBtn.addEventListener('click', function () {
        clearActiveDraft();
        state.formError = '';
        if (state.isEditingExisting) {
          state.isEditingExisting = false;
          state.screen = 'question';
          logAction('Batal memperbarui ' + CATALOG[key].shortLabel + ' (kembali ke ringkasan)');
        } else if (CATALOG[key].isHistoryChoice || key === 'education' || isSingleStepIntroTarget(key)) {
          state.screen = 'question';
          logAction('Batal mengisi formulir ' + CATALOG[key].shortLabel);
        } else {
          state.isOpen = false;
          logAction('Batal mengisi ' + CATALOG[key].shortLabel + ' -> pop-up ditutup tanpa menghabiskan jatah');
        }
        renderAll();
      });
    }

    var prevBtn = document.getElementById('pp2PrevStepBtn');
    if (prevBtn) {
      prevBtn.addEventListener('click', function () {
        if (state.step > 1) {
          state.step -= 1;
          state.formError = '';
          renderAll(true);
        }
      });
    }

    var nextBtn = document.getElementById('pp2NextStepBtn');
    if (nextBtn) {
      nextBtn.addEventListener('click', function () {
        var err = validateCurrentStep();
        if (err) {
          state.formError = err;
          renderAll();
          return;
        }
        state.formError = '';
        state.step += 1;
        renderAll(true);
      });
    }

    var saveBtn = document.getElementById('pp2SaveFormBtn');
    if (saveBtn) {
      saveBtn.addEventListener('click', function () {
        var err = validateCurrentStep();
        if (err) {
          state.formError = err;
          renderAll();
          return;
        }
        commitSimulatedSave();
      });
    }

    if (!d) return;

    // Input bindings per active target
    if (key === 'marital_status') {
      var msSel = document.getElementById('pp2MaritalSelect');
      if (msSel) msSel.addEventListener('change', function () { d.value = msSel.value; state.formError = ''; });
    }

    if (key === 'skills') {
      document.querySelectorAll('[data-remove-skill]').forEach(function (btn) {
        btn.addEventListener('click', function () {
          var idx = Number(btn.getAttribute('data-remove-skill'));
          d.items.splice(idx, 1);
          state.formError = '';
          renderAll();
        });
      });

      setupCombo('pp2SkillInput', SAMPLE_SKILLS, d.inputText, function (val, isTyping) {
        d.inputText = val;
        if (!isTyping && val.trim() !== '') {
          var trimmed = val.trim();
          var exists = d.items.some(function (x) { return x.toLowerCase() === trimmed.toLowerCase(); });
          if (!exists) {
            d.items.push(trimmed);
            d.inputText = '';
            state.formError = '';
            renderAll();
          } else {
            state.formError = 'Keahlian "' + trimmed + '" sudah ada di daftar.';
            d.inputText = '';
            renderAll();
          }
        }
      }, true);

      var addAnother = document.getElementById('pp2AddAnotherSkillBtn');
      if (addAnother) {
        addAnother.addEventListener('click', function () {
          var si = document.getElementById('pp2SkillInput');
          if (si) {
            var v = si.value.trim();
            if (v !== '') {
              var exists = d.items.some(function (x) { return x.toLowerCase() === v.toLowerCase(); });
              if (!exists) {
                d.items.push(v);
                d.inputText = '';
                state.formError = '';
                renderAll();
                setTimeout(function () {
                  var si2 = document.getElementById('pp2SkillInput');
                  if (si2) si2.focus();
                }, 20);
                return;
              }
            }
            si.focus();
          }
        });
      }
    }

    if (key === 'language') {
      setupLanguagePicker(LANGUAGE_OPTIONS, d.language, function (val) {
        d.language = val;
      });
      var lSel = document.getElementById('pp2LangLevel');
      if (lSel) lSel.addEventListener('change', function () { d.level = lSel.value; });
    }

    if (key === 'education') {
      var eLvl = document.getElementById('pp2EduLevel');
      if (eLvl) eLvl.addEventListener('change', function () {
        d.level = eLvl.value;
        renderAll();
      });
      setupCombo('pp2EduSchool', SAMPLE_SCHOOLS, d.school, function (val) { d.school = val; }, true);
      setupCombo('pp2EduMajor', SAMPLE_MAJORS, d.major, function (val) { d.major = val; }, true);
      var eGpa = document.getElementById('pp2EduGpa');
      if (eGpa) eGpa.addEventListener('input', function () { d.gpa = eGpa.value; });
      var eStart = document.getElementById('pp2EduStart');
      if (eStart) eStart.addEventListener('input', function () { d.startYear = eStart.value; });
      var eEnd = document.getElementById('pp2EduEnd');
      if (eEnd) eEnd.addEventListener('input', function () { d.endYear = eEnd.value; });
      var eDesc = document.getElementById('pp2EduDesc');
      if (eDesc) eDesc.addEventListener('input', function () { d.description = eDesc.value; });
      var eAct = document.getElementById('pp2EduAct');
      if (eAct) eAct.addEventListener('input', function () { d.activities = eAct.value; });
    }

    if (key === 'work_experience') {
      var wTitle = document.getElementById('pp2WorkTitle');
      if (wTitle) wTitle.addEventListener('input', function () { d.jobTitle = wTitle.value; });
      var wComp = document.getElementById('pp2WorkCompany');
      if (wComp) wComp.addEventListener('input', function () { d.company = wComp.value; });
      var wType = document.getElementById('pp2WorkType');
      if (wType) wType.addEventListener('change', function () { d.workType = wType.value; });
      var wSM = document.getElementById('pp2WorkStartM');
      if (wSM) wSM.addEventListener('change', function () { d.startMonth = wSM.value; });
      var wSY = document.getElementById('pp2WorkStartY');
      if (wSY) wSY.addEventListener('input', function () { d.startYear = wSY.value; });
      var wEM = document.getElementById('pp2WorkEndM');
      if (wEM) wEM.addEventListener('change', function () { d.endMonth = wEM.value; });
      var wEY = document.getElementById('pp2WorkEndY');
      if (wEY) wEY.addEventListener('input', function () { d.endYear = wEY.value; });
      var wCur = document.getElementById('pp2WorkCurrent');
      if (wCur) {
        wCur.addEventListener('change', function () {
          d.isCurrent = wCur.checked;
          if (d.isCurrent) {
            d.endMonth = '';
            d.endYear = '';
          }
          renderAll();
        });
      }
      var wDesc = document.getElementById('pp2WorkDesc');
      if (wDesc) wDesc.addEventListener('input', function () { d.description = wDesc.value; });
    }

    if (key === 'training') {
      var tProv = document.getElementById('pp2TrnProvider');
      if (tProv) tProv.addEventListener('input', function () { d.provider = tProv.value; });
      var tProg = document.getElementById('pp2TrnProgram');
      if (tProg) tProg.addEventListener('input', function () { d.program = tProg.value; });
      var tKej = document.getElementById('pp2TrnKej');
      if (tKej) {
        tKej.addEventListener('change', function () {
          d.kejuruan = tKej.value;
          d.subKejuruan = '';
          renderAll();
        });
      }
      var tSubKej = document.getElementById('pp2TrnSubKej');
      if (tSubKej) tSubKej.addEventListener('change', function () { d.subKejuruan = tSubKej.value; });
      var tSM = document.getElementById('pp2TrnStartM');
      if (tSM) tSM.addEventListener('change', function () { d.startMonth = tSM.value; });
      var tSY = document.getElementById('pp2TrnStartY');
      if (tSY) tSY.addEventListener('input', function () { d.startYear = tSY.value; });
      var tEM = document.getElementById('pp2TrnEndM');
      if (tEM) tEM.addEventListener('change', function () { d.endMonth = tEM.value; });
      var tEY = document.getElementById('pp2TrnEndY');
      if (tEY) tEY.addEventListener('input', function () { d.endYear = tEY.value; });
      var tDesc = document.getElementById('pp2TrnDesc');
      if (tDesc) tDesc.addEventListener('input', function () { d.description = tDesc.value; });
    }

    if (key === 'certification') {
      var cProg = document.getElementById('pp2CertProgram');
      if (cProg) cProg.addEventListener('input', function () { d.program = cProg.value; });
      var cIss = document.getElementById('pp2CertIssuer');
      if (cIss) cIss.addEventListener('input', function () { d.issuer = cIss.value; });
      var cSco = document.getElementById('pp2CertScore');
      if (cSco) cSco.addEventListener('input', function () { d.score = cSco.value; });
      var cIM = document.getElementById('pp2CertIssueM');
      if (cIM) cIM.addEventListener('change', function () { d.issueMonth = cIM.value; });
      var cIY = document.getElementById('pp2CertIssueY');
      if (cIY) cIY.addEventListener('input', function () { d.issueYear = cIY.value; });
      var cEM = document.getElementById('pp2CertExpM');
      if (cEM) cEM.addEventListener('change', function () { d.expiryMonth = cEM.value; });
      var cEY = document.getElementById('pp2CertExpY');
      if (cEY) cEY.addEventListener('input', function () { d.expiryYear = cEY.value; });
    }

    if (key === 'achievement') {
      var aTitle = document.getElementById('pp2AchTitle');
      if (aTitle) aTitle.addEventListener('input', function () { d.title = aTitle.value; });
      var aIss = document.getElementById('pp2AchIssuer');
      if (aIss) aIss.addEventListener('input', function () { d.issuer = aIss.value; });
      var aM = document.getElementById('pp2AchMonth');
      if (aM) aM.addEventListener('change', function () { d.month = aM.value; });
      var aY = document.getElementById('pp2AchYear');
      if (aY) aY.addEventListener('change', function () { d.year = aY.value; });
      var aDesc = document.getElementById('pp2AchDesc');
      if (aDesc) aDesc.addEventListener('input', function () { d.description = aDesc.value; });
    }

    var locRoot = document.getElementById('pp2LocFieldRoot');
    if (locRoot && window.GigPv2LocationPicker && d) {
      GigPv2LocationPicker.syncRoot(
        locRoot,
        function () { return draftToLocState(d); },
        function (next) { applyLocStateToDraft(d, next); },
        {
          optional: state.activeTarget === 'education',
          showLocationType: state.activeTarget === 'work_experience' || state.activeTarget === 'education' || state.activeTarget === 'training',
          onChange: function (next) { applyLocStateToDraft(d, next); }
        }
      );
    }

    // Shared File Upload Bindings (with F.5 & F.6 validation)
    ['pp2EduFile', 'pp2WorkFile', 'pp2TrnFile', 'pp2CertFile', 'pp2AchFile'].forEach(function (fid) {
      var fInput = document.getElementById(fid);
      if (!fInput) return;
      fInput.addEventListener('change', function () {
        var file = fInput.files && fInput.files[0];
        if (!file) return;
        var ext = (file.name.split('.').pop() || '').toLowerCase();
        var max5MB = 5 * 1024 * 1024;
        var achievementOnly = fid === 'pp2AchFile';
        var allowedExt = achievementOnly ? ['pdf'] : ['jpg', 'jpeg', 'png', 'pdf'];
        if (allowedExt.indexOf(ext) === -1) {
          state.formError = achievementOnly
            ? 'Format dokumen pencapaian harus PDF.'
            : 'Dokumen harus berformat JPG, JPEG, PNG, atau PDF.';
          renderAll();
          return;
        }
        if (file.size > max5MB) {
          state.formError = 'Ukuran dokumen maksimal 5 MB.';
          renderAll();
          return;
        }

        state.pendingFiles = state.pendingFiles || {};
        if (fid === 'pp2CertFile') {
          d.pendingDocList = Array.isArray(d.pendingDocList) ? d.pendingDocList : [];
          d.pendingDocList.push({ name: file.name, size: file.size, file: file });
          state.pendingFiles[state.activeTarget] = d.pendingDocList[d.pendingDocList.length - 1].file;
          fInput.value = '';
        } else {
          state.pendingFiles[state.activeTarget] = file;
          d.documentName = file.name;
          d.documentSize = file.size;
        }
        state.formError = '';
        logAction((liveMode ? 'Dokumen siap diunggah: ' : 'Simulasi unggah lokal: ') + file.name + ' (' + Math.round(file.size / 1024) + ' KB)');
        renderAll();
      });
    });

    var certDocList = document.getElementById('pp2CertDocList');
    if (certDocList) {
      certDocList.addEventListener('click', function (event) {
        var rm = event.target.closest('[data-pp2-cert-doc-rm]');
        if (rm) {
          var kind = rm.getAttribute('data-pp2-cert-doc-rm');
          if (kind === 'stored') {
            d.removeStoredDoc = true;
          } else if (kind === 'pending') {
            var idx = parseInt(rm.getAttribute('data-pp2-cert-doc-idx'), 10);
            if (!isNaN(idx) && Array.isArray(d.pendingDocList)) d.pendingDocList.splice(idx, 1);
            if (d.pendingDocList && d.pendingDocList.length) {
              state.pendingFiles = state.pendingFiles || {};
              state.pendingFiles.certification = d.pendingDocList[d.pendingDocList.length - 1].file;
            } else if (state.pendingFiles) {
              delete state.pendingFiles.certification;
            }
          }
          renderAll();
          return;
        }
        var dl = event.target.closest('[data-pp2-cert-doc-dl]');
        if (dl) {
          var pIdx = parseInt(dl.getAttribute('data-pp2-cert-doc-dl'), 10);
          if (!isNaN(pIdx) && d.pendingDocList && d.pendingDocList[pIdx] && d.pendingDocList[pIdx].file) {
            window.open(URL.createObjectURL(d.pendingDocList[pIdx].file), '_blank', 'noopener');
          }
        }
      });
    }

    var previewDocBtn = document.getElementById('pp2PreviewDocBtn');
    if (previewDocBtn) {
      previewDocBtn.addEventListener('click', function () {
        var pending = state.pendingFiles && state.pendingFiles[state.activeTarget];
        if (liveMode && pending) {
          window.open(URL.createObjectURL(pending), '_blank', 'noopener');
          return;
        }
        if (liveMode && d.documentPath) {
          window.open(d.documentPath, '_blank', 'noopener');
          return;
        }
        alert('Preview lampiran lokal:\n' + (d.documentName || 'Berkas terlampir') + '\n\n(Pada tahap preview, file disimulasikan secara lokal di browser dan tidak diunggah ke server.)');
      });
    }
    var removeDocBtn = document.getElementById('pp2RemoveDocBtn');
    if (removeDocBtn) {
      removeDocBtn.addEventListener('click', function () {
        d.documentName = '';
        d.documentSize = 0;
        if (state.pendingFiles) delete state.pendingFiles[state.activeTarget];
        renderAll();
      });
    }
  }

  function renderAll(resetScroll) {
    renderHeaderAndTop();
    renderBodyAndFooter();
    bindDynamicEvents();
    if (resetScroll && bodyEl) {
      bodyEl.scrollTop = 0;
    }
    notifyHost();
  }

  // ===========================================================================
  // 11. FAB & CLOSE BUTTON BEHAVIOUR
  // ===========================================================================
  var fabCollapsed = false;
  var fabCollapseTimer = null;
  var fabPopupWasOpen = false;
  var FAB_COLLAPSE_DELAY_MS = 3000;

  function cancelFabCollapseTimer() {
    if (fabCollapseTimer !== null) {
      clearTimeout(fabCollapseTimer);
      fabCollapseTimer = null;
    }
  }

  function renderFabIcon(collapsed) {
    if (!fabIconEl) return;
    var iconSize = collapsed ? 22 : 18;
    fabIconEl.innerHTML = iconSvg(collapsed ? 'userRoundPen' : 'sparkles', iconSize);
  }

  function applyFabCollapsedClass(collapsed) {
    fabCollapsed = Boolean(collapsed);
    fabBtn.classList.toggle('is-collapsed', fabCollapsed);
    renderFabIcon(fabCollapsed);
    fabBtn.setAttribute('aria-label', 'Lengkapi Profil');
    fabBtn.setAttribute('title', fabCollapsed ? 'Lengkapi Profil' : 'Buka pertanyaan pelengkapan profil');
  }

  function expandFabNow() {
    cancelFabCollapseTimer();
    applyFabCollapsedClass(false);
  }

  function scheduleFabCollapse() {
    cancelFabCollapseTimer();
    if (!state.showFab || state.quotaReached || state.isOpen || state.screen === 'thanks') {
      applyFabCollapsedClass(false);
      return;
    }
    applyFabCollapsedClass(false);
    fabCollapseTimer = window.setTimeout(function () {
      fabCollapseTimer = null;
      if (!state.showFab || state.quotaReached || state.isOpen || state.screen === 'thanks') {
        applyFabCollapsedClass(false);
        return;
      }
      applyFabCollapsedClass(true);
    }, FAB_COLLAPSE_DELAY_MS);
  }

  function syncFabShapeAfterRender(canShowFab) {
    var popupJustClosed = fabPopupWasOpen && !state.isOpen;
    fabPopupWasOpen = Boolean(state.isOpen);

    if (!canShowFab) {
      cancelFabCollapseTimer();
      applyFabCollapsedClass(false);
      return;
    }

    if (state.isOpen) {
      expandFabNow();
      return;
    }

    if (popupJustClosed) {
      if (state.screen === 'thanks' || state.quotaReached) {
        expandFabNow();
        return;
      }
      scheduleFabCollapse();
      return;
    }

    applyFabCollapsedClass(fabCollapsed);
  }

  renderFabIcon(false);

  fabBtn.addEventListener('click', function () {
    if (state.quotaReached || (liveMode && !state.serverQuestion)) return;
    if (fabCollapsed || fabBtn.classList.contains('is-collapsed')) {
      expandFabNow();
      state.isOpen = true;
      logAction('Membuka kembali pertanyaan via FAB (pertanyaan & draft tetap sama)');
      renderAll();
      return;
    }
    state.isOpen = !state.isOpen;
    if (state.isOpen) {
      expandFabNow();
    }
    logAction(state.isOpen ? 'Membuka kembali pertanyaan via FAB (pertanyaan & draft tetap sama)' : 'Menutup pop-up via FAB');
    renderAll();
  });

  closeBtn.addEventListener('click', function () {
    state.isOpen = false;
    logAction('Menutup pop-up via tombol X (tidak mengubah profil & tidak menghabiskan jatah)');
    renderAll();
  });

  // ===========================================================================
  // 12. PUBLIC CONTROLLER API FOR PREVIEW HOST PANEL
  // ===========================================================================
  function getSnapshot() {
    var stats = getCompletionStats();
    var targetStatus = {};
    TARGET_KEYS.forEach(function (k) {
      var val = state.profile[k];
      var count = 0;
      if (k === 'marital_status') count = (val && val.trim() !== '') ? 1 : 0;
      else if (Array.isArray(val)) count = val.length;
      targetStatus[k] = {
        label: CATALOG[k].shortLabel,
        filled: isTargetFilled(k),
        count: count,
        snoozed: Boolean(state.snoozed[k])
      };
    });
    return {
      isOpen: state.isOpen,
      showFab: state.showFab,
      activeTarget: state.activeTarget,
      activeMode: state.activeMode,
      isEditingExisting: state.isEditingExisting,
      screen: state.screen,
      step: state.step,
      quotaReached: state.quotaReached,
      answeredTodayCount: state.answeredTodayCount,
      stats: stats,
      targetStatus: targetStatus,
      logs: state.logs.slice()
    };
  }

  window.PPNudgeV2Preview = {
    catalog: CATALOG,
    targetKeys: TARGET_KEYS,
    getSnapshot: getSnapshot,
    openPopup: function (autoTrigger) {
      if (autoTrigger && state.quotaReached) {
        logAction('Auto-show dilewati karena jatah 1 pertanyaan hari ini sudah selesai');
        renderAll();
        return;
      }
      state.isOpen = true;
      renderAll();
    },
    closePopup: function () {
      state.isOpen = false;
      renderAll();
    },
    selectScenario: function (targetKey, modeChoice) {
      if (!CATALOG[targetKey]) return;
      state.activeTarget = targetKey;
      state.isEditingExisting = false;
      state.step = 1;
      state.formError = '';

      if (modeChoice === 'verify') {
        if (!isTargetFilled(targetKey)) {
          if (targetKey === 'marital_status') state.profile.marital_status = 'Belum Kawin';
          else if (targetKey === 'skills') state.profile.skills = ['UI/UX Design', 'Figma', 'Design System'];
          else state.profile[targetKey] = [createSampleEntry(targetKey, 0)];
        }
        state.activeMode = 'verify';
        state.screen = 'question';
      } else if (modeChoice === 'new') {
        if (targetKey === 'marital_status') state.profile.marital_status = '';
        else state.profile[targetKey] = [];
        delete state.snoozed[targetKey];
        state.activeMode = 'new';
        state.screen = initialScreen(targetKey, 'new');
      } else {
        // auto
        var filled = isTargetFilled(targetKey);
        state.activeMode = filled ? 'verify' : 'new';
        state.screen = initialScreen(targetKey, state.activeMode);
      }
      logAction('Preview skenario: ' + CATALOG[targetKey].shortLabel + ' (' + state.activeMode + ')');
      state.isOpen = true;
      renderAll();
    },
    setTargetEntryCount: function (targetKey, countMode) {
      if (!CATALOG[targetKey]) return;
      if (countMode === 'empty') {
        if (targetKey === 'marital_status') state.profile.marital_status = '';
        else state.profile[targetKey] = [];
        delete state.snoozed[targetKey];
      } else if (countMode === 'one') {
        if (targetKey === 'marital_status') state.profile.marital_status = 'Belum Kawin';
        else if (targetKey === 'skills') state.profile.skills = ['UI/UX Design', 'Figma', 'Design System'];
        else state.profile[targetKey] = [createSampleEntry(targetKey, 0)];
      } else if (countMode === 'multi') {
        if (targetKey === 'marital_status') state.profile.marital_status = 'Kawin';
        else if (targetKey === 'skills') state.profile.skills = ['UI/UX Design', 'Figma', 'Design System', 'Usability Testing', 'HTML/CSS'];
        else state.profile[targetKey] = [createSampleEntry(targetKey, 0), createSampleEntry(targetKey, 1)];
      }
      if (state.activeTarget === targetKey) {
        var filled = isTargetFilled(targetKey);
        state.activeMode = filled ? 'verify' : 'new';
        state.isEditingExisting = false;
        state.step = 1;
        state.screen = initialScreen(targetKey, state.activeMode);
      }
      logAction('Ubah data simulasi ' + CATALOG[targetKey].shortLabel + ' -> ' + countMode);
      renderAll();
    },
    cycleVerifyEntry: function (targetKey) {
      var list = state.profile[targetKey];
      if (!Array.isArray(list) || list.length <= 1) return;
      state.verifyRotation[targetKey] = ((state.verifyRotation[targetKey] || 0) + 1) % list.length;
      if (state.activeTarget === targetKey && state.activeMode === 'verify') {
        state.isEditingExisting = false;
        state.screen = 'question';
      }
      logAction('Ganti entri verifikasi ' + CATALOG[targetKey].shortLabel + ' ke entri #' + (state.verifyRotation[targetKey] + 1));
      renderAll();
    },
    setQuotaCompleted: function (completed) {
      state.quotaReached = Boolean(completed);
      state.answeredTodayCount = completed ? 1 : 0;
      if (completed) {
        state.isOpen = false;
      } else {
        state.screen = initialScreen(state.activeTarget, state.activeMode);
        state.isOpen = true;
      }
      logAction(completed ? 'Simulasi kondisi setelah 1 jawaban selesai (pop-up & FAB nonaktif hari ini)' : 'Simulasi kondisi sebelum jawaban selesai');
      renderAll();
    },
    applyPreset: function (presetName) {
      state.profile = buildInitialSimProfile(presetName);
      state.snoozed = {};
      state.drafts = {};
      state.quotaReached = false;
      state.answeredTodayCount = 0;
      state.isEditingExisting = false;
      state.step = 1;
      state.formError = '';
      var firstEmpty = TARGET_KEYS.find(function (k) { return !isTargetFilled(k); });
      state.activeTarget = firstEmpty || 'education';
      state.activeMode = firstEmpty ? 'new' : 'verify';
      state.screen = initialScreen(state.activeTarget, state.activeMode);
      state.isOpen = true;
      logAction('Terapkan preset profil simulasi: ' + presetName);
      renderAll();
    },
    resetSimulation: function () {
      this.applyPreset('7_of_8');
      state.logs = [];
      logAction('Simulasi preview V2 di-reset ke kondisi awal (7/8 terisi)');
    }
  };

  var liveAutoTimer = null;
  var livePageActive = true;
  var userEngaged = false;
  var autoEngagementActive = false;
  var autoScrollBaselineY = 0;

  function cancelAutoPopup() {
    if (liveAutoTimer) {
      clearTimeout(liveAutoTimer);
      liveAutoTimer = null;
    }
    autoEngagementActive = false;
  }

  function markUserEngaged() {
    if (!autoEngagementActive || userEngaged) return;
    userEngaged = true;
    cancelAutoPopup();
  }

  function isPopupUi(el) {
    return !!(el && el.closest && el.closest('#pp2Popup, #pp2FabBtn'));
  }

  function bindAutoPopupGuards() {
    if (!window.PP2_LIVE || !window.PP2_LIVE.autoPopupHome) return;
    document.addEventListener('click', function (e) {
      if (isPopupUi(e.target)) return;
      var hit = e.target && e.target.closest
        ? e.target.closest('a, button, input, textarea, select, label, [role="button"], [role="menuitem"], summary')
        : null;
      if (hit) markUserEngaged();
    }, true);
    document.addEventListener('input', function (e) {
      if (isPopupUi(e.target)) return;
      var t = e.target;
      if (t && t.matches && t.matches('input, textarea, select, [contenteditable="true"]')) {
        markUserEngaged();
      }
    }, true);
    window.addEventListener('scroll', function () {
      if (userEngaged || !livePageActive) return;
      var y = window.scrollY || 0;
      if (Math.abs(y - autoScrollBaselineY) < 40) return;
      markUserEngaged();
    }, { passive: true });
    window.addEventListener('pagehide', function () {
      livePageActive = false;
      cancelAutoPopup();
      cancelFabCollapseTimer();
    });
  }

  function scheduleAllowsAutoPopup(data) {
    if (!data || data.storage_ready === false || !data.data) return false;
    var sch = data.schedule || {};
    if (sch.quota_reached === true) return false;
    if (sch.is_enabled !== true && sch.is_enabled !== 1) return false;
    if (sch.should_auto_show !== true && sch.should_auto_show !== 1) return false;
    return true;
  }

  function scheduleShowFab(schedule) {
    if (!schedule) return true;
    return schedule.show_fab_button === true || schedule.show_fab_button === 1;
  }

  function commitAutoShow() {
    if (!livePageActive || userEngaged || state.quotaReached || !state.serverQuestion || !state.liveCanAutoShow) {
      return Promise.resolve();
    }
    state.isOpen = true;
    state.liveCanAutoShow = false;
    logAction('Pop-up otomatis ditampilkan');
    renderAll();
    return fetch('get_nudge.php?scope=v2&trigger=auto', { credentials: 'same-origin', cache: 'no-store' })
      .then(function (res) { return res.json(); })
      .then(function (data) {
        if (!data || userEngaged || !livePageActive) return;
        applyLivePayload(data, { keepPopupOpen: true });
        renderAll();
      })
      .catch(function () {
        /* Pop-up tetap terbuka; penghitung server dicatat pada percobaan berikutnya jika perlu */
      });
  }

  function scheduleAutoPopup() {
    if (!window.PP2_LIVE || !window.PP2_LIVE.autoPopupHome) return;
    if (!state.liveCanAutoShow || state.quotaReached || !state.serverQuestion) return;
    var delay = Math.max(0, Number(window.PP2_LIVE.autoDelayMs || 3000));
    cancelAutoPopup();
    userEngaged = false;
    autoScrollBaselineY = window.scrollY || 0;
    autoEngagementActive = true;
    liveAutoTimer = setTimeout(function () {
      liveAutoTimer = null;
      autoEngagementActive = false;
      if (userEngaged || !livePageActive || !state.liveCanAutoShow) return;
      commitAutoShow();
    }, delay);
  }

  function bootLive() {
    fetch('get_nudge.php?scope=v2&trigger=preload', { credentials: 'same-origin', cache: 'no-store' })
      .then(function (res) { return res.json(); })
      .then(function (data) {
        if (!data || data.status === 'unauthenticated') {
          state.isOpen = false;
          state.showFab = false;
          state.liveCanAutoShow = false;
          renderAll();
          return;
        }
        var allowAuto = scheduleAllowsAutoPopup(data);
        applyLivePayload(data);
        state.isOpen = false;
        if (data.status === 'completed_today' || state.quotaReached) {
          state.showFab = false;
          state.liveCanAutoShow = false;
        } else {
          state.liveCanAutoShow = allowAuto;
        }
        if (data.status === 'storage_pending') {
          logAction('Menunggu penyimpanan profil terstruktur');
        } else if (!state.liveCanAutoShow && data.schedule) {
          logAction('Pop-up otomatis tidak dijadwalkan: ' + (data.schedule.reason || 'tidak memenuhi syarat'));
        } else {
          logAction('Data pop-up diselaraskan dengan halaman Profil');
        }
        renderAll();
        if (state.liveCanAutoShow) {
          scheduleAutoPopup();
        }
      })
      .catch(function () {
        state.isOpen = false;
        state.showFab = false;
        state.liveCanAutoShow = false;
        renderAll();
      });
  }

  function whenHomePageReady(cb) {
    var run = function () {
      requestAnimationFrame(function () {
        requestAnimationFrame(cb);
      });
    };
    if (document.readyState === 'complete') {
      run();
      return;
    }
    window.addEventListener('load', run, { once: true });
  }

  // Inisialisasi awal
  if (liveMode) {
    state.isOpen = false;
    whenHomePageReady(function () {
      bootLive();
      bindAutoPopupGuards();
    });
  } else {
    logAction('Preview V2 siap (Pengalaman Kerja - question_new, 7/8 terisi)');
    renderAll();
  }
})();
</script>
