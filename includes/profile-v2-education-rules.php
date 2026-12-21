<?php
/**
 * Aturan field dinamis formulir Pendidikan (Profil SIAPKerja + Pop-up Progressive Profiling V2).
 */
declare(strict_types=1);

function gig_profile_v2_education_higher_levels(): array
{
    return ['D1', 'D2', 'D3', 'D4', 'S1', 'Profesi', 'S2', 'S3'];
}

/**
 * @return array{
 *   show_major: bool,
 *   show_gpa: bool,
 *   gpa_label: string,
 *   gpa_mode: string,
 *   school_required: bool,
 *   start_year_required: bool,
 *   end_year_required: bool,
 *   major_required: bool,
 *   gpa_required: bool
 * }
 */
function gig_profile_v2_education_field_rules(?string $eduLevel): array
{
    $level = trim((string)$eduLevel);
    $base = [
        'show_major' => false,
        'show_gpa' => true,
        'gpa_label' => 'Nilai',
        'gpa_mode' => 'score',
        'school_required' => false,
        'start_year_required' => false,
        'end_year_required' => false,
        'major_required' => false,
        'gpa_required' => false,
    ];

    if ($level === '' || $level === 'Tidak Tamat SD/Tidak Sekolah') {
        return $base;
    }

    if (in_array($level, ['SD atau Sederajat', 'SMP atau Sederajat'], true)) {
        return array_merge($base, [
            'school_required' => true,
            'start_year_required' => true,
            'end_year_required' => true,
        ]);
    }

    if (in_array($level, ['SMK', 'SMA atau Sederajat'], true)) {
        return array_merge($base, [
            'show_major' => true,
            'school_required' => true,
            'start_year_required' => true,
            'end_year_required' => true,
        ]);
    }

    if (in_array($level, gig_profile_v2_education_higher_levels(), true)) {
        return array_merge($base, [
            'show_major' => true,
            'gpa_label' => 'IPK',
            'gpa_mode' => 'ipk',
            'school_required' => true,
            'start_year_required' => true,
            'end_year_required' => true,
        ]);
    }

    return $base;
}

function gig_profile_v2_education_gpa_display_label(?string $eduLevel): string
{
    $rules = gig_profile_v2_education_field_rules($eduLevel);
    return $rules['gpa_label'] !== '' ? $rules['gpa_label'] : 'Nilai';
}

function gig_profile_v2_education_validate_gpa(?string $raw, array $rules): ?string
{
    $value = trim((string)$raw);
    if ($value === '') {
        return $rules['gpa_required'] ?? false ? 'Nilai wajib diisi.' : null;
    }
    $normalizedRaw = str_replace(',', '.', $value);
    if (!is_numeric($normalizedRaw)) {
        return ($rules['gpa_mode'] ?? '') === 'ipk'
            ? 'IPK harus berupa angka desimal antara 0.00 sampai 4.00.'
            : 'Nilai harus berupa angka desimal yang valid.';
    }
    $normalized = (float)$normalizedRaw;
    if (($rules['gpa_mode'] ?? '') === 'ipk') {
        if ($normalized < 0 || $normalized > 4) {
            return 'IPK harus berupa angka desimal antara 0.00 sampai 4.00.';
        }
        return null;
    }
    if ($normalized < 0) {
        return 'Nilai harus berupa angka desimal yang valid.';
    }
    return null;
}

/**
 * Kosongkan field yang tidak relevan untuk tingkat pendidikan saat menyimpan.
 */
function gig_profile_v2_education_sanitize_input(array &$input): void
{
    $level = trim((string)($input['edu_level'] ?? ''));
    if ($level === '') {
        return;
    }
    $rules = gig_profile_v2_education_field_rules($level);
    if (!$rules['show_major']) {
        $input['major_name'] = '';
    }
}

