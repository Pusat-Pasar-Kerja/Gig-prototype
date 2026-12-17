<?php
declare(strict_types=1);
$_GET = ['action' => 'list', 'level' => 'province'];
ob_start();
include dirname(__DIR__) . '/wilayah-v2.php';
$out = ob_get_clean();
$data = json_decode($out, true);
if (!is_array($data) || ($data['status'] ?? '') !== 'ok') {
    fwrite(STDERR, "FAIL: " . $out . "\n");
    exit(1);
}
$count = count($data['items'] ?? []);
echo "OK: {$count} provinsi dari " . ($data['source'] ?? '') . "\n";
exit($count >= 30 ? 0 : 1);