<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/db.php';
$pdo = gig_db();
if (!$pdo) { exit(1); }
$rows = $pdo->query('SELECT `id`,`target_column`,`is_catalog_default`,`is_active`,`is_v2` FROM `profiling_questions` ORDER BY `target_column`,`id`')->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $r) {
    echo json_encode($r, JSON_UNESCAPED_UNICODE) . PHP_EOL;
}