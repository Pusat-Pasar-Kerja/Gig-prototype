<?php
/**
 * Uji penyimpanan penundaan Belum memiliki (tabel snooze atau profiling_meta).
 * Rollback meta; baris snooze tabel dihapus jika dibuat uji.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/profile-v2-nudge.php';
require_once dirname(__DIR__) . '/includes/progressive-profiling-v2.php';

$pdo = gig_db();
if (!$pdo instanceof PDO) {
    fwrite(STDERR, "No DB\n");
    exit(2);
}

$userId = (int)$pdo->query('SELECT `id` FROM `users` ORDER BY `id` ASC LIMIT 1')->fetchColumn();
if ($userId <= 0) {
    fwrite(STDERR, "No user\n");
    exit(3);
}

$target = 'certification';
$metaKey = gig_profile_v2_snooze_meta_key($userId, $target);
$tableReady = gig_profile_v2_snooze_table_ready($pdo);
$metaReady = gig_profile_v2_profiling_meta_storage_ready($pdo);

if (!$tableReady && !$metaReady) {
    fwrite(STDERR, "No snooze storage\n");
    exit(4);
}

$beforeValid = gig_profile_v2_state($pdo, $userId);
$beforeFilled = (int)($beforeValid['completion']['filled'] ?? 0);
$createdTableId = null;

try {
    gig_profile_v2_clear_not_have_snooze($pdo, $userId, $target);

    $save = gig_profile_v2_save_not_have_snooze($pdo, $userId, $target);
    if (!$save['ok']) {
        throw new RuntimeException($save['message']);
    }

    $active = gig_profile_v2_active_snoozes($pdo, $userId);
    if (!isset($active[$target])) {
        throw new RuntimeException('active_snoozes missing target after save');
    }

    $choices = gig_profile_v2_question_choices($pdo, $beforeValid['valid'], $active, 'new');
    foreach ($choices as $q) {
        if (($q['target_key'] ?? '') === $target) {
            throw new RuntimeException('snoozed target still in question_new choices');
        }
    }

    $afterValid = gig_profile_v2_state($pdo, $userId);
    $afterFilled = (int)($afterValid['completion']['filled'] ?? 0);
    if ($afterFilled !== $beforeFilled) {
        throw new RuntimeException('completion changed after snooze-only save');
    }

    $snapshot = gig_profile_v2_admin_target_snapshot($pdo, $userId, ['id' => $userId, 'email' => 'test@local']);
    $certRow = null;
    foreach ($snapshot as $row) {
        if (($row['key'] ?? '') === $target) {
            $certRow = $row;
            break;
        }
    }
    if (!$certRow || empty($certRow['snoozed_not_have'])) {
        throw new RuntimeException('admin snapshot missing snoozed_not_have');
    }

    gig_profile_v2_clear_not_have_snooze($pdo, $userId, $target);
    $cleared = gig_profile_v2_active_snoozes($pdo, $userId);
    if (isset($cleared[$target])) {
        throw new RuntimeException('snooze still active after clear');
    }

    $choicesAfter = gig_profile_v2_question_choices($pdo, $beforeValid['valid'], [], 'new');
    $canPickCert = false;
    foreach ($choicesAfter as $q) {
        if (($q['target_key'] ?? '') === $target) {
            $canPickCert = true;
            break;
        }
    }
    if (!$canPickCert && ($beforeValid['valid'][$target] ?? []) === []) {
        throw new RuntimeException('certification not eligible for question_new after clear');
    }

    echo json_encode([
        'status' => 'PASS',
        'user_id' => $userId,
        'storage' => $tableReady ? 'user_profiling_snoozes' : 'profiling_meta',
        'meta_key' => $metaKey,
        'profile_filled' => $beforeFilled,
    ], JSON_UNESCAPED_UNICODE) . PHP_EOL;
    exit(0);
} catch (Throwable $e) {
    try {
        gig_profile_v2_clear_not_have_snooze($pdo, $userId, $target);
    } catch (Throwable $cleanup) {
    }
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(99);
}