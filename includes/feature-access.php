<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

/**
 * Returns the filesystem path to the employer feature access storage JSON.
 */
function gig_feature_access_filepath(): string
{
    return __DIR__ . '/../data/employer_feature_access.json';
}

/**
 * Ensures the MySQL schema for employer_feature_access exists if database is connected.
 */
function gig_feature_access_ensure_schema(?PDO $pdo = null): void
{
    $pdo = $pdo ?? gig_db();
    if ($pdo === null) {
        return;
    }
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `employer_feature_access` (
                `employer_username` VARCHAR(150) NOT NULL PRIMARY KEY,
                `feature_key`       VARCHAR(60)  NOT NULL DEFAULT 'special_qualifications',
                `has_access`        TINYINT(1)   NOT NULL DEFAULT 1,
                `granted_at`        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `granted_by`        VARCHAR(100) NOT NULL DEFAULT 'admin',
                KEY `idx_feature_emp` (`feature_key`, `has_access`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    } catch (Throwable $e) {
        // partial/offline
    }
}

/**
 * Helper to ensure the session is active if available.
 */
function gig_feature_ensure_session(): void
{
    if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
        @session_start();
    }
}

/**
 * Loads the current map of employer feature access permissions.
 *
 * @return array<string, array{name: string, has_access: bool, granted_at: string, granted_by: string}>
 */
