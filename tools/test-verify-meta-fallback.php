<?php
/**
 * Uji penyimpanan verifikasi via profiling_meta (tanpa user_profiling_entries).
 * Rollback — tidak menyentuh data profil.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/profile-v2-nudge.php';

$pdo = gig_db();
if (!$pdo instanceof PDO) {
    fwrite(STDERR, "No DB\n");
    exit(2);
}

if (!gig_profile_v2_profiling_meta_storage_ready($pdo)) {
    fwrite(STDERR, "profiling_meta not ready\n");
    exit(3);
}

$row = $pdo->query("
    SELECT r.`user_id`, r.`id`
    FROM `profile_v2_records` r
    WHERE r.`target_key` = 'education'
    ORDER BY r.`id` ASC
    LIMIT 1
")->fetch(PDO::FETCH_ASSOC);
if (!is_array($row)) {
    fwrite(STDERR, "No education row in profile_v2_records\n");
    exit(4);
}
$userId = (int)$row['user_id'];
$eduId = (int)$row['id'];

$ref = gig_profile_v2_source_ref('education', $eduId);
$key = gig_profile_v2_verify_meta_key($userId, $ref);
if ($key === '') {
    fwrite(STDERR, "Bad meta key\n");
    exit(6);
}

try {
    $cntStmt = $pdo->prepare('SELECT COUNT(*) FROM `profile_v2_records` WHERE `user_id` = :uid AND `target_key` = \'education\'');
    $cntStmt->execute([':uid' => $userId]);
    $beforeCount = (int)$cntStmt->fetchColumn();

    $ok = gig_profile_v2_record_verification_meta($pdo, $userId, $ref);
    if (!$ok) {
        throw new RuntimeException('record_verification_meta failed');
    }

    $map = gig_profile_v2_verified_map_from_meta($pdo, $userId);
    if (!isset($map[$ref])) {
        throw new RuntimeException('verified_map_from_meta missing ref');
    }

    $cntStmt->execute([':uid' => $userId]);
    $afterCount = (int)$cntStmt->fetchColumn();
    if ($afterCount !== $beforeCount) {
        throw new RuntimeException('profile_v2_records count changed');
    }

    $pdo->prepare('DELETE FROM `profiling_meta` WHERE `meta_key` = :k')->execute([':k' => $key]);

    echo json_encode([
        'status' => 'PASS',
        'user_id' => $userId,
        'source_ref' => $ref,
        'meta_key' => $key,
        'profile_v2_rows' => $beforeCount,
    ], JSON_UNESCAPED_UNICODE) . PHP_EOL;
    exit(0);
} catch (Throwable $e) {
    try {
        $pdo->prepare('DELETE FROM `profiling_meta` WHERE `meta_key` = :k')->execute([':k' => $key]);
    } catch (Throwable $cleanup) {
    }
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(99);
}