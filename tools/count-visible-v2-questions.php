<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/progressive-profiling-v2.php';
$pdo = gig_db();
gig_profiling_v2_prune_retired_list_rows($pdo);
$sql = "SELECT COUNT(*) FROM `profiling_questions`
    WHERE `is_v2` = 1 AND COALESCE(`is_archived`, 0) = 0
      AND `target_column` IN ('marital_status','certification','achievement','language','education','training','work_experience','skills')";
echo (int)$pdo->query($sql)->fetchColumn() . PHP_EOL;