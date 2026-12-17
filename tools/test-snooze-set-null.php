<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit(1);
}
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/profile-v2-nudge.php';
require_once dirname(__DIR__) . '/includes/progressive-profiling-v2.php';

$pdo = gig_db();
$userRow = $pdo->query('SELECT * FROM `users` WHERE `id` = 1 LIMIT 1')->fetch(PDO::FETCH_ASSOC);
if (!is_array($userRow)) {
    fwrite(STDERR, "user 1 missing\n");
    exit(2);
}
$target = 'certification';
gig_profile_v2_clear_not_have_snooze($pdo, 1, $target);
$save = gig_profile_v2_save_not_have_snooze($pdo, 1, $target);
if (!$save['ok']) {
    fwrite(STDERR, $save['message'] . "\n");
    exit(3);
}
$snapBefore = null;
foreach (gig_profile_v2_admin_target_snapshot($pdo, 1, $userRow) as $row) {
    if (($row['key'] ?? '') === $target) {
        $snapBefore = $row;
    }
}
if (!$snapBefore || empty($snapBefore['snoozed_not_have'])) {
    fwrite(STDERR, "snapshot before set null wrong\n");
    exit(4);
}
$msg = gig_profile_v2_simulation_clear_target($pdo, 1, $target, $userRow);
if (!str_starts_with($msg, 'Penundaan untuk')) {
    fwrite(STDERR, "unexpected: $msg\n");
    exit(5);
}
$active = gig_profile_v2_active_snoozes($pdo, 1);
if (isset($active[$target])) {
    fwrite(STDERR, "snooze still present\n");
    exit(6);
}
$snapAfter = null;
foreach (gig_profile_v2_admin_target_snapshot($pdo, 1, $userRow) as $row) {
    if (($row['key'] ?? '') === $target) {
        $snapAfter = $row;
    }
}
if (!$snapAfter || ($snapAfter['value'] ?? '') !== 'Belum ada data' || !empty($snapAfter['snoozed_not_have'])) {
    fwrite(STDERR, "snapshot after set null wrong\n");
    exit(7);
}
echo "PASS snooze_set_null\n";