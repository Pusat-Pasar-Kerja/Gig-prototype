<?php
/**
 * HALAMAN PREVIEW INTERAKTIF: Pop-up Progressive Profiling SIAPKerja V2
 *
 * Halaman pengembangan terpisah untuk menguji seluruh tampilan, alur 8 target,
 * formulir bertahap, validasi, dan simulasi kuota harian tanpa mengubah
 * database, pop-up V1 (`includes/nudge-widget.php`), ataupun `karirhub-home.php`.
 */
declare(strict_types=1);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Preview Interaktif · Pop-up Progressive Profiling V2 | Karirhub</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <style>
    :root {
      --blue: #1657c1;
      --blue-dark: #0f3d8c;
      --sky: #18b5ea;
      --text: #0f172a;
      --muted: #64748b;
      --border: #e2e8f0;
    }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
      color: var(--text);
      background: #f8fafc;
      line-height: 1.5;
      overflow-x: hidden;
    }
    a { color: inherit; text-decoration: none; }

    /* Karirhub Backdrop Navbar */
    .pv-navbar {
      position: sticky;
      top: 0;
      z-index: 60;
      background: #ffffff;
      border-bottom: 1px solid #e2e8f0;
    }
    .pv-nav-inner {
      max-width: 1320px;
      margin: 0 auto;
      padding: 0 24px;
      height: 68px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
    }
    .pv-nav-left {
      display: flex;
      align-items: center;
      gap: 20px;
      min-width: 0;
    }
    .pv-brand {
      display: flex;
      align-items: center;
      gap: 10px;
      flex-shrink: 0;
    }
    .pv-brand-mark {
      width: 36px;
      height: 36px;
      border-radius: 10px;
      background: linear-gradient(135deg, #0ea5e9 0%, #1657c1 100%);
      color: #ffffff;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-weight: 800;
      font-size: 1rem;
    }
    .pv-brand-name {
      font-size: 1.15rem;
      font-weight: 800;
      color: #0f172a;
      line-height: 1.1;
    }
    .pv-brand-sub {
      font-size: 0.66rem;
      color: #64748b;
      font-weight: 600;
    }
    .pv-nav-links {
      display: flex;
      align-items: center;
      gap: 20px;
      font-size: 0.86rem;
      font-weight: 600;
      color: #334155;
    }
    .pv-nav-badge {
      display: inline-flex;
      align-items: center;
      gap: 7px;
      padding: 5px 12px;
      border-radius: 999px;
      background: #fef3c7;
      border: 1px solid #fde68a;
      color: #92400e;
      font-size: 0.74rem;
      font-weight: 800;
    }
    .pv-nav-right {
      display: flex;
      align-items: center;
      gap: 10px;
    }
    .pv-avatar-pill {
      width: 34px;
      height: 34px;
      border-radius: 50%;
      background: #1657c1;
      color: #ffffff;
      font-weight: 800;
      font-size: 0.85rem;
      display: inline-flex;
      align-items: center;
      justify-content: center;
    }

    /* Karirhub Hero & Trending Backdrop */
    .pv-hero {
      background: radial-gradient(circle at 12% 40%, #bae6fd 0%, transparent 28%),
                  radial-gradient(circle at 92% 45%, #7dd3fc 0%, transparent 28%),
                  linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
      padding: 40px 24px 36px;
      text-align: center;
      border-bottom: 1px solid #e2e8f0;
    }
    .pv-hero-chip {
      display: inline-block;
      padding: 5px 14px;
      border-radius: 999px;
      background: #e0f2fe;
      color: #0369a1;
      font-size: 0.76rem;
      font-weight: 700;
      margin-bottom: 12px;
    }
    .pv-hero h1 {
      font-size: clamp(1.5rem, 3vw, 2.25rem);
      font-weight: 800;
      color: #0f172a;
      max-width: 680px;
      margin: 0 auto 18px;
      line-height: 1.22;
    }
    .pv-search-mock {
      max-width: 660px;
      margin: 0 auto;
      background: #ffffff;
      border: 1px solid #cbd5e1;
      border-radius: 14px;
      padding: 8px;
      display: flex;
      gap: 8px;
      box-shadow: 0 12px 28px rgba(15, 23, 42, 0.06);
    }
    .pv-search-mock input {
      flex: 1;
      border: none;
      padding: 8px 12px;
      font: inherit;
      font-size: 0.85rem;
      color: #475569;
      background: transparent;
      outline: none;
      min-width: 0;
    }
    .pv-search-mock span {
      padding: 8px 18px;
      border-radius: 10px;
      background: #38bdf8;
      color: #ffffff;
      font-size: 0.84rem;
      font-weight: 700;
      white-space: nowrap;
    }

    /* Main Workspace Layout: Left Test Panel + Karirhub Trending Cards */
    .pv-workspace {
      max-width: 1320px;
      margin: 0 auto;
      padding: 24px 24px 120px;
      display: grid;
      grid-template-columns: minmax(320px, 660px) 1fr;
      gap: 24px;
      align-items: start;
    }

    /* Separate Developer Testing Panel (NOT inside the 480px pop-up!) */
    .pv-panel {
      background: #ffffff;
      border: 1px solid #dbe4f0;
      border-radius: 16px;
      box-shadow: 0 10px 28px rgba(15, 23, 42, 0.06);
      overflow: hidden;
    }
    .pv-panel-head {
      padding: 14px 18px;
      background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);
      color: #ffffff;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
    }
    .pv-panel-head h2 {
      font-size: 0.94rem;
      font-weight: 800;
      margin: 0;
    }
    .pv-panel-head p {
      font-size: 0.74rem;
      color: #cbd5e1;
      margin: 2px 0 0;
    }
    .pv-panel-toggle {
      border: 1px solid rgba(255, 255, 255, 0.25);
      background: rgba(255, 255, 255, 0.12);
      color: #ffffff;
      border-radius: 8px;
      padding: 6px 11px;
      font: inherit;
      font-size: 0.75rem;
      font-weight: 700;
      cursor: pointer;
      white-space: nowrap;
    }
    .pv-panel-body {
      padding: 16px 18px;
    }
    .pv-panel-body.is-collapsed {
      display: none;
    }
    .pv-ctrl-section {
      margin-bottom: 16px;
      padding-bottom: 14px;
      border-bottom: 1px solid #eef2f7;
    }
    .pv-ctrl-section:last-child {
      margin-bottom: 0;
      padding-bottom: 0;
      border-bottom: none;
    }
    .pv-ctrl-title {
      font-size: 0.76rem;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 0.04em;
      color: #475569;
      margin-bottom: 9px;
    }
    .pv-target-grid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 7px;
    }
    .pv-ctrl-btn {
      border: 1px solid #cbd5e1;
      background: #ffffff;
      color: #1e293b;
      border-radius: 9px;
      padding: 7px 10px;
      font: inherit;
      font-size: 0.78rem;
      font-weight: 700;
      cursor: pointer;
      text-align: left;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 6px;
      transition: all 0.14s ease;
    }
    .pv-ctrl-btn:hover {
      border-color: #2563eb;
      background: #f8fbff;
    }
    .pv-ctrl-btn.is-active {
      background: #eff6ff;
      border-color: #2563eb;
      color: #1d4ed8;
    }
    .pv-pill-row {
      display: flex;
      flex-wrap: wrap;
      gap: 7px;
    }
    .pv-pill-btn {
      border: 1px solid #cbd5e1;
      background: #ffffff;
      color: #334155;
      border-radius: 8px;
      padding: 6px 11px;
      font: inherit;
      font-size: 0.77rem;
      font-weight: 700;
      cursor: pointer;
    }
    .pv-pill-btn:hover {
      background: #f8fafc;
      border-color: #94a3b8;
    }
    .pv-pill-btn.is-primary {
      background: #2563eb;
      border-color: #2563eb;
      color: #ffffff;
    }
    .pv-pill-btn.is-danger {
      background: #fff5f5;
      border-color: #fca5a5;
      color: #dc2626;
    }
    .pv-status-grid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 6px;
    }
    .pv-status-item {
      padding: 7px 9px;
      border: 1px solid #e2e8f0;
      border-radius: 8px;
      background: #f8fafc;
      font-size: 0.75rem;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 6px;
    }
    .pv-tag {
      padding: 2px 7px;
      border-radius: 999px;
      font-size: 0.67rem;
      font-weight: 800;
      white-space: nowrap;
    }
    .pv-tag-ok { background: #dcfce7; color: #15803d; }
    .pv-tag-empty { background: #fef3c7; color: #b45309; }
    .pv-tag-snooze { background: #e2e8f0; color: #475569; }

    .pv-log-box {
      background: #0f172a;
      color: #e2e8f0;
      border-radius: 10px;
      padding: 10px 12px;
      font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
      font-size: 0.72rem;
      line-height: 1.5;
      max-height: 130px;
      overflow-y: auto;
    }

    /* Karirhub Trending Cards Preview */
    .pv-backdrop-band {
      background: linear-gradient(135deg, #1657c1 0%, #0f3d8c 100%);
      border-radius: 16px;
      padding: 22px;
      color: #ffffff;
    }
    .pv-backdrop-band h3 {
      font-size: 1.05rem;
      font-weight: 800;
      margin-bottom: 4px;
    }
    .pv-backdrop-band p {
      font-size: 0.8rem;
      color: #dbeafe;
      margin-bottom: 14px;
    }
    .pv-job-stack {
      display: grid;
      gap: 10px;
    }
    .pv-job-card {
      background: #ffffff;
      color: #0f172a;
      border-radius: 12px;
      padding: 13px 15px;
      box-shadow: 0 6px 16px rgba(15, 23, 42, 0.12);
    }
    .pv-job-card strong {
      display: block;
      font-size: 0.9rem;
      margin-bottom: 2px;
    }
    .pv-job-card span {
      display: block;
      font-size: 0.77rem;
      color: #64748b;
    }

    @media (max-width: 980px) {
      .pv-workspace {
        grid-template-columns: 1fr;
      }
      .pv-nav-links {
        display: none;
      }
    }
    @media (max-width: 560px) {
      .pv-target-grid,
      .pv-status-grid {
        grid-template-columns: 1fr;
      }
      .pv-search-mock {
        flex-direction: column;
      }
    }
  </style>
</head>
<body>

  <!-- Karirhub Topbar Backdrop -->
  <header class="pv-navbar">
    <div class="pv-nav-inner">
      <div class="pv-nav-left">
        <a href="karirhub-home.php" class="pv-brand">
          <span class="pv-brand-mark">K</span>
          <span>
            <div class="pv-brand-name">Karirhub</div>
            <div class="pv-brand-sub">oleh Kemnaker</div>
          </span>
        </a>
        <nav class="pv-nav-links" aria-label="Navigasi Karirhub">
          <a href="info_lowongan.php">Lowongan Pekerjaan</a>
          <a href="karirhub-home.php">Beranda Karirhub</a>
          <a href="profil.php">Profil SIAPKerja</a>
          <a href="dashboard-admin.php?tab=profiling">Karirhub Console</a>
        </nav>
      </div>
      <div class="pv-nav-right">
        <span class="pv-nav-badge">MODE PREVIEW V2 (SIMULASI LOKAL)</span>
        <span class="pv-avatar-pill" title="Akun Simulasi">T</span>
      </div>
    </div>
  </header>

  <!-- Hero Backdrop -->
  <section class="pv-hero">
    <span class="pv-hero-chip">Karirhub oleh Kemnaker &middot; Preview Pop-up Progressive Profiling V2</span>
    <h1>Dapatkan pekerjaan dari seluruh dunia</h1>
    <div class="pv-search-mock" aria-hidden="true">
      <input type="text" readonly value="Cari pekerjaan yang kamu inginkan..." />
      <span>Cari</span>
    </div>
  </section>

  <!-- Main Workspace: Panel Kontrol Pengujian (Terpisah dari Pop-up) -->
  <main class="pv-workspace">
    <section class="pv-panel" aria-label="Panel Kontrol Simulasi Preview V2">
      <div class="pv-panel-head">
        <div>
          <h2>Panel Kontrol Simulasi Preview V2</h2>
          <p>Uji seluruh 8 target, mode NEW/VERIFY, multi-step, dan jatah harian tanpa menyentuh database asli.</p>
        </div>
        <button type="button" class="pv-panel-toggle" id="pvTogglePanelBtn">Sembunyikan Panel</button>
      </div>

      <div class="pv-panel-body" id="pvPanelBody">
        <!-- 1. Pilih Target & Mode -->
        <div class="pv-ctrl-section">
          <div class="pv-ctrl-title">1. Pilih Target Pertanyaan (8 Target Final)</div>
          <div class="pv-target-grid" id="pvTargetGrid"></div>
          <div class="pv-pill-row" style="margin-top:10px;align-items:center;">
            <span style="font-size:0.76rem;font-weight:700;color:#475569;">Mode:</span>
            <button type="button" class="pv-pill-btn" data-mode="auto">Otomatis</button>
            <button type="button" class="pv-pill-btn" data-mode="new">question_new (Melengkapi)</button>
            <button type="button" class="pv-pill-btn" data-mode="verify">question_verify (Memeriksa)</button>
          </div>
        </div>

        <!-- 2. Kondisi Data Target Terpilih -->
        <div class="pv-ctrl-section">
          <div class="pv-ctrl-title">2. Kondisi Data Target Terpilih</div>
          <div class="pv-pill-row">
            <button type="button" class="pv-pill-btn" id="pvDataEmptyBtn">Kosong (0 entri)</button>
            <button type="button" class="pv-pill-btn" id="pvDataOneBtn">Terisi (1 entri)</button>
            <button type="button" class="pv-pill-btn" id="pvDataMultiBtn">Terisi Banyak (2 entri)</button>
            <button type="button" class="pv-pill-btn" id="pvCycleEntryBtn">Putar Entri Verifikasi</button>
          </div>
        </div>

        <!-- 3. Preset Profil & Simulasi Jatah Harian -->
        <div class="pv-ctrl-section">
          <div class="pv-ctrl-title">3. Preset Kelengkapan (8 Target) &amp; Jatah Harian</div>
          <div class="pv-pill-row" style="margin-bottom:8px;">
            <button type="button" class="pv-pill-btn" data-preset="7_of_8">7/8 Terisi (88%)</button>
            <button type="button" class="pv-pill-btn" data-preset="4_of_8">4/8 Terisi (50%)</button>
            <button type="button" class="pv-pill-btn" data-preset="0_of_8">0/8 Kosong (0%)</button>
            <button type="button" class="pv-pill-btn" data-preset="8_of_8">8/8 Lengkap (100%)</button>
          </div>
          <div class="pv-pill-row">
            <button type="button" class="pv-pill-btn is-primary" id="pvOpenPopupBtn">Buka Pop-up</button>
            <button type="button" class="pv-pill-btn" id="pvAutoShowBtn">Simulasikan Auto-Show</button>
            <button type="button" class="pv-pill-btn" id="pvQuotaBeforeBtn">Sebelum Jawab (Jatah Aktif)</button>
            <button type="button" class="pv-pill-btn" id="pvQuotaDoneBtn">Setelah 1 Jawaban Selesai</button>
            <button type="button" class="pv-pill-btn is-danger" id="pvResetSimBtn">Reset Simulasi</button>
          </div>
        </div>

        <!-- 4. Status Simulasi 8 Target -->
        <div class="pv-ctrl-section">
          <div class="pv-ctrl-title" id="pvSimSummaryTitle">4. Status Simulasi 8 Target</div>
          <div class="pv-status-grid" id="pvStatusGrid"></div>
        </div>

        <!-- 5. Log Interaksi Simulasi -->
        <div class="pv-ctrl-section">
          <div class="pv-ctrl-title">5. Log Interaksi Simulasi (Lokal)</div>
          <div class="pv-log-box" id="pvLogBox"></div>
        </div>
      </div>
    </section>

    <!-- Karirhub Backdrop Cards (kanan/atas agar area pojok kanan bawah alami untuk pop-up 480px) -->
    <aside class="pv-backdrop-band" aria-hidden="true">
      <h3>Lowongan kerja yang sedang trending</h3>
      <p>Latar halaman Karirhub sebagai konteks posisi floating pop-up V2 (~480 px) di pojok kanan bawah.</p>
      <div class="pv-job-stack">
        <div class="pv-job-card">
          <strong>Redesign Dashboard Aplikasi</strong>
          <span>PT ABC &middot; Jakarta Selatan, DKI Jakarta (Remote) &middot; Rp 6.000.000</span>
        </div>
        <div class="pv-job-card">
          <strong>Frontend &amp; Design System Engineer</strong>
          <span>PT Nusantara Digital &middot; Jakarta Pusat, DKI Jakarta &middot; Rp 11.000.000</span>
        </div>
      </div>
    </aside>
  </main>

  <?php require __DIR__ . '/includes/nudge-widget-v2.php'; ?>

  <script>
    (function () {
      'use strict';

      var selectedModeChoice = 'auto';
      var togglePanelBtn = document.getElementById('pvTogglePanelBtn');
      var panelBody = document.getElementById('pvPanelBody');
      var targetGrid = document.getElementById('pvTargetGrid');
      var statusGrid = document.getElementById('pvStatusGrid');
      var summaryTitle = document.getElementById('pvSimSummaryTitle');
      var logBox = document.getElementById('pvLogBox');

      togglePanelBtn.addEventListener('click', function () {
        var collapsed = panelBody.classList.toggle('is-collapsed');
        togglePanelBtn.textContent = collapsed ? 'Tampilkan Panel' : 'Sembunyikan Panel';
      });

      function renderTargetButtons(snap) {
        var api = window.PPNudgeV2Preview;
        if (!api) return;
        targetGrid.innerHTML = '';
        api.targetKeys.forEach(function (k) {
          var cfg = api.catalog[k];
          var ts = snap.targetStatus[k];
          var btn = document.createElement('button');
          btn.type = 'button';
          btn.className = 'pv-ctrl-btn' + (snap.activeTarget === k ? ' is-active' : '');
          btn.innerHTML = '<span>' + cfg.no + '. ' + cfg.shortLabel + '</span>' +
            '<span class="pv-tag ' + (ts.filled ? 'pv-tag-ok' : (ts.snoozed ? 'pv-tag-snooze' : 'pv-tag-empty')) + '">' +
              (ts.filled ? (ts.count > 1 ? ts.count + ' entri' : 'Terisi') : (ts.snoozed ? 'Ditunda' : 'Kosong')) +
            '</span>';
          btn.addEventListener('click', function () {
            api.selectScenario(k, selectedModeChoice);
          });
          targetGrid.appendChild(btn);
        });
      }

      function renderStatusInspector(snap) {
        var api = window.PPNudgeV2Preview;
        summaryTitle.textContent = '4. Status Simulasi 8 Target (' + snap.stats.filled + '/8 = ' + snap.stats.pct + '% | Jatah Harian: ' + (snap.quotaReached ? 'Selesai 1/1' : 'Tersedia 1/1') + ')';
        statusGrid.innerHTML = '';
        api.targetKeys.forEach(function (k) {
          var ts = snap.targetStatus[k];
          var div = document.createElement('div');
          div.className = 'pv-status-item';
          var badge = ts.filled
            ? '<span class="pv-tag pv-tag-ok">Terisi (' + ts.count + ')</span>'
            : (ts.snoozed ? '<span class="pv-tag pv-tag-snooze">Ditunda 1 bln</span>' : '<span class="pv-tag pv-tag-empty">Kosong</span>');
          div.innerHTML = '<strong>' + ts.label + '</strong>' + badge;
          statusGrid.appendChild(div);
        });

        logBox.innerHTML = snap.logs.map(function (line) {
          return '<div>' + String(line).replace(/&/g, '&amp;').replace(/</g, '&lt;') + '</div>';
        }).join('');
      }

      function highlightModeButtons() {
        document.querySelectorAll('[data-mode]').forEach(function (btn) {
          btn.classList.toggle('is-primary', btn.getAttribute('data-mode') === selectedModeChoice);
        });
      }

      window.PPNudgeV2OnStateChange = function (snap) {
        renderTargetButtons(snap);
        renderStatusInspector(snap);
        highlightModeButtons();
      };

      document.querySelectorAll('[data-mode]').forEach(function (btn) {
        btn.addEventListener('click', function () {
          selectedModeChoice = btn.getAttribute('data-mode');
          var api = window.PPNudgeV2Preview;
          api.selectScenario(api.getSnapshot().activeTarget, selectedModeChoice);
        });
      });

      document.getElementById('pvDataEmptyBtn').addEventListener('click', function () {
        var api = window.PPNudgeV2Preview;
        api.setTargetEntryCount(api.getSnapshot().activeTarget, 'empty');
      });
      document.getElementById('pvDataOneBtn').addEventListener('click', function () {
        var api = window.PPNudgeV2Preview;
        api.setTargetEntryCount(api.getSnapshot().activeTarget, 'one');
      });
      document.getElementById('pvDataMultiBtn').addEventListener('click', function () {
        var api = window.PPNudgeV2Preview;
        api.setTargetEntryCount(api.getSnapshot().activeTarget, 'multi');
      });
      document.getElementById('pvCycleEntryBtn').addEventListener('click', function () {
        var api = window.PPNudgeV2Preview;
        api.cycleVerifyEntry(api.getSnapshot().activeTarget);
      });

      document.querySelectorAll('[data-preset]').forEach(function (btn) {
        btn.addEventListener('click', function () {
          window.PPNudgeV2Preview.applyPreset(btn.getAttribute('data-preset'));
        });
      });

      document.getElementById('pvOpenPopupBtn').addEventListener('click', function () {
        window.PPNudgeV2Preview.openPopup(false);
      });
      document.getElementById('pvAutoShowBtn').addEventListener('click', function () {
        window.PPNudgeV2Preview.openPopup(true);
      });
      document.getElementById('pvQuotaBeforeBtn').addEventListener('click', function () {
        window.PPNudgeV2Preview.setQuotaCompleted(false);
      });
      document.getElementById('pvQuotaDoneBtn').addEventListener('click', function () {
        window.PPNudgeV2Preview.setQuotaCompleted(true);
      });
      document.getElementById('pvResetSimBtn').addEventListener('click', function () {
        selectedModeChoice = 'auto';
        window.PPNudgeV2Preview.resetSimulation();
      });

      if (window.PPNudgeV2Preview) {
        window.PPNudgeV2OnStateChange(window.PPNudgeV2Preview.getSnapshot());
      }
    })();
  </script>
</body>
</html>
