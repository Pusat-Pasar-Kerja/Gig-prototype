<?php
require_once dirname(__DIR__) . '/includes/profile-v2-wilayah-service.php';
$r = gig_wilayah_v2_fetch_json('regencies/31.json');
foreach ($r as $x) {
    if (stripos((string)$x['name'], 'pusat') !== false || stripos((string)$x['name'], 'jakarta') !== false) {
        echo $x['id'] . ' | ' . $x['name'] . PHP_EOL;
    }
}