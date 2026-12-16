<?php
/**
 * Sinkronisasi katalog Progressive Profiling V2 (CLI).
 * Usage: php tools/sync-profiling-v2-catalog.php
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/progressive-profiling.php';
require_once dirname(__DIR__) . '/includes/progressive-profiling-v2.php';

$pdo = gig_db();
if ($pdo === null) {
    fwrite(STDERR, "Database tidak tersedia.\n");
    exit(1);
}

gig_profiling_ensure_schema($pdo);
gig_profiling_v2_sync_default_catalog($pdo);

$count = (int)$pdo->query("
    SELECT COUNT(*) FROM `profiling_questions`
    WHERE `is_v2` = 1 AND `is_active` = 1 AND `target_column` IN (
        'marital_status','certification','achievement','language',
        'education','training','work_experience','skills'
    )
")->fetchColumn();

echo "Katalog V2 tersinkron. Pertanyaan V2 aktif: {$count}\n";