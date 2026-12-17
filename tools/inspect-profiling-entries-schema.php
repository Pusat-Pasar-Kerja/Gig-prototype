<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/db.php';
require dirname(__DIR__) . '/includes/profile-v2-nudge.php';

$pdo = gig_db();
if (!$pdo) {
    fwrite(STDERR, "No DB connection\n");
    exit(1);
}
foreach (['source_ref', 'entry_json', 'last_verified_at', 'target_key'] as $col) {
    $meta = gig_profile_v2_column_meta($pdo, 'user_profiling_entries', $col);
    echo $col . ': ' . json_encode($meta, JSON_UNESCAPED_UNICODE) . PHP_EOL;
}
$idx = $pdo->query("SHOW INDEX FROM `user_profiling_entries` WHERE Key_name = 'uq_user_profiling_source_ref'")->fetch(PDO::FETCH_ASSOC);
echo 'uq_user_profiling_source_ref: ' . json_encode($idx ?: null) . PHP_EOL;