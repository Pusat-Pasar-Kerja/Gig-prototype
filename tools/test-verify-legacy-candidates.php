<?php
/**
 * Uji kandidat VERIFY untuk data legacy (marital_status / skills / riwayat) tanpa record V2.
 * CLI: php tools/test-verify-legacy-candidates.php
 * Rollback transaksi; tidak memakai akun Tessa.
 */
declare(strict_types=1);

require dirname(__DIR__) . '/includes/db.php';
require dirname(__DIR__) . '/includes/profile-v2-nudge.php';

$staticResults = [];

$staticResults['parse_numeric'] = gig_profile_v2_parse_source_ref('education:42') === ['target' => 'education', 'id' => 42, 'legacy_key' => ''];
$staticResults['parse_marital_legacy'] = gig_profile_v2_parse_source_ref('marital_status:legacy') === [
    'target' => 'marital_status',
    'id' => 0,
    'legacy_key' => 'legacy',
];
$parsedEduLegacy = gig_profile_v2_parse_source_ref('education:legacy:edu');
$staticResults['parse_edu_legacy'] = is_array($parsedEduLegacy) && ($parsedEduLegacy['legacy_key'] ?? '') === 'edu';
$rowMarital = ['id' => 0, 'target_key' => 'marital_status', 'marital_value' => 'Belum Kawin', 'legacy_key' => 'marital'];
$staticResults['ref_marital_legacy'] = gig_profile_v2_source_ref_for_row('marital_status', $rowMarital) === 'marital_status:legacy';
$rowSkill = ['id' => 0, 'target_key' => 'skills', 'skill_name' => 'Figma', 'legacy_key' => 'skill-0'];
$staticResults['ref_skills_legacy'] = gig_profile_v2_source_ref_for_row('skills', $rowSkill) === 'skills:legacy';
$rowV2 = ['id' => 9, 'target_key' => 'education', 'school_name' => 'X', 'legacy_key' => ''];
$staticResults['ref_v2_numeric'] = gig_profile_v2_source_ref_for_row('education', $rowV2) === 'education:9';

$allStaticPass = !in_array(false, $staticResults, true);

echo 'STATIC:' . PHP_EOL;
foreach ($staticResults as $name => $ok) {
    echo '  ' . $name . ': ' . ($ok ? 'PASS' : 'FAIL') . PHP_EOL;
}

$pdo = gig_db();
if (!$pdo instanceof PDO) {
    echo 'DB_RUNTIME: BELUM DIUJI (koneksi database tidak tersedia)' . PHP_EOL;
    exit($allStaticPass ? 0 : 1);
}

if (!gig_profile_v2_ready($pdo)) {
    echo 'DB_RUNTIME: BELUM DIUJI (profile_v2_records belum siap)' . PHP_EOL;
    exit($allStaticPass ? 0 : 1);
}

$entriesReady = gig_profile_v2_profiling_entries_verify_ready($pdo);
$metaReady = gig_profile_v2_profiling_meta_storage_ready($pdo);
if (!$entriesReady['ready'] && !$metaReady) {
    echo 'DB_RUNTIME: BELUM DIUJI (penyimpanan verifikasi tidak siap)' . PHP_EOL;
    exit($allStaticPass ? 0 : 1);
}

$email = 'pp-vrfy-legacy+' . gmdate('YmdHis') . '@local.test';
$dbPass = true;
$messages = [];

$pdo->beginTransaction();
try {
    $pdo->exec('DELETE FROM `users` WHERE `email` = ' . $pdo->quote($email));
    $pdo->prepare('INSERT INTO `users` (`name`, `email`, `marital_status`, `skills_text`) VALUES (:n, :e, :m, :s)')
        ->execute([
            ':n' => 'Legacy Verify Test',
            ':e' => $email,
            ':m' => 'Belum Kawin',
            ':s' => 'Figma, UI/UX Design',
        ]);
    $userId = (int)$pdo->lastInsertId();

    $state = gig_profile_v2_state($pdo, $userId);
    $verify = gig_profile_v2_question_choices($pdo, $state['valid'], $state['snoozed'], 'verify');
    $refs = array_map(static fn(array $q): string => (string)($q['target_key'] ?? '') . '=' . (string)($q['source_ref'] ?? ''), $verify);

    $hasMarital = false;
    $hasSkills = false;
    foreach ($verify as $q) {
        if (($q['target_key'] ?? '') === 'marital_status' && ($q['source_ref'] ?? '') === 'marital_status:legacy') {
            $hasMarital = true;
        }
        if (($q['target_key'] ?? '') === 'skills' && ($q['source_ref'] ?? '') === 'skills:legacy') {
            $hasSkills = true;
        }
    }
    $messages['verify_pool_marital'] = $hasMarital;
    $messages['verify_pool_skills'] = $hasSkills;

    $v2Before = (int)$pdo->query('SELECT COUNT(*) FROM `profile_v2_records` WHERE `user_id` = ' . $userId)->fetchColumn();
    $legacyMarital = (string)$pdo->query('SELECT `marital_status` FROM `users` WHERE `id` = ' . $userId)->fetchColumn();
    $legacySkills = (string)$pdo->query('SELECT `skills_text` FROM `users` WHERE `id` = ' . $userId)->fetchColumn();

    $verifyMarital = gig_profile_v2_write_legacy_profile_verification($pdo, $userId, 'marital_status', 'marital_status:legacy');
    $messages['verify_ok_marital'] = $verifyMarital['ok'] === true;
    $v2AfterMarital = (int)$pdo->query('SELECT COUNT(*) FROM `profile_v2_records` WHERE `user_id` = ' . $userId)->fetchColumn();
    $messages['verify_ok_marital_no_v2_insert'] = $v2Before === $v2AfterMarital;
    $messages['verify_ok_marital_users_unchanged'] = (string)$pdo->query('SELECT `marital_status` FROM `users` WHERE `id` = ' . $userId)->fetchColumn() === $legacyMarital;

    $verifySkills = gig_profile_v2_write_legacy_profile_verification($pdo, $userId, 'skills', 'skills:legacy');
    $messages['verify_ok_skills'] = $verifySkills['ok'] === true;
    $v2AfterSkills = (int)$pdo->query('SELECT COUNT(*) FROM `profile_v2_records` WHERE `user_id` = ' . $userId)->fetchColumn();
    $messages['verify_ok_skills_no_v2_insert'] = $v2AfterMarital === $v2AfterSkills;
    $messages['verify_ok_skills_users_unchanged'] = (string)$pdo->query('SELECT `skills_text` FROM `users` WHERE `id` = ' . $userId)->fetchColumn() === $legacySkills;

    $alternatives = array_values(array_filter(
        gig_profile_v2_question_choices($pdo, $state['valid'], $state['snoozed'], 'verify'),
        static fn(array $q): bool => ($q['target_key'] ?? '') !== 'certification'
    ));
    $messages['switch_has_alternatives'] = $alternatives !== [];

    echo 'DB_RUNTIME:' . PHP_EOL;
    echo '  verify_refs: ' . implode(', ', $refs) . PHP_EOL;
    foreach ($messages as $k => $ok) {
        echo '  ' . $k . ': ' . ($ok ? 'PASS' : 'FAIL') . PHP_EOL;
        if (!$ok) {
            $dbPass = false;
        }
    }
} catch (Throwable $e) {
    $dbPass = false;
    echo 'DB_RUNTIME: ERROR ' . $e->getMessage() . PHP_EOL;
} finally {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
}

exit($allStaticPass && $dbPass ? 0 : 1);