<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/progressive-profiling-v2.php';
$pdo = gig_db();
if (!$pdo) {
    exit(1);
}
$ok = 0;
foreach (gig_profiling_v2_default_catalog_definitions() as $target => $def) {
    $stmt = $pdo->prepare('SELECT `question_new`, `question_verify` FROM `profiling_questions` WHERE `target_column` = :tk AND `is_catalog_default` = 1 LIMIT 1');
    $stmt->execute([':tk' => $target]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row || $row['question_new'] !== $def['question_new'] || $row['question_verify'] !== $def['question_verify']) {
        echo "MISMATCH {$target}\n";
        continue;
    }
    echo "OK {$target}\n";
    $ok++;
}
echo "Matched {$ok}/8\n";
exit($ok === 8 ? 0 : 2);