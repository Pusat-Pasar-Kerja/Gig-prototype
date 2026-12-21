<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/profile-v2.php';

$levels = gig_profile_v2_education_levels();
$assert = static function (bool $cond, string $msg): void {
    if (!$cond) {
        fwrite(STDERR, "FAIL: {$msg}\n");
        exit(1);
    }
};

foreach ($levels as $level) {
    $rules = gig_profile_v2_education_field_rules($level);
    $assert(is_bool($rules['show_major']), "rules for {$level}");
}

$input = [
    'edu_level' => 'SMP atau Sederajat',
    'school_name' => 'SMP 1',
    'major_name' => 'IPA',
    'gpa' => '88',
    'start_year' => '2015',
    'end_year' => '2018',
];
$err = gig_profile_v2_validate('education', $input, ['error' => UPLOAD_ERR_NO_FILE]);
$assert($err === null, 'SMP valid entry: ' . (string)$err);

gig_profile_v2_education_sanitize_input($input);
$assert($input['major_name'] === '', 'SMP clears major on sanitize');

$tidak = [
    'edu_level' => 'Tidak Tamat SD/Tidak Sekolah',
    'school_name' => '',
    'start_year' => '',
    'end_year' => '',
];
$errTidak = gig_profile_v2_validate('education', $tidak, ['error' => UPLOAD_ERR_NO_FILE]);
$assert($errTidak === null, 'Tidak tamat optional fields: ' . (string)$errTidak);

$s1 = [
    'edu_level' => 'S1',
    'school_name' => 'UBK',
    'major_name' => 'SI',
    'gpa' => '3.5',
    'start_year' => '2020',
    'end_year' => '2024',
];
$assert(gig_profile_v2_validate('education', $s1, ['error' => UPLOAD_ERR_NO_FILE]) === null, 'S1 valid');

$badGpa = $s1;
$badGpa['gpa'] = '9';
$badGpaErr = gig_profile_v2_validate('education', $badGpa, ['error' => UPLOAD_ERR_NO_FILE]);
$assert($badGpaErr !== null, 'S1 IPK range, got: ' . var_export($badGpaErr, true));

$smaNilai = [
    'edu_level' => 'SMA atau Sederajat',
    'school_name' => 'SMA 1',
    'gpa' => '85.5',
    'start_year' => '2018',
    'end_year' => '2021',
];
$assert(gig_profile_v2_validate('education', $smaNilai, ['error' => UPLOAD_ERR_NO_FILE]) === null, 'SMA nilai non-IPK');

echo "OK education field rules (" . count($levels) . " levels)\n";