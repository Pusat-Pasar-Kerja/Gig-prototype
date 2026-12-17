<?php
/**
 * Pra-migrasi read-only: user_profiling_entries (Progressive Profiling V2 / question_verify).
 *
 * Hanya CLI. Tidak dapat diakses lewat HTTP (abaikan jika file ter-deploy ke webroot).
 * Tidak memanggil gig_db() agar tidak memicu bootstrap CREATE/ALTER aplikasi.
 * Query yang dipakai: VERSION(), SHOW COLUMNS/INDEX/TRIGGERS, SELECT COUNT/…, information_schema (read-only).
 *
 * Di server Pasker (SSH), dari folder deploy:
 *   php tools/pre-migration-audit-profiling-entries.php
 *   php tools/pre-migration-audit-profiling-entries.php json
 *
 * DB_HOST 127.0.0.1 umum di server (MariaDB lokal) dan di laptop dev — bandingkan sidik jari
 *   tools/apply-profiling-entries-migration.php --dry-run dengan konfigurasi deploy server.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Forbidden: skrip audit hanya boleh dijalankan melalui CLI (php tools/pre-migration-audit-profiling-entries.php).\n";
    exit(1);
}

require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/profile-v2-nudge.php';

function pp_audit_connect_readonly(): ?PDO
{
    try {
        return new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_TIMEOUT => 5,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
    } catch (Throwable $e) {
        return null;
    }
}

/**
 * @return array<string, mixed>
 */
