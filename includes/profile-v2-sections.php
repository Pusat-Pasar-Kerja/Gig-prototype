<?php
/**
 * Kartu dan formulir delapan target Profil, mengikuti field Pop-up V2.
 * Diharapkan dipanggil dari profil.php dengan $profileV2 dan $pv2Msg.
 */
declare(strict_types=1);

if (!isset($profileV2) || !is_array($profileV2)) {
    return;
}

$pv2Ready = !empty($profileV2['ready']);
$pv2Msg = trim((string)($pv2Msg ?? ''));
$pv2Months = gig_profile_v2_months();
$pv2Kejuruan = gig_profile_v2_kejuruan();
require_once __DIR__ . '/profile-v2-location-picker.php';
require_once __DIR__ . '/profile-v2-education-rules.php';
gig_profile_v2_location_picker_assets();
gig_profile_v2_education_rules_assets();

$pv2Opt = static function (array $options, string $selected = ''): string {
    $html = '';
    foreach ($options as $option) {
        $html .= '<option value="' . htmlspecialchars($option, ENT_QUOTES, 'UTF-8') . '"'
            . ($selected === $option ? ' selected' : '') . '>'
            . htmlspecialchars($option, ENT_QUOTES, 'UTF-8') . '</option>';
    }
    return $html;
};

$pv2MonthSelect = static function (string $name) use ($pv2Months, $pv2Opt): string {
    return '<select class="pv2-control" name="' . $name . '" data-field="' . $name . '">'
        . '<option value="">Pilih bulan</option>' . $pv2Opt($pv2Months) . '</select>';
};

$pv2YearSelect = static function (string $name): string {
    $html = '<select class="pv2-control" name="' . $name . '" data-field="' . $name . '"><option value="">Pilih tahun</option>';
    for ($year = 2030; $year >= 1980; $year--) {
        $html .= '<option value="' . $year . '">' . $year . '</option>';
    }
    return $html . '</select>';
};

$pv2MonthYearField = static function (
    string $label,
    string $monthName,
    string $yearName,
    bool $yearAsSelect = false,
) use ($pv2MonthSelect, $pv2YearSelect): string {
    $yearNameEsc = htmlspecialchars($yearName, ENT_QUOTES, 'UTF-8');
    $yearControl = $yearAsSelect
      ? $pv2YearSelect($yearName)
      : '<input class="pv2-control pv2-period-year" type="number" min="1960" max="2035" name="'
        . $yearNameEsc . '" data-field="' . $yearNameEsc . '" placeholder="Tahun" inputmode="numeric" />';
    return '<div class="pv2-field pv2-field-period">'
        . '<label>' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</label>'
        . '<div class="pv2-period-pair">' . $pv2MonthSelect($monthName) . $yearControl . '</div>'
        . '</div>';
};

