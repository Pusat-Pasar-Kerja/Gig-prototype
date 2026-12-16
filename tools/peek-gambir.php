<?php
require_once dirname(__DIR__) . '/includes/profile-v2-wilayah-service.php';
$dists = gig_wilayah_v2_fetch_json('districts/3173.json');
foreach ($dists as $d) {
    if (stripos((string)$d['name'], 'GAMBIR') !== false) {
        echo "DIST " . $d['id'] . " " . $d['name'] . PHP_EOL;
        $v = gig_wilayah_v2_fetch_json('villages/' . $d['id'] . '.json');
        foreach (array_slice($v, 0, 5) as $x) {
            echo "  " . $x['id'] . " " . $x['name'] . PHP_EOL;
        }
    }
}