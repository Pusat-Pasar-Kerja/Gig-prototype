<?php
/**
 * Terapkan migrasi user_profiling_entries (Opsi A) — hanya CLI.
 *
 * Pengaman target: konfirmasi sidik jari koneksi (schema + user + host + versi DB),
 * BUKAN penolakan otomatis karena DB_HOST=127.0.0.1 (umum di server MariaDB lokal).
 *
 * Contoh:
 *   php tools/apply-profiling-entries-migration.php --dry-run
 *   php tools/apply-profiling-entries-migration.php --confirm-backup --confirm-target=<sidik-jari>
 *
 * Lingkungan dev workstation (XAMPP): tambahkan --allow-workstation-dev (peringatan saja).
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "Forbidden: CLI only.\n";
    exit(1);
}

$opts = getopt('', [
    'confirm-backup',
    'confirm-target:',
    'allow-workstation-dev',
    'dry-run',
    'force-reapply',
]);

$dryRun = isset($opts['dry-run']);
$confirmedBackup = isset($opts['confirm-backup']);
$confirmTarget = isset($opts['confirm-target']) ? (string)$opts['confirm-target'] : '';
$allowWorkstation = isset($opts['allow-workstation-dev']);
$forceReapply = isset($opts['force-reapply']);

require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/profile-v2-nudge.php';
require_once __DIR__ . '/pre-migration-audit-profiling-entries.php';

/**
 * @return array<string, mixed>
 */
function pp_apply_target_manifest(PDO $pdo): array
{
    $identity = gig_profile_v2_connection_identity($pdo);
    $versionStr = '';
    $hostname = '';
    try {
        $versionStr = (string)$pdo->query('SELECT VERSION()')->fetchColumn();
    } catch (Throwable $e) {
        $versionStr = '';
    }
    try {
        $hostname = (string)$pdo->query('SELECT @@hostname')->fetchColumn();
    } catch (Throwable $e) {
        $hostname = '';
    }
    $probe = gig_profile_v2_table_probe($pdo, 'user_profiling_entries');
    $ready = gig_profile_v2_profiling_entries_verify_ready($pdo);

    return [
        'generated_at' => date('c'),
        'deploy_cwd' => getcwd() ?: '',
        'config' => [
            'DB_HOST' => defined('DB_HOST') ? DB_HOST : '',
            'DB_NAME' => defined('DB_NAME') ? DB_NAME : '',
        ],
        'connection' => $identity,
        'mariadb' => [
            'version' => $versionStr,
            'hostname' => $hostname,
            'is_mariadb' => stripos($versionStr, 'mariadb') !== false,
        ],
        'profile_v2_ready' => gig_profile_v2_ready($pdo),
        'table_probe' => $probe,
        'verify_ready' => $ready,
        'workstation_hint' => pp_apply_workstation_hint(),
    ];
}

function pp_apply_workstation_hint(): array
{
    $host = defined('DB_HOST') ? (string)DB_HOST : '';
    $user = defined('DB_USER') ? (string)DB_USER : '';
    $isLoopbackHost = in_array($host, ['127.0.0.1', 'localhost', '::1'], true);
    $looksLikeXampp = $isLoopbackHost
        && (stripos(PHP_OS, 'WIN') === 0)
        && ($user === 'root' || $user === '');
    return [
        'loopback_db_host' => $isLoopbackHost,
        'may_be_workstation_dev' => $looksLikeXampp,
        'note' => $isLoopbackHost
            ? 'DB_HOST loopback juga dipakai MariaDB di server yang sama; ini bukan bukti non-produksi.'
            : 'DB_HOST jarak jauh — pastikan ini instance Gig Pasker ID.',
    ];
}

function pp_apply_target_fingerprint(array $manifest): string
{
    $payload = json_encode([
        $manifest['config']['DB_HOST'] ?? '',
        $manifest['config']['DB_NAME'] ?? '',
        $manifest['connection']['schema'] ?? '',
        $manifest['connection']['db_user'] ?? '',
        $manifest['mariadb']['version'] ?? '',
        $manifest['mariadb']['hostname'] ?? '',
    ], JSON_UNESCAPED_UNICODE);
    return substr(hash('sha256', (string)$payload), 0, 12);
}

