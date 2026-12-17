<?php
/**
 * Pastikan redaksi admin penundaan konsisten untuk keempat target Belum memiliki.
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

$userRow = $pdo->query('SELECT * FROM `users` WHERE `id` = 1 LIMIT 1')->fetch(PDO::FETCH_ASSOC);
if (!is_array($userRow)) {
    fwrite(STDERR, "user 1 missing\n");
    exit(3);
}

$uid = 1;
$expectedLabels = gig_profiling_v2_history_choice_detail_labels();
$displayValue = gig_profile_v2_admin_not_have_display_value();
$skipped = [];
$tested = [];

try {
    foreach ($expectedLabels as $target => $label) {
        gig_profile_v2_clear_not_have_snooze($pdo, $uid, $target);
        $state = gig_profile_v2_state($pdo, $uid);
        if (($state['valid'][$target] ?? []) !== []) {
            $skipped[] = $target;
            continue;
        }
        $save = gig_profile_v2_save_not_have_snooze($pdo, $uid, $target);
        if (!$save['ok']) {
            throw new RuntimeException($target . ': ' . $save['message']);
        }
        $row = null;
        foreach (gig_profile_v2_admin_target_snapshot($pdo, $uid, $userRow) as $snap) {
            if (($snap['key'] ?? '') === $target) {
                $row = $snap;
                break;
            }
        }
        if (!$row || empty($row['snoozed_not_have'])) {
            throw new RuntimeException($target . ': missing snoozed_not_have');
        }
        if (($row['value'] ?? '') !== $displayValue) {
            throw new RuntimeException($target . ': wrong value');
        }
        if (($row['mode'] ?? '') !== 'NEW') {
            throw new RuntimeException($target . ': mode not NEW');
        }
        $wantNote = gig_profile_v2_admin_not_have_snooze_note($label);
        if (($row['note'] ?? '') !== $wantNote) {
            throw new RuntimeException($target . ': note mismatch');
        }
        gig_profile_v2_clear_not_have_snooze($pdo, $uid, $target);
        $after = null;
        foreach (gig_profile_v2_admin_target_snapshot($pdo, $uid, $userRow) as $snap) {
            if (($snap['key'] ?? '') === $target) {
                $after = $snap;
                break;
            }
        }
        if (!$after || ($after['value'] ?? '') !== 'Belum ada data' || !empty($after['snoozed_not_have'])) {
            throw new RuntimeException($target . ': clear snapshot wrong');
        }
        $tested[] = $target;
    }

    foreach (['marital_status', 'language', 'education', 'skills'] as $other) {
        if (!empty($expectedLabels[$other])) {
            throw new RuntimeException('history labels leaked non-history key');
        }
    }

    if ($tested === [] && $skipped === array_keys($expectedLabels)) {
        fwrite(STDERR, "No empty history targets to test on user 1\n");
        exit(4);
    }

    echo json_encode([
        'status' => 'PASS',
        'tested' => $tested,
        'skipped_has_profile_data' => $skipped,
        'expected_labels' => $expectedLabels,
    ], JSON_UNESCAPED_UNICODE) . PHP_EOL;
    exit(0);
} catch (Throwable $e) {
    foreach (array_keys($expectedLabels) as $target) {
        try {
            gig_profile_v2_clear_not_have_snooze($pdo, $uid, $target);
        } catch (Throwable $cleanup) {
        }
    }
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(99);
}