<?php
declare(strict_types=1);

require_once __DIR__ . '/profile-v2-domestic-wilayah.php';

/**
 * CSS + JS pemilih lokasi bertingkat (satu kali per halaman).
 */
function gig_profile_v2_location_picker_assets(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    $treeJson = json_encode(gig_profile_v2_domestic_wilayah_tree(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
    ?>
<style>
  .gig-pv2-loc-field { margin-top: 4px; }
  .gig-pv2-loc-trigger {
    width: 100%;
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 11px 12px;
    border: 1px solid #cbd5e1;
    border-radius: 10px;
    background: #fff;
    color: #0f172a;
    font: inherit;
    font-size: 0.86rem;
    text-align: left;
    cursor: pointer;
    transition: border-color 0.15s, box-shadow 0.15s;
  }
  .gig-pv2-loc-trigger:hover { border-color: #2563eb; }
  .gig-pv2-loc-trigger:focus-visible { outline: 2px solid #2563eb; outline-offset: 2px; }
  .gig-pv2-loc-trigger.is-placeholder .gig-pv2-loc-value { color: #64748b; font-weight: 500; }
  .gig-pv2-loc-trigger.is-legacy { cursor: default; background: #f8fafc; }
  .gig-pv2-loc-label { flex: 0 0 auto; font-weight: 600; color: #475569; font-size: 0.76rem; text-transform: uppercase; letter-spacing: 0.02em; }
  .gig-pv2-loc-value { flex: 1 1 auto; font-weight: 600; line-height: 1.35; }
  .gig-pv2-loc-chevron { flex: 0 0 auto; color: #64748b; font-size: 1.1rem; line-height: 1; }
  .gig-pv2-loc-readonly {
    padding: 11px 12px;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    background: #f8fafc;
    color: #334155;
    font-size: 0.86rem;
    font-weight: 600;
    line-height: 1.4;
  }
  .gig-pv2-loc-modal {
    position: fixed;
    inset: 0;
    z-index: 12050;
    display: flex;
    align-items: flex-end;
    justify-content: center;
    background: rgba(15, 23, 42, 0.45);
    padding: 16px;
  }
  .gig-pv2-loc-modal[hidden] { display: none !important; }
  .gig-pv2-loc-sheet {
    width: min(480px, 100%);
    max-height: min(78vh, 560px);
    background: #fff;
    border-radius: 16px 16px 12px 12px;
    box-shadow: 0 18px 50px rgba(15, 23, 42, 0.22);
    display: flex;
    flex-direction: column;
    overflow: hidden;
  }
  .gig-pv2-loc-sheet-head {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 12px 14px;
    border-bottom: 1px solid #e2e8f0;
    background: #f8fafc;
  }
  .gig-pv2-loc-back {
    border: none;
    background: transparent;
    color: #2563eb;
    font-weight: 600;
    font-size: 0.82rem;
    cursor: pointer;
    padding: 4px 6px;
  }
  .gig-pv2-loc-back[hidden] { visibility: hidden; }
  .gig-pv2-loc-step-title { flex: 1; font-weight: 700; font-size: 0.92rem; color: #0f172a; }
  .gig-pv2-loc-close {
    border: none;
    background: transparent;
    color: #64748b;
    font-size: 1.25rem;
    line-height: 1;
    cursor: pointer;
    padding: 2px 6px;
  }
  .gig-pv2-loc-list {
    overflow-y: auto;
    padding: 6px 0 10px;
  }
  .gig-pv2-loc-option {
    width: 100%;
    border: none;
    background: #fff;
    text-align: left;
    padding: 12px 16px;
    font: inherit;
    font-size: 0.88rem;
    color: #0f172a;
    cursor: pointer;
    border-bottom: 1px solid #f1f5f9;
  }
  .gig-pv2-loc-option:hover { background: #eff6ff; }
  .gig-pv2-loc-option.is-selected { background: #dbeafe; font-weight: 700; }
  .gig-pv2-loc-hint {
    padding: 10px 16px 0;
    font-size: 0.74rem;
    color: #64748b;
  }
</style>
<div id="gigPv2LocModal" class="gig-pv2-loc-modal" hidden aria-hidden="true">
  <div class="gig-pv2-loc-sheet" role="dialog" aria-modal="true" aria-labelledby="gigPv2LocStepTitle">
    <div class="gig-pv2-loc-sheet-head">
      <button type="button" class="gig-pv2-loc-back" id="gigPv2LocBack" hidden>Kembali</button>
      <div class="gig-pv2-loc-step-title" id="gigPv2LocStepTitle">Provinsi</div>
      <button type="button" class="gig-pv2-loc-close" id="gigPv2LocClose" aria-label="Tutup">&times;</button>
    </div>
    <div class="gig-pv2-loc-hint" id="gigPv2LocHint"></div>
    <div class="gig-pv2-loc-list" id="gigPv2LocList"></div>
  </div>
</div>
<script>
(function (global) {
  if (global.GigPv2LocationPicker) return;

  var TREE = <?php echo $treeJson; ?>;
  var STEP_LABELS = ['Provinsi', 'Kabuparten/Kota', 'Kecamatan', 'Kelurahan/Desa'];
  STEP_LABELS[1] = 'Kabupaten/Kota';

  var modal = document.getElementById('gigPv2LocModal');
  var listEl = document.getElementById('gigPv2LocList');
  var titleEl = document.getElementById('gigPv2LocStepTitle');
  var hintEl = document.getElementById('gigPv2LocHint');
  var backBtn = document.getElementById('gigPv2LocBack');
  var closeBtn = document.getElementById('gigPv2LocClose');
  var session = null;

  function formatDisplay(village, district, city, province) {
    return [village, district, city, province].filter(function (x) { return x && String(x).trim() !== ''; }).join(', ');
  }

  function isMapped(province, city, district, village) {
    if (!province || !TREE[province]) return false;
    if (!city || !TREE[province][city]) return false;
    if (!district || !TREE[province][city][district]) return false;
    if (!village) return false;
  var villages = TREE[province][city][district];
    return Array.isArray(villages) && villages.indexOf(village) !== -1;
  }

  function isForeignLegacy(sel) {
    if (!sel) return false;
    if (sel.location_type === 'Luar Negeri') return true;
    return !!(sel.country && String(sel.country).trim() !== '' && (!sel.province || String(sel.province).trim() === ''));
  }

  function itemsAtLevel(level, sel) {
    if (level === 0) return Object.keys(TREE).sort();
    if (level === 1) return sel.province && TREE[sel.province] ? Object.keys(TREE[sel.province]).sort() : [];
    if (level === 2) {
      return sel.province && sel.city && TREE[sel.province] && TREE[sel.province][sel.city]
        ? Object.keys(TREE[sel.province][sel.city]).sort() : [];
    }
    if (level === 3) {
      return sel.province && sel.city && sel.district
        && TREE[sel.province] && TREE[sel.province][sel.city] && TREE[sel.province][sel.city][sel.district]
        ? TREE[sel.province][sel.city][sel.district].slice().sort() : [];
    }
    return [];
  }

  function selectedValue(level, sel) {
    if (level === 0) return sel.province || '';
    if (level === 1) return sel.city || '';
    if (level === 2) return sel.district || '';
    return sel.village || '';
  }

  function applyLevel(level, value) {
    if (!session) return;
    if (level === 0) {
      session.sel.province = value;
      session.sel.city = '';
      session.sel.district = '';
      session.sel.village = '';
    } else if (level === 1) {
      session.sel.city = value;
      session.sel.district = '';
      session.sel.village = '';
    } else if (level === 2) {
      session.sel.district = value;
      session.sel.village = '';
    } else if (level === 3) {
      session.sel.village = value;
    }
    session.sel.location_type = 'Dalam Negeri';
    session.sel.country = '';
    session.sel.foreign_city = '';
    session.sel.location_display = formatDisplay(session.sel.village, session.sel.district, session.sel.city, session.sel.province);
  }

  function renderModal() {
    if (!session) return;
    var level = session.level;
    titleEl.textContent = STEP_LABELS[level] || 'Lokasi';
    backBtn.hidden = level <= 0;
    hintEl.textContent = level === 0
      ? 'Pilih provinsi tempat lokasi berada.'
      : 'Pilih ' + (STEP_LABELS[level] || '').toLowerCase() + '.';
    var items = itemsAtLevel(level, session.sel);
    var current = selectedValue(level, session.sel);
    listEl.innerHTML = items.map(function (item) {
      var safe = String(item).replace(/&/g, '&amp;').replace(/</g, '&lt;');
      var cls = item === current ? ' gig-pv2-loc-option is-selected' : ' gig-pv2-loc-option';
      return '<button type="button" class="' + cls.trim() + '" data-loc-pick="1">' + safe + '</button>';
    }).join('');
    if (items.length === 0) {
      listEl.innerHTML = '<div class="gig-pv2-loc-hint">Tidak ada pilihan. Gunakan tombol Kembali.</div>';
    }
  }

  function closeModal() {
    session = null;
    modal.hidden = true;
    modal.setAttribute('aria-hidden', 'true');
  }

  function openModal(ctx) {
    session = {
      level: 0,
      sel: {
        location_type: 'Dalam Negeri',
        province: ctx.province || '',
        city: ctx.city || '',
        district: ctx.district || '',
        village: ctx.village || '',
        country: '',
        foreign_city: '',
        location_display: ctx.location_display || ''
      },
      onApply: ctx.onApply
    };
    if (session.sel.village) session.level = 3;
    else if (session.sel.district) session.level = 3;
    else if (session.sel.city) session.level = 2;
    else if (session.sel.province) session.level = 1;
    renderModal();
    modal.hidden = false;
    modal.removeAttribute('aria-hidden');
  }

  function validateDomestic(sel, required) {
    sel = sel || {};
    if (isForeignLegacy(sel)) return '';
    var empty = !sel.province && !sel.city && !sel.district && !sel.village;
    if (!required && empty) return '';
    if (isMapped(sel.province, sel.city, sel.district, sel.village)) return '';
    if (required) {
      return 'Silakan pilih lokasi lengkap (Kelurahan/Desa, Kecamatan, Kabupaten/Kota, Provinsi).';
    }
    if (!empty) {
      return 'Lengkapi pemilihan lokasi hingga tingkat Kelurahan/Desa, atau kosongkan lokasi.';
    }
    return '';
  }

  function syncRoot(root, getSel, setSel, options) {
    if (!root) return;
    options = options || {};
    var optional = !!options.optional;
    var legacyBox = root.querySelector('[data-gig-loc-legacy]');
    var pickerBox = root.querySelector('[data-gig-loc-picker]');
    var trigger = root.querySelector('[data-gig-loc-trigger]');
    var display = root.querySelector('[data-gig-loc-display]');
    var sel = getSel() || {};

    function writeHidden() {
      ['location_type', 'province', 'city', 'district', 'village', 'country', 'foreign_city'].forEach(function (key) {
        var input = root.querySelector('[data-gig-loc="' + key + '"]');
        if (input) input.value = sel[key] == null ? '' : String(sel[key]);
      });
    }

    if (isForeignLegacy(sel)) {
      if (legacyBox) {
        legacyBox.hidden = false;
        var legText = legacyBox.querySelector('[data-gig-loc-legacy-text]');
        if (legText) {
          legText.textContent = sel.location_display
            || formatDisplay(sel.foreign_city, '', '', sel.country)
            || 'Lokasi luar negeri tersimpan';
        }
      }
      if (pickerBox) pickerBox.hidden = true;
      writeHidden();
      return;
    }

    if (legacyBox) legacyBox.hidden = true;
    if (pickerBox) pickerBox.hidden = false;

    var mapped = isMapped(sel.province, sel.city, sel.district, sel.village);
    var labelText = mapped
      ? formatDisplay(sel.village, sel.district, sel.city, sel.province)
      : (sel.location_display && (sel.province || sel.city || sel.district || sel.village)
        ? sel.location_display
        : '');

    if (display) {
      if (labelText) {
        display.textContent = labelText;
        if (trigger) trigger.classList.remove('is-placeholder');
        if (mapped) {
          if (trigger) trigger.classList.remove('is-legacy');
        } else if (sel.location_display) {
          if (trigger) trigger.classList.add('is-legacy');
        }
      } else {
        display.textContent = optional ? 'Pilih lokasi (opsional)' : 'Pilih lokasi';
        if (trigger) trigger.classList.add('is-placeholder');
        if (trigger) trigger.classList.remove('is-legacy');
      }
    }

    if (!mapped && sel.location_display && !sel.village) {
      if (trigger) trigger.classList.add('is-legacy');
    }

    if (!sel.location_type) sel.location_type = 'Dalam Negeri';
    if (mapped) {
      sel.location_display = formatDisplay(sel.village, sel.district, sel.city, sel.province);
    }
    writeHidden();
    setSel(sel);

    if (trigger && !trigger.__gigLocBound) {
      trigger.__gigLocBound = true;
      trigger.addEventListener('click', function () {
        if (trigger.classList.contains('is-legacy') && sel.location_display && !mapped) {
          return;
        }
        var current = getSel() || {};
        openModal({
          province: current.province,
          city: current.city,
          district: current.district,
          village: current.village,
          location_display: current.location_display,
          onApply: function (next) {
            var out = Object.assign({}, getSel(), next);
            out.location_type = 'Dalam Negeri';
            out.country = '';
            out.foreign_city = '';
            out.location_display = formatDisplay(out.village, out.district, out.city, out.province);
            setSel(out);
            if (typeof options.onChange === 'function') options.onChange(out);
            syncRoot(root, getSel, setSel, options);
          }
        });
      });
    }
  }

  function fieldHtml(id, optional, withNames) {
    var req = optional
      ? '<span class="pp2-opt">(opsional)</span>'
      : '<span class="pp2-req">*</span>';
    var nameAttr = function (field) {
      return withNames ? ' name="' + field + '"' : '';
    };
    return '<div class="gig-pv2-loc-field" id="' + id + '" data-gig-loc-root>'
      + '<input type="hidden"' + nameAttr('location_type') + ' value="Dalam Negeri" data-gig-loc="location_type" />'
      + '<input type="hidden"' + nameAttr('province') + ' data-gig-loc="province" />'
      + '<input type="hidden"' + nameAttr('city') + ' data-gig-loc="city" />'
      + '<input type="hidden"' + nameAttr('district') + ' data-gig-loc="district" />'
      + '<input type="hidden"' + nameAttr('village') + ' data-gig-loc="village" />'
      + '<input type="hidden"' + nameAttr('country') + ' data-gig-loc="country" />'
      + '<input type="hidden"' + nameAttr('foreign_city') + ' data-gig-loc="foreign_city" />'
      + '<div data-gig-loc-legacy hidden><div class="gig-pv2-loc-readonly" data-gig-loc-legacy-text"></div></div>'
      + '<div data-gig-loc-picker>'
      + '<button type="button" class="gig-pv2-loc-trigger is-placeholder" data-gig-loc-trigger>'
      + '<span class="gig-pv2-loc-label">Lokasi ' + req + '</span>'
      + '<span class="gig-pv2-loc-value" data-gig-loc-display>Pilih lokasi' + (optional ? ' (opsional)' : '') + '</span>'
      + '<span class="gig-pv2-loc-chevron" aria-hidden="true">&#8250;</span>'
      + '</button></div></div>';
  }

  listEl.addEventListener('click', function (event) {
    var btn = event.target.closest('[data-loc-pick]');
    if (!btn || !session) return;
    var value = btn.textContent || '';
    applyLevel(session.level, value);
    if (session.level < 3) {
      session.level += 1;
      renderModal();
      return;
    }
    if (typeof session.onApply === 'function') {
      session.onApply(Object.assign({}, session.sel));
    }
    closeModal();
  });

  backBtn.addEventListener('click', function () {
    if (!session || session.level <= 0) return;
    if (session.level === 3) session.sel.village = '';
    else if (session.level === 2) {
      session.sel.district = '';
      session.sel.village = '';
    } else if (session.level === 1) {
      session.sel.city = '';
      session.sel.district = '';
      session.sel.village = '';
    }
    session.level = Math.max(0, session.level - 1);
    renderModal();
  });

  closeBtn.addEventListener('click', closeModal);
  modal.addEventListener('click', function (event) {
    if (event.target === modal) closeModal();
  });

  global.GigPv2LocationPicker = {
    tree: TREE,
    formatDisplay: formatDisplay,
    isMapped: isMapped,
    isForeignLegacy: isForeignLegacy,
    validateDomestic: validateDomestic,
    syncRoot: syncRoot,
    fieldHtml: fieldHtml
  };
})(window);
</script>
    <?php
}

function gig_profile_v2_location_field_html(string $elementId, bool $optional, bool $withFormNames = true): string
{
    gig_profile_v2_location_picker_assets();
    $reqMark = $optional ? '(opsional)' : '*';
    $placeholder = $optional ? 'Pilih lokasi (opsional)' : 'Pilih lokasi';
    $nameAttr = static function (string $field) use ($withFormNames): string {
        return $withFormNames ? ' name="' . $field . '"' : '';
    };
    return '<div class="gig-pv2-loc-field" id="' . htmlspecialchars($elementId, ENT_QUOTES, 'UTF-8') . '" data-gig-loc-root>'
        . '<input type="hidden"' . $nameAttr('location_type') . ' value="Dalam Negeri" data-gig-loc="location_type" />'
        . '<input type="hidden"' . $nameAttr('province') . ' data-gig-loc="province" />'
        . '<input type="hidden"' . $nameAttr('city') . ' data-gig-loc="city" />'
        . '<input type="hidden"' . $nameAttr('district') . ' data-gig-loc="district" />'
        . '<input type="hidden"' . $nameAttr('village') . ' data-gig-loc="village" />'
        . '<input type="hidden"' . $nameAttr('country') . ' data-gig-loc="country" />'
        . '<input type="hidden"' . $nameAttr('foreign_city') . ' data-gig-loc="foreign_city" />'
        . '<div data-gig-loc-legacy hidden>'
        . '<label class="pp2-label" style="display:block;margin-bottom:6px;">Lokasi <span class="pp2-opt">(tersimpan)</span></label>'
        . '<div class="gig-pv2-loc-readonly" data-gig-loc-legacy-text"></div>'
        . '</div>'
        . '<div data-gig-loc-picker>'
        . '<div class="pv2-field"><label>Lokasi <span style="color:#64748b;font-weight:600;">' . htmlspecialchars($reqMark, ENT_QUOTES, 'UTF-8') . '</span></label>'
        . '<button type="button" class="gig-pv2-loc-trigger is-placeholder" data-gig-loc-trigger>'
        . '<span class="gig-pv2-loc-value" data-gig-loc-display>' . htmlspecialchars($placeholder, ENT_QUOTES, 'UTF-8') . '</span>'
        . '<span class="gig-pv2-loc-chevron" aria-hidden="true">&#8250;</span>'
        . '</button></div></div></div>';
}