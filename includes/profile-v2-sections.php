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

$pv2Json = static function (array $row): string {
    return htmlspecialchars(json_encode($row, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8');
};

$pv2Actions = static function (string $target, array $row) use ($pv2Json): string {
    $id = (int)($row['id'] ?? 0);
    $legacyKey = trim((string)($row['legacy_key'] ?? ''));
    $canCompleteLegacy = $id <= 0
        && $legacyKey !== ''
        && in_array($target, ['education', 'training', 'work_experience'], true);
    if ($id <= 0 && !$canCompleteLegacy) {
        return '';
    }
    $label = !empty($row['needs_completion']) ? 'Lengkapi' : 'Ubah';
    $edit = '<button type="button" class="btn-edit-item" data-pv2-edit="' . $pv2Json($row) . '" aria-label="' . $label . '">' . $label . '</button>';
    if ($id <= 0) {
        return '<div class="pv2-actions">' . $edit . '</div>';
    }
    return '<div class="pv2-actions">'
        . $edit
        . '<form method="post" class="pv2-delete-form" onsubmit="return confirm(\'Hapus data ini dari profil?\');">'
        . '<input type="hidden" name="profile_v2_action" value="delete" />'
        . '<input type="hidden" name="target_key" value="' . htmlspecialchars($target, ENT_QUOTES, 'UTF-8') . '" />'
        . '<input type="hidden" name="entry_id" value="' . $id . '" />'
        . '<button type="submit" class="pv2-delete">Hapus</button>'
        . '</form></div>';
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
    echo '<p class="pv2-legacy-note">Data tersimpan belum memenuhi field wajib formulir V2, jadi target ini belum dihitung lengkap: '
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
  .pv2-actions { display: flex; gap: 8px; align-items: center; margin-left: auto; }
  .pv2-actions .btn-edit-item { position: static; width: auto; height: auto; padding: 4px 8px; font-size: 0.75rem; font-weight: 700; }
  .pv2-delete-form { margin: 0; }
  .pv2-delete { border: 0; background: transparent; color: #b42318; font-weight: 700; cursor: pointer; font-size: 0.75rem; }
  .pv2-banner { margin: 0 0 16px; padding: 12px 14px; border-radius: 12px; background: #eff6ff; color: #1e3a8a; font-size: 0.86rem; }
  .pv2-flash { margin: 0 0 16px; padding: 12px 14px; border-radius: 12px; background: #ecfdf3; color: #166534; font-size: 0.86rem; }
  .pv2-backdrop { position: fixed; inset: 0; background: rgba(15, 23, 42, 0.45); z-index: 1200; display: none; align-items: flex-start; justify-content: center; padding: 32px 16px; overflow: auto; }
  .pv2-backdrop.is-open { display: flex; }
  .pv2-dialog { width: min(640px, 100%); background: #fff; border-radius: 16px; padding: 20px; box-shadow: 0 20px 50px rgba(15, 23, 42, 0.2); }
  .pv2-dialog h3 { margin: 0 0 6px; font-size: 1.05rem; }
  .pv2-dialog p { margin: 0 0 14px; color: #64748b; font-size: 0.84rem; }
  .pv2-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
  .pv2-field { display: flex; flex-direction: column; gap: 6px; margin-bottom: 12px; }
  .pv2-field.full { grid-column: 1 / -1; }
  .pv2-field label { font-size: 0.78rem; font-weight: 700; color: #0f172a; }
  .pv2-control, .pv2-dialog textarea { width: 100%; border: 1px solid #cbd5e1; border-radius: 10px; padding: 10px 12px; font: inherit; }
  .pv2-dialog textarea { min-height: 84px; }
  .pv2-actions-row { display: flex; justify-content: flex-end; gap: 8px; margin-top: 8px; }
  .pv2-primary, .pv2-ghost { border-radius: 10px; padding: 10px 14px; font-weight: 700; cursor: pointer; }
  .pv2-primary { border: 0; background: #1657c1; color: #fff; }
  .pv2-ghost { border: 1px solid #cbd5e1; background: #fff; }
  .pv2-check { display: flex; align-items: center; gap: 8px; font-size: 0.84rem; font-weight: 700; margin-bottom: 12px; }
  .pv2-inline-edit { width: auto; height: auto; margin: 0 0 0 8px; padding: 2px 8px; font-size: 0.75rem; font-weight: 700; color: #1657c1; }
  .pv2-legacy-note { margin: 0 0 12px; padding: 10px 12px; border-radius: 10px; background: #fff7ed; color: #9a3412; font-size: 0.82rem; }
  @media (max-width: 720px) { .pv2-grid { grid-template-columns: 1fr; } }
</style>

<?php if (!$pv2Ready): ?>
  <div class="pv2-banner">Penyimpanan terstruktur delapan formulir V2 belum diterapkan di database. Tampilan di bawah memakai data kolom profil yang sudah ada, tanpa preset. Tambah, ubah, dan hapus akan menyimpan data setelah migrasi manual dijalankan.</div>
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
          <div class="exp-content">
            <div class="exp-role-row">
              <span class="exp-role"><?php echo htmlspecialchars((string)($row['job_title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span>
              <?php echo $pv2Actions('work_experience', $row); ?>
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
          <div class="exp-content">
            <div class="exp-role-row">
              <span class="exp-role"><?php echo htmlspecialchars((string)($row['program_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span>
              <?php echo $pv2Actions('training', $row); ?>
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
          <div class="exp-content">
            <div class="exp-role-row">
              <span class="exp-role"><?php echo htmlspecialchars((string)($row['school_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span>
              <?php echo $pv2Actions('education', $row); ?>
            </div>
            <div class="edu-degree"><?php echo htmlspecialchars(trim((string)($row['edu_level'] ?? '') . ' ' . (string)($row['major_name'] ?? '')), ENT_QUOTES, 'UTF-8'); ?><?php if (!empty($row['gpa'])): ?> · IPK <?php echo htmlspecialchars((string)$row['gpa'], ENT_QUOTES, 'UTF-8'); ?><?php endif; ?></div>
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
          <div class="exp-content">
            <div class="exp-role-row">
              <span class="exp-role"><?php echo htmlspecialchars((string)($row['program_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span>
              <?php echo $pv2Actions('certification', $row); ?>
            </div>
            <div class="training-provider"><?php echo htmlspecialchars((string)($row['issuer_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
            <?php if (!empty($row['score_value'])): ?><div class="exp-period">Nilai <?php echo htmlspecialchars((string)$row['score_value'], ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
            <?php if (!empty($row['issue_year'])): ?><div class="exp-period">Dikeluarkan <?php echo htmlspecialchars(trim((string)($row['issue_month'] ?? '') . ' ' . (string)$row['issue_year']), ENT_QUOTES, 'UTF-8'); ?><?php if (!empty($row['has_expiry']) && !empty($row['expiry_year'])): ?>, berlaku sampai <?php echo htmlspecialchars(trim((string)($row['expiry_month'] ?? '') . ' ' . (string)$row['expiry_year']), ENT_QUOTES, 'UTF-8'); ?><?php endif; ?></div><?php endif; ?>
            <?php echo $pv2Doc($row); ?>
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
          <div class="exp-content">
            <div class="exp-role-row">
              <span class="exp-role"><?php echo htmlspecialchars((string)($row['title_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span>
              <?php echo $pv2Actions('achievement', $row); ?>
            </div>
            <div class="training-provider"><?php echo htmlspecialchars((string)($row['issuer_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
            <?php if (!empty($row['issue_year'])): ?><div class="exp-period"><?php echo htmlspecialchars(trim((string)($row['issue_month'] ?? '') . ' ' . (string)$row['issue_year']), ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
            <?php if (!empty($row['description'])): ?><p class="training-desc"><?php echo htmlspecialchars((string)$row['description'], ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?>
            <?php echo $pv2Doc($row); ?>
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
        <div class="skill-pill"><?php echo htmlspecialchars((string)($row['skill_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?> <?php echo $pv2Actions('skills', $row); ?></div>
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
        <li class="language-item">
          <div class="language-info">
            <div class="language-name"><?php echo htmlspecialchars((string)($row['language_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
            <div class="language-level"><?php echo htmlspecialchars((string)($row['language_level'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
          </div>
          <?php echo $pv2Actions('language', $row); ?>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>

<div class="pv2-backdrop" id="pv2Backdrop">
  <div class="pv2-dialog" role="dialog" aria-modal="true" aria-labelledby="pv2Title">
    <h3 id="pv2Title">Data profil</h3>
    <p id="pv2Hint">Field mengikuti formulir Progressive Profiling V2. Riwayat lama yang dilengkapi disimpan pada data yang sama.</p>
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
          <select class="pv2-control" name="edu_level" data-field="edu_level"><option value="">-- Pilih Tingkat Pendidikan --</option><?php echo $pv2Opt(gig_profile_v2_education_levels()); ?></select>
        </div>
        <div class="pv2-field"><label>Sekolah atau universitas</label><input class="pv2-control" name="school_name" data-field="school_name" list="pv2SchoolList" /></div>
        <div class="pv2-grid">
          <div class="pv2-field"><label>Bidang studi (opsional)</label><input class="pv2-control" name="major_name" data-field="major_name" list="pv2MajorList" /></div>
          <div class="pv2-field"><label>IPK (opsional)</label><input class="pv2-control" name="gpa" data-field="gpa" inputmode="decimal" placeholder="Contoh: 3.77" /></div>
        </div>
        <div class="pv2-grid">
          <div class="pv2-field"><label>Tahun mulai</label><input class="pv2-control" type="number" min="1960" max="2035" name="start_year" data-field="start_year" inputmode="numeric" placeholder="Contoh: 2021" /></div>
          <div class="pv2-field"><label>Tahun selesai atau perkiraan</label><input class="pv2-control" type="number" min="1960" max="2040" name="end_year" data-field="end_year" inputmode="numeric" placeholder="Contoh: 2025" /></div>
        </div>
      </div>
      <div data-pv2-panel="work_experience" hidden>
        <div class="pv2-field"><label>Pekerjaan</label><input class="pv2-control" name="job_title" data-field="job_title" /></div>
        <div class="pv2-field"><label>Nama perusahaan</label><input class="pv2-control" name="company_name" data-field="company_name" /></div>
        <div class="pv2-field"><label>Tipe pekerjaan</label>
          <select class="pv2-control" name="work_type" data-field="work_type"><option value="">Pilih tipe pekerjaan</option><?php echo $pv2Opt(gig_profile_v2_work_types()); ?></select>
        </div>
        <div class="pv2-grid">
          <div class="pv2-field"><label>Tanggal mulai</label><?php echo $pv2MonthSelect('start_month'); ?><input class="pv2-control" type="number" min="1960" max="2035" name="start_year" data-field="start_year" placeholder="Tahun" /></div>
          <div class="pv2-field" id="pv2WorkEnd"><label>Tanggal berakhir</label><?php echo $pv2MonthSelect('end_month'); ?><input class="pv2-control" type="number" min="1960" max="2035" name="end_year" data-field="end_year" placeholder="Tahun" /></div>
        </div>
        <label class="pv2-check"><input type="checkbox" name="is_current" value="1" data-field="is_current" /> Masih bekerja hingga sekarang</label>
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
        <div class="pv2-grid">
          <div class="pv2-field"><label>Tanggal mulai</label><?php echo $pv2MonthSelect('start_month'); ?><input class="pv2-control" type="number" min="1960" max="2035" name="start_year" data-field="start_year" placeholder="Tahun" /></div>
          <div class="pv2-field"><label>Tanggal berakhir</label><?php echo $pv2MonthSelect('end_month'); ?><input class="pv2-control" type="number" min="1960" max="2035" name="end_year" data-field="end_year" placeholder="Tahun" /></div>
        </div>
      </div>
      <div data-pv2-panel="certification" hidden>
        <div class="pv2-field"><label>Program sertifikasi</label><input class="pv2-control" name="program_name" data-field="program_name" /></div>
        <div class="pv2-field"><label>Lembaga sertifikasi</label><input class="pv2-control" name="issuer_name" data-field="issuer_name" /></div>
        <div class="pv2-field"><label>Nilai (opsional)</label><input class="pv2-control" name="score_value" data-field="score_value" inputmode="decimal" /></div>
        <div class="pv2-field"><label>Tanggal dikeluarkan</label><?php echo $pv2MonthSelect('issue_month'); ?><input class="pv2-control" type="number" min="1960" max="2035" name="issue_year" data-field="issue_year" placeholder="Tahun" /></div>
        <label class="pv2-check"><input type="checkbox" name="has_expiry" value="1" data-field="has_expiry" /> Sertifikasi memiliki masa berlaku</label>
        <div class="pv2-field" id="pv2CertExpiry"><label>Tanggal berakhir</label><?php echo $pv2MonthSelect('expiry_month'); ?><input class="pv2-control" type="number" min="1960" max="2035" name="expiry_year" data-field="expiry_year" placeholder="Tahun" /></div>
      </div>
      <div data-pv2-panel="achievement" hidden>
        <div class="pv2-field"><label>Nama pencapaian</label><input class="pv2-control" name="title_name" data-field="title_name" /></div>
        <div class="pv2-field"><label>Penerbit/penyelenggara</label><input class="pv2-control" name="issuer_name" data-field="issuer_name" /></div>
        <div class="pv2-field"><label>Tanggal pencapaian</label><?php echo $pv2MonthSelect('issue_month'); ?><?php echo $pv2YearSelect('issue_year'); ?></div>
      </div>

      <div data-pv2-panel="location" hidden>
        <div class="pv2-field">
          <label>Tipe lokasi <span id="pv2LocReq"></span> <span style="color:#64748b;font-weight:600;">Data contoh / preview</span></label>
          <label class="pv2-check"><input type="radio" name="location_type" value="Dalam Negeri" data-field="location_type" checked /> Dalam Negeri</label>
          <label class="pv2-check"><input type="radio" name="location_type" value="Luar Negeri" data-field="location_type" /> Luar Negeri</label>
        </div>
        <div class="pv2-grid" id="pv2LocDomestic">
          <div class="pv2-field"><label>Provinsi</label><select class="pv2-control" name="province" data-field="province"><option value="">-- Provinsi --</option></select></div>
          <div class="pv2-field"><label>Kab/Kota</label><select class="pv2-control" name="city" data-field="city"><option value="">-- Kab/Kota --</option></select></div>
          <div class="pv2-field"><label>Kecamatan</label><select class="pv2-control" name="district" data-field="district"><option value="">-- Kecamatan --</option></select></div>
          <div class="pv2-field"><label>Kelurahan/Desa</label><select class="pv2-control" name="village" data-field="village"><option value="">-- Kelurahan/Desa --</option></select></div>
        </div>
        <div class="pv2-grid" id="pv2LocForeign" hidden>
          <div class="pv2-field"><label>Negara</label><select class="pv2-control" name="country" data-field="country"><option value="">-- Negara --</option></select></div>
          <div class="pv2-field"><label>Kota/wilayah</label><select class="pv2-control" name="foreign_city" data-field="foreign_city"><option value="">-- Kota/Wilayah --</option></select></div>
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
        <div class="pv2-field"><label id="pv2FileLabel">Dokumen (opsional, maks. 5 MB)</label><input class="pv2-control" type="file" name="document" id="pv2File" /></div>
        <label class="pv2-check"><input type="checkbox" name="remove_document" value="1" /> Hapus dokumen yang tersimpan</label>
        <p id="pv2DocHint"></p>
      </div>
      <div class="pv2-actions-row">
        <button type="button" class="pv2-ghost" id="pv2Cancel">Batal</button>
        <button type="submit" class="pv2-primary">Simpan</button>
      </div>
    </form>
  </div>
</div>
<script>
(function () {
  var kejuruan = <?php echo json_encode($pv2Kejuruan, JSON_UNESCAPED_UNICODE); ?>;
  var domesticTree = {
    'DKI Jakarta': {
      'Kota Adm. Jakarta Pusat': { 'Menteng': ['Pegangsaan', 'Menteng', 'Cikini'], 'Tanah Abang': ['Bendungan Hilir', 'Karet Tengsin', 'Gelora'] },
      'Kota Adm. Jakarta Selatan': { 'Kebayoran Baru': ['Senayan', 'Melawai', 'Selong'], 'Setiabudi': ['Karet', 'Kuningan Timur', 'Karet Semanggi'] }
    },
    'Jawa Barat': {
      'Kota Depok': { 'Beji': ['Pondok Cina', 'Beji', 'Kemiri Muka'] },
      'Kota Bandung': { 'Coblong': ['Lebak Siliwangi', 'Dago', 'Sadang Serang'] }
    },
    'Jawa Timur': { 'Kota Surabaya': { 'Gubeng': ['Airlangga', 'Gubeng', 'Kertajaya'] } }
  };
  var overseasTree = {
    'Singapura': ['Central Region', 'West Region', 'East Region'],
    'Jepang': ['Tokyo', 'Osaka', 'Aichi (Nagoya)'],
    'Malaysia': ['Kuala Lumpur', 'Selangor', 'Penang'],
    'Australia': ['Sydney (NSW)', 'Melbourne (VIC)']
  };
  function escHtml(value) {
    return String(value).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/"/g, '&quot;');
  }
  function optionHtml(items, selected) {
    return '<option value="">-- Pilih --</option>' + (items || []).map(function (item) {
      var safe = escHtml(item);
      return '<option value="' + safe + '"' + (item === selected ? ' selected' : '') + '>' + safe + '</option>';
    }).join('');
  }
  function refreshLocation(row) {
    row = row || {};
    var type = row.location_type || 'Dalam Negeri';
    form.querySelectorAll('input[name="location_type"]').forEach(function (el) { el.checked = el.value === type; });
    var foreign = type === 'Luar Negeri';
    document.getElementById('pv2LocDomestic').hidden = foreign;
    document.getElementById('pv2LocForeign').hidden = !foreign;
    var provSel = form.querySelector('select[name="province"]');
    var citySel = form.querySelector('select[name="city"]');
    var distSel = form.querySelector('select[name="district"]');
    var villSel = form.querySelector('select[name="village"]');
    var countrySel = form.querySelector('select[name="country"]');
    var foreignSel = form.querySelector('select[name="foreign_city"]');
    var cities = row.province && domesticTree[row.province] ? Object.keys(domesticTree[row.province]) : [];
    var districts = row.province && row.city && domesticTree[row.province] && domesticTree[row.province][row.city] ? Object.keys(domesticTree[row.province][row.city]) : [];
    var villages = row.province && row.city && row.district && domesticTree[row.province][row.city] && domesticTree[row.province][row.city][row.district] ? domesticTree[row.province][row.city][row.district] : [];
    provSel.innerHTML = optionHtml(Object.keys(domesticTree), row.province || '');
    citySel.innerHTML = optionHtml(cities, row.city || '');
    distSel.innerHTML = optionHtml(districts, row.district || '');
    villSel.innerHTML = optionHtml(villages, row.village || '');
    countrySel.innerHTML = optionHtml(Object.keys(overseasTree), row.country || '');
    foreignSel.innerHTML = optionHtml(row.country && overseasTree[row.country] ? overseasTree[row.country] : [], row.foreign_city || '');
  }
  function currentLocation() {
    var checked = form.querySelector('input[name="location_type"]:checked');
    return {
      location_type: checked ? checked.value : 'Dalam Negeri',
      province: form.querySelector('select[name="province"]').value,
      city: form.querySelector('select[name="city"]').value,
      district: form.querySelector('select[name="district"]').value,
      village: form.querySelector('select[name="village"]').value,
      country: form.querySelector('select[name="country"]').value,
      foreign_city: form.querySelector('select[name="foreign_city"]').value
    };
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
        : 'Field mengikuti formulir Progressive Profiling V2. Riwayat lama yang dilengkapi disimpan pada data yang sama.';
    }
    document.querySelectorAll('[data-pv2-panel]').forEach(function (panel) {
      panel.hidden = panelsFor(target).indexOf(panel.getAttribute('data-pv2-panel')) === -1;
    });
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
      achievement: 'Dokumen (opsional, maks. 5 MB)'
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
      if (row.kejuruan) fillSub(row.kejuruan, row.sub_kejuruan || '');
    } else {
      fillSub('', '');
    }
    var locReq = document.getElementById('pv2LocReq');
    if (locReq) locReq.textContent = target === 'education' ? '(opsional)' : '*';
    refreshLocation(row || { location_type: 'Dalam Negeri' });
    syncConditional();
    backdrop.classList.add('is-open');
  }
  function syncConditional() {
    var current = form.querySelector('[data-field="is_current"]');
    var endBox = document.getElementById('pv2WorkEnd');
    if (current && endBox) {
      endBox.querySelectorAll('input, select').forEach(function (el) { el.disabled = !!current.checked; });
    }
    var expiry = form.querySelector('[data-field="has_expiry"]');
    var expiryBox = document.getElementById('pv2CertExpiry');
    if (expiry && expiryBox) {
      expiryBox.querySelectorAll('input, select').forEach(function (el) { el.disabled = !expiry.checked; });
    }
  }
  form.addEventListener('submit', function () {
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
  var expiryBox = form.querySelector('[data-field="has_expiry"]');
  if (expiryBox) expiryBox.addEventListener('change', syncConditional);
  document.querySelectorAll('[data-pv2-add]').forEach(function (btn) {
    btn.addEventListener('click', function () { openForm(btn.getAttribute('data-pv2-add'), null); });
  });
  document.querySelectorAll('[data-pv2-edit]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      openForm(JSON.parse(btn.getAttribute('data-pv2-edit')).target_key, JSON.parse(btn.getAttribute('data-pv2-edit')));
    });
  });
  var kej = document.getElementById('pv2Kejuruan');
  if (kej) kej.addEventListener('change', function () { fillSub(kej.value, ''); });
  form.querySelectorAll('input[name="location_type"]').forEach(function (el) {
    el.addEventListener('change', function () { refreshLocation(currentLocation()); });
  });
  form.querySelector('select[name="province"]').addEventListener('change', function () {
    var loc = currentLocation(); loc.city = ''; loc.district = ''; loc.village = ''; refreshLocation(loc);
  });
  form.querySelector('select[name="city"]').addEventListener('change', function () {
    var loc = currentLocation(); loc.district = ''; loc.village = ''; refreshLocation(loc);
  });
  form.querySelector('select[name="district"]').addEventListener('change', function () {
    var loc = currentLocation(); loc.village = ''; refreshLocation(loc);
  });
  form.querySelector('select[name="country"]').addEventListener('change', function () {
    var loc = currentLocation(); loc.foreign_city = ''; refreshLocation(loc);
  });
  document.getElementById('pv2Cancel').addEventListener('click', function () { backdrop.classList.remove('is-open'); });
  backdrop.addEventListener('click', function (event) { if (event.target === backdrop) backdrop.classList.remove('is-open'); });
  var maritalBtn = document.getElementById('pv2MaritalEdit');
  if (maritalBtn) maritalBtn.addEventListener('click', function () {
    openForm('marital_status', { id: maritalBtn.getAttribute('data-id') || 0, marital_value: maritalBtn.getAttribute('data-value') || '' });
  });
})();
</script>
