<?php
declare(strict_types=1);

/**
 * Data wilayah administratif Indonesia (Kemendagri via API publik emsifa).
 * Cakupan: Provinsi → Kab/Kota → Kecamatan → Kelurahan/Desa.
 * Disimpan ke cache file (bukan migrasi database).
 */
const GIG_WILAYAH_V2_SOURCE = 'https://www.emsifa.com/api-wilayah-indonesia/api/';
const GIG_WILAYAH_V2_SOURCE_LABEL = 'API Wilayah Indonesia (emsifa.com, data Kemendagri)';

function gig_wilayah_v2_cache_dir(): string
{
    return dirname(__DIR__) . '/data/wilayah-cache';
}

function gig_wilayah_v2_cache_path(string $key): string
{
    return gig_wilayah_v2_cache_dir() . '/' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $key) . '.json';
}

function gig_wilayah_v2_fetch_json(string $relativePath): array
{
    $relativePath = ltrim($relativePath, '/');
    $cacheFile = gig_wilayah_v2_cache_path($relativePath);
    if (is_file($cacheFile)) {
        $cached = json_decode((string)file_get_contents($cacheFile), true);
        if (is_array($cached)) {
            return $cached;
        }
    }

    $url = GIG_WILAYAH_V2_SOURCE . $relativePath;
    $context = stream_context_create([
        'http' => [
            'timeout' => 20,
            'header' => "Accept: application/json\r\nUser-Agent: Gig-prototype-WilayahV2\r\n",
        ],
        'ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true,
        ],
    ]);
    $raw = @file_get_contents($url, false, $context);
    if ($raw === false) {
        throw new RuntimeException('Gagal memuat data wilayah dari sumber resmi. Periksa koneksi server.');
    }
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        throw new RuntimeException('Format data wilayah tidak valid.');
    }

    $dir = gig_wilayah_v2_cache_dir();
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('Folder cache wilayah tidak dapat dibuat.');
    }
    file_put_contents($cacheFile, $raw);

    return $data;
}

function gig_wilayah_v2_normalize_name(string $name): string
{
    $name = trim($name);
    $name = preg_replace('/[.\-]/u', ' ', $name) ?? $name;
    $name = preg_replace('/\b(administrasi|adm)\b/iu', '', $name) ?? $name;
    $name = preg_replace('/\s+/u', ' ', $name) ?? $name;
    $name = preg_replace('/\bkota\s+kota\b/iu', 'kota', $name) ?? $name;
    return mb_strtolower(trim($name));
}

function gig_wilayah_v2_find_by_name(array $rows, string $wanted): ?array
{
    $target = gig_wilayah_v2_normalize_name($wanted);
    if ($target === '') {
        return null;
    }
    foreach ($rows as $row) {
        if (!is_array($row)) {
            continue;
        }
        $name = (string)($row['name'] ?? '');
        if (gig_wilayah_v2_normalize_name($name) === $target) {
            return $row;
        }
    }
    foreach ($rows as $row) {
        if (!is_array($row)) {
            continue;
        }
        $name = (string)($row['name'] ?? '');
        $norm = gig_wilayah_v2_normalize_name($name);
        if ($name !== '' && (str_contains($norm, $target) || str_contains($target, $norm))) {
            return $row;
        }
    }
  foreach ($rows as $row) {
        if (!is_array($row)) {
            continue;
        }
        $tokens = array_values(array_filter(explode(' ', $target)));
        $name = gig_wilayah_v2_normalize_name((string)($row['name'] ?? ''));
        if ($name === '' || $tokens === []) {
            continue;
        }
        $hits = 0;
        foreach ($tokens as $token) {
            if (strlen($token) >= 3 && str_contains($name, $token)) {
                $hits++;
            }
        }
        if ($hits >= max(2, (int)ceil(count($tokens) * 0.6))) {
            return $row;
        }
    }
    return null;
}

function gig_wilayah_v2_map_rows(array $rows): array
{
    $items = [];
    foreach ($rows as $row) {
        if (!is_array($row) || !isset($row['id'], $row['name'])) {
            continue;
        }
        $items[] = [
            'id' => (string)$row['id'],
            'name' => (string)$row['name'],
        ];
    }
    usort($items, static fn(array $a, array $b): int => strcasecmp($a['name'], $b['name']));
    return $items;
}

function gig_wilayah_v2_list(string $level, string $parentId = ''): array
{
    $level = strtolower(trim($level));
    $parentId = trim($parentId);

    if ($level === 'province' || $level === 'provinces') {
        return gig_wilayah_v2_map_rows(gig_wilayah_v2_fetch_json('provinces.json'));
    }
    if ($level === 'regency' || $level === 'regencies') {
        if ($parentId === '') {
            throw new InvalidArgumentException('Parameter parent (id provinsi) wajib untuk kabupaten/kota.');
        }
        return gig_wilayah_v2_map_rows(gig_wilayah_v2_fetch_json('regencies/' . rawurlencode($parentId) . '.json'));
    }
    if ($level === 'district' || $level === 'districts') {
        if ($parentId === '') {
            throw new InvalidArgumentException('Parameter parent (id kab/kota) wajib untuk kecamatan.');
        }
        return gig_wilayah_v2_map_rows(gig_wilayah_v2_fetch_json('districts/' . rawurlencode($parentId) . '.json'));
    }
    if ($level === 'village' || $level === 'villages') {
        if ($parentId === '') {
            throw new InvalidArgumentException('Parameter parent (id kecamatan) wajib untuk kelurahan/desa.');
        }
        return gig_wilayah_v2_map_rows(gig_wilayah_v2_fetch_json('villages/' . rawurlencode($parentId) . '.json'));
    }

    throw new InvalidArgumentException('Level wilayah tidak dikenal.');
}

function gig_wilayah_v2_resolve(string $province, string $city, string $district, string $village): array
{
    $result = [
        'province_id' => '',
        'province' => $province,
        'city_id' => '',
        'city' => $city,
        'district_id' => '',
        'district' => $district,
        'village_id' => '',
        'village' => $village,
        'mapped' => false,
    ];

    if ($province === '') {
        return $result;
    }

    $provRow = gig_wilayah_v2_find_by_name(gig_wilayah_v2_fetch_json('provinces.json'), $province);
    if ($provRow === null) {
        return $result;
    }
    $result['province_id'] = (string)$provRow['id'];
    $result['province'] = (string)$provRow['name'];

    if ($city === '') {
        return $result;
    }
    $cityRow = gig_wilayah_v2_find_by_name(
        gig_wilayah_v2_fetch_json('regencies/' . rawurlencode((string)$provRow['id']) . '.json'),
        $city
    );
    if ($cityRow === null) {
        return $result;
    }
    $result['city_id'] = (string)$cityRow['id'];
    $result['city'] = (string)$cityRow['name'];

    if ($district === '') {
        return $result;
    }
    $distRow = gig_wilayah_v2_find_by_name(
        gig_wilayah_v2_fetch_json('districts/' . rawurlencode((string)$cityRow['id']) . '.json'),
        $district
    );
    if ($distRow === null) {
        return $result;
    }
    $result['district_id'] = (string)$distRow['id'];
    $result['district'] = (string)$distRow['name'];

    if ($village === '') {
        return $result;
    }
    $villRow = gig_wilayah_v2_find_by_name(
        gig_wilayah_v2_fetch_json('villages/' . rawurlencode((string)$distRow['id']) . '.json'),
        $village
    );
    if ($villRow === null) {
        return $result;
    }
    $result['village_id'] = (string)$villRow['id'];
    $result['village'] = (string)$villRow['name'];
    $result['mapped'] = true;

    return $result;
}