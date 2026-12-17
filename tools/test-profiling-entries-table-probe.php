<?php
/**
 * Uji deteksi tabel user_profiling_entries memakai gig_db() (sama dengan save_nudge / get_nudge v2).
 * Hanya CLI, read-only kecuali test-verify-ok-isolated dipanggil terpisah.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "CLI only\n";
    exit(1);
}

require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/profile-v2-nudge.php';

$report = [
    'generated_at' => date('c'),
    'pdo_source' => 'gig_db()',
    'db_constants' => [
        'DB_HOST' => defined('DB_HOST') ? DB_HOST : null,
        'DB_NAME' => defined('DB_NAME') ? DB_NAME : null,
    ],
];

$pdo = gig_db();
if (!$pdo instanceof PDO) {
    $report['connection'] = ['ok' => false, 'code' => 'no_pdo'];
    echo json_encode($report, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . PHP_EOL;
    exit(2);
}

$report['connection'] = array_merge(
    ['ok' => true],
    gig_profile_v2_connection_identity($pdo)
);
$report['profile_v2_ready'] = gig_profile_v2_ready($pdo);
$report['table_probe'] = gig_profile_v2_table_probe($pdo, 'user_profiling_entries');
$report['table_exists_helper'] = gig_profile_v2_table_exists($pdo, 'user_profiling_entries');
$report['table_readable'] = gig_profile_v2_table_readable($pdo, 'user_profiling_entries');
$report['verify_ready'] = gig_profile_v2_profiling_entries_verify_ready($pdo);
$report['columns'] = [];
foreach (['source_ref', 'entry_json', 'last_verified_at'] as $col) {
    $report['columns'][$col] = gig_profile_v2_column_meta($pdo, 'user_profiling_entries', $col) !== null;
}

$report['status'] = ($report['verify_ready']['ready'] ?? false) ? 'ready' : 'not_ready';
echo json_encode($report, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . PHP_EOL;
exit(($report['verify_ready']['ready'] ?? false) ? 0 : 1);