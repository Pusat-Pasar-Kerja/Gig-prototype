<?php
/**
 * Uji terisolasi question_verify (rollback). Tidak memakai akun Tessa.
 * CLI: php tools/test-verify-ok-isolated.php
 */
declare(strict_types=1);

require dirname(__DIR__) . '/includes/db.php';
require dirname(__DIR__) . '/includes/profile-v2.php';
require dirname(__DIR__) . '/includes/profile-v2-nudge.php';

$pdo = gig_db();
if (!$pdo) {
    fwrite(STDERR, "DB unavailable\n");
    exit(1);
}

$schema = gig_profile_v2_profiling_entries_verify_ready($pdo);
echo 'schema: ' . json_encode($schema, JSON_UNESCAPED_UNICODE) . PHP_EOL;
if (!$schema['ready']) {
    exit(2);
}

$email = 'pp-verify-isolated+' . date('Ymd') . '@local.test';
$pdo->beginTransaction();
try {
    $pdo->exec("DELETE FROM `users` WHERE `email` = " . $pdo->quote($email));
    $insUser = $pdo->prepare('INSERT INTO `users` (`name`, `email`) VALUES (:n, :e)');
    $insUser->execute([':n' => 'PP Verify Test', ':e' => $email]);
    $userId = (int)$pdo->lastInsertId();

    gig_profile_v2_ensure_schema($pdo);
    $post = [
        'profile_v2_action' => 'save',
        'target_key' => 'education',
        'entry_id' => '0',
        'edu_level' => 'S1',
        'school_name' => 'Universitas Uji Verifikasi',
        'major_name' => 'Ilmu Uji',
        'start_year' => '2018',
        'end_year' => '2022',
    ];
    $msg = gig_profile_v2_handle_post($pdo, $userId, $post, ['document' => ['error' => UPLOAD_ERR_NO_FILE]]);
    if (!str_starts_with($msg, 'Data profil berhasil')) {
        throw new RuntimeException('Insert education failed: ' . $msg);
    }
    $eduId = (int)$pdo->query("SELECT `id` FROM `profile_v2_records` WHERE `user_id` = {$userId} AND `target_key` = 'education' ORDER BY `id` DESC LIMIT 1")->fetchColumn();
    $filledBefore = (int)$pdo->query("SELECT COUNT(*) FROM `profile_v2_records` WHERE `user_id` = {$userId} AND `target_key` = 'education'")->fetchColumn();

    $bad = gig_profile_v2_write_profile_verification($pdo, $userId, 'education', $eduId + 99999);
    echo 'reject_other_id: ' . ($bad['ok'] === false ? 'ok' : 'FAIL') . PHP_EOL;

    $ok = gig_profile_v2_write_profile_verification($pdo, $userId, 'education', $eduId);
    echo 'verify_ok: ' . json_encode($ok, JSON_UNESCAPED_UNICODE) . PHP_EOL;
    if (!$ok['ok']) {
        throw new RuntimeException('Verify failed');
    }
    $filledAfter = (int)$pdo->query("SELECT COUNT(*) FROM `profile_v2_records` WHERE `user_id` = {$userId} AND `target_key` = 'education'")->fetchColumn();
    echo 'no_duplicate: ' . ($filledBefore === $filledAfter ? 'ok' : 'FAIL') . PHP_EOL;

    $re = gig_profile_v2_write_profile_verification($pdo, $userId, 'education', $eduId);
    echo 'verify_again: ' . ($re['ok'] ? 'ok' : 'FAIL') . PHP_EOL;

    echo "source_ref={$ok['source_ref']}\n";
    echo "PASS (rolled back)\n";
} catch (Throwable $e) {
    echo 'ERROR: ' . $e->getMessage() . PHP_EOL;
} finally {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
}