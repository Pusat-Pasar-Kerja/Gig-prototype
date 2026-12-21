<?php
declare(strict_types=1);

require_once __DIR__ . '/profile-v2-wilayah-service.php';

function gig_profile_v2_location_picker_assets(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    if (!function_exists('gig_profile_v2_foreign_countries')) {
        require_once __DIR__ . '/profile-v2.php';
    }
    $foreignCountries = gig_profile_v2_foreign_countries();
    ?>
<style>
  .gig-pv2-loc-field { margin: 0; }
  .gig-pv2-loc-caption {
    display: block;
    margin-bottom: 6px;
    font-size: 0.82rem;
    font-weight: 600;
    color: #334155;
    line-height: 1.35;
  }
  .gig-pv2-loc-caption .pp2-opt,
  .gig-pv2-loc-caption .pp2-req,
  .gig-pv2-loc-caption .gig-pv2-opt { font-weight: 600; }
  .gig-pv2-loc-trigger {
    width: 100%;
    min-height: 44px;
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 10px 12px;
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
  .gig-pv2-loc-trigger:hover { border-color: #0ea5e9; }
  .gig-pv2-loc-trigger:focus-visible { outline: 2px solid #0ea5e9; outline-offset: 2px; }
  .gig-pv2-loc-trigger.is-placeholder .gig-pv2-loc-value { color: #64748b; font-weight: 500; }
  .gig-pv2-loc-value {
    flex: 1 1 auto;
    font-weight: 600;
    line-height: 1.45;
    white-space: normal;
    word-break: break-word;
    padding-top: 1px;
  }
  .gig-pv2-loc-chevron {
    flex: 0 0 auto;
    color: #64748b;
    font-size: 1.25rem;
    line-height: 1.2;
    margin-top: 2px;
  }
  .gig-pv2-loc-readonly {
    padding: 11px 12px;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    background: #f8fafc;
    color: #334155;
    font-size: 0.86rem;
    font-weight: 600;
    line-height: 1.45;
    word-break: break-word;
  }
  .gig-pv2-loc-modal {
    position: fixed;
    inset: 0;
    z-index: 12060;
    display: flex;
    align-items: flex-end;
    justify-content: center;
    background: rgba(15, 23, 42, 0.48);
    padding: 12px;
  }
  @media (min-width: 640px) {
    .gig-pv2-loc-modal { align-items: center; }
  }
  .gig-pv2-loc-modal[hidden] { display: none !important; }
  .gig-pv2-loc-sheet {
    width: min(520px, 100%);
    max-height: min(85vh, 640px);
    background: #fff;
    border-radius: 14px;
    box-shadow: 0 22px 60px rgba(15, 23, 42, 0.28);
    display: flex;
    flex-direction: column;
    overflow: hidden;
  }
  .gig-pv2-loc-sheet-head {
    padding: 12px 14px 10px;
    border-bottom: 1px solid #e2e8f0;
    background: #f8fafc;
    flex: 0 0 auto;
  }
  .gig-pv2-loc-head-row {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 8px;
  }
  .gig-pv2-loc-close {
    border: none;
    background: transparent;
    color: #64748b;
    font-size: 1.35rem;
    line-height: 1;
    cursor: pointer;
    padding: 2px 6px;
    margin-left: auto;
  }
  .gig-pv2-loc-cancel {
    border: none;
    background: transparent;
    color: #2563eb;
    font-weight: 600;
    font-size: 0.82rem;
    cursor: pointer;
    padding: 4px 0;
  }
  .gig-pv2-loc-breadcrumb {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 4px;
    font-size: 0.78rem;
    line-height: 1.4;
    color: #475569;
  }
  .gig-pv2-loc-crumb {
    border: none;
    background: transparent;
    padding: 2px 4px;
    color: #2563eb;
    font: inherit;
    font-weight: 600;
    cursor: pointer;
    border-radius: 4px;
  }
  .gig-pv2-loc-crumb:hover { background: #eff6ff; }
  .gig-pv2-loc-crumb.is-current {
    color: #0f172a;
    cursor: default;
    font-weight: 700;
  }
  .gig-pv2-loc-crumb.is-current:hover { background: transparent; }
  .gig-pv2-loc-sep { color: #94a3b8; user-select: none; }
  .gig-pv2-loc-search-wrap { padding: 10px 14px 8px; flex: 0 0 auto; border-bottom: 1px solid #f1f5f9; }
  .gig-pv2-loc-search {
    width: 100%;
    padding: 9px 11px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    font: inherit;
    font-size: 0.84rem;
  }
  .gig-pv2-loc-search:focus { outline: 2px solid #0ea5e9; border-color: #0ea5e9; }
  .gig-pv2-loc-list {
    overflow-y: auto;
    flex: 1 1 auto;
    min-height: 120px;
    padding: 4px 0 10px;
    -webkit-overflow-scrolling: touch;
  }
  .gig-pv2-loc-option {
    width: 100%;
    display: flex;
    align-items: flex-start;
    gap: 10px;
    border: none;
    background: #fff;
    text-align: left;
    padding: 11px 16px;
    font: inherit;
    font-size: 0.88rem;
    color: #0f172a;
    cursor: pointer;
    border-bottom: 1px solid #f1f5f9;
  }
  .gig-pv2-loc-option:hover { background: #eff6ff; }
  .gig-pv2-loc-option.is-selected { background: #dbeafe; }
  .gig-pv2-loc-radio {
    width: 16px;
    height: 16px;
    border-radius: 50%;
    border: 2px solid #94a3b8;
    margin-top: 2px;
    flex: 0 0 auto;
    position: relative;
  }
  .gig-pv2-loc-option.is-selected .gig-pv2-loc-radio {
    border-color: #2563eb;
  }
  .gig-pv2-loc-option.is-selected .gig-pv2-loc-radio::after {
    content: '';
    position: absolute;
    inset: 3px;
    border-radius: 50%;
    background: #2563eb;
  }
  .gig-pv2-loc-option-text { flex: 1; line-height: 1.35; word-break: break-word; }
  .gig-pv2-loc-state {
    padding: 24px 16px;
    text-align: center;
    color: #64748b;
    font-size: 0.86rem;
    line-height: 1.45;
  }
  .gig-pv2-loc-state.is-error { color: #b91c1c; }
  .gig-pv2-loc-change-prov {
    margin-top: 6px;
    border: none;
    background: transparent;
    color: #2563eb;
    font-size: 0.78rem;
    font-weight: 600;
    cursor: pointer;
    padding: 0;
  }
  .gig-pv2-loc-type-wrap { margin: 0 0 12px; }
  .gig-pv2-loc-type-title {
    display: block;
    margin-bottom: 8px;
    font-size: 0.82rem;
    font-weight: 600;
    color: #334155;
    line-height: 1.35;
  }
  .gig-pv2-loc-type-title .gig-pv2-opt,
  .gig-pv2-loc-type-title .pp2-opt {
    font-weight: 600;
    color: #64748b;
  }
  .gig-pv2-loc-type-radios {
    display: flex;
    flex-wrap: wrap;
    gap: 18px;
  }
  .gig-pv2-loc-type-opt {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 0.86rem;
    font-weight: 600;
    color: #0f172a;
    cursor: pointer;
    user-select: none;
  }
  .gig-pv2-loc-type-opt input {
    width: 18px;
    height: 18px;
    margin: 0;
    accent-color: #0ea5e9;
    cursor: pointer;
  }
  .gig-pv2-loc-foreign { margin-top: 2px; }
  .gig-pv2-loc-foreign .gig-pv2-loc-sub-label {
    display: block;
    margin-bottom: 6px;
    font-size: 0.82rem;
    font-weight: 600;
    color: #334155;
  }
  .gig-pv2-loc-foreign .gig-pv2-loc-sub-label + .gig-pv2-loc-control { margin-bottom: 12px; }
  .gig-pv2-loc-control {
    width: 100%;
    min-height: 44px;
    padding: 10px 12px;
    border: 1px solid #cbd5e1;
    border-radius: 10px;
    background: #fff;
    color: #0f172a;
    font: inherit;
    font-size: 0.86rem;
  }
  .gig-pv2-loc-control:focus { outline: 2px solid #0ea5e9; border-color: #0ea5e9; }
</style>
<div id="gigPv2LocModal" class="gig-pv2-loc-modal" hidden aria-hidden="true">
  <div class="gig-pv2-loc-sheet" role="dialog" aria-modal="true" aria-labelledby="gigPv2LocBreadcrumb">
    <div class="gig-pv2-loc-sheet-head">
      <div class="gig-pv2-loc-head-row">
        <button type="button" class="gig-pv2-loc-cancel" id="gigPv2LocCancelBtn">Batal</button>
        <button type="button" class="gig-pv2-loc-close" id="gigPv2LocClose" aria-label="Tutup">&times;</button>
      </div>
      <div class="gig-pv2-loc-breadcrumb" id="gigPv2LocBreadcrumb"></div>
      <button type="button" class="gig-pv2-loc-change-prov" id="gigPv2LocChangeProv" hidden>Ubah Provinsi</button>
    </div>
    <div class="gig-pv2-loc-search-wrap" id="gigPv2LocSearchWrap" hidden>
      <input type="search" class="gig-pv2-loc-search" id="gigPv2LocSearch" placeholder="Cari wilayah..." autocomplete="off" />
    </div>
    <div class="gig-pv2-loc-list" id="gigPv2LocList"></div>
  </div>
</div>
<script>
(function (global) {
  if (global.GigPv2LocationPicker) return;

  var API_URL = <?php echo json_encode('wilayah-v2.php', JSON_UNESCAPED_UNICODE); ?>;
  var FOREIGN_COUNTRIES = <?php echo json_encode($foreignCountries, JSON_UNESCAPED_UNICODE); ?>;
  var STEP_PROMPT = ['Pilih Provinsi', 'Pilih Kabupaten/Kota', 'Pilih Kecamatan', 'Pilih Kelurahan/Desa'];

  var modal = document.getElementById('gigPv2LocModal');
  var listEl = document.getElementById('gigPv2LocList');
  var breadcrumbEl = document.getElementById('gigPv2LocBreadcrumb');
  var searchWrap = document.getElementById('gigPv2LocSearchWrap');
  var searchInput = document.getElementById('gigPv2LocSearch');
  var cancelBtn = document.getElementById('gigPv2LocCancelBtn');
  var closeBtn = document.getElementById('gigPv2LocClose');
  var changeProvBtn = document.getElementById('gigPv2LocChangeProv');
  var session = null;

  function formatDisplay(village, district, city, province) {
    return [village, district, city, province].filter(function (x) { return x && String(x).trim() !== ''; }).join(', ');
  }

  function resolveLocationType(sel) {
    sel = sel || {};
    var type = String(sel.location_type || '').trim();
    if (type === 'Luar Negeri' || type === 'Dalam Negeri') return type;
    var country = String(sel.country || '').trim();
    var province = String(sel.province || '').trim();
    var city = String(sel.city || '').trim();
    if (country && !province) return 'Luar Negeri';
    if (province || city) return 'Dalam Negeri';
    return '';
  }

  function isForeignLegacy(sel) {
    if (!sel) return false;
    if (resolveLocationType(sel) === 'Luar Negeri') return true;
    return !!(sel.country && String(sel.country).trim() !== '' && (!sel.province || String(sel.province).trim() === ''));
  }

  function clearIncompatibleLocation(sel, nextType) {
    var out = cloneSel(sel);
    out.location_type = nextType;
    if (nextType === 'Luar Negeri') {
      out.province = out.city = out.district = out.village = '';
    } else {
      out.country = out.foreign_city = '';
    }
    out.location_display = '';
    return out;
  }

  function foreignCountryOptionsHtml(selected) {
    selected = selected || '';
    return '<option value="">Pilih Lokasi Negara</option>' + (FOREIGN_COUNTRIES || []).map(function (name) {
      var safe = String(name).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/"/g, '&quot;');
      return '<option value="' + safe + '"' + (name === selected ? ' selected' : '') + '>' + safe + '</option>';
    }).join('');
  }

  function isCompleteDomestic(sel) {
    sel = sel || {};
    return !!(sel.province && sel.city && sel.district && sel.village);
  }

  function cloneSel(sel) {
    return {
      location_type: sel.location_type || 'Dalam Negeri',
      province: sel.province || '',
      city: sel.city || '',
      district: sel.district || '',
      village: sel.village || '',
      country: sel.country || '',
      foreign_city: sel.foreign_city || '',
      location_display: sel.location_display || ''
    };
  }

  function fetchJson(url) {
    return fetch(url, { credentials: 'same-origin', cache: 'no-store' }).then(function (res) {
      return res.json().then(function (body) {
        if (!res.ok || body.status !== 'ok') {
          var msg = (body && body.message) ? body.message : 'Gagal memuat data wilayah.';
          throw new Error(msg);
        }
        return body;
      });
    });
  }

  function levelKey(level) {
    if (level === 0) return 'province';
    if (level === 1) return 'regency';
    if (level === 2) return 'district';
    return 'village';
  }

  function parentIdForLevel(level, ids) {
    if (level === 1) return ids.provinceId;
    if (level === 2) return ids.cityId;
    if (level === 3) return ids.districtId;
    return '';
  }

  function clearBelow(level, names, ids) {
    if (level <= 0) {
      names.province = names.city = names.district = names.village = '';
      ids.provinceId = ids.cityId = ids.districtId = ids.villageId = '';
    } else if (level === 1) {
      names.city = names.district = names.village = '';
      ids.cityId = ids.districtId = ids.villageId = '';
    } else if (level === 2) {
      names.district = names.village = '';
      ids.districtId = ids.villageId = '';
    } else if (level === 3) {
      names.village = '';
      ids.villageId = '';
    }
  }

  function selFromSession(sessionObj) {
    return {
      location_type: 'Dalam Negeri',
      province: sessionObj.names.province,
      city: sessionObj.names.city,
      district: sessionObj.names.district,
      village: sessionObj.names.village,
      country: '',
      foreign_city: '',
      location_display: formatDisplay(sessionObj.names.village, sessionObj.names.district, sessionObj.names.city, sessionObj.names.province)
    };
  }

  function renderBreadcrumb() {
    if (!session) return;
    var parts = [];
    var labels = [session.names.province, session.names.city, session.names.district];
    labels.forEach(function (label, index) {
      if (!label) return;
      parts.push('<button type="button" class="gig-pv2-loc-crumb" data-crumb-level="' + index + '">' + escHtml(label) + '</button>');
      parts.push('<span class="gig-pv2-loc-sep">&gt;</span>');
    });
    parts.push('<span class="gig-pv2-loc-crumb is-current">' + escHtml(STEP_PROMPT[session.level] || 'Pilih') + '</span>');
    breadcrumbEl.innerHTML = parts.join('');
    changeProvBtn.hidden = !session.names.province;
  }

  function escHtml(value) {
    return String(value).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/"/g, '&quot;');
  }

  function renderListState(message, isError) {
    listEl.innerHTML = '<div class="gig-pv2-loc-state' + (isError ? ' is-error' : '') + '">' + escHtml(message) + '</div>';
  }

  function renderListItems(items) {
    var query = (searchInput.value || '').trim().toLowerCase();
    var filtered = items;
    if (query) {
      filtered = items.filter(function (item) {
        return String(item.name).toLowerCase().indexOf(query) !== -1;
      });
    }
    if (filtered.length === 0) {
      renderListState(query ? 'Tidak ada wilayah yang cocok dengan pencarian.' : 'Tidak ada data wilayah untuk tingkat ini.', false);
      return;
    }
    var selectedName = '';
    if (session.level === 0) selectedName = session.names.province;
    if (session.level === 1) selectedName = session.names.city;
    if (session.level === 2) selectedName = session.names.district;
    if (session.level === 3) selectedName = session.names.village;

    listEl.innerHTML = filtered.map(function (item) {
      var selected = item.name === selectedName;
      return '<button type="button" class="gig-pv2-loc-option' + (selected ? ' is-selected' : '') + '" data-item-id="' + escHtml(item.id) + '">' +
        '<span class="gig-pv2-loc-radio" aria-hidden="true"></span>' +
        '<span class="gig-pv2-loc-option-text">' + escHtml(item.name) + '</span>' +
        '</button>';
    }).join('');
  }

  function loadLevel() {
    if (!session) return;
    renderBreadcrumb();
    searchInput.value = '';
    session.items = [];
    renderListState('Memuat data wilayah...', false);
    var url = API_URL + '?action=list&level=' + encodeURIComponent(levelKey(session.level));
    var parent = parentIdForLevel(session.level, session.ids);
    if (parent) url += '&parent=' + encodeURIComponent(parent);
    fetchJson(url).then(function (body) {
      session.items = body.items || [];
      searchWrap.hidden = false;
      renderListItems(session.items);
    }).catch(function (err) {
      searchWrap.hidden = true;
      renderListState(err.message || 'Gagal memuat data wilayah.', true);
    });
  }

  function navigateToLevel(level) {
    if (!session) return;
    session.level = Math.max(0, Math.min(3, level));
    clearBelow(session.level, session.names, session.ids);
    loadLevel();
  }

  function dismissModal(restoreSnapshot) {
    if (!session) return;
    if (restoreSnapshot && session.snapshot && typeof session.onApply === 'function') {
      session.onApply(cloneSel(session.snapshot));
    }
    session = null;
    modal.hidden = true;
    modal.setAttribute('aria-hidden', 'true');
    searchWrap.hidden = true;
    searchInput.value = '';
  }

  function openModal(ctx) {
    var base = cloneSel(ctx);
    session = {
      level: 0,
      names: {
        province: base.province,
        city: base.city,
        district: base.district,
        village: base.village
      },
      ids: { provinceId: '', cityId: '', districtId: '', villageId: '' },
      snapshot: cloneSel(base),
      onApply: ctx.onApply,
      items: []
    };

    modal.hidden = false;
    modal.removeAttribute('aria-hidden');
    renderListState('Menyiapkan data lokasi...', false);

    var resolveUrl = API_URL + '?action=resolve'
      + '&province=' + encodeURIComponent(base.province)
      + '&city=' + encodeURIComponent(base.city)
      + '&district=' + encodeURIComponent(base.district)
      + '&village=' + encodeURIComponent(base.village);

    fetchJson(resolveUrl).then(function (body) {
      var data = body.data || {};
      session.ids.provinceId = data.province_id || '';
      session.ids.cityId = data.city_id || '';
      session.ids.districtId = data.district_id || '';
      session.ids.villageId = data.village_id || '';
      if (data.province) session.names.province = data.province;
      if (data.city) session.names.city = data.city;
      if (data.district) session.names.district = data.district;
      if (data.village) session.names.village = data.village;
      if (data.mapped) {
        session.level = 3;
      } else if (session.names.district && session.ids.districtId) {
        session.level = 3;
      } else if (session.names.city && session.ids.cityId) {
        session.level = 2;
      } else if (session.names.province && session.ids.provinceId) {
        session.level = 1;
      } else {
        session.level = 0;
      }
      loadLevel();
    }).catch(function () {
      session.level = 0;
      loadLevel();
    });
  }

  function validateDomestic(sel, required) {
    sel = sel || {};
    if (resolveLocationType(sel) === 'Luar Negeri') return '';
    var empty = !sel.province && !sel.city && !sel.district && !sel.village;
    if (!required && empty) return '';
    if (isCompleteDomestic(sel)) return '';
    if (required) {
      return 'Silakan pilih lokasi lengkap (Kelurahan/Desa, Kecamatan, Kabupaten/Kota, Provinsi).';
    }
    if (!empty) {
      return 'Lengkapi pemilihan lokasi hingga tingkat Kelurahan/Desa, atau kosongkan lokasi.';
    }
    return '';
  }

  function validateForeign(sel, required) {
    sel = sel || {};
    var empty = !sel.country;
    if (!required && empty) return '';
    if (sel.country) return '';
    return 'Silakan pilih lokasi negara.';
  }

  function foreignLocationDisplay(sel) {
    sel = sel || {};
    var country = String(sel.country || '').trim();
    var city = String(sel.foreign_city || '').trim();
    if (city && country) return city + ', ' + country;
    return country;
  }

  function validateLocation(sel, required) {
    sel = sel || {};
    if (resolveLocationType(sel) === 'Luar Negeri') {
      return validateForeign(sel, required);
    }
    return validateDomestic(sel, required);
  }

  function locationTypeRadiosBlock() {
    return '<div class="gig-pv2-loc-type-wrap" data-gig-loc-type-wrap hidden>'
      + '<span class="gig-pv2-loc-type-title">Tipe Lokasi <span class="pp2-req">*</span></span>'
      + '<div class="gig-pv2-loc-type-radios">'
      + '<label class="gig-pv2-loc-type-opt"><input type="radio" value="Dalam Negeri" data-gig-loc-type-radio /> Dalam Negeri</label>'
      + '<label class="gig-pv2-loc-type-opt"><input type="radio" value="Luar Negeri" data-gig-loc-type-radio /> Luar Negeri</label>'
      + '</div></div>';
  }

  function foreignFieldsBlock() {
    return '<div class="gig-pv2-loc-foreign" data-gig-loc-foreign hidden>'
      + '<select class="gig-pv2-loc-control" data-gig-loc-foreign-country aria-label="Lokasi">' + foreignCountryOptionsHtml('') + '</select>'
      + '</div>';
  }

  function syncRoot(root, getSel, setSel, options) {
    if (!root) return;
    options = options || {};
    var optional = !!options.optional;
    var showLocationType = !!options.showLocationType;
    var legacyBox = root.querySelector('[data-gig-loc-legacy]');
    var pickerBox = root.querySelector('[data-gig-loc-picker]');
    var foreignBox = root.querySelector('[data-gig-loc-foreign]');
    var typeWrap = root.querySelector('[data-gig-loc-type-wrap]');
    var trigger = root.querySelector('[data-gig-loc-trigger]');
    var display = root.querySelector('[data-gig-loc-display]');
    var caption = root.querySelector('[data-gig-loc-caption]');
    var sel = cloneSel(getSel() || {});
    var resolvedType = resolveLocationType(sel);
    if (resolvedType) {
      sel.location_type = resolvedType;
    } else if (showLocationType) {
      sel.location_type = 'Dalam Negeri';
    }

    if (typeWrap) typeWrap.hidden = !showLocationType;
    if (typeWrap && showLocationType) {
      var typeTitle = typeWrap.querySelector('.gig-pv2-loc-type-title');
      if (typeTitle) {
        typeTitle.innerHTML = optional
          ? 'Tipe Lokasi <span class="gig-pv2-opt pp2-opt">(opsional)</span>'
          : 'Tipe Lokasi <span class="pp2-req">*</span>';
      }
      root.querySelectorAll('[data-gig-loc-type-radio]').forEach(function (radio) {
        radio.checked = radio.value === sel.location_type;
      });
    }

    if (caption) {
      caption.innerHTML = optional
        ? 'Lokasi <span class="gig-pv2-opt">(opsional)</span>'
        : 'Lokasi <span class="pp2-req">*</span>';
    }

    function writeHidden(current) {
      current = current || sel;
      ['location_type', 'province', 'city', 'district', 'village', 'country', 'foreign_city'].forEach(function (key) {
        var input = root.querySelector('[data-gig-loc="' + key + '"]');
        if (input) input.value = current[key] == null ? '' : String(current[key]);
      });
    }

    var foreignLegacyReadonly = isForeignLegacy(sel) && !showLocationType;
    var foreignEditable = showLocationType && sel.location_type === 'Luar Negeri';

    if (foreignLegacyReadonly) {
      if (legacyBox) {
        legacyBox.hidden = false;
        var legText = legacyBox.querySelector('[data-gig-loc-legacy-text]');
        if (legText) {
          legText.textContent = sel.location_display
            || foreignLocationDisplay(sel)
            || 'Lokasi luar negeri tersimpan';
        }
      }
      if (pickerBox) pickerBox.hidden = true;
      if (foreignBox) foreignBox.hidden = true;
      writeHidden();
      return;
    }

    if (legacyBox) legacyBox.hidden = true;

    if (foreignEditable) {
      if (pickerBox) pickerBox.hidden = true;
      if (foreignBox) {
        foreignBox.hidden = false;
        var countryEl = foreignBox.querySelector('[data-gig-loc-foreign-country]');
        if (countryEl && countryEl.options.length <= 1) {
          countryEl.innerHTML = foreignCountryOptionsHtml(sel.country);
        } else if (countryEl) {
          countryEl.value = sel.country || '';
        }
      }
      sel.foreign_city = '';
      sel.location_display = foreignLocationDisplay(sel);
      writeHidden();
      setSel(sel);
      return;
    }

    if (foreignBox) foreignBox.hidden = true;
    if (pickerBox) pickerBox.hidden = false;

    var complete = isCompleteDomestic(sel);
    var labelText = complete
      ? formatDisplay(sel.village, sel.district, sel.city, sel.province)
      : (sel.location_display || '');

    if (display) {
      if (labelText) {
        display.textContent = labelText;
        if (trigger) trigger.classList.remove('is-placeholder');
      } else {
        display.textContent = optional ? 'Pilih lokasi daerah' : 'Pilih lokasi daerah';
        if (trigger) trigger.classList.add('is-placeholder');
      }
    }

    if (complete) {
      sel.location_display = formatDisplay(sel.village, sel.district, sel.city, sel.province);
    }
    writeHidden();
    setSel(sel);

    if (!root.__gigLocBound) {
      root.__gigLocBound = true;
      root.addEventListener('change', function (event) {
        var radio = event.target.closest('[data-gig-loc-type-radio]');
        if (!radio || !root.contains(radio)) return;
        var nextType = radio.value;
        var cleared = clearIncompatibleLocation(getSel() || {}, nextType);
        setSel(cleared);
        if (typeof options.onChange === 'function') options.onChange(cleared);
        syncRoot(root, getSel, setSel, options);
      });
      root.addEventListener('change', function (event) {
        var countrySelect = event.target.closest('[data-gig-loc-foreign-country]');
        if (!countrySelect || !root.contains(countrySelect)) return;
        var box = root.querySelector('[data-gig-loc-foreign]');
        if (!box || box.hidden) return;
        var next = cloneSel(getSel() || {});
        next.location_type = 'Luar Negeri';
        next.country = countrySelect.value || '';
        next.foreign_city = '';
        next.province = next.city = next.district = next.village = '';
        next.location_display = foreignLocationDisplay(next);
        setSel(next);
        writeHidden(next);
        if (typeof options.onChange === 'function') options.onChange(next);
      });
      root.addEventListener('click', function (event) {
        var btn = event.target.closest('[data-gig-loc-trigger]');
        if (!btn || !root.contains(btn)) return;
        var current = getSel() || {};
        openModal({
          province: current.province,
          city: current.city,
          district: current.district,
          village: current.village,
          location_display: current.location_display,
          location_type: current.location_type,
          country: current.country,
          foreign_city: current.foreign_city,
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

  function fieldHtml(id, optional, withNames, fieldOptions) {
    fieldOptions = fieldOptions || {};
    var nameAttr = function (field) {
      return withNames ? ' name="' + field + '"' : '';
    };
    var placeholder = optional ? 'Pilih lokasi (opsional)' : 'Pilih lokasi daerah';
    return '<div class="gig-pv2-loc-field" id="' + id + '" data-gig-loc-root>'
      + locationTypeRadiosBlock()
      + '<label class="gig-pv2-loc-caption" data-gig-loc-caption">' + (optional ? 'Lokasi <span class="pp2-opt">(opsional)</span>' : 'Lokasi <span class="pp2-req">*</span>') + '</label>'
      + '<input type="hidden"' + nameAttr('location_type') + ' value="Dalam Negeri" data-gig-loc="location_type" />'
      + '<input type="hidden"' + nameAttr('province') + ' data-gig-loc="province" />'
      + '<input type="hidden"' + nameAttr('city') + ' data-gig-loc="city" />'
      + '<input type="hidden"' + nameAttr('district') + ' data-gig-loc="district" />'
      + '<input type="hidden"' + nameAttr('village') + ' data-gig-loc="village" />'
      + '<input type="hidden"' + nameAttr('country') + ' data-gig-loc="country" />'
      + '<input type="hidden"' + nameAttr('foreign_city') + ' data-gig-loc="foreign_city" />'
      + '<div data-gig-loc-legacy hidden><div class="gig-pv2-loc-readonly" data-gig-loc-legacy-text"></div></div>'
      + foreignFieldsBlock()
      + '<div data-gig-loc-picker>'
      + '<button type="button" class="gig-pv2-loc-trigger is-placeholder" data-gig-loc-trigger>'
      + '<span class="gig-pv2-loc-value" data-gig-loc-display>' + placeholder + '</span>'
      + '<span class="gig-pv2-loc-chevron" aria-hidden="true">&#8250;</span>'
      + '</button></div></div>';
  }

  listEl.addEventListener('click', function (event) {
    var btn = event.target.closest('.gig-pv2-loc-option');
    if (!btn || !session) return;
    var itemId = btn.getAttribute('data-item-id');
    var item = (session.items || []).find(function (row) { return row.id === itemId; });
    if (!item) return;

    if (session.level === 0) {
      session.names.province = item.name;
      session.ids.provinceId = item.id;
      session.names.city = session.names.district = session.names.village = '';
      session.ids.cityId = session.ids.districtId = session.ids.villageId = '';
      session.level = 1;
      loadLevel();
      return;
    }
    if (session.level === 1) {
      session.names.city = item.name;
      session.ids.cityId = item.id;
      session.names.district = session.names.village = '';
      session.ids.districtId = session.ids.villageId = '';
      session.level = 2;
      loadLevel();
      return;
    }
    if (session.level === 2) {
      session.names.district = item.name;
      session.ids.districtId = item.id;
      session.names.village = '';
      session.ids.villageId = '';
      session.level = 3;
      loadLevel();
      return;
    }
    session.names.village = item.name;
    session.ids.villageId = item.id;
    if (typeof session.onApply === 'function') {
      session.onApply(selFromSession(session));
    }
    session = null;
    modal.hidden = true;
    modal.setAttribute('aria-hidden', 'true');
    searchWrap.hidden = true;
    searchInput.value = '';
  });

  breadcrumbEl.addEventListener('click', function (event) {
    var crumb = event.target.closest('[data-crumb-level]');
    if (!crumb || !session) return;
    var crumbIndex = parseInt(crumb.getAttribute('data-crumb-level'), 10);
    if (isNaN(crumbIndex)) return;
    // crumbIndex 0=provinsi → tampilkan kab/kota (level 1), dst.
    session.level = crumbIndex + 1;
    clearBelow(session.level, session.names, session.ids);
    loadLevel();
  });

  changeProvBtn.addEventListener('click', function () {
    if (!session) return;
    session.names.province = session.names.city = session.names.district = session.names.village = '';
    session.ids.provinceId = session.ids.cityId = session.ids.districtId = session.ids.villageId = '';
    session.level = 0;
    loadLevel();
  });

  searchInput.addEventListener('input', function () {
    if (session && session.items) renderListItems(session.items);
  });

  function cancelPicker() {
    dismissModal(true);
  }

  cancelBtn.addEventListener('click', cancelPicker);
  closeBtn.addEventListener('click', cancelPicker);
  modal.addEventListener('click', function (event) {
    if (event.target === modal) cancelPicker();
  });

  global.GigPv2LocationPicker = {
    apiUrl: API_URL,
    source: <?php echo json_encode(GIG_WILAYAH_V2_SOURCE_LABEL, JSON_UNESCAPED_UNICODE); ?>,
    foreignCountries: FOREIGN_COUNTRIES,
    formatDisplay: formatDisplay,
    isCompleteDomestic: isCompleteDomestic,
    isForeignLegacy: isForeignLegacy,
    resolveLocationType: resolveLocationType,
    validateDomestic: validateDomestic,
    validateLocation: validateLocation,
    syncRoot: syncRoot,
    fieldHtml: fieldHtml
  };
})(window);
</script>
    <?php
}

function gig_profile_v2_foreign_country_options_html(string $selected = ''): string
{
    if (!function_exists('gig_profile_v2_foreign_countries')) {
        require_once __DIR__ . '/profile-v2.php';
    }
    $html = '<option value="">Pilih Lokasi Negara</option>';
    foreach (gig_profile_v2_foreign_countries() as $country) {
        $safe = htmlspecialchars($country, ENT_QUOTES, 'UTF-8');
        $html .= '<option value="' . $safe . '"' . ($country === $selected ? ' selected' : '') . '>' . $safe . '</option>';
    }
    return $html;
}

function gig_profile_v2_location_field_html(string $elementId, bool $optional, bool $withFormNames = true): string
{
    gig_profile_v2_location_picker_assets();
    $reqMark = $optional ? '(opsional)' : '*';
    $placeholder = $optional ? 'Pilih lokasi (opsional)' : 'Pilih lokasi daerah';
    $nameAttr = static function (string $field) use ($withFormNames): string {
        return $withFormNames ? ' name="' . $field . '"' : '';
    };
    $caption = $optional
        ? 'Lokasi <span class="gig-pv2-opt">(opsional)</span>'
        : 'Lokasi <span style="color:#dc2626;">' . htmlspecialchars($reqMark, ENT_QUOTES, 'UTF-8') . '</span>';
    return '<div class="gig-pv2-loc-field" id="' . htmlspecialchars($elementId, ENT_QUOTES, 'UTF-8') . '" data-gig-loc-root>'
        . '<div class="gig-pv2-loc-type-wrap" data-gig-loc-type-wrap hidden>'
        . '<span class="gig-pv2-loc-type-title">Tipe Lokasi <span style="color:#dc2626;">*</span></span>'
        . '<div class="gig-pv2-loc-type-radios">'
        . '<label class="gig-pv2-loc-type-opt"><input type="radio" value="Dalam Negeri" data-gig-loc-type-radio /> Dalam Negeri</label>'
        . '<label class="gig-pv2-loc-type-opt"><input type="radio" value="Luar Negeri" data-gig-loc-type-radio /> Luar Negeri</label>'
        . '</div></div>'
        . '<label class="gig-pv2-loc-caption" data-gig-loc-caption">' . $caption . '</label>'
        . '<input type="hidden"' . $nameAttr('location_type') . ' value="Dalam Negeri" data-gig-loc="location_type" />'
        . '<input type="hidden"' . $nameAttr('province') . ' data-gig-loc="province" />'
        . '<input type="hidden"' . $nameAttr('city') . ' data-gig-loc="city" />'
        . '<input type="hidden"' . $nameAttr('district') . ' data-gig-loc="district" />'
        . '<input type="hidden"' . $nameAttr('village') . ' data-gig-loc="village" />'
        . '<input type="hidden"' . $nameAttr('country') . ' data-gig-loc="country" />'
        . '<input type="hidden"' . $nameAttr('foreign_city') . ' data-gig-loc="foreign_city" />'
        . '<div data-gig-loc-legacy hidden>'
        . '<div class="gig-pv2-loc-readonly" data-gig-loc-legacy-text"></div>'
        . '</div>'
        . '<div class="gig-pv2-loc-foreign" data-gig-loc-foreign hidden>'
        . '<select class="gig-pv2-loc-control" data-gig-loc-foreign-country aria-label="Lokasi">' . gig_profile_v2_foreign_country_options_html() . '</select>'
        . '</div>'
        . '<div data-gig-loc-picker>'
        . '<button type="button" class="gig-pv2-loc-trigger is-placeholder" data-gig-loc-trigger>'
        . '<span class="gig-pv2-loc-value" data-gig-loc-display>' . htmlspecialchars($placeholder, ENT_QUOTES, 'UTF-8') . '</span>'
        . '<span class="gig-pv2-loc-chevron" aria-hidden="true">&#8250;</span>'
        . '</button></div></div>';
}