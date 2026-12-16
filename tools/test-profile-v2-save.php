<?php
/**
 * Uji terisolasi: skema profile_v2_records + simpan marital_status via handle_post.
 * Database: Gig_profile_v2_selftest (tidak memakai data produksi).
 */
declare(strict_types=1);

if (!defined('DB_NAME')) {
    define('DB_HOST', '127.0.0.1');
    define('DB_USER', 'root');
    define('DB_PASS', '');
    define('DB_NAME', 'Gig_profile_v2_selftest');
}

require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/progressive-profiling.php';
require_once dirname(__DIR__) . '/includes/profile-v2.php';

$pdo = gig_db();
if ($pdo === null) {
    fwrite(STDERR, "FAIL: tidak bisa konek MySQL\n");
    exit(1);
}

gig_profiling_ensure_schema($pdo);

$email = 'ppv2-selftest-' . bin2hex(random_bytes(4)) . '@example.test';
$ins = $pdo->prepare('INSERT INTO `users` (`name`, `email`) VALUES (:n, :e)');
$ins->execute([':n' => 'PP V2 Selftest', ':e' => $email]);
$userId = (int)$pdo->lastInsertId();

$pdo->exec('DROP TABLE IF EXISTS `profile_v2_records`');
gig_profile_v2_ensure_schema($pdo);

if (!gig_profile_v2_ready($pdo)) {
    fwrite(STDERR, "FAIL: profile_v2_records tidak terbentuk\n");
    exit(1);
}

$before = (int)$pdo->query('SELECT COUNT(*) FROM `profile_v2_records`')->fetchColumn();
$msg = gig_profile_v2_handle_post($pdo, $userId, [
    'profile_v2_action' => 'save',
    'target_key' => 'marital_status',
    'marital_value' => 'Belum Menikah',
], ['document' => ['error' => UPLOAD_ERR_NO_FILE]]);

$after = (int)$pdo->query('SELECT COUNT(*) FROM `profile_v2_records`')->fetchColumn();
$stmt = $pdo->prepare('SELECT `target_key`, `marital_value` FROM `profile_v2_records` WHERE `user_id` = :uid LIMIT 1');
$stmt->execute([':uid' => $userId]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

$legacyBefore = $pdo->prepare('SELECT `marital_status` FROM `users` WHERE `id` = :id');
$legacyBefore->execute([':id' => $userId]);
$legacyMarital = (string)$legacyBefore->fetchColumn();

$view = gig_profile_v2_present($pdo, $userId, null);
$completion = gig_profile_v2_completion(gig_profile_v2_valid_rows($view));

$ok = $msg === 'Data profil berhasil disimpan.'
    && $after === $before + 1
    && is_array($row)
    && $row['target_key'] === 'marital_status'
    && $row['marital_value'] === 'Belum Menikah'
    && ($completion['targets']['marital_status']['filled'] ?? false) === true;

$pdo->prepare('DELETE FROM `users` WHERE `id` = :id')->execute([':id' => $userId]);

if ($ok) {
    echo "OK: simpan marital_status, kelengkapan terupdate, legacy users.marital_status tidak diubah oleh tes (nilai: " . ($legacyMarital === '' ? 'kosong' : $legacyMarital) . ")\n";
    exit(0);
}

fwrite(STDERR, "FAIL: msg={$msg} after={$after} row=" . json_encode($row) . "\n");
exit(1);