function gig_feature_access_load(): array
{
    $file = gig_feature_access_filepath();
    $data = [];

    if (file_exists($file)) {
        $raw = @file_get_contents($file);
        $decoded = json_decode($raw ?: '', true);
        if (is_array($decoded)) {
            $data = $decoded;
        }
    }

    // Default initialization: PT ABC has access, others default to false
    $ptAbcKey = 'pt abc';
    if (!isset($data[$ptAbcKey])) {
        $data[$ptAbcKey] = [
            'name'       => 'PT ABC',
            'has_access' => true,
            'granted_at' => date('Y-m-d H:i:s'),
            'granted_by' => 'admin',
        ];
        // Save initial default
        $dir = dirname($file);
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }
        @file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    // If database is available, sync with database
    $db = gig_db();
    if ($db !== null) {
        try {
            gig_feature_access_ensure_schema($db);
            $stmt = $db->query("SELECT * FROM `employer_feature_access` WHERE `feature_key` = 'special_qualifications'");
            $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
            if (!empty($rows)) {
                foreach ($rows as $r) {
                    $k = strtolower(trim((string)$r['employer_username']));
                    $data[$k] = [
                        'name'       => (string)$r['employer_username'],
                        'has_access' => (bool)$r['has_access'],
                        'granted_at' => (string)$r['granted_at'],
                        'granted_by' => (string)$r['granted_by'],
                    ];
                }
            } else {
                // Seed DB from file
                $ins = $db->prepare("
                    INSERT INTO `employer_feature_access` (`employer_username`, `feature_key`, `has_access`, `granted_at`, `granted_by`)
                    VALUES (:emp, 'special_qualifications', :acc, :gt, :gb)
                    ON DUPLICATE KEY UPDATE `has_access` = VALUES(`has_access`), `granted_at` = VALUES(`granted_at`)
                ");
                foreach ($data as $item) {
                    $ins->execute([
                        ':emp' => $item['name'],
                        ':acc' => !empty($item['has_access']) ? 1 : 0,
                        ':gt'  => $item['granted_at'] ?? date('Y-m-d H:i:s'),
                        ':gb'  => $item['granted_by'] ?? 'admin',
                    ]);
                }
            }
        } catch (Throwable $e) {
        }
    }

    // Merge session overrides if active
    gig_feature_ensure_session();
    if (!empty($_SESSION['employer_feature_access']) && is_array($_SESSION['employer_feature_access'])) {
        foreach ($_SESSION['employer_feature_access'] as $sk => $sv) {
            if (is_array($sv)) {
                $data[$sk] = $sv;
            }
        }
    }

    return $data;
}

/**
 * Checks whether a given employer has access to the "Wajibkan Kualifikasi Khusus" feature.
 */
function gig_employer_has_special_req_access(?string $employerUsername): bool
{
    if ($employerUsername === null || trim($employerUsername) === '') {
        return false;
    }
    $k = strtolower(trim($employerUsername));
    $map = gig_feature_access_load();

    if (isset($map[$k])) {
        return !empty($map[$k]['has_access']);
    }

    // Try canonical match (e.g., removing dots: "PT. ABC" -> "pt abc")
    $cleanK = preg_replace('/[^a-z0-9]/', '', $k);
    foreach ($map as $mk => $mv) {
        if (preg_replace('/[^a-z0-9]/', '', $mk) === $cleanK) {
            return !empty($mv['has_access']);
        }
    }

    return false;
}

/**
 * Sets (grants or revokes) access to the special qualifications feature for an employer,
 * and automatically records an audit log entry.
 */
function gig_employer_set_special_req_access(string $employerUsername, bool $hasAccess, string $grantedBy = 'admin'): bool
{
    $name = trim($employerUsername);
    if ($name === '') {
        return false;
    }
    $k = strtolower($name);
    $map = gig_feature_access_load();

    $now = date('Y-m-d H:i:s');
    $entry = [
        'name'       => $name,
        'has_access' => $hasAccess,
        'granted_at' => $now,
        'granted_by' => $grantedBy,
    ];
    $map[$k] = $entry;

    // 1. Session store (guaranteed in-memory persistence)
    gig_feature_ensure_session();
    if (!isset($_SESSION['employer_feature_access']) || !is_array($_SESSION['employer_feature_access'])) {
        $_SESSION['employer_feature_access'] = [];
    }
    $_SESSION['employer_feature_access'][$k] = $entry;
    $sessionSaved = true;

    // 2. File store
    $fileSaved = false;
    $file = gig_feature_access_filepath();
    try {
        $dir = dirname($file);
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }
        $json = json_encode($map, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json !== false) {
            $written = @file_put_contents($file, $json, LOCK_EX);
            if ($written !== false) {
                $fileSaved = true;
            }
        }
    } catch (Throwable $e) {
    }

    // 3. Database store if online
    $dbSaved = false;
    $db = gig_db();
    if ($db !== null) {
        try {
            gig_feature_access_ensure_schema($db);
            $stmt = $db->prepare("
                INSERT INTO `employer_feature_access` (`employer_username`, `feature_key`, `has_access`, `granted_at`, `granted_by`)
                VALUES (:emp, 'special_qualifications', :acc, :gt, :gb)
                ON DUPLICATE KEY UPDATE `has_access` = VALUES(`has_access`), `granted_at` = VALUES(`granted_at`), `granted_by` = VALUES(`granted_by`)
            ");
            $dbSaved = (bool)$stmt->execute([
                ':emp' => $name,
                ':acc' => $hasAccess ? 1 : 0,
                ':gt'  => $now,
                ':gb'  => $grantedBy,
            ]);
        } catch (Throwable $e) {
        }
    }

    // Automatically record an audit log entry
    $action = $hasAccess ? 'grant' : 'revoke';
    $detail = $hasAccess
        ? "Petugas {$grantedBy} memberikan izin akses fitur \"Wajibkan Kualifikasi Khusus\" untuk pembuatan lowongan proyek."
        : "Petugas {$grantedBy} mencabut izin akses fitur \"Wajibkan Kualifikasi Khusus\". Lowongan dikembalikan ke formulir standar.";
    gig_feature_audit_add($name, $action, $detail, $grantedBy);

    return $fileSaved || $dbSaved || $sessionSaved;
}

/**
 * Returns the filesystem path to the employers directory storage JSON.
 */
function gig_employers_directory_filepath(): string
{
    return __DIR__ . '/../data/employers_directory.json';
}

/**
 * Loads the base employers directory.
 *
 * @return list<array<string, mixed>>
 */
function gig_employers_directory_load(): array
{
    $file = gig_employers_directory_filepath();
    $data = [];
    if (file_exists($file)) {
        $raw = @file_get_contents($file);
        $decoded = json_decode($raw ?: '', true);
        if (is_array($decoded) && $decoded !== []) {
            $data = $decoded;
        }
    }

    // Merge session overrides if any
    gig_feature_ensure_session();
    if (!empty($_SESSION['employers_directory_overrides']) && is_array($_SESSION['employers_directory_overrides'])) {
        foreach ($data as &$entry) {
            $eid = strtolower((string)($entry['id'] ?? ''));
            $ename = strtolower((string)($entry['name'] ?? ''));
            foreach ($_SESSION['employers_directory_overrides'] as $okey => $ovals) {
                if ($okey === $eid || $okey === $ename || ('#' . $eid) === $okey) {
                    if (is_array($ovals)) {
                        foreach ($ovals as $k => $v) {
                            $entry[$k] = $v;
                        }
                    }
                }
            }
        }
        unset($entry);
    }

    return $data;
}

/**
 * Updates an employer's verification status and saves it to directory storage & session.
 */
function gig_employer_set_verification_status(string $idOrName, string $status, ?string $adminNote = null, string $verifierName = 'Admin KarirHub'): bool
{
    gig_feature_ensure_session();
    $file = gig_employers_directory_filepath();
    $list = gig_employers_directory_load();
    $lookup = strtolower(trim($idOrName));
    $empName = '';

    $statusLabelMap = [
        'terverifikasi' => 'Terverifikasi',
        'ditolak'       => 'Ditolak',
        'perlu_revisi'  => 'Perlu Revisi',
        'dikirim'       => 'Dikirim',
        'dalam_proses'  => 'Dalam Proses',
    ];
    $statusNorm = strtolower($status);
    $statusLabel = $statusLabelMap[$statusNorm] ?? ucfirst($statusNorm);

    foreach ($list as &$item) {
        $itemId = strtolower((string)($item['id'] ?? ''));
        $itemSlug = strtolower((string)($item['slug'] ?? ''));
        $itemName = strtolower((string)($item['name'] ?? ''));

        if ($itemId === $lookup || $itemSlug === $lookup || $itemName === $lookup || ('#' . $itemId) === $lookup) {
            $item['status'] = $statusNorm;
            $item['status_label'] = $statusLabel;
            $item['verifier_name'] = $verifierName;
            $item['verified_at'] = date('Y-m-d H:i:s');
            if ($adminNote !== null && trim($adminNote) !== '') {
                $item['admin_note'] = trim($adminNote);
            }
            $empName = (string)$item['name'];
            break;
        }
    }
    unset($item);

    // Save to session override
    if (!isset($_SESSION['employers_directory_overrides']) || !is_array($_SESSION['employers_directory_overrides'])) {
        $_SESSION['employers_directory_overrides'] = [];
    }
    $_SESSION['employers_directory_overrides'][$lookup] = [
        'status'        => $statusNorm,
        'status_label'  => $statusLabel,
        'verifier_name' => $verifierName,
        'verified_at'   => date('Y-m-d H:i:s'),
        'admin_note'    => $adminNote,
    ];

    // Try saving to JSON file
    $fileSaved = false;
    try {
        $encoded = json_encode($list, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($encoded !== false) {
            $written = @file_put_contents($file, $encoded, LOCK_EX);
            if ($written !== false) {
                $fileSaved = true;
            }
        }
    } catch (Throwable $e) {}

    // Record verification audit log
    if ($empName === '') {
        $empName = $idOrName;
    }
    $action = ($statusNorm === 'terverifikasi') ? 'grant' : (($statusNorm === 'ditolak') ? 'revoke' : 'verify_revision');
    $actionLabel = ($statusNorm === 'terverifikasi') ? 'Verifikasi Disetujui' : (($statusNorm === 'ditolak') ? 'Verifikasi Ditolak' : 'Permintaan Revisi');
    $detail = "Petugas {$verifierName} menetapkan keputusan verifikasi: \"{$statusLabel}\" untuk pemberi kerja \"{$empName}\"." . ($adminNote ? " Catatan: {$adminNote}" : "");
    gig_feature_audit_add($empName, $action, $detail, $verifierName);

    return $fileSaved || isset($_SESSION['employers_directory_overrides'][$lookup]);
}

/**
 * Finds a specific employer by ID, slug, or company name.
 *
 * @param string $idOrNameOrSlug
 * @return array<string, mixed>|null
 */
function gig_get_employer_detail(string $idOrNameOrSlug): ?array
{
    $all = gig_get_all_employers_with_access();
    $lookup = strtolower(trim($idOrNameOrSlug));
    if ($lookup === '') {
        return null;
    }

    foreach ($all as $item) {
        $itemId = strtolower((string)($item['id'] ?? ''));
        $itemSlug = strtolower((string)($item['slug'] ?? ''));
        $itemName = strtolower((string)($item['name'] ?? ''));

        if ($itemId === $lookup || $itemSlug === $lookup || $itemName === $lookup || ('#' . $itemId) === $lookup) {
            // Attach specific audit logs
            $item['audit_logs'] = gig_feature_audit_get_logs((string)$item['name'], 20);

            // Attach vacancies posted by this employer
            $vacancies = function_exists('gig_project_vacancies') ? gig_project_vacancies() : [];
            $matchingVacancies = [];
            foreach ($vacancies as $v) {
                if (strcasecmp(trim((string)($v['employer'] ?? '')), (string)$item['name']) === 0) {
                    $matchingVacancies[] = $v;
                }
            }
            $item['vacancies'] = $matchingVacancies;
            return $item;
        }
    }

    return null;
}

/**
 * Returns a list of all known employers with their feature access permissions and directory data.
 *
 * @return list<array<string, mixed>>
 */
function gig_get_all_employers_with_access(): array
{
    require_once __DIR__ . '/project-vacancies.php';
    $accessMap = gig_feature_access_load();
    $directory = gig_employers_directory_load();

    // Map by lowercase name or slug
    $employers = [];
    foreach ($directory as $entry) {
        $k = strtolower((string)$entry['name']);
        $entry['username'] = $entry['name'];
        $entry['vacancies_count'] = 0;
        $employers[$k] = $entry;
    }

    // 1. Collect and count from vacancies
    $vacancies = function_exists('gig_project_vacancies') ? gig_project_vacancies() : [];
    foreach ($vacancies as $v) {
        $empName = trim((string)($v['employer'] ?? ''));
        if ($empName === '') {
            continue;
        }
        $k = strtolower($empName);
        if (!isset($employers[$k])) {
            $employers[$k] = [
                'id'              => substr(md5($k), 0, 8),
                'slug'            => preg_replace('/[^a-z0-9]+/', '-', $k),
                'username'        => $empName,
                'name'            => $empName,
                'industry'        => (string)($v['category'] ?? 'Umum'),
                'email'           => strtolower(preg_replace('/[^a-z0-9]/', '', $empName)) . '@example.com',
                'phone'           => '-',
                'nib'             => '-',
                'pic'             => '-',
                'location'        => (string)($v['location'] ?? 'Jakarta Selatan'),
                'status'          => 'terverifikasi',
                'status_label'    => 'Terverifikasi',
                'created_at'      => '2026-11-20 10:00',
                'deadline_at'     => '2026-11-23 15:30',
                'sla_label'       => 'Selesai',
                'vacancies_count' => 0,
            ];
        }
        $employers[$k]['vacancies_count']++;
        if (!empty($v['category'])) {
            $employers[$k]['industry'] = (string)$v['category'];
        }
    }

    // 2. Collect from employer registrations if available
    if (function_exists('gig_admin_list_employer_registrations')) {
        $regs = gig_admin_list_employer_registrations();
        foreach ($regs as $r) {
            $cName = trim((string)($r['company_name'] ?? $r['nama_pic'] ?? ''));
            if ($cName === '') {
                continue;
            }
            $k = strtolower($cName);
            if (!isset($employers[$k])) {
                $employers[$k] = [
                    'id'              => substr(md5($k), 0, 8),
                    'slug'            => preg_replace('/[^a-z0-9]+/', '-', $k),
                    'username'        => $cName,
                    'name'            => $cName,
                    'industry'        => (string)($r['industry'] ?? 'Umum'),
                    'email'           => (string)($r['siapkerja_email'] ?? '-'),
                    'phone'           => (string)($r['phone_pic'] ?? '-'),
                    'nib'             => (string)($r['nik_pic'] ?? '-'),
                    'pic'             => (string)($r['nama_pic'] ?? '-'),
                    'location'        => 'Indonesia',
                    'status'          => (string)($r['status'] ?? 'terverifikasi'),
                    'status_label'    => ucfirst((string)($r['status'] ?? 'Terverifikasi')),
                    'created_at'      => (string)($r['created_at'] ?? '2026-11-20 10:00'),
                    'deadline_at'     => '2026-12-01 15:30',
                    'sla_label'       => '3 hari lagi',
                    'vacancies_count' => 0,
                ];
            }
        }
    }

    // Attach access status
    $result = [];
    foreach ($employers as $k => $emp) {
        $hasAccess = false;
        $grantedAt = '-';
        $grantedBy = '-';

        if (isset($accessMap[$k])) {
            $hasAccess = !empty($accessMap[$k]['has_access']);
            $grantedAt = (string)($accessMap[$k]['granted_at'] ?? '-');
            $grantedBy = (string)($accessMap[$k]['granted_by'] ?? 'admin');
        }

        $emp['has_access'] = $hasAccess;
        $emp['granted_at'] = $grantedAt;
        $emp['granted_by'] = $grantedBy;
        $result[] = $emp;
    }

    return $result;
}

/**
 * Returns the filepath to the audit log JSON file.
 */
function gig_feature_audit_filepath(): string
{
    return __DIR__ . '/../data/employer_feature_audit_logs.json';
}

/**
 * Ensures the MySQL schema for employer_feature_audit_logs exists if database is connected.
 */
function gig_feature_audit_ensure_schema(?PDO $pdo = null): void
{
    $pdo = $pdo ?? gig_db();
    if ($pdo === null) {
        return;
    }
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `employer_feature_audit_logs` (
                `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                `log_id`        VARCHAR(50)  NOT NULL,
                `employer_name` VARCHAR(150) NOT NULL,
                `action`        VARCHAR(20)  NOT NULL,
                `action_label`  VARCHAR(60)  NOT NULL,
                `admin_name`    VARCHAR(100) NOT NULL DEFAULT 'Admin KarirHub',
                `detail`        TEXT         NOT NULL,
                `ip_address`    VARCHAR(60)  NOT NULL DEFAULT '',
                `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
                KEY `idx_audit_emp` (`employer_name`),
                KEY `idx_audit_time` (`created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    } catch (Throwable $e) {
    }
}

/**
 * Loads all audit logs for feature access changes, newest first.
 *
 * @return list<array{
 *   id: string,
 *   timestamp: string,
 *   employer_name: string,
 *   action: string,
 *   action_label: string,
 *   admin_name: string,
 *   detail: string,
 *   ip_address: string
 * }>
 */
function gig_feature_audit_load_all(): array
{
    $file = gig_feature_audit_filepath();
    $logs = [];

    if (file_exists($file)) {
        $raw = @file_get_contents($file);
        $decoded = json_decode($raw ?: '', true);
        if (is_array($decoded)) {
            $logs = $decoded;
        }
    }

    // Default initial seed log if empty
    if (empty($logs)) {
        $logs[] = [
            'id'            => 'LOG-INIT-001',
            'timestamp'     => '2026-11-20 10:00:00',
            'employer_name' => 'PT ABC',
            'action'        => 'grant',
            'action_label'  => 'Akses Diberikan',
            'admin_name'    => 'Admin KarirHub',
            'detail'        => 'Inisialisasi sistem: Izin akses fitur Kualifikasi Khusus diaktifkan untuk PT ABC oleh Admin KarirHub.',
            'ip_address'    => '127.0.0.1',
        ];
        $dir = dirname($file);
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }
        @file_put_contents($file, json_encode($logs, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    // Sync with DB if connected
    $db = gig_db();
    if ($db !== null) {
        try {
            gig_feature_audit_ensure_schema($db);
            $stmt = $db->query("SELECT * FROM `employer_feature_audit_logs` ORDER BY `created_at` DESC, `id` DESC LIMIT 200");
            $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
            if (!empty($rows)) {
                $dbLogs = [];
                foreach ($rows as $r) {
                    $dbLogs[] = [
                        'id'            => (string)($r['log_id'] ?? ('LOG-' . $r['id'])),
                        'timestamp'     => (string)($r['created_at'] ?? date('Y-m-d H:i:s')),
                        'employer_name' => (string)($r['employer_name'] ?? ''),
                        'action'        => (string)($r['action'] ?? 'grant'),
                        'action_label'  => (string)($r['action_label'] ?? 'Akses Diberikan'),
                        'admin_name'    => (string)($r['admin_name'] ?? 'Admin KarirHub'),
                        'detail'        => (string)($r['detail'] ?? ''),
                        'ip_address'    => (string)($r['ip_address'] ?? '127.0.0.1'),
                    ];
                }
                $logs = $dbLogs;
            }
        } catch (Throwable $e) {
        }
    }

    // Merge session logs
    gig_feature_ensure_session();
    if (!empty($_SESSION['employer_feature_audit_logs']) && is_array($_SESSION['employer_feature_audit_logs'])) {
        $existingIds = array_flip(array_filter(array_column($logs, 'id')));
        foreach ($_SESSION['employer_feature_audit_logs'] as $sLog) {
            if (is_array($sLog) && isset($sLog['id']) && !isset($existingIds[$sLog['id']])) {
                $logs[] = $sLog;
                $existingIds[$sLog['id']] = true;
            }
        }
    }

    usort($logs, static function ($a, $b) {
        return strcmp((string)($b['timestamp'] ?? ''), (string)($a['timestamp'] ?? ''));
    });

    return $logs;
}

/**
 * Appends a new audit log record when an admin grants or revokes feature access.
 *
 * @return array{
 *   id: string,
 *   timestamp: string,
 *   employer_name: string,
 *   action: string,
 *   action_label: string,
 *   admin_name: string,
 *   detail: string,
 *   ip_address: string
 * }
 */
function gig_feature_audit_add(string $employerName, string $action, string $detail, ?string $adminName = null): array
{
    $logs = gig_feature_audit_load_all();
    $now = date('Y-m-d H:i:s');
    $logId = 'LOG-' . date('Ymd-His') . '-' . substr(bin2hex(random_bytes(3)), 0, 5);
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

    $admin = trim((string)($adminName ?? ($_SESSION['admin_username'] ?? 'Admin KarirHub')));
    if ($admin === '' || $admin === 'admin') {
        $admin = 'Admin KarirHub';
    }

    $actionLabel = ($action === 'grant') ? 'Akses Diberikan' : 'Akses Dicabut';

    $newEntry = [
        'id'            => $logId,
        'timestamp'     => $now,
        'employer_name' => trim($employerName),
        'action'        => $action,
        'action_label'  => $actionLabel,
        'admin_name'    => $admin,
        'detail'        => $detail,
        'ip_address'    => $ip,
    ];

    // Prepend new entry
    array_unshift($logs, $newEntry);

    // Save to session
    gig_feature_ensure_session();
    if (!isset($_SESSION['employer_feature_audit_logs']) || !is_array($_SESSION['employer_feature_audit_logs'])) {
        $_SESSION['employer_feature_audit_logs'] = [];
    }
    array_unshift($_SESSION['employer_feature_audit_logs'], $newEntry);

    // Save to JSON file
    $file = gig_feature_audit_filepath();
    try {
        $dir = dirname($file);
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }
        $json = json_encode($logs, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json !== false) {
            @file_put_contents($file, $json, LOCK_EX);
        }
    } catch (Throwable $e) {
    }

    // Save to DB if available
    $db = gig_db();
    if ($db !== null) {
        try {
            gig_feature_audit_ensure_schema($db);
            $stmt = $db->prepare("
                INSERT INTO `employer_feature_audit_logs`
                (`log_id`, `employer_name`, `action`, `action_label`, `admin_name`, `detail`, `ip_address`, `created_at`)
                VALUES (:lid, :emp, :act, :lbl, :adm, :det, :ip, :ts)
            ");
            $stmt->execute([
                ':lid' => $logId,
                ':emp' => trim($employerName),
                ':act' => $action,
                ':lbl' => $actionLabel,
                ':adm' => $admin,
                ':det' => $detail,
                ':ip'  => $ip,
                ':ts'  => $now,
            ]);
        } catch (Throwable $e) {
        }
    }

    return $newEntry;
}

/**
 * Returns audit logs optionally filtered by employer name, newest first.
 *
 * @return list<array<string, mixed>>
 */
function gig_feature_audit_get_logs(?string $employerFilter = null, int $limit = 50): array
{
    $all = gig_feature_audit_load_all();
    if ($employerFilter !== null && trim($employerFilter) !== '') {
        $target = strtolower(trim($employerFilter));
        $all = array_values(array_filter($all, static function ($item) use ($target) {
            return strtolower(trim((string)($item['employer_name'] ?? ''))) === $target;
        }));
    }
    if ($limit > 0 && count($all) > $limit) {
        return array_slice($all, 0, $limit);
    }
    return $all;
}
