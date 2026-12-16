<?php
/**
 * Isi/ perbarui data Profil V2 dummy Tessa (theressaz@pasker.id) di database Gig server.
 * Idempoten: update baris existing per target, tidak membuat duplikat.
 *
 * Akses: seed-tessa-profile-v2.php?confirm=1&token=GigPrototypeTessa2026
 */
declare(strict_types=1);

const TESSA_SEED_TOKEN = 'GigPrototypeTessa2026';
const TESSA_EMAIL = 'theressaz@pasker.id';

header('Content-Type: text/html; charset=utf-8');

$results = [];
$log = static function (string $label, bool $ok, string $detail = '') use (&$results): void {
    $results[] = ['label' => $label, 'ok' => $ok, 'detail' => $detail];
};

if (($_GET['token'] ?? '') !== TESSA_SEED_TOKEN) {
    http_response_code(403);
    echo '<p>Akses ditolak. Token tidak valid.</p>';
    exit;
}
if (($_GET['confirm'] ?? '') !== '1') {
    echo '<p>Konfirmasi diperlukan: tambahkan <code>&confirm=1</code> pada URL.</p>';
    exit;
}

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/profile-v2.php';
require_once __DIR__ . '/includes/profile-v2-nudge.php';

$pdo = gig_db();
if (!$pdo instanceof PDO) {
    $log('Koneksi database Gig', false, 'gig_db() mengembalikan null');
    render($results);
    exit;
}
$log('Koneksi database Gig', true, DB_NAME);

gig_profile_v2_ensure_schema($pdo);

$stmtUser = $pdo->prepare('SELECT `id`, `email`, `name` FROM `users` WHERE LOWER(`email`) = :email LIMIT 1');
$stmtUser->execute([':email' => strtolower(TESSA_EMAIL)]);
$user = $stmtUser->fetch(PDO::FETCH_ASSOC);
if (!is_array($user)) {
    $log('Pengguna Tessa', false, 'Email tidak ditemukan di tabel users');
    render($results);
    exit;
}
$userId = (int)$user['id'];
$log('Pengguna Tessa', true, 'user_id=' . $userId . ' (' . (string)$user['email'] . ')');

