<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit(1);
}
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/profile-v2-nudge.php';

$pdo = gig_db();
$uid = 1;
$target = 'training';
gig_profile_v2_clear_not_have_snooze($pdo, $uid, $target);
$key = gig_profile_v2_snooze_meta_key($uid, $target);
if ($key === '' || !gig_profile_v2_profiling_meta_storage_ready($pdo)) {
    fwrite(STDERR, "meta not ready\n");
    exit(2);
}
$until = date('Y-m-d H:i:s', strtotime('+1 month'));
$pdo->prepare('
    INSERT INTO `profiling_meta` (`meta_key`, `meta_value`)
    VALUES (:k, :v)
    ON DUPLICATE KEY UPDATE `meta_value` = VALUES(`meta_value`)
')->execute([':k' => $key, ':v' => $until]);
$active = gig_profile_v2_active_snoozes($pdo, $uid);
if (!isset($active[$target])) {
    fwrite(STDERR, "meta read fail\n");
    exit(3);
}
gig_profile_v2_clear_not_have_snooze($pdo, $uid, $target);
echo "PASS meta_fallback_read\n";