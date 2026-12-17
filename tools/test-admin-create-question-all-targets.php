<?php
/**
 * Uji penambahan pertanyaan admin untuk 8 target V2 (input_type otomatis).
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

gig_profiling_v2_ensure_question_columns($pdo);
$categoryId = (int)$pdo->query("SELECT `id` FROM `profiling_categories` ORDER BY `id` ASC LIMIT 1")->fetchColumn();
if ($categoryId <= 0) {
    fwrite(STDERR, "Kategori tidak ditemukan.\n");
    exit(1);
}

$expectedTypes = gig_profiling_v2_target_default_input_types();
$insertedIds = [];
$errors = 0;

foreach (gig_profiling_v2_target_keys() as $target) {
    $qn = 'Uji otomatis question_new ' . $target . ' ' . date('His');
    $qv = $target === 'language'
        ? 'Uji verifikasi {language} level {value}?'
        : 'Uji verifikasi {value}?';
    if (gig_profiling_v2_validate_question_input($target, $qn, $qv, 'text') === null) {
        echo "FAIL reject manipulated input_type {$target}\n";
        $errors++;
        continue;
    }
    $err = gig_profiling_v2_validate_question_input($target, $qn, $qv, null);
    if ($err !== null) {
        echo "FAIL validate {$target}: {$err}\n";
        $errors++;
        continue;
    }
    $inputType = gig_profiling_v2_input_type_for_target($target);
    if ($inputType !== ($expectedTypes[$target] ?? '')) {
        echo "FAIL type map {$target}\n";
        $errors++;
        continue;
    }
    $stmt = $pdo->prepare('
        INSERT INTO `profiling_questions`
            (`category_id`, `target_column`, `question_new`, `question_verify`, `input_type`, `options_json`, `is_active`, `is_v2`, `is_catalog_default`)
        VALUES
            (:cid, :tk, :qn, :qv, :it, :opt, 1, 1, 0)
    ');
    $stmt->execute([
        ':cid' => $categoryId,
        ':tk' => $target,
        ':qn' => $qn,
        ':qv' => $qv,
        ':it' => $inputType,
        ':opt' => gig_profiling_v2_options_json_for_target($target),
    ]);
    $id = (int)$pdo->lastInsertId();
    $insertedIds[] = $id;
    $payload = gig_profile_v2_question_payload($pdo, $target, 'new', null, [], gig_profiling_v2_pick_question_row($pdo, $target, 0));
    if (($payload['input_type'] ?? '') !== $inputType) {
        echo "FAIL payload input_type {$target}\n";
        $errors++;
        continue;
    }
    echo "OK {$target} -> {$inputType} (id {$id})\n";
}

if ($insertedIds !== []) {
    $ph = implode(',', array_fill(0, count($insertedIds), '?'));
    $del = $pdo->prepare("DELETE FROM `profiling_questions` WHERE `id` IN ({$ph})");
    $del->execute($insertedIds);
}

exit($errors === 0 ? 0 : 2);