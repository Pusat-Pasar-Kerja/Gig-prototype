<?php
require_once dirname(__DIR__) . '/includes/profile-v2-wilayah-service.php';
$r = gig_wilayah_v2_fetch_json('villages/3173020.json');
foreach ($r as $x) {
    if (stripos((string)$x['name'], 'menteng') !== false) {
        echo $x['id'] . ' | ' . $x['name'] . PHP_EOL;
    }
}