function pp_premigration_audit(PDO $pdo): array
{
    $isLocalHost = in_array(DB_HOST, ['127.0.0.1', 'localhost', '::1'], true);
    $report = [
        'generated_at' => date('c'),
        'database' => DB_NAME,
        'host_masked' => preg_match('/^\d+\.\d+\.\d+\.\d+$/', DB_HOST) ? DB_HOST : ($isLocalHost ? 'localhost' : 'configured-host'),
        'connection_via' => 'direct_pdo_readonly',
        'is_localhost_target' => $isLocalHost,
        'pasker_server_gig_verified' => false,
        'pasker_note' => $isLocalHost
            ? 'DB_HOST mengarah ke localhost: ini database pada mesin ini, bukan verifikasi server Pasker ID kecuali perintah dijalankan di host server via SSH.'
            : 'DB_HOST bukan localhost: pastikan ini benar-benar instance MariaDB Gig di server Pasker ID sebelum migrasi.',
        'connection_ok' => true,
        'mariadb' => [],
        'table_exists' => false,
        'columns' => [],
        'indexes' => [],
        'constraints' => [],
        'triggers' => [],
        'row_stats' => [],
        'conflict_checks' => [],
        'verify_readiness' => [],
        'migration_gap' => [],
        'migration_sql_compatibility' => [],
        'recommendation' => [],
    ];

    try {
        $ver = $pdo->query('SELECT VERSION() AS v')->fetch(PDO::FETCH_ASSOC);
        $versionStr = (string)($ver['v'] ?? '');
        $report['mariadb']['version_string'] = $versionStr;
        $report['mariadb']['is_mariadb'] = stripos($versionStr, 'mariadb') !== false;
        if (preg_match('/(\d+)\.(\d+)\.(\d+)/', $versionStr, $m)) {
            $report['mariadb']['major'] = (int)$m[1];
            $report['mariadb']['minor'] = (int)$m[2];
            $report['mariadb']['patch'] = (int)$m[3];
        }
    } catch (Throwable $e) {
        $report['mariadb']['error'] = 'Tidak dapat membaca VERSION()';
    }

    $report['connection_identity'] = gig_profile_v2_connection_identity($pdo);
    $report['table_probe'] = gig_profile_v2_table_probe($pdo, 'user_profiling_entries');
    $report['table_readable'] = gig_profile_v2_table_readable($pdo, 'user_profiling_entries');
    $report['table_exists'] = ($report['table_probe']['exists'] ?? false) === true;
    if (!$report['table_exists']) {
        $probeErr = (string)($report['table_probe']['error'] ?? '');
        $report['verify_readiness'] = gig_profile_v2_profiling_entries_verify_ready($pdo);
        if ($probeErr === 'probe_failed') {
            $report['recommendation'][] = 'Pemeriksaan tabel tidak pasti (lihat table_probe.probes). Jangan menganggap tabel tidak ada hanya karena information_schema ditolak; perbaiki hak SHOW TABLES / SELECT atau jalankan audit dengan akun yang sama dengan PHP.';
        } elseif ($probeErr === 'not_found') {
            $report['recommendation'][] = 'Tabel tidak ditemukan pada schema ' . ($report['table_probe']['schema'] ?? DB_NAME) . ': jalankan migrations/2026-12-14-user-profiling-entries-base-create.sql lalu migrations/2026-12-14-user-profiling-entries.sql.';
        } else {
            $report['recommendation'][] = 'Lihat verify_readiness.code dari aplikasi: ' . ($report['verify_readiness']['code'] ?? '');
        }
        return $report;
    }
    if (($report['table_probe']['error'] ?? '') === 'table_access_denied'
        || ($report['table_readable']['readable'] ?? false) === false) {
        $report['verify_readiness'] = gig_profile_v2_profiling_entries_verify_ready($pdo);
        $report['recommendation'][] = 'Tabel terdeteksi tetapi tidak dapat dibaca (hak SELECT/metadata). Sesuaikan GRANT akun aplikasi.';
        return $report;
    }

    foreach (['id', 'user_id', 'target_key', 'source_ref', 'entry_json', 'last_verified_at', 'created_at', 'updated_at'] as $col) {
        $meta = gig_profile_v2_column_meta($pdo, 'user_profiling_entries', $col);
        $report['columns'][$col] = $meta ?: ['exists' => false];
    }

    $idxStmt = $pdo->query('SHOW INDEX FROM `user_profiling_entries`');
    $indexes = [];
    foreach ($idxStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $key = (string)$row['Key_name'];
        if (!isset($indexes[$key])) {
            $indexes[$key] = [
                'unique' => ((int)$row['Non_unique'] === 0),
                'columns' => [],
            ];
        }
        $indexes[$key]['columns'][(int)$row['Seq_in_index']] = (string)$row['Column_name'];
    }
    foreach ($indexes as $key => &$def) {
        ksort($def['columns']);
        $def['columns'] = array_values($def['columns']);
    }
    unset($def);
    $report['indexes'] = $indexes;

    try {
        $dbName = DB_NAME;
        $chk = $pdo->prepare("
            SELECT `CONSTRAINT_NAME`, `CHECK_CLAUSE`
            FROM `information_schema`.`CHECK_CONSTRAINTS`
            WHERE `CONSTRAINT_SCHEMA` = :db AND `TABLE_NAME` = 'user_profiling_entries'
        ");
        $chk->execute([':db' => $dbName]);
        $report['constraints']['check'] = $chk->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        $report['constraints']['check_error'] = 'information_schema.CHECK_CONSTRAINTS tidak tersedia atau ditolak';
    }

    try {
        $fk = $pdo->prepare("
            SELECT `CONSTRAINT_NAME`, `COLUMN_NAME`, `REFERENCED_TABLE_NAME`, `REFERENCED_COLUMN_NAME`
            FROM `information_schema`.`KEY_COLUMN_USAGE`
            WHERE `TABLE_SCHEMA` = :db AND `TABLE_NAME` = 'user_profiling_entries'
              AND `REFERENCED_TABLE_NAME` IS NOT NULL
        ");
        $fk->execute([':db' => DB_NAME]);
        $report['constraints']['foreign_keys'] = $fk->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        $report['constraints']['fk_error'] = 'Tidak dapat membaca foreign key metadata';
    }

    try {
        $trg = $pdo->query("SHOW TRIGGERS LIKE 'user_profiling_entries'");
        $report['triggers'] = $trg ? $trg->fetchAll(PDO::FETCH_ASSOC) : [];
    } catch (Throwable $e) {
        $report['triggers_error'] = 'SHOW TRIGGERS gagal';
    }

    $total = (int)$pdo->query('SELECT COUNT(*) FROM `user_profiling_entries`')->fetchColumn();
    $legacyJson = (int)$pdo->query(
        'SELECT COUNT(*) FROM `user_profiling_entries` WHERE (`source_ref` IS NULL OR `source_ref` = \'\') AND `entry_json` IS NOT NULL'
    )->fetchColumn();
    $verifyRows = (int)$pdo->query(
        'SELECT COUNT(*) FROM `user_profiling_entries` WHERE `source_ref` IS NOT NULL AND `source_ref` <> \'\''
    )->fetchColumn();
    $bothFilled = (int)$pdo->query(
        'SELECT COUNT(*) FROM `user_profiling_entries` WHERE `source_ref` IS NOT NULL AND `source_ref` <> \'\' AND `entry_json` IS NOT NULL'
    )->fetchColumn();
    $invalidEmptyRef = (int)$pdo->query(
        'SELECT COUNT(*) FROM `user_profiling_entries` WHERE `source_ref` = \'\''
    )->fetchColumn();

    $report['row_stats'] = [
        'total_rows' => $total,
        'legacy_json_rows' => $legacyJson,
        'verify_pointer_rows' => $verifyRows,
        'rows_with_both_source_ref_and_entry_json' => $bothFilled,
        'rows_with_empty_string_source_ref' => $invalidEmptyRef,
        'rows_at_risk_for_chk_no_copied_payload' => $bothFilled,
    ];

    $dupStmt = $pdo->query("
        SELECT `user_id`, `source_ref`, COUNT(*) AS cnt
        FROM `user_profiling_entries`
        WHERE `source_ref` IS NOT NULL AND `source_ref` <> ''
        GROUP BY `user_id`, `source_ref`
        HAVING COUNT(*) > 1
        LIMIT 20
    ");
    $report['conflict_checks']['duplicate_user_source_ref'] = $dupStmt->fetchAll(PDO::FETCH_ASSOC);

    $orphanPattern = $pdo->query("
        SELECT upe.`id`, upe.`user_id`, upe.`target_key`, upe.`source_ref`
        FROM `user_profiling_entries` upe
        WHERE upe.`source_ref` IS NOT NULL AND upe.`source_ref` <> ''
        LIMIT 50
    ")->fetchAll(PDO::FETCH_ASSOC);
    $orphans = [];
    if (gig_profile_v2_ready($pdo)) {
        foreach ($orphanPattern as $row) {
            $parsed = gig_profile_v2_parse_source_ref((string)$row['source_ref']);
            if ($parsed === null) {
                $orphans[] = ['id' => $row['id'], 'reason' => 'format_source_ref_invalid', 'source_ref' => $row['source_ref']];
                continue;
            }
            if ((string)$row['target_key'] !== $parsed['target']) {
                $orphans[] = ['id' => $row['id'], 'reason' => 'target_key_mismatch', 'source_ref' => $row['source_ref']];
                continue;
            }
            $owned = gig_profile_v2_find_owned($pdo, (int)$row['user_id'], $parsed['target'], $parsed['id']);
            if ($owned === null) {
                $orphans[] = ['id' => $row['id'], 'reason' => 'profile_record_missing', 'source_ref' => $row['source_ref']];
            }
        }
    }
    $report['conflict_checks']['verify_rows_missing_profile'] = array_slice($orphans, 0, 20);

    $ready = gig_profile_v2_profiling_entries_verify_ready($pdo);
    $report['verify_readiness'] = $ready;

    $hasSourceRef = isset($report['columns']['source_ref']['Field']);
    $entryNull = isset($report['columns']['entry_json']['Null']) && strtoupper((string)$report['columns']['entry_json']['Null']) === 'YES';
    $hasUnique = isset($indexes['uq_user_profiling_source_ref']);
    $hasIdxTargetSource = isset($indexes['idx_user_target_source']);
    $hasLastVerified = isset($report['columns']['last_verified_at']['Field']);
    $hasVerifyTrigger = false;
    foreach ($report['triggers'] as $t) {
        if (($t['Trigger'] ?? '') === 'bi_user_profiling_entries_verify_only') {
            $hasVerifyTrigger = true;
        }
    }

    $expected = [
        'column_source_ref' => $hasSourceRef,
        'column_entry_json_nullable' => $entryNull,
        'index_uq_user_profiling_source_ref' => $hasUnique,
        'index_idx_user_target_source' => $hasIdxTargetSource,
        'column_last_verified_at' => $hasLastVerified,
        'trigger_bi_verify_only' => $hasVerifyTrigger,
        'check_constraints_from_migration' => count($report['constraints']['check'] ?? []) >= 3,
    ];
    $report['migration_gap'] = $expected;

    $major = (int)($report['mariadb']['major'] ?? 0);
    $minor = (int)($report['mariadb']['minor'] ?? 0);
    $report['migration_sql_compatibility'] = [
        'target_migration_file' => 'migrations/2026-12-14-user-profiling-entries.sql',
        'add_column_if_not_exists' => $report['mariadb']['is_mariadb'] ? ($major > 10 || ($major === 10 && $minor >= 0)) : false,
        'add_unique_index_if_not_exists' => $report['mariadb']['is_mariadb'] ? ($major > 10 || ($major === 10 && $minor >= 1)) : false,
        'add_constraint_if_not_exists_check' => $report['mariadb']['is_mariadb'] ? ($major > 10 || ($major === 10 && $minor >= 2)) : false,
        'foreign_key_if_not_exists_note' => 'Baris FK memakai ADD CONSTRAINT ... FOREIGN KEY IF NOT EXISTS; pastikan versi MariaDB server mendukung (file migrasi mengacu 10.11). Jika gagal, tambahkan FK secara manual setelah cek nama constraint.',
        'delimiter_triggers' => 'Jalankan blok TRIGGER via klien mysql/mariadb yang mendukung DELIMITER, bukan dari PDO.',
    ];

    if (!$hasSourceRef) {
        $report['recommendation'][] = 'Wajib: ADD COLUMN source_ref (migrasi bagian 1).';
    }
    if (!$entryNull) {
        $report['recommendation'][] = 'Wajib: MODIFY entry_json menjadi NULL (migrasi bagian 2) agar verify_ok dapat INSERT entry_json NULL.';
    }
    if (!$hasUnique) {
        $report['recommendation'][] = 'Wajib: indeks unik uq_user_profiling_source_ref (user_id, source_ref).';
    }
    if ($bothFilled > 0) {
        $report['recommendation'][] = 'PERINGATAN: Ada baris dengan source_ref dan entry_json terisi bersamaan; perbaiki manual sebelum CHECK chk_profiling_no_copied_payload.';
    }
    if ($report['conflict_checks']['duplicate_user_source_ref'] !== []) {
        $report['recommendation'][] = 'PERINGATAN: Duplikat (user_id, source_ref) akan gagal saat membuat indeks unik.';
    }
    if ($hasSourceRef && $entryNull && $hasUnique && !$hasVerifyTrigger) {
        $report['recommendation'][] = 'Opsional tapi disarankan: jalankan bagian TRIGGER verifikasi dari migrasi penuh.';
    }
    if ($ready['ready'] ?? false) {
        $report['recommendation'][] = 'Skema sudah memenuhi gig_profile_v2_profiling_entries_verify_ready(); question_verify dapat dicatat tanpa migrasi tambahan.';
    } elseif ($hasSourceRef && !$entryNull) {
        $report['recommendation'][] = 'Migrasi parsial cukup: MODIFY entry_json NULL (+ indeks/trigger jika belum).';
    } elseif (!$hasSourceRef) {
        $report['recommendation'][] = 'Migrasi penuh migrations/2026-12-14-user-profiling-entries.sql disarankan setelah backup.';
    }

    $report['records_impact_summary'] = [
        'legacy_json_untouched_by_verify_insert' => $legacyJson,
        'new_verify_rows_after_go_live' => 'Satu baris per konfirmasi Ya Masih Benar per source_ref (INSERT atau UPDATE last_verified_at).',
        'profile_v2_records_modified_by_verify' => 0,
    ];

    return $report;
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') !== realpath(__FILE__)) {
    return;
}

$pdo = pp_audit_connect_readonly();
if (!$pdo instanceof PDO) {
    fwrite(STDERR, json_encode([
        'status' => 'error',
        'message' => 'Koneksi read-only ke database Gig gagal pada host ini (periksa DB_HOST/DB_NAME dan hak akses MariaDB).',
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . PHP_EOL);
    exit(2);
}

$audit = pp_premigration_audit($pdo);
$audit['status'] = 'ok';
$audit['app_verify_ready'] = gig_profile_v2_profiling_entries_verify_ready($pdo);

$format = $argv[1] ?? 'text';
if ($format === 'json') {
    echo json_encode($audit, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . PHP_EOL;
    exit(($audit['app_verify_ready']['ready'] ?? false) ? 0 : 1);
}
echo "=== Pra-migrasi user_profiling_entries (read-only CLI) ===" . PHP_EOL;
echo 'Waktu: ' . $audit['generated_at'] . PHP_EOL;
echo 'DB: ' . $audit['database'] . ' @ ' . $audit['host_masked'] . PHP_EOL;
echo 'Catatan: ' . ($audit['pasker_note'] ?? '') . PHP_EOL;
echo 'MariaDB: ' . ($audit['mariadb']['version_string'] ?? '?') . PHP_EOL;
echo 'verify_ready: ' . (($audit['app_verify_ready']['ready'] ?? false) ? 'YA' : 'TIDAK') . ' (' . ($audit['app_verify_ready']['code'] ?? '') . ')' . PHP_EOL;
echo PHP_EOL . '-- Kolom penting --' . PHP_EOL;
foreach (['source_ref', 'entry_json', 'last_verified_at'] as $c) {
    $m = $audit['columns'][$c] ?? null;
    if (!is_array($m) || !isset($m['Field'])) {
        echo $c . ": TIDAK ADA" . PHP_EOL;
        continue;
    }
    echo $c . ': Null=' . ($m['Null'] ?? '?') . ' Type=' . ($m['Type'] ?? '?') . PHP_EOL;
}
echo PHP_EOL . '-- Indeks --' . PHP_EOL;
echo 'uq_user_profiling_source_ref: ' . (isset($audit['indexes']['uq_user_profiling_source_ref']) ? 'ADA' : 'TIDAK ADA') . PHP_EOL;
echo 'idx_user_target_source: ' . (isset($audit['indexes']['idx_user_target_source']) ? 'ADA' : 'TIDAK ADA') . PHP_EOL;
echo PHP_EOL . '-- Statistik baris --' . PHP_EOL;
foreach ($audit['row_stats'] as $k => $v) {
    echo $k . ': ' . $v . PHP_EOL;
}
echo PHP_EOL . '-- Duplikat (user_id, source_ref) --' . PHP_EOL;
echo empty($audit['conflict_checks']['duplicate_user_source_ref']) ? "Tidak ada\n" : json_encode($audit['conflict_checks']['duplicate_user_source_ref'], JSON_UNESCAPED_UNICODE) . PHP_EOL;
echo PHP_EOL . '-- Rekomendasi --' . PHP_EOL;
foreach ($audit['recommendation'] as $line) {
    echo '- ' . $line . PHP_EOL;
}
exit(($audit['app_verify_ready']['ready'] ?? false) ? 0 : 1);