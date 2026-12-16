<?php
/**
 * Memastikan teks Pop-up V2 (payload API) sama dengan baris aktif di Daftar Pertanyaan Admin.
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/progressive-profiling.php';
require_once dirname(__DIR__) . '/includes/progressive-profiling-v2.php';
require_once dirname(__DIR__) . '/includes/profile-v2-nudge.php';

$pdo = gig_db();
if ($pdo === null) {
    fwrite(STDERR, "DB tidak tersedia.\n");
    exit(1);
}

gig_profiling_v2_maybe_sync_catalog($pdo);
$grouped = gig_profiling_v2_active_questions_grouped($pdo);
$errors = 0;

foreach (gig_profiling_v2_target_keys() as $target) {
    $dbRow = $grouped[$target][0] ?? null;
    if ($dbRow === null) {
        echo "MISSING active question for {$target}\n";
        $errors++;
        continue;
    }
    $payloadNew = gig_profile_v2_question_payload($pdo, $target, 'new', null, [], $dbRow);
    $dbNew = (string)$dbRow['question_new'];
    $dbVerify = (string)$dbRow['question_verify'];
    $apiNew = (string)($payloadNew['question_new'] ?? '');
    $apiVerifyTpl = (string)($payloadNew['question_verify'] ?? '');
    if ($apiNew !== $dbNew || $apiVerifyTpl !== $dbVerify) {
        echo "MISMATCH {$target}\n";
        $errors++;
        continue;
    }
    if (($payloadNew['question_text'] ?? '') !== $dbNew) {
        echo "MISMATCH question_text new {$target}\n";
        $errors++;
        continue;
    }
    echo "OK {$target}\n";
}

exit($errors === 0 ? 0 : 2);