/**
 * @param array<string, mixed> $audit
 * @return list<array{id: string, description: string}>
 */
function pp_apply_build_plan(array $audit, array $manifest): array
{
    $gap = is_array($audit['migration_gap'] ?? null) ? $audit['migration_gap'] : [];
    $tableExists = ($audit['table_exists'] ?? false) === true;
    $plan = [];

    if (!$tableExists) {
        $plan[] = ['id' => 'base_create', 'description' => 'CREATE TABLE baseline (user_profiling_entries belum ada)'];
    }
    if (!$tableExists || !($gap['column_source_ref'] ?? false)) {
        $plan[] = ['id' => 'add_source_ref', 'description' => 'ADD COLUMN source_ref (IF NOT EXISTS)'];
    }
    if (!$tableExists || !($gap['column_entry_json_nullable'] ?? false)) {
        $plan[] = ['id' => 'entry_json_nullable', 'description' => 'MODIFY entry_json LONGTEXT NULL'];
    }
    if (!$tableExists || !($gap['column_last_verified_at'] ?? false)) {
        $plan[] = ['id' => 'ensure_last_verified_at', 'description' => 'Pastikan kolom last_verified_at ada'];
    }
    if (!$tableExists || !($gap['index_uq_user_profiling_source_ref'] ?? false)) {
        $plan[] = ['id' => 'index_unique_source_ref', 'description' => 'Indeks unik uq_user_profiling_source_ref (user_id, source_ref)'];
    }
    if (!$tableExists || !($gap['index_idx_user_target_source'] ?? false)) {
        $plan[] = ['id' => 'index_target_source', 'description' => 'Indeks idx_user_target_source'];
    }
    if (!$tableExists || !pp_apply_has_foreign_key($audit, 'fk_user_profiling_entries_user')) {
        $plan[] = ['id' => 'fk_user', 'description' => 'Foreign key user_id → users.id'];
    }
    if (!$tableExists || !($gap['check_constraints_from_migration'] ?? false)) {
        $plan[] = ['id' => 'check_constraints', 'description' => 'CHECK constraints verifikasi (IF NOT EXISTS)'];
    }
    if (!$tableExists || !($gap['trigger_bi_verify_only'] ?? false)) {
        $plan[] = ['id' => 'trigger_bi', 'description' => 'Trigger BEFORE INSERT verifikasi'];
    }
    if (!$tableExists || !pp_apply_has_trigger($audit, 'bu_user_profiling_entries_verify_only')) {
        $plan[] = ['id' => 'trigger_bu', 'description' => 'Trigger BEFORE UPDATE verifikasi'];
    }

    return $plan;
}

/**
 * @param array<string, mixed> $audit
 */
function pp_apply_has_foreign_key(array $audit, string $name): bool
{
    foreach ($audit['constraints']['foreign_keys'] ?? [] as $fk) {
        if (($fk['CONSTRAINT_NAME'] ?? '') === $name) {
            return true;
        }
    }
    return false;
}

/**
 * @param array<string, mixed> $audit
 */
function pp_apply_has_trigger(array $audit, string $name): bool
{
    foreach ($audit['triggers'] ?? [] as $t) {
        if (($t['Trigger'] ?? '') === $name) {
            return true;
        }
    }
    return false;
}

function pp_apply_mariadb_supports_migration(array $audit): ?string
{
    $major = (int)($audit['mariadb']['major'] ?? 0);
    $minor = (int)($audit['mariadb']['minor'] ?? 0);
    if (!($audit['mariadb']['is_mariadb'] ?? false)) {
        return 'Server bukan MariaDB; file migrasi ditulis untuk MariaDB 10.11.';
    }
    if ($major < 10 || ($major === 10 && $minor < 11)) {
        return 'Versi MariaDB < 10.11; ADD COLUMN IF NOT EXISTS / FOREIGN KEY IF NOT EXISTS mungkin gagal.';
    }
    return null;
}

