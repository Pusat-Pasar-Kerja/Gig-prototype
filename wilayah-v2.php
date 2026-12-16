<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

require_once __DIR__ . '/includes/profile-v2-wilayah-service.php';

$action = strtolower(trim((string)($_GET['action'] ?? 'list')));

try {
    if ($action === 'resolve') {
        $resolved = gig_wilayah_v2_resolve(
            trim((string)($_GET['province'] ?? '')),
            trim((string)($_GET['city'] ?? '')),
            trim((string)($_GET['district'] ?? '')),
            trim((string)($_GET['village'] ?? ''))
        );
        echo json_encode([
            'status' => 'ok',
            'source' => GIG_WILAYAH_V2_SOURCE_LABEL,
            'data' => $resolved,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action !== 'list') {
        throw new InvalidArgumentException('Aksi tidak dikenal.');
    }

    $level = trim((string)($_GET['level'] ?? ''));
    $parent = trim((string)($_GET['parent'] ?? ''));
    $items = gig_wilayah_v2_list($level, $parent);
    echo json_encode([
        'status' => 'ok',
        'source' => GIG_WILAYAH_V2_SOURCE_LABEL,
        'level' => $level,
        'parent' => $parent,
        'items' => $items,
    ], JSON_UNESCAPED_UNICODE);
} catch (InvalidArgumentException $e) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(502);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
}