$pv2Json = static function (array $row): string {
    return htmlspecialchars(json_encode($row, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8');
};

$pv2PencilIcon = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"></path><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"></path></svg>';

$pv2LegacyEditableTargets = [
    'education', 'training', 'work_experience',
    'certification', 'achievement', 'language',
];

$pv2Actions = static function (string $target, array $row) use ($pv2Json, $pv2PencilIcon, $pv2LegacyEditableTargets): string {
    $id = (int)($row['id'] ?? 0);
    $legacyKey = trim((string)($row['legacy_key'] ?? ''));
    $canCompleteLegacy = false;
    if ($id <= 0) {
        if ($legacyKey !== '' && in_array($target, $pv2LegacyEditableTargets, true)) {
            $canCompleteLegacy = true;
        } elseif (!empty($row['needs_completion']) && in_array($target, ['certification', 'achievement', 'language'], true)) {
            $canCompleteLegacy = true;
        } elseif ($target === 'language' && trim((string)($row['language_name'] ?? '')) !== '') {
            $canCompleteLegacy = true;
        } elseif ($target === 'certification' && trim((string)($row['program_name'] ?? '')) !== '') {
            $canCompleteLegacy = true;
        } elseif ($target === 'achievement' && trim((string)($row['title_name'] ?? '')) !== '') {
            $canCompleteLegacy = true;
        }
    }
    if ($id <= 0 && !$canCompleteLegacy) {
        return '';
    }
    $label = !empty($row['needs_completion']) ? 'Lengkapi data' : 'Ubah data';
    $payload = $row;
    $payload['target_key'] = $target;
    $title = htmlspecialchars($label, ENT_QUOTES, 'UTF-8');
    return '<button type="button" class="btn-edit-item pv2-card-edit" data-pv2-target="'
        . htmlspecialchars($target, ENT_QUOTES, 'UTF-8') . '" data-pv2-edit="' . $pv2Json($payload) . '"'
        . ' title="' . $title . '" aria-label="' . $title . '">' . $pv2PencilIcon . '</button>';
};

$pv2Add = static function (string $target, string $label): string {
    return '<button type="button" class="btn-add-exp" data-pv2-add="' . htmlspecialchars($target, ENT_QUOTES, 'UTF-8') . '" aria-label="' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '">'
        . '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>'
        . '</button>';
};

$pv2Empty = static function (string $title, string $text): void {
    echo '<div class="empty-state"><img src="assets/profile-empty-sertifikasi.png" alt="" class="empty-state-img" />'
        . '<h4 class="empty-state-title">' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</h4>'
        . '<p class="empty-state-sub">' . htmlspecialchars($text, ENT_QUOTES, 'UTF-8') . '</p></div>';
};

$pv2Pending = $profileV2['pending_legacy'] ?? [];
$pv2Period = static function (array $row): string {
    $start = trim((string)($row['start_month'] ?? '') . ' ' . (string)($row['start_year'] ?? ''));
    if (!empty($row['is_current'])) {
        $end = 'Sekarang';
    } else {
        $end = trim((string)($row['end_month'] ?? '') . ' ' . (string)($row['end_year'] ?? ''));
    }
    $text = trim($start . ($start !== '' && $end !== '' ? ' - ' : '') . $end);
    if ($text === '') {
        return '';
    }
    return '<div class="exp-period">' . htmlspecialchars($text, ENT_QUOTES, 'UTF-8') . '</div>';
};

$pv2Gap = static function (array $row): void {
    if (empty($row['needs_completion'])) {
        return;
    }
    $note = trim((string)($row['completion_note'] ?? ''));
    if ($note === '') {
        return;
    }
    echo '<p class="pv2-legacy-note">' . htmlspecialchars($note, ENT_QUOTES, 'UTF-8') . '</p>';
};

$pv2Note = static function (string $target) use ($pv2Pending): void {
    $items = $pv2Pending[$target] ?? [];
    if ($items === []) {
        return;
    }
    echo '<p class="pv2-legacy-note">Data tersimpan belum memenuhi field wajib formulir, jadi target ini belum dihitung lengkap: '
        . htmlspecialchars(implode('; ', $items), ENT_QUOTES, 'UTF-8') . '.</p>';
};

$pv2Doc = static function (array $row): string {
    $name = trim((string)($row['document_name'] ?? ''));
    if ($name === '') {
        return '';
    }
    $path = trim((string)($row['document_path'] ?? ''));
    $label = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
    if (preg_match('#^uploads/profile-v2/\\d+/\\d+-[a-f0-9]+\\.(pdf|jpg|png)$#', $path)) {
        return '<a class="attachment-box" href="' . htmlspecialchars($path, ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="noopener">'
            . '<img src="assets/profile-doc-icon.png" alt="" /><span>' . $label . '</span></a>';
    }
    return '<div class="attachment-box"><img src="assets/profile-doc-icon.png" alt="" /><span>' . $label . '</span></div>';
};
?>
<style>
  .pv2-record-card { position: relative; padding-right: 40px; }
  .pv2-card-edit { position: absolute; top: 0; right: 0; z-index: 2; width: 36px; height: 36px; margin: -6px -6px 0 0; padding: 0; color: #475569; transition: background-color 0.15s ease, color 0.15s ease; }
  .pv2-card-edit:hover,
  .pv2-card-edit:focus-visible { background-color: #f1f5f9; color: #0f172a; outline: none; box-shadow: 0 0 0 2px #dbeafe; }
  .skill-pill.pv2-skill-card { position: relative; padding-right: 30px; min-height: 28px; height: auto; padding-top: 4px; padding-bottom: 4px; }
  .skill-pill .pv2-card-edit { top: 50%; right: 2px; margin: 0; transform: translateY(-50%); width: 28px; height: 28px; }
  .language-item.pv2-record-card { position: relative; padding-right: 44px; min-height: 36px; }
  .language-item.pv2-record-card > .language-info { flex: 1; min-width: 0; padding-right: 4px; }
  .pv2-delete-zone { margin-top: 20px; padding-top: 16px; border-top: 1px solid #fee2e2; }
  .pv2-delete-zone[hidden] { display: none !important; }
  .pv2-delete-hint { margin: 0 0 10px; font-size: 0.8rem; color: #64748b; }
  .pv2-delete-btn { width: 100%; border: 1px solid #fecaca; background: #fff; color: #b42318; border-radius: 10px; padding: 11px 14px; font-weight: 700; font-size: 0.88rem; cursor: pointer; }
  .pv2-delete-btn:hover { background: #fef2f2; border-color: #fca5a5; }
  .pv2-banner { margin: 0 0 16px; padding: 12px 14px; border-radius: 12px; background: #eff6ff; color: #1e3a8a; font-size: 0.86rem; }
  .pv2-flash { margin: 0 0 16px; padding: 12px 14px; border-radius: 12px; background: #ecfdf3; color: #166534; font-size: 0.86rem; }
  .pv2-backdrop { position: fixed; inset: 0; background: rgba(15, 23, 42, 0.45); z-index: 1200; display: none; align-items: flex-start; justify-content: center; padding: 32px 16px; overflow: auto; }
  .pv2-backdrop.is-open { display: flex; }
  .pv2-dialog { width: min(640px, 100%); background: #fff; border-radius: 16px; padding: 20px; box-shadow: 0 20px 50px rgba(15, 23, 42, 0.2); }
  .pv2-dialog h3 { margin: 0 0 6px; font-size: 1.05rem; }
  .pv2-dialog p { margin: 0 0 14px; color: #64748b; font-size: 0.84rem; }
  .pv2-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
  .pv2-field { display: flex; flex-direction: column; gap: 6px; margin-bottom: 12px; }
  .pv2-field-period .pv2-period-pair { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 10px; align-items: stretch; width: 100%; }
  .pv2-field-period .pv2-period-pair .pv2-control { width: 100%; min-width: 0; margin: 0; box-sizing: border-box; }
  .pv2-field-period .pv2-period-year { -moz-appearance: textfield; }
  .pv2-field-period .pv2-period-year::-webkit-outer-spin-button,
  .pv2-field-period .pv2-period-year::-webkit-inner-spin-button { margin: 0; -webkit-appearance: none; }
  .pv2-field.full { grid-column: 1 / -1; }
  .pv2-field label { font-size: 0.78rem; font-weight: 700; color: #0f172a; }
  .pv2-control, .pv2-dialog textarea { width: 100%; border: 1px solid #cbd5e1; border-radius: 10px; padding: 10px 12px; font: inherit; }
  .pv2-dialog textarea { min-height: 84px; }
  .pv2-actions-row { display: flex; justify-content: flex-end; gap: 8px; margin-top: 8px; }
  .pv2-primary, .pv2-ghost { border-radius: 10px; padding: 10px 14px; font-weight: 700; cursor: pointer; }
  .pv2-primary { border: 0; background: #1657c1; color: #fff; }
  .pv2-ghost { border: 1px solid #cbd5e1; background: #fff; }
  .pv2-check { display: flex; align-items: center; gap: 8px; font-size: 0.84rem; font-weight: 700; margin-bottom: 12px; }
  .pv2-doc-attached-label { margin: 0 0 8px; font-size: 0.76rem; font-weight: 600; color: #64748b; }
  .pv2-doc-row {
    display: flex; align-items: center; justify-content: space-between; gap: 10px;
    padding: 10px 12px; margin-bottom: 8px; border: 1px solid #cbd5e1; border-radius: 10px;
    background: #fff; min-height: 44px; box-sizing: border-box;
  }
  .pv2-doc-row-name {
    flex: 1; min-width: 0; font-size: 0.82rem; font-weight: 600; color: #0f172a;
    overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
  }
  .pv2-doc-row-actions { display: inline-flex; align-items: center; gap: 6px; flex-shrink: 0; }
  .pv2-doc-icon-btn {
    border: none; background: transparent; width: 32px; height: 32px; border-radius: 8px;
    display: inline-flex; align-items: center; justify-content: center; cursor: pointer;
    color: #475569; padding: 0;
  }
  .pv2-doc-icon-btn:hover { background: #f1f5f9; color: #0f172a; }
  .pv2-doc-icon-btn.danger:hover { background: #fef2f2; color: #b42318; }
  .pv2-doc-drop {
    display: flex; align-items: center; justify-content: space-between; gap: 10px;
    padding: 10px 12px; border: 1.5px dashed #cbd5e1; border-radius: 10px;
    background: #fff; cursor: pointer; margin-top: 0;
  }
  .pv2-doc-drop:hover { border-color: #1657c1; background: #f8fbff; }
  .pv2-doc-drop-text { font-size: 0.82rem; color: #64748b; flex: 1; min-width: 0; }
  .pv2-doc-upload-chip {
    border: 1px solid #cbd5e1; border-radius: 8px; padding: 6px 12px;
    font-size: 0.78rem; font-weight: 700; color: #334155; background: #fff;
  }
  .pv2-marital-value { display: inline-flex; align-items: center; gap: 6px; flex-wrap: wrap; }
  .pv2-inline-edit { width: 32px; height: 32px; margin: 0 0 0 4px; padding: 0; color: #475569; }
  .pv2-legacy-note { margin: 0 0 12px; padding: 10px 12px; border-radius: 10px; background: #fff7ed; color: #9a3412; font-size: 0.82rem; }
  @media (max-width: 720px) { .pv2-grid { grid-template-columns: 1fr; } }
</style>

<?php if (!$pv2Ready): ?>
  <div class="pv2-banner">Penyimpanan terstruktur delapan formulir profil belum aktif di database. Tampilan di bawah memakai data kolom profil yang sudah ada. Tambah, ubah, dan hapus akan menyimpan data setelah migrasi manual dijalankan.</div>
<?php endif; ?>
<?php if ($pv2Msg !== ''): ?>
  <div class="pv2-flash"><?php echo htmlspecialchars($pv2Msg, ENT_QUOTES, 'UTF-8'); ?></div>
<?php endif; ?>

<section class="<?php echo empty($profileV2['experiences']) ? 'certification-card' : 'experience-card'; ?>" data-profile-field="work_experience">
  <div class="experience-header">
    <h3 class="experience-title">Pengalaman Kerja</h3>
    <?php echo $pv2Add('work_experience', 'Tambah Pengalaman Kerja'); ?>
  </div>
  <?php $pv2Note('work_experience'); ?>
  <?php if (empty($profileV2['experiences'])): ?>
    <?php if (empty($pv2Pending['work_experience'])) { $pv2Empty('Tidak ada pengalaman kerja', 'Tambahkan pengalaman kerja dari halaman profil ini.'); } ?>
  <?php else: ?>
    <ul class="experience-list">
      <?php foreach ($profileV2['experiences'] as $row): ?>
        <li class="experience-item">
          <div class="exp-content pv2-record-card">
            <?php echo $pv2Actions('work_experience', $row); ?>
            <div class="exp-role-row">
              <span class="exp-role"><?php echo htmlspecialchars((string)($row['job_title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <div class="exp-company"><?php echo htmlspecialchars((string)($row['company_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
            <?php if (!empty($row['work_type'])): ?><div class="exp-period"><?php echo htmlspecialchars((string)$row['work_type'], ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
            <?php echo $pv2Period($row); ?>
            <?php if (!empty($row['location_display'])): ?><div class="exp-location"><?php echo htmlspecialchars((string)$row['location_display'], ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
            <?php if (!empty($row['description'])): ?><div class="exp-summary"><?php echo htmlspecialchars((string)$row['description'], ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
            <?php echo $pv2Doc($row); ?>
            <?php $pv2Gap($row); ?>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>

<div class="section-spacer"></div>

<section class="<?php echo empty($profileV2['trainings']) ? 'certification-card' : 'section-card'; ?>" data-profile-field="training">
  <div class="experience-header">
    <h3 class="experience-title">Pelatihan</h3>
    <?php echo $pv2Add('training', 'Tambah Pelatihan'); ?>
  </div>
  <?php $pv2Note('training'); ?>
  <?php if (empty($profileV2['trainings'])): ?>
    <?php if (empty($pv2Pending['training'])) { $pv2Empty('Tidak ada data pelatihan', 'Tambahkan pelatihan dari halaman profil ini.'); } ?>
  <?php else: ?>
    <ul class="experience-list">
      <?php foreach ($profileV2['trainings'] as $row): ?>
        <li class="section-item">
          <div class="exp-content pv2-record-card">
            <?php echo $pv2Actions('training', $row); ?>
            <div class="exp-role-row">
              <span class="exp-role"><?php echo htmlspecialchars((string)($row['program_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <div class="training-provider"><?php echo htmlspecialchars((string)($row['issuer_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
            <?php echo $pv2Period($row); ?>
            <?php if (!empty($row['kejuruan'])): ?><div class="training-category"><?php echo htmlspecialchars((string)$row['kejuruan'] . (!empty($row['sub_kejuruan']) ? ' / ' . $row['sub_kejuruan'] : ''), ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
            <?php if (!empty($row['location_display'])): ?><div class="exp-location"><?php echo htmlspecialchars((string)$row['location_display'], ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
            <?php if (!empty($row['description'])): ?><p class="training-desc"><?php echo htmlspecialchars((string)$row['description'], ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?>
            <?php echo $pv2Doc($row); ?>
            <?php $pv2Gap($row); ?>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>

<div class="section-spacer"></div>

<section class="<?php echo empty($profileV2['educations']) ? 'certification-card' : 'section-card'; ?>" data-profile-field="education">
  <div class="experience-header">
    <h3 class="experience-title">Pendidikan</h3>
    <?php echo $pv2Add('education', 'Tambah Pendidikan'); ?>
  </div>
  <?php $pv2Note('education'); ?>
  <?php if (empty($profileV2['educations'])): ?>
    <?php if (empty($pv2Pending['education'])) { $pv2Empty('Tidak ada data pendidikan', 'Tambahkan riwayat pendidikan dari halaman profil ini.'); } ?>
  <?php else: ?>
    <ul class="experience-list">
      <?php foreach ($profileV2['educations'] as $row): ?>
        <li class="section-item">
          <div class="exp-content pv2-record-card">
            <?php echo $pv2Actions('education', $row); ?>
            <div class="exp-role-row">
              <span class="exp-role"><?php echo htmlspecialchars((string)($row['school_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <div class="edu-degree"><?php echo htmlspecialchars(trim((string)($row['edu_level'] ?? '') . ' ' . (string)($row['major_name'] ?? '')), ENT_QUOTES, 'UTF-8'); ?><?php if (!empty($row['gpa'])): ?> · <?php echo htmlspecialchars(gig_profile_v2_education_gpa_display_label((string)($row['edu_level'] ?? '')), ENT_QUOTES, 'UTF-8'); ?> <?php echo htmlspecialchars((string)$row['gpa'], ENT_QUOTES, 'UTF-8'); ?><?php endif; ?></div>
            <?php if (!empty($row['start_year'])): ?><div class="edu-period"><?php echo htmlspecialchars((string)$row['start_year'] . ' - ' . (string)($row['end_year'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
            <?php if (!empty($row['location_display'])): ?><div class="edu-location"><?php echo htmlspecialchars((string)$row['location_display'], ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
            <?php if (!empty($row['description'])): ?><p class="training-desc"><?php echo htmlspecialchars((string)$row['description'], ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?>
            <?php if (!empty($row['activities'])): ?><p class="training-desc"><?php echo htmlspecialchars((string)$row['activities'], ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?>
            <?php echo $pv2Doc($row); ?>
            <?php $pv2Gap($row); ?>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>

<div class="section-spacer"></div>

<section class="<?php echo empty($profileV2['certifications']) ? 'certification-card' : 'section-card'; ?>" data-profile-field="certification">
  <div class="experience-header">
    <h3 class="experience-title">Sertifikasi</h3>
    <?php echo $pv2Add('certification', 'Tambah Sertifikasi'); ?>
  </div>
  <?php $pv2Note('certification'); ?>
  <?php if (empty($profileV2['certifications'])): ?>
    <?php if (empty($pv2Pending['certification'])) { $pv2Empty('Tidak ada sertifikasi', 'Tambahkan sertifikasi dari halaman profil ini.'); } ?>
  <?php else: ?>
    <ul class="experience-list">
      <?php foreach ($profileV2['certifications'] as $row): ?>
        <li class="section-item">
          <div class="exp-content pv2-record-card">
            <?php echo $pv2Actions('certification', $row); ?>
            <div class="exp-role-row">
              <span class="exp-role"><?php echo htmlspecialchars((string)($row['program_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <div class="training-provider"><?php echo htmlspecialchars((string)($row['issuer_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
            <?php if (!empty($row['score_value'])): ?><div class="exp-period">Nilai <?php echo htmlspecialchars((string)$row['score_value'], ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
            <?php if (!empty($row['issue_year'])): ?><div class="exp-period">Dikeluarkan <?php echo htmlspecialchars(trim((string)($row['issue_month'] ?? '') . ' ' . (string)$row['issue_year']), ENT_QUOTES, 'UTF-8'); ?><?php if (!empty($row['expiry_year'])): ?>, berlaku sampai <?php echo htmlspecialchars(trim((string)($row['expiry_month'] ?? '') . ' ' . (string)$row['expiry_year']), ENT_QUOTES, 'UTF-8'); ?><?php endif; ?></div><?php endif; ?>
            <?php echo $pv2Doc($row); ?>
            <?php $pv2Gap($row); ?>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>

<div class="section-spacer"></div>

<section class="<?php echo empty($profileV2['achievements']) ? 'certification-card' : 'section-card'; ?>" data-profile-field="achievement">
  <div class="experience-header">
    <h3 class="experience-title">Pencapaian</h3>
    <?php echo $pv2Add('achievement', 'Tambah Pencapaian'); ?>
  </div>
  <?php $pv2Note('achievement'); ?>
  <?php if (empty($profileV2['achievements'])): ?>
    <?php if (empty($pv2Pending['achievement'])) { $pv2Empty('Tidak ada pencapaian', 'Tambahkan pencapaian dari halaman profil ini.'); } ?>
  <?php else: ?>
    <ul class="experience-list">
      <?php foreach ($profileV2['achievements'] as $row): ?>
        <li class="section-item">
          <div class="exp-content pv2-record-card">
            <?php echo $pv2Actions('achievement', $row); ?>
            <div class="exp-role-row">
              <span class="exp-role"><?php echo htmlspecialchars((string)($row['title_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <div class="training-provider"><?php echo htmlspecialchars((string)($row['issuer_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
            <?php if (!empty($row['issue_year'])): ?><div class="exp-period"><?php echo htmlspecialchars(trim((string)($row['issue_month'] ?? '') . ' ' . (string)$row['issue_year']), ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
            <?php if (!empty($row['description'])): ?><p class="training-desc"><?php echo htmlspecialchars((string)$row['description'], ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?>
            <?php echo $pv2Doc($row); ?>
            <?php $pv2Gap($row); ?>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>

<div class="section-spacer"></div>

<section class="<?php echo empty($profileV2['skills']) ? 'certification-card' : 'skills-card'; ?>" data-profile-field="skills">
  <div class="experience-header">
    <h3 class="experience-title">Keahlian</h3>
    <?php echo $pv2Add('skills', 'Tambah Keahlian'); ?>
  </div>
  <?php $pv2Note('skills'); ?>
  <?php if (empty($profileV2['skills'])): ?>
    <?php if (empty($pv2Pending['skills'])) { $pv2Empty('Tidak ada data keahlian', 'Tambahkan keahlian dari halaman profil ini.'); } ?>
  <?php else: ?>
    <div class="skills-list">
      <?php foreach ($profileV2['skills'] as $row): ?>
        <div class="skill-pill pv2-skill-card"><?php echo htmlspecialchars((string)($row['skill_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?><?php echo $pv2Actions('skills', $row); ?></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<div class="section-spacer"></div>

<section class="language-card" data-profile-field="language">
  <div class="experience-header">
    <h3 class="experience-title">Bahasa</h3>
    <?php echo $pv2Add('language', 'Tambah Bahasa'); ?>
  </div>
  <?php $pv2Note('language'); ?>
  <?php if (empty($profileV2['languages'])): ?>
    <?php if (empty($pv2Pending['language'])) { $pv2Empty('Tidak ada data bahasa', 'Tambahkan bahasa dan tingkat kemahiran dari halaman profil ini.'); } ?>
  <?php else: ?>
    <ul class="language-list">
      <?php foreach ($profileV2['languages'] as $row): ?>
        <li class="language-item pv2-record-card">
          <?php echo $pv2Actions('language', $row); ?>
          <div class="language-info">
            <div class="language-name"><?php echo htmlspecialchars((string)($row['language_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
            <div class="language-level"><?php echo htmlspecialchars(gig_profile_v2_language_level_display((string)($row['language_level'] ?? '')), ENT_QUOTES, 'UTF-8'); ?></div>
            <?php $pv2Gap($row); ?>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>

<div class="pv2-backdrop" id="pv2Backdrop">
  <div class="pv2-dialog" role="dialog" aria-modal="true" aria-labelledby="pv2Title">
    <h3 id="pv2Title">Data profil</h3>
    <p id="pv2Hint">Field mengikuti formulir pelengkapan profil SIAPKerja. Riwayat lama yang dilengkapi disimpan pada data yang sama.</p>
    <form method="post" enctype="multipart/form-data" id="pv2Form">
      <input type="hidden" name="profile_v2_action" value="save" />
      <input type="hidden" name="target_key" id="pv2Target" value="" />
      <input type="hidden" name="entry_id" id="pv2EntryId" value="0" />
      <input type="hidden" name="legacy_key" id="pv2LegacyKey" value="" />
      <input type="hidden" name="legacy_origin" id="pv2LegacyOrigin" value="" />

      <div data-pv2-panel="marital_status" hidden>
        <div class="pv2-field"><label>Status perkawinan</label>
          <select class="pv2-control" name="marital_value" data-field="marital_value"><option value="">-- Pilih Jawaban --</option><?php echo $pv2Opt(gig_profile_v2_marital_options()); ?></select>
        </div>
      </div>
      <div data-pv2-panel="skills" hidden>
        <div class="pv2-field"><label>Keahlian</label><input class="pv2-control" name="skill_name" data-field="skill_name" list="pv2SkillList" placeholder="Contoh: teliti, Figma, UI/UX" /></div>
      </div>
      <div data-pv2-panel="language" hidden>
        <div class="pv2-field"><label>Bahasa</label><input class="pv2-control" name="language_name" data-field="language_name" list="pv2LanguageList" placeholder="Cari nama bahasa (mis. Inggris, Mandarin)" /></div>
        <div class="pv2-field"><label>Tingkat kemahiran</label>
          <select class="pv2-control" name="language_level" data-field="language_level"><option value="">-- Pilih Tingkat Kemahiran --</option><?php echo $pv2Opt(gig_profile_v2_language_levels()); ?></select>
        </div>
      </div>
      <div data-pv2-panel="education" hidden>
        <div class="pv2-field"><label>Tingkat pendidikan</label>
          <select class="pv2-control" name="edu_level" data-field="edu_level" id="pv2EduLevel"><option value="">-- Pilih Tingkat Pendidikan --</option><?php echo $pv2Opt(gig_profile_v2_education_levels()); ?></select>
        </div>
        <div class="pv2-field" data-pv2-edu-wrap="school"><label>Sekolah atau universitas</label><input class="pv2-control" name="school_name" data-field="school_name" list="pv2SchoolList" /></div>
        <div class="pv2-grid">
          <div class="pv2-field" data-pv2-edu-wrap="major"><label>Bidang studi (opsional)</label><input class="pv2-control" name="major_name" data-field="major_name" list="pv2MajorList" /></div>
          <div class="pv2-field" data-pv2-edu-wrap="gpa"><label>Nilai (opsional)</label><input class="pv2-control" name="gpa" data-field="gpa" inputmode="decimal" placeholder="Tambahkan, apabila desimal" /></div>
        </div>
        <div class="pv2-grid">
          <div class="pv2-field" data-pv2-edu-wrap="start_year"><label>Tahun mulai</label><input class="pv2-control" type="number" min="1960" max="2035" name="start_year" data-field="start_year" inputmode="numeric" placeholder="Masukan tahun mulai" /></div>
          <div class="pv2-field" data-pv2-edu-wrap="end_year"><label>Tahun selesai atau perkiraan</label><input class="pv2-control" type="number" min="1960" max="2040" name="end_year" data-field="end_year" inputmode="numeric" placeholder="Masukan tahun selesai" /></div>
        </div>
      </div>
      <div data-pv2-panel="work_experience" hidden>
        <div class="pv2-field"><label>Pekerjaan</label><input class="pv2-control" name="job_title" data-field="job_title" /></div>
        <div class="pv2-field"><label>Nama perusahaan</label><input class="pv2-control" name="company_name" data-field="company_name" /></div>
        <div class="pv2-field"><label>Tipe pekerjaan</label>
          <select class="pv2-control" name="work_type" data-field="work_type"><option value="">Pilih tipe pekerjaan</option><?php echo $pv2Opt(gig_profile_v2_work_types()); ?></select>
        </div>
      </div>
      <div data-pv2-panel="training" hidden>
        <div class="pv2-field"><label>Lembaga pelatihan</label><input class="pv2-control" name="issuer_name" data-field="issuer_name" /></div>
        <div class="pv2-field"><label>Program pelatihan</label><input class="pv2-control" name="program_name" data-field="program_name" /></div>
        <div class="pv2-field"><label>Kejuruan <span style="color:#64748b;font-weight:600;">Data contoh, menunggu referensi resmi</span></label>
          <select class="pv2-control" name="kejuruan" id="pv2Kejuruan" data-field="kejuruan"><option value="">-- Pilih Kejuruan --</option><?php echo $pv2Opt(array_keys($pv2Kejuruan)); ?></select>
        </div>
        <div class="pv2-field"><label>Sub kejuruan</label>
          <select class="pv2-control" name="sub_kejuruan" id="pv2SubKejuruan" data-field="sub_kejuruan"><option value="">-- Pilih Sub Kejuruan --</option></select>
        </div>
        <?php echo $pv2MonthYearField('Tanggal mulai', 'start_month', 'start_year'); ?>
        <?php echo $pv2MonthYearField('Tanggal berakhir', 'end_month', 'end_year'); ?>
      </div>
      <div data-pv2-panel="certification" hidden>
        <div class="pv2-field"><label>Program sertifikasi</label><input class="pv2-control" name="program_name" data-field="program_name" /></div>
        <div class="pv2-field"><label>Lembaga sertifikasi</label><input class="pv2-control" name="issuer_name" data-field="issuer_name" /></div>
        <div class="pv2-field"><label>Nilai (opsional)</label><input class="pv2-control" name="score_value" data-field="score_value" inputmode="decimal" /></div>
        <?php echo $pv2MonthYearField('Tanggal dikeluarkan', 'issue_month', 'issue_year'); ?>
        <?php echo $pv2MonthYearField('Tanggal berakhir (opsional)', 'expiry_month', 'expiry_year'); ?>
      </div>
      <div data-pv2-panel="achievement" hidden>
        <div class="pv2-field"><label>Nama pencapaian</label><input class="pv2-control" name="title_name" data-field="title_name" /></div>
        <div class="pv2-field"><label>Penerbit/penyelenggara</label><input class="pv2-control" name="issuer_name" data-field="issuer_name" /></div>
        <?php echo $pv2MonthYearField('Tanggal pencapaian', 'issue_month', 'issue_year', true); ?>
      </div>

      <div data-pv2-panel="location" hidden>
        <p id="pv2LocHint" style="margin:0 0 8px;color:#64748b;font-size:0.82rem;font-weight:600;">Wilayah administratif Indonesia (Kemendagri) — pilih bertingkat dalam satu field.</p>
        <div id="pv2LocFieldWrap"><?php echo gig_profile_v2_location_field_html('pv2LocFieldRoot', true, true); ?></div>
        <div id="pv2WorkDatesWrap" hidden>
          <div class="pv2-grid" style="margin-top:14px;">
            <div class="pv2-field"><label>Tanggal mulai</label><?php echo $pv2MonthSelect('start_month'); ?><input class="pv2-control" type="number" min="1960" max="2035" name="start_year" data-field="start_year" placeholder="Tahun" /></div>
            <div class="pv2-field" id="pv2WorkEnd"><label>Tanggal berakhir</label><?php echo $pv2MonthSelect('end_month'); ?><input class="pv2-control" type="number" min="1960" max="2035" name="end_year" data-field="end_year" placeholder="Tahun" /></div>
          </div>
          <label class="pv2-check"><input type="checkbox" name="is_current" value="1" data-field="is_current" /> Masih bekerja hingga sekarang</label>
        </div>
      </div>
      <datalist id="pv2LanguageList">
        <?php foreach (['Bahasa Indonesia', 'English (Bahasa Inggris)', 'Mandarin (Bahasa Mandarin)', 'Bahasa Jepang', 'Bahasa Korea', 'Bahasa Arab', 'Bahasa Jerman', 'Bahasa Prancis', 'Bahasa Jawa', 'Bahasa Sunda'] as $pv2Lang): ?>
          <option value="<?php echo htmlspecialchars($pv2Lang, ENT_QUOTES, 'UTF-8'); ?>"></option>
        <?php endforeach; ?>
      </datalist>
      <datalist id="pv2SkillList">
        <?php foreach (['UI/UX Design', 'Figma', 'Design System', 'Usability Testing', 'Wireframing', 'HTML/CSS', 'JavaScript', 'PHP', 'SQL', 'Teliti', 'Komunikasi Publik', 'Manajemen Proyek'] as $pv2Skill): ?>
          <option value="<?php echo htmlspecialchars($pv2Skill, ENT_QUOTES, 'UTF-8'); ?>"></option>
        <?php endforeach; ?>
      </datalist>
      <datalist id="pv2SchoolList">
        <?php foreach (['Universitas Bung Karno', 'Universitas Indonesia', 'Institut Teknologi Bandung', 'Universitas Gadjah Mada', 'Universitas Airlangga', 'Politeknik Negeri Jakarta', 'Universitas Bina Nusantara', 'SMK Negeri 1 Jakarta'] as $pv2School): ?>
          <option value="<?php echo htmlspecialchars($pv2School, ENT_QUOTES, 'UTF-8'); ?>"></option>
        <?php endforeach; ?>
      </datalist>
      <datalist id="pv2MajorList">
        <?php foreach (['Sistem Informasi', 'Ilmu Komputer', 'Teknik Informatika', 'Desain Komunikasi Visual', 'Manajemen', 'Akuntansi', 'Ilmu Komunikasi', 'Rekayasa Perangkat Lunak'] as $pv2Major): ?>
          <option value="<?php echo htmlspecialchars($pv2Major, ENT_QUOTES, 'UTF-8'); ?>"></option>
        <?php endforeach; ?>
      </datalist>
      <div data-pv2-panel="notes" hidden>
        <div class="pv2-field" data-pv2-only="education work_experience training achievement"><label>Deskripsi (opsional)</label><textarea name="description" data-field="description"></textarea></div>
        <div class="pv2-field" data-pv2-only="education"><label>Aktivitas dan kegiatan sosial (opsional)</label><textarea name="activities" data-field="activities"></textarea></div>
        <div class="pv2-field pv2-doc-field" id="pv2DocField">
          <label id="pv2FileLabel">Dokumen (opsional, maks. 5 MB)</label>
          <p class="pv2-doc-attached-label" id="pv2DocAttachedLabel" hidden>Dokumen-dokumen yang sudah terlampir</p>
          <div id="pv2DocList"></div>
          <label class="pv2-doc-drop" for="pv2File" id="pv2DocDrop">
            <span class="pv2-doc-drop-text">Klik untuk meng-upload file kesini</span>
            <span class="pv2-doc-upload-chip">Upload</span>
          </label>
          <input type="file" name="document" id="pv2File" hidden />
          <input type="hidden" name="remove_document" id="pv2RemoveDocument" value="" />
          <p id="pv2DocHint"></p>
        </div>
      </div>
      <div class="pv2-actions-row">
        <button type="button" class="pv2-ghost" id="pv2Cancel">Batal</button>
        <button type="submit" class="pv2-primary">Simpan</button>
      </div>
    </form>
    <div class="pv2-delete-zone" id="pv2DeleteZone" hidden>
      <p class="pv2-delete-hint" id="pv2DeleteHint">Menghapus riwayat akan memperbarui profil dan kelengkapan Progressive Profiling.</p>
      <form method="post" id="pv2DeleteForm">
        <input type="hidden" name="profile_v2_action" value="delete" />
        <input type="hidden" name="target_key" id="pv2DeleteTarget" value="" />
        <input type="hidden" name="entry_id" id="pv2DeleteEntryId" value="0" />
        <button type="button" class="pv2-delete-btn" id="pv2DeleteBtn">Hapus Data</button>
      </form>
    </div>
  </div>
</div>
<script>
(function () {
  var pv2LangLevelLegacy = <?php echo json_encode(gig_profile_v2_language_level_legacy_aliases(), JSON_UNESCAPED_UNICODE); ?>;
  var kejuruan = <?php echo json_encode($pv2Kejuruan, JSON_UNESCAPED_UNICODE); ?>;
  function escHtml(value) {
    return String(value).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/"/g, '&quot;');
  }
  function optionHtml(items, selected) {
    return '<option value="">-- Pilih --</option>' + (items || []).map(function (item) {
      var safe = escHtml(item);
      return '<option value="' + safe + '"' + (item === selected ? ' selected' : '') + '>' + safe + '</option>';
    }).join('');
  }
  var pv2LocState = {};
  function readLocFromRow(row) {
    row = row || {};
    var base = {
      location_type: row.location_type || '',
      province: row.province || '',
      city: row.city || '',
      district: row.district || '',
      village: row.village || '',
      country: row.country || '',
      foreign_city: row.foreign_city || '',
      location_display: row.location_display || ''
    };
    if (window.GigPv2LocationPicker && typeof GigPv2LocationPicker.resolveLocationType === 'function') {
      var resolved = GigPv2LocationPicker.resolveLocationType(base);
      base.location_type = resolved || 'Dalam Negeri';
    } else {
      base.location_type = row.location_type || 'Dalam Negeri';
    }
    return base;
  }
  function refreshLocation(row, target) {
    pv2LocState = readLocFromRow(row);
    var locHint = document.getElementById('pv2LocHint');
    var showLocType = target === 'work_experience' || target === 'education' || target === 'training';
    if (locHint) {
      locHint.textContent = showLocType
        ? 'Pilih tipe lokasi, lalu lengkapi wilayah Indonesia atau negara untuk lokasi luar negeri.'
        : 'Wilayah administratif Indonesia (Kemendagri) — pilih bertingkat dalam satu field.';
    }
    var locRoot = document.getElementById('pv2LocFieldRoot');
    if (!locRoot || !window.GigPv2LocationPicker) return;
    var optional = target === 'education';
    GigPv2LocationPicker.syncRoot(
      locRoot,
      function () { return pv2LocState; },
      function (next) { pv2LocState = next; },
      {
        optional: optional,
        showLocationType: showLocType,
        onChange: function (next) { pv2LocState = next; }
      }
    );
  }
  var backdrop = document.getElementById('pv2Backdrop');
  var form = document.getElementById('pv2Form');
  var targetInput = document.getElementById('pv2Target');
  var entryInput = document.getElementById('pv2EntryId');
  var legacyInput = document.getElementById('pv2LegacyKey');
  var originInput = document.getElementById('pv2LegacyOrigin');
  var title = document.getElementById('pv2Title');
  var hint = document.getElementById('pv2Hint');
  var labels = {
    marital_status: 'Status Perkawinan',
    skills: 'Keahlian',
    language: 'Bahasa',
    education: 'Pendidikan',
    training: 'Pelatihan',
    certification: 'Sertifikasi',
    achievement: 'Pencapaian',
    work_experience: 'Pengalaman Kerja'
  };
  function panelsFor(target) {
    var names = [target];
    if (target === 'education' || target === 'training' || target === 'work_experience') names.push('location', 'notes');
    if (target === 'certification' || target === 'achievement') names.push('notes');
    return names;
  }
  var pv2DocIconDownload = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>';
  var pv2DocIconClose = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>';
  var pv2DocState = { stored: null, removeStored: false, pending: [] };
  function resetPv2DocFromRow(row) {
    pv2DocState.removeStored = false;
    pv2DocState.pending = [];
    var name = row && row.document_name ? String(row.document_name).trim() : '';
    if (name !== '') {
      pv2DocState.stored = {
        name: name,
        path: row.document_path ? String(row.document_path) : '',
        size: Number(row.document_size) || 0
      };
    } else {
      pv2DocState.stored = null;
    }
    renderPv2DocList();
  }
  function renderPv2DocList() {
    var list = document.getElementById('pv2DocList');
    var attached = document.getElementById('pv2DocAttachedLabel');
    var removeInput = document.getElementById('pv2RemoveDocument');
    if (!list) return;
    var rows = [];
    if (pv2DocState.stored && !pv2DocState.removeStored) {
      rows.push({ kind: 'stored', name: pv2DocState.stored.name, path: pv2DocState.stored.path });
    }
    pv2DocState.pending.forEach(function (file, index) {
      rows.push({ kind: 'pending', name: file.name, index: index });
    });
    if (attached) attached.hidden = rows.length === 0;
    list.innerHTML = rows.map(function (row) {
      var downloadBtn = row.path
        ? '<a class="pv2-doc-icon-btn" href="' + escHtml(row.path) + '" target="_blank" rel="noopener" aria-label="Unduh dokumen">' + pv2DocIconDownload + '</a>'
        : '<button type="button" class="pv2-doc-icon-btn" data-pv2-doc-download="' + row.index + '" aria-label="Lihat dokumen">' + pv2DocIconDownload + '</button>';
      return '<div class="pv2-doc-row">' +
        '<span class="pv2-doc-row-name" title="' + escHtml(row.name) + '">' + escHtml(row.name) + '</span>' +
        '<span class="pv2-doc-row-actions">' +
          downloadBtn +
          '<button type="button" class="pv2-doc-icon-btn danger" data-pv2-doc-remove="' + row.kind + '" data-pv2-doc-index="' + (row.index == null ? '' : String(row.index)) + '" aria-label="Hapus dokumen">' + pv2DocIconClose + '</button>' +
        '</span></div>';
    }).join('');
    if (removeInput) {
      removeInput.value = (pv2DocState.removeStored && pv2DocState.pending.length === 0) ? '1' : '';
    }
  }
  function fillSub(kej, selected) {
    var sub = document.getElementById('pv2SubKejuruan');
    if (!sub) return;
    var list = kejuruan[kej] || [];
    sub.innerHTML = '<option value="">-- Pilih Sub Kejuruan --</option>' + list.map(function (item) {
      var safe = escHtml(item);
      return '<option value="' + safe + '"' + (item === selected ? ' selected' : '') + '>' + safe + '</option>';
    }).join('');
  }
  function openForm(target, row) {
    form.querySelectorAll('input, select, textarea').forEach(function (el) { el.disabled = false; });
    form.reset();
    targetInput.value = target;
    entryInput.value = row && Number(row.id) > 0 ? String(row.id) : '0';
    var legacyKey = row && row.legacy_key ? String(row.legacy_key) : '';
    if (legacyInput) legacyInput.value = legacyKey;
    if (originInput) {
      originInput.value = row ? JSON.stringify({
        school_name: row.school_name || '',
        edu_level: row.edu_level || '',
        major_name: row.major_name || '',
        program_name: row.program_name || '',
        issuer_name: row.issuer_name || '',
        job_title: row.job_title || '',
        company_name: row.company_name || ''
      }) : '';
    }
    var completing = !!(row && row.needs_completion && legacyKey);
    var editing = completing || (row && (Number(row.id) > 0 || legacyKey || (target === 'marital_status' && row.marital_value)));
    title.textContent = (completing ? 'Lengkapi ' : (editing ? 'Ubah ' : 'Tambah ')) + (labels[target] || 'profil');
    if (hint) {
      hint.textContent = completing
        ? 'Field yang sudah tersimpan tetap dipakai. Isi bagian yang masih kosong. Menyimpan memperbarui riwayat ini, bukan membuat riwayat baru.'
        : 'Field mengikuti formulir pelengkapan profil SIAPKerja. Riwayat lama yang dilengkapi disimpan pada data yang sama.';
    }
    document.querySelectorAll('[data-pv2-panel]').forEach(function (panel) {
      panel.hidden = panelsFor(target).indexOf(panel.getAttribute('data-pv2-panel')) === -1;
    });
    var workDatesWrap = document.getElementById('pv2WorkDatesWrap');
    if (workDatesWrap) {
      workDatesWrap.hidden = target !== 'work_experience';
    }
    document.querySelectorAll('#pv2File').forEach(function (input) {
      input.accept = target === 'achievement' ? '.pdf,application/pdf' : '.jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf';
    });
    var docHint = document.getElementById('pv2DocHint');
    if (docHint) docHint.textContent = target === 'achievement' ? 'Hanya PDF, maksimal 5 MB.' : 'JPG, JPEG, PNG, atau PDF, maksimal 5 MB.';
    var fileLabels = {
      education: 'Ijazah (opsional, maks. 5 MB)',
      work_experience: 'Bukti riwayat pekerjaan (opsional, maks. 5 MB)',
      training: 'Sertifikat pelatihan (opsional, maks. 5 MB)',
      certification: 'Dokumen sertifikasi (opsional, maks. 5 MB)',
      achievement: 'Dokumen terkait pencapaian (opsional, maks. 5 MB)'
    };
    var fileLabel = document.getElementById('pv2FileLabel');
    if (fileLabel) fileLabel.textContent = fileLabels[target] || 'Dokumen (opsional, maks. 5 MB)';
    document.querySelectorAll('[data-pv2-only]').forEach(function (el) {
      var allowed = (el.getAttribute('data-pv2-only') || '').split(/\s+/);
      el.hidden = allowed.indexOf(target) === -1;
    });
    if (row) {
      Object.keys(row).forEach(function (key) {
        form.querySelectorAll('[data-field="' + key + '"]').forEach(function (field) {
          if (field.type === 'checkbox') field.checked = !!row[key];
          else if (field.type === 'radio') field.checked = field.value === String(row[key] == null ? '' : row[key]);
          else field.value = row[key] == null ? '' : String(row[key]);
        });
      });
      if (target === 'language') {
        var levelField = form.querySelector('[data-field="language_level"]');
        var storedLevel = row.language_level == null ? '' : String(row.language_level);
        if (levelField && storedLevel && !levelField.value && pv2LangLevelLegacy[storedLevel]) {
          levelField.value = pv2LangLevelLegacy[storedLevel];
        }
      }
      if (row.kejuruan) fillSub(row.kejuruan, row.sub_kejuruan || '');
    } else {
      fillSub('', '');
    }
    refreshLocation(row || { location_type: 'Dalam Negeri' }, target);
    resetPv2DocFromRow(row || null);
    syncConditional();
    syncEducationFields();
    syncDeleteZone(target, row);
    backdrop.classList.add('is-open');
  }
  function syncEducationFields() {
    if (targetInput.value !== 'education' || !window.GigPv2EducationRules) return;
    var lvl = form.querySelector('[data-field="edu_level"]');
    GigPv2EducationRules.applyProfileForm(form, lvl ? lvl.value : '');
  }
  function recordLabel(target, row) {
    row = row || {};
    switch (target) {
      case 'marital_status':
        return row.marital_value || 'Status perkawinan';
      case 'skills':
        return row.skill_name || 'Keahlian';
      case 'language':
        return row.language_name || 'Bahasa';
      case 'education': {
        var eduParts = [row.school_name, row.edu_level, row.major_name].filter(function (part) { return !!part; });
        return eduParts.length ? eduParts.join(' · ') : 'Pendidikan';
      }
      case 'training': {
        var trn = [row.program_name, row.issuer_name].filter(function (part) { return !!part; });
        return trn.length ? trn.join(' · ') : 'Pelatihan';
      }
      case 'work_experience': {
        var exp = [row.job_title, row.company_name].filter(function (part) { return !!part; });
        return exp.length ? exp.join(' · ') : 'Pengalaman kerja';
      }
      case 'certification': {
        var cert = [row.program_name, row.issuer_name].filter(function (part) { return !!part; });
        return cert.length ? cert.join(' · ') : 'Sertifikasi';
      }
      case 'achievement': {
        var ach = [row.title_name, row.issuer_name].filter(function (part) { return !!part; });
        return ach.length ? ach.join(' · ') : 'Pencapaian';
      }
      default:
        return labels[target] || 'Data profil';
    }
  }
  var currentEditRow = null;
  var currentEditTarget = '';
  function syncDeleteZone(target, row) {
    var zone = document.getElementById('pv2DeleteZone');
    var delTarget = document.getElementById('pv2DeleteTarget');
    var delEntry = document.getElementById('pv2DeleteEntryId');
    if (!zone || !delTarget || !delEntry) {
      return;
    }
    var entryId = parseInt(entryInput.value, 10) || 0;
    if (entryId > 0) {
      zone.hidden = false;
      delTarget.value = target;
      delEntry.value = String(entryId);
      currentEditRow = row;
      currentEditTarget = target;
    } else {
      zone.hidden = true;
      delTarget.value = '';
      delEntry.value = '0';
      currentEditRow = null;
      currentEditTarget = '';
    }
  }
  function syncConditional() {
    var current = form.querySelector('[data-field="is_current"]');
    var endBox = document.getElementById('pv2WorkEnd');
    if (current && endBox) {
      endBox.querySelectorAll('input, select').forEach(function (el) { el.disabled = !!current.checked; });
    }
  }
  form.addEventListener('submit', function () {
    var fileInput = document.getElementById('pv2File');
  var removeInput = document.getElementById('pv2RemoveDocument');
    if (removeInput) {
      removeInput.value = (pv2DocState.removeStored && pv2DocState.pending.length === 0) ? '1' : '';
    }
    if (fileInput && pv2DocState.pending.length > 0 && typeof DataTransfer !== 'undefined') {
      try {
        var dt = new DataTransfer();
        dt.items.add(pv2DocState.pending[pv2DocState.pending.length - 1]);
        fileInput.files = dt.files;
      } catch (err) { /* biarkan input asli */ }
    }
    if (window.GigPv2LocationPicker && pv2LocState) {
      ['location_type', 'province', 'city', 'district', 'village', 'country', 'foreign_city'].forEach(function (key) {
        form.querySelectorAll('[data-gig-loc="' + key + '"]').forEach(function (input) {
          input.value = pv2LocState[key] == null ? '' : String(pv2LocState[key]);
        });
      });
    }
    if (targetInput.value === 'education') syncEducationFields();
    document.querySelectorAll('[data-pv2-panel]').forEach(function (panel) {
      var inactive = panel.hidden;
      panel.querySelectorAll('input, select, textarea').forEach(function (el) {
        if (el.name === 'profile_v2_action' || el.name === 'target_key' || el.name === 'entry_id') return;
        el.disabled = inactive || el.closest('[hidden]') !== null;
      });
    });
    syncConditional();
  });
  var currentBox = form.querySelector('[data-field="is_current"]');
  if (currentBox) currentBox.addEventListener('change', syncConditional);
  var pv2FileInput = document.getElementById('pv2File');
  if (pv2FileInput) {
    pv2FileInput.addEventListener('change', function () {
      var file = pv2FileInput.files && pv2FileInput.files[0];
      if (!file) return;
      pv2DocState.pending.push(file);
      pv2FileInput.value = '';
      renderPv2DocList();
    });
  }
  var pv2DocList = document.getElementById('pv2DocList');
  if (pv2DocList) {
    pv2DocList.addEventListener('click', function (event) {
      var btn = event.target.closest('[data-pv2-doc-remove]');
      if (btn) {
        var kind = btn.getAttribute('data-pv2-doc-remove');
        if (kind === 'stored') {
          pv2DocState.removeStored = true;
        } else if (kind === 'pending') {
          var idx = parseInt(btn.getAttribute('data-pv2-doc-index'), 10);
          if (!isNaN(idx)) pv2DocState.pending.splice(idx, 1);
        }
        renderPv2DocList();
        return;
      }
      var dl = event.target.closest('[data-pv2-doc-download]');
      if (dl) {
        var pIdx = parseInt(dl.getAttribute('data-pv2-doc-download'), 10);
        var pendingFile = pv2DocState.pending[pIdx];
        if (pendingFile && window.URL && URL.createObjectURL) {
          window.open(URL.createObjectURL(pendingFile), '_blank', 'noopener');
        }
      }
    });
  }
  document.querySelectorAll('[data-pv2-add]').forEach(function (btn) {
    btn.addEventListener('click', function () { openForm(btn.getAttribute('data-pv2-add'), null); });
  });
  document.querySelectorAll('[data-pv2-edit]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var row = JSON.parse(btn.getAttribute('data-pv2-edit'));
      var target = btn.getAttribute('data-pv2-target') || row.target_key;
      openForm(target, row);
    });
  });
  var deleteBtn = document.getElementById('pv2DeleteBtn');
  var deleteForm = document.getElementById('pv2DeleteForm');
  if (deleteBtn && deleteForm) {
    deleteBtn.addEventListener('click', function () {
      var label = recordLabel(currentEditTarget, currentEditRow);
      if (!window.confirm('Hapus riwayat "' + label + '" dari profil?\n\nTindakan ini tidak dapat dibatalkan.')) {
        return;
      }
      deleteForm.submit();
    });
  }
  var kej = document.getElementById('pv2Kejuruan');
  if (kej) kej.addEventListener('change', function () { fillSub(kej.value, ''); });
  var eduLvl = document.getElementById('pv2EduLevel');
  if (eduLvl) eduLvl.addEventListener('change', syncEducationFields);
  document.getElementById('pv2Cancel').addEventListener('click', function () { backdrop.classList.remove('is-open'); });
  backdrop.addEventListener('click', function (event) { if (event.target === backdrop) backdrop.classList.remove('is-open'); });
  var maritalBtn = document.getElementById('pv2MaritalEdit');
  if (maritalBtn) maritalBtn.addEventListener('click', function () {
    openForm('marital_status', { id: maritalBtn.getAttribute('data-id') || 0, marital_value: maritalBtn.getAttribute('data-value') || '' });
  });
})();
</script>