$backupDir = __DIR__ . '/data/backups';
if (!is_dir($backupDir) && !@mkdir($backupDir, 0755, true)) {
    $log('Backup folder', false, 'Tidak dapat membuat data/backups');
} else {
    $stamp = date('Ymd-His');
    $snap = [
        'user_id' => $userId,
        'email' => TESSA_EMAIL,
        'created_at' => date('c'),
        'profile_v2_records' => [],
        'user_profiling_entries' => [],
    ];
    $rec = $pdo->prepare('SELECT * FROM `profile_v2_records` WHERE `user_id` = :uid ORDER BY `id` ASC');
    $rec->execute([':uid' => $userId]);
    $snap['profile_v2_records'] = $rec->fetchAll(PDO::FETCH_ASSOC);
    try {
        $ent = $pdo->prepare('SELECT `id`, `user_id`, `target_key`, `source_ref`, `last_verified_at` FROM `user_profiling_entries` WHERE `user_id` = :uid ORDER BY `id` ASC');
        $ent->execute([':uid' => $userId]);
        $snap['user_profiling_entries'] = $ent->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        $snap['user_profiling_entries_error'] = $e->getMessage();
    }
    $path = $backupDir . '/tessa-profile-v2-' . $stamp . '.json';
    $written = file_put_contents($path, json_encode($snap, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    $log('Backup JSON', $written !== false, $written !== false ? basename($path) : 'gagal menulis file');
}

$legacy = gig_profile_v2_load_user($pdo, $userId);
$before = gig_profile_v2_state($pdo, $userId);
$beforeFilled = (int)($before['completion']['filled'] ?? 0);

$upsert = static function (PDO $pdo, int $userId, string $target, array $post, ?string $legacyKey = null) use ($log): string {
    $find = $pdo->prepare('SELECT `id` FROM `profile_v2_records` WHERE `user_id` = :uid AND `target_key` = :tk ORDER BY `id` ASC LIMIT 1');
    $find->execute([':uid' => $userId, ':tk' => $target]);
    $entryId = (int)$find->fetchColumn();
    $post['profile_v2_action'] = 'save';
    $post['target_key'] = $target;
    $post['entry_id'] = $entryId > 0 ? (string)$entryId : '0';
    if ($legacyKey !== null && $legacyKey !== '') {
        $post['legacy_key'] = $legacyKey;
    }
    $msg = gig_profile_v2_handle_post($pdo, $userId, $post, ['document' => ['error' => UPLOAD_ERR_NO_FILE]]);
    $ok = str_starts_with($msg, 'Data profil berhasil') || str_starts_with($msg, 'Data profil tersimpan');
    $log('Simpan ' . $target, $ok, $msg . ($entryId > 0 ? ' [update id=' . $entryId . ']' : ' [insert baru]'));
    return $msg;
};

$loc = [
    'location_type' => 'Dalam Negeri',
    'province' => 'DKI JAKARTA',
    'city' => 'KOTA JAKARTA PUSAT',
    'district' => 'GAMBIR',
    'village' => 'GAMBIR',
];

$upsert($pdo, $userId, 'education', array_merge($loc, [
    'edu_level' => 'S1',
    'school_name' => 'Universitas Indonesia',
    'major_name' => 'Ilmu Komputer / Sistem Informasi',
    'start_year' => '2018',
    'end_year' => '2022',
]), 'edu');

$upsert($pdo, $userId, 'training', array_merge($loc, [
    'program_name' => 'Advanced Design System & UI/UX Accessibility',
    'issuer_name' => 'BBPVP Kemnaker RI',
    'kejuruan' => 'Teknologi Informasi dan Komunikasi',
    'sub_kejuruan' => 'Desain Antarmuka (UI/UX)',
    'start_month' => 'Mei',
    'start_year' => '2024',
    'end_month' => 'Juni',
    'end_year' => '2024',
]), 'trn');

$upsert($pdo, $userId, 'work_experience', array_merge($loc, [
    'job_title' => 'Lead UI/UX Designer',
    'company_name' => 'Redesign Dashboard KarirHub',
    'work_type' => 'Penuh Waktu / Full-time',
    'start_month' => 'Januari',
    'start_year' => '2023',
    'is_current' => '1',
]), 'exp');

$after = gig_profile_v2_state($pdo, $userId);
$afterFilled = (int)($after['completion']['filled'] ?? 0);

$cntStmt = $pdo->prepare('SELECT COUNT(*) FROM `profile_v2_records` WHERE `user_id` = :uid');
$cntStmt->execute([':uid' => $userId]);
$recordCount = (int)$cntStmt->fetchColumn();

$log('Kelengkapan sebelum', true, $beforeFilled . '/8');
$log('Kelengkapan sesudah', $afterFilled === 6, $afterFilled . '/8');
$log('Jumlah baris profile_v2_records Tessa', true, (string)$recordCount);

foreach (['education', 'training', 'work_experience'] as $tk) {
    $valid = $after['valid'][$tk] ?? [];
    $log('Validasi ' . $tk, count($valid) > 0, count($valid) > 0 ? '1 riwayat valid' : 'belum valid');
}

render($results, $before, $after);

function render(array $results, ?array $before = null, ?array $after = null): void
{
    echo '<!doctype html><html><head><meta charset="utf-8"><title>Seed Tessa Profil V2</title>';
    echo '<style>body{font-family:system-ui,sans-serif;padding:24px}table{border-collapse:collapse;width:100%}td,th{border:1px solid #ddd;padding:8px}th{background:#f8fafc}</style>';
    echo '</head><body><h1>Seed Profil V2 — Tessa</h1><table><tr><th>Operasi</th><th>Status</th><th>Detail</th></tr>';
    foreach ($results as $row) {
        $status = $row['ok'] ? '✓' : '✗';
        echo '<tr><td>' . htmlspecialchars($row['label'], ENT_QUOTES, 'UTF-8') . '</td><td>' . $status . '</td><td>' . htmlspecialchars($row['detail'], ENT_QUOTES, 'UTF-8') . '</td></tr>';
    }
    echo '</table>';
    if (is_array($before) && is_array($after)) {
        echo '<h2>Target completion</h2><pre>' . htmlspecialchars(json_encode([
            'before' => $before['completion']['targets'] ?? [],
            'after' => $after['completion']['targets'] ?? [],
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), ENT_QUOTES, 'UTF-8') . '</pre>';
    }
    echo '</body></html>';
}