function pp_apply_backup_existing(PDO $pdo, bool $dryRun): ?string
{
    $bak = 'user_profiling_entries_backup_' . date('Ymd_His');
    if ($dryRun) {
        echo "[dry-run] Backup: CREATE TABLE `{$bak}` LIKE … + INSERT SELECT\n";
        return $bak;
    }
    $pdo->exec('CREATE TABLE `' . $bak . '` LIKE `user_profiling_entries`');
    $pdo->exec('INSERT INTO `' . $bak . '` SELECT * FROM `user_profiling_entries`');
    return $bak;
}

/**
 * @param array{id: string, description: string} $step
 */
function pp_apply_run_step(PDO $pdo, array $step, bool $dryRun): void
{
    $id = $step['id'];
    $root = dirname(__DIR__);

    if ($id === 'base_create') {
        $path = $root . '/migrations/2026-12-14-user-profiling-entries-base-create.sql';
        $sql = file_get_contents($path);
        if ($sql === false) {
            throw new RuntimeException('Tidak dapat membaca base-create.');
        }
        if ($dryRun) {
            echo "[dry-run] base_create dari migrations/2026-12-14-user-profiling-entries-base-create.sql\n";
            return;
        }
        foreach (pp_apply_sql_statements($sql) as $stmt) {
            $pdo->exec($stmt);
        }
        return;
    }

    $run = static function (string $sql) use ($pdo, $dryRun, $id): void {
        if ($dryRun) {
            echo '[dry-run] ' . $id . ': ' . substr(preg_replace('/\s+/', ' ', $sql), 0, 100) . "…\n";
            return;
        }
        try {
            $pdo->exec($sql);
        } catch (PDOException $e) {
            $code = (int)($e->errorInfo[1] ?? 0);
            if (in_array($code, [1022, 1061, 1826, 1005, 1060], true)) {
                echo "Lewati {$id} (sudah diterapkan, kode {$code}).\n";
                return;
            }
            throw $e;
        }
    };

    switch ($id) {
        case 'add_source_ref':
            $run('ALTER TABLE `user_profiling_entries`
                ADD COLUMN IF NOT EXISTS `source_ref` VARCHAR(191) NULL
                COMMENT \'Penunjuk target_key:id ke satu nilai atau satu riwayat Profil.\'
                AFTER `target_key`');
            break;
        case 'entry_json_nullable':
            $run('ALTER TABLE `user_profiling_entries`
                MODIFY COLUMN `entry_json` LONGTEXT NULL
                COMMENT \'Payload lama. Baris verifikasi baru wajib NULL.\'');
            break;
        case 'ensure_last_verified_at':
            $meta = gig_profile_v2_column_meta($pdo, 'user_profiling_entries', 'last_verified_at');
            if ($meta === null && !$dryRun) {
                $run('ALTER TABLE `user_profiling_entries`
                    ADD COLUMN IF NOT EXISTS `last_verified_at` DATETIME NULL AFTER `entry_json`');
            } elseif ($meta === null) {
                echo "[dry-run] ensure_last_verified_at: ADD COLUMN last_verified_at\n";
            }
            break;
        case 'index_unique_source_ref':
            $run('ALTER TABLE `user_profiling_entries`
                ADD UNIQUE INDEX IF NOT EXISTS `uq_user_profiling_source_ref` (`user_id`, `source_ref`)');
            break;
        case 'index_target_source':
            $run('ALTER TABLE `user_profiling_entries`
                ADD INDEX IF NOT EXISTS `idx_user_target_source` (`user_id`, `target_key`, `source_ref`)');
            break;
        case 'fk_user':
            $run('ALTER TABLE `user_profiling_entries`
                ADD CONSTRAINT `fk_user_profiling_entries_user`
                FOREIGN KEY IF NOT EXISTS (`user_id`) REFERENCES `users` (`id`)
                ON DELETE CASCADE ON UPDATE CASCADE');
            break;
        case 'check_constraints':
            $run('ALTER TABLE `user_profiling_entries`
                ADD CONSTRAINT IF NOT EXISTS `chk_profiling_target_key`
                CHECK (`target_key` IN (
                    \'marital_status\',\'certification\',\'achievement\',\'language\',
                    \'education\',\'training\',\'work_experience\',\'skills\'
                ))');
            $run('ALTER TABLE `user_profiling_entries`
                ADD CONSTRAINT IF NOT EXISTS `chk_profiling_source_ref`
                CHECK (
                    `source_ref` IS NULL
                    OR `source_ref` REGEXP BINARY CONCAT(
                        \'^\', `target_key`, \':[A-Za-z0-9][A-Za-z0-9_-]*$\'
                    )
                )');
            $run('ALTER TABLE `user_profiling_entries`
                ADD CONSTRAINT IF NOT EXISTS `chk_profiling_no_copied_payload`
                CHECK (
                    (`source_ref` IS NULL AND `entry_json` IS NOT NULL)
                    OR (`source_ref` IS NOT NULL AND `entry_json` IS NULL)
                )');
            break;
        case 'trigger_bi':
            $sql = 'DROP TRIGGER IF EXISTS `bi_user_profiling_entries_verify_only`';
            if ($dryRun) {
                echo "[dry-run] trigger_bi: DROP + CREATE\n";
                break;
            }
            $pdo->exec($sql);
            $pdo->exec(
                'CREATE TRIGGER `bi_user_profiling_entries_verify_only`
                BEFORE INSERT ON `user_profiling_entries`
                FOR EACH ROW
                BEGIN
                    IF NEW.`entry_json` IS NOT NULL THEN
                        SIGNAL SQLSTATE \'45000\'
                            SET MESSAGE_TEXT = \'user_profiling_entries tidak menyimpan data profil. Simpan jawaban pada Profil SIAPKerja.\';
                    END IF;
                    IF NEW.`source_ref` IS NULL OR CHAR_LENGTH(NEW.`source_ref`) = 0 THEN
                        SIGNAL SQLSTATE \'45000\'
                            SET MESSAGE_TEXT = \'Catatan verifikasi wajib menunjuk source_ref pada Profil.\';
                    END IF;
                END'
            );
            break;
        case 'trigger_bu':
            if ($dryRun) {
                echo "[dry-run] trigger_bu: DROP + CREATE\n";
                break;
            }
            $pdo->exec('DROP TRIGGER IF EXISTS `bu_user_profiling_entries_verify_only`');
            $pdo->exec(
                'CREATE TRIGGER `bu_user_profiling_entries_verify_only`
                BEFORE UPDATE ON `user_profiling_entries`
                FOR EACH ROW
                BEGIN
                    IF NEW.`entry_json` IS NOT NULL AND OLD.`entry_json` IS NULL THEN
                        SIGNAL SQLSTATE \'45000\'
                            SET MESSAGE_TEXT = \'Payload profil tidak boleh ditambahkan ke catatan verifikasi.\';
                    END IF;
                END'
            );
            break;
        default:
            throw new RuntimeException('Langkah tidak dikenal: ' . $id);
    }
}

/**
 * @return list<string>
 */
function pp_apply_sql_statements(string $sql): array
{
    $sql = preg_replace('/^--.*$/m', '', $sql) ?? $sql;
    $sql = preg_replace('/^\s*USE\s+`[^`]+`\s*;\s*/mi', '', $sql) ?? $sql;
    $parts = preg_split('/;\s*\n/', $sql) ?: [];
    $out = [];
    foreach ($parts as $part) {
        $part = trim($part);
        if ($part !== '' && stripos($part, 'DELIMITER') !== 0) {
            $out[] = $part;
        }
    }
    return $out;
}

// --- main ---

try {
    $pdo = pp_audit_connect_readonly();
    if (!$pdo instanceof PDO) {
        fwrite(STDERR, "Koneksi ke database gagal (periksa DB_HOST/DB_NAME/hak akses).\n");
        exit(10);
    }

    $manifest = pp_apply_target_manifest($pdo);
    $fingerprint = pp_apply_target_fingerprint($manifest);
    $audit = pp_premigration_audit($pdo);
    $plan = pp_apply_build_plan($audit, $manifest);
    $versionWarn = pp_apply_mariadb_supports_migration($audit);

    echo json_encode([
        'mode' => $dryRun ? 'dry-run' : 'apply',
        'target_fingerprint' => $fingerprint,
        'manifest' => $manifest,
        'migration_plan' => $plan,
        'migration_gap' => $audit['migration_gap'] ?? [],
        'verify_ready_before' => $audit['verify_readiness'] ?? null,
        'mariadb_compatibility_warning' => $versionWarn,
        'conflicts' => [
            'duplicate_user_source_ref' => $audit['conflict_checks']['duplicate_user_source_ref'] ?? [],
        ],
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . PHP_EOL;

    if ($versionWarn !== null) {
        fwrite(STDERR, "Peringatan: {$versionWarn}\n");
    }

    if ($dryRun) {
        if (($manifest['workstation_hint']['may_be_workstation_dev'] ?? false)) {
            fwrite(STDERR, "Catatan: sidik jari ini dari workstation dev (Windows). Server Linux + 127.0.0.1 akan menghasilkan sidik jari lain.\n");
        }
        echo "\nSidik jari target: {$fingerprint}\n";
        echo "Jalankan ulang dengan: --confirm-backup --confirm-target={$fingerprint}\n";
        exit(0);
    }

    if (($manifest['workstation_hint']['may_be_workstation_dev'] ?? false) && !$allowWorkstation) {
        fwrite(STDERR, "Peringatan: lingkungan terlihat seperti workstation dev — pastikan ini bukan pengganti migrasi server Pasker.\n");
        fwrite(STDERR, "DB_HOST loopback tetap valid di server produksi. Lanjutkan hanya jika sidik jari target sudah benar.\n");
    }

    if (!$confirmedBackup) {
        fwrite(STDERR, "Gagal: wajib --confirm-backup (backup mysqldump atau setuju backup tabel otomatis).\n");
        exit(2);
    }
    if ($confirmTarget !== $fingerprint) {
        fwrite(STDERR, "Gagal: --confirm-target harus sama dengan sidik jari dry-run: {$fingerprint}\n");
        exit(3);
    }

    if (($audit['verify_readiness']['ready'] ?? false) && !$forceReapply) {
        echo "Skema sudah verify_ready=ok. Tidak ada langkah dijalankan (gunakan --force-reapply jika perlu).\n";
        exit(0);
    }

    $dupes = $audit['conflict_checks']['duplicate_user_source_ref'] ?? [];
    if (is_array($dupes) && $dupes !== []) {
        fwrite(STDERR, "Gagal: duplikat (user_id, source_ref) menghalangi indeks unik. Perbaiki manual sebelum migrasi.\n");
        exit(5);
    }

    if ($plan === []) {
        echo "Tidak ada langkah migrasi yang diperlukan.\n";
        exit(0);
    }

    $tableExists = ($audit['table_exists'] ?? false) === true;
    if ($tableExists) {
        $bakName = pp_apply_backup_existing($pdo, false);
        echo "Backup tabel: `{$bakName}`\n";
    } else {
        echo "Tabel belum ada — backup dilewati (tidak ada data existing).\n";
    }

    foreach ($plan as $step) {
        echo '→ ' . $step['description'] . PHP_EOL;
        pp_apply_run_step($pdo, $step, false);
    }

    $auditAfter = pp_premigration_audit($pdo);
    $readyAfter = $auditAfter['verify_readiness'] ?? [];
    echo PHP_EOL . 'verify_ready setelah migrasi: ' . json_encode($readyAfter, JSON_UNESCAPED_UNICODE) . PHP_EOL;

    exit(($readyAfter['ready'] ?? false) ? 0 : 1);
} catch (Throwable $e) {
    fwrite(STDERR, 'Error: ' . $e->getMessage() . PHP_EOL);
    exit(99);
}