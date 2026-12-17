<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/profile-v2-wilayah-service.php';

$resolved = gig_wilayah_v2_resolve('DKI Jakarta', 'Kota Adm. Jakarta Pusat', 'Menteng', 'Menteng');
if (empty($resolved['mapped'])) {
    fwrite(STDERR, "FAIL resolve: " . json_encode($resolved, JSON_UNESCAPED_UNICODE) . "\n");
    exit(1);
}
echo "OK resolve: " . $resolved['village'] . ', ' . $resolved['district'] . ', ' . $resolved['city'] . ', ' . $resolved['province'] . "\n";
exit(0);