function gig_profile_v2_education_rules_assets(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    echo '<script>
window.GigPv2EducationRules=(function(){
  var higher=' . json_encode(gig_profile_v2_education_higher_levels(), JSON_UNESCAPED_UNICODE) . ';
  function base(){return{show_major:false,show_gpa:true,gpa_label:"Nilai",gpa_mode:"score",school_required:false,start_year_required:false,end_year_required:false,major_required:false,gpa_required:false};}
  function rules(level){
    level=(level||"").trim();
    if(!level||level==="Tidak Tamat SD/Tidak Sekolah")return base();
    if(level==="SD atau Sederajat"||level==="SMP atau Sederajat"){var r=base();r.school_required=true;r.start_year_required=true;r.end_year_required=true;return r;}
    if(level==="SMK"||level==="SMA atau Sederajat"){var s=base();s.show_major=true;s.school_required=true;s.start_year_required=true;s.end_year_required=true;return s;}
    if(higher.indexOf(level)!==-1){var h=base();h.show_major=true;h.gpa_label="IPK";h.gpa_mode="ipk";h.school_required=true;h.start_year_required=true;h.end_year_required=true;return h;}
    return base();
  }
  function validateGpa(raw,r){
    var v=String(raw==null?"":raw).trim();
    if(!v)return r.gpa_required?"Nilai wajib diisi.":null;
    var n=Number(v.replace(",","."));
    if(isNaN(n))return r.gpa_mode==="ipk"?"IPK harus berupa angka desimal antara 0.00 sampai 4.00.":"Nilai harus berupa angka desimal yang valid.";
    if(r.gpa_mode==="ipk"){if(n<0||n>4)return "IPK harus berupa angka desimal antara 0.00 sampai 4.00.";return null;}
    if(n<0)return "Nilai harus berupa angka desimal yang valid.";
    return null;
  }
  function labelSuffix(required){return required?"":" (opsional)";}
  function validateDraft(d,step){
    d=d||{};var r=rules(d.level||"");
    if(step===1){
      if(!d.level)return "Tingkat pendidikan wajib dipilih.";
      if(r.school_required&&!(d.school||"").trim())return "Nama sekolah atau universitas wajib diisi.";
      if(r.show_major&&r.major_required&&!(d.major||"").trim())return "Bidang studi wajib diisi.";
      var g=validateGpa(d.gpa,r);if(g)return g;
    }else if(step===2){
      var sy=String(d.startYear||"");var ey=String(d.endYear||"");
      if(r.start_year_required&&sy.length!==4)return "Tahun mulai wajib diisi (4 digit).";
      if(r.end_year_required&&ey.length!==4)return "Tahun selesai atau perkiraan wajib diisi (4 digit).";
      if(!r.start_year_required&&sy!==""&&sy.length!==4)return "Tahun mulai harus 4 digit jika diisi.";
      if(!r.end_year_required&&ey!==""&&ey.length!==4)return "Tahun selesai harus 4 digit jika diisi.";
      if(sy!==""&&ey!==""&&Number(ey)<Number(sy))return "Tahun selesai tidak boleh lebih kecil dari tahun mulai.";
    }
    return null;
  }
  function setWrap(form,key,visible,labelText,required){
    var wrap=form.querySelector("[data-pv2-edu-wrap=\\""+key+"\\"]");
    if(!wrap)return;
    wrap.hidden=!visible;
    var lbl=wrap.querySelector("label");
    if(lbl&&labelText)lbl.textContent=labelText+labelSuffix(!required);
    wrap.querySelectorAll("input,select,textarea").forEach(function(el){el.disabled=!visible;});
  }
  function applyProfileForm(form,level){
    if(!form)return;
    var r=rules(level);
    setWrap(form,"school",true,"Sekolah atau universitas",r.school_required);
    setWrap(form,"major",r.show_major,"Bidang studi",r.major_required);
    setWrap(form,"gpa",r.show_gpa,r.gpa_label,r.gpa_required);
    setWrap(form,"start_year",true,"Tahun mulai",r.start_year_required);
    setWrap(form,"end_year",true,"Tahun selesai atau perkiraan",r.end_year_required);
    var gIn=form.querySelector("[data-pv2-edu-wrap=\\"gpa\\"] input");
    if(gIn)gIn.placeholder=r.gpa_mode==="ipk"?"Contoh: 3.77":"Tambahkan, apabila desimal";
  }
  function gpaSummaryPrefix(level){return rules(level).gpa_label;}
  return {rules:rules,validateGpa:validateGpa,validateDraft:validateDraft,applyProfileForm:applyProfileForm,labelSuffix:labelSuffix,gpaSummaryPrefix:gpaSummaryPrefix};
})();
</script>';
}