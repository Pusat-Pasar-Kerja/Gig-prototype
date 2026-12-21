<?php
/**
 * Penyimpanan Pop-up V2 dan halaman Profil memakai profile_v2_records.
 * Skema tabel dipastikan lewat gig_profile_v2_ensure_schema; tidak menyalin profil ke user_profiling_entries,
 * dan tidak memakai akun prototipe bila sesi tidak sah.
 */
declare(strict_types=1);

require_once __DIR__ . '/profile-v2.php';
require_once __DIR__ . '/progressive-profiling.php';
require_once __DIR__ . '/progressive-profiling-v2.php';

function gig_profile_v2_history_choice_targets(): array
{
    return ['certification', 'achievement', 'training', 'work_experience'];
}

/** @return array<string, array{new: string, verify: string}> */
function gig_profile_v2_question_catalog(?PDO $pdo = null): array
{
    static $cache = [];
    $pdo = $pdo ?? gig_db();
    $cacheKey = $pdo !== null ? spl_object_id($pdo) : 0;
    if (isset($cache[$cacheKey])) {
        return $cache[$cacheKey];
    }
    $fallback = [];
    foreach (gig_profiling_v2_default_catalog_definitions() as $target => $def) {
        $fallback[$target] = ['new' => $def['question_new'], 'verify' => $def['question_verify']];
    }
    if ($pdo === null) {
        return $cache[$cacheKey] = $fallback;
    }
    try {
        gig_profiling_v2_maybe_sync_catalog($pdo);
        $cache[$cacheKey] = gig_profiling_v2_question_text_map($pdo);
    } catch (Throwable $e) {
        $cache[$cacheKey] = $fallback;
    }
    return $cache[$cacheKey];
}

function gig_profile_v2_session_user_id(?PDO $pdo): int
{
    if ($pdo === null) {
        return 0;
    }
    $email = strtolower(trim((string)($_SESSION['siapkerja_email'] ?? '')));
    $username = strtolower(trim((string)($_SESSION['username'] ?? '')));
    $role = strtolower(trim((string)($_SESSION['role'] ?? '')));
    if ($role === 'admin' || $email === 'admin@kemnaker.go.id' || $username === 'admin karirhub') {
        return 0;
    }
    $candidates = [];
    if ($email !== '' && str_contains($email, '@')) {
        $candidates[] = $email;
    }
    if ($username !== '' && str_contains($username, '@') && $username !== $email) {
        $candidates[] = $username;
    }
    foreach ($candidates as $candidate) {
        try {
            $stmt = $pdo->prepare('SELECT `id` FROM `users` WHERE LOWER(`email`) = :email LIMIT 1');
            $stmt->execute([':email' => $candidate]);
            $id = $stmt->fetchColumn();
            if ($id) {
                return (int)$id;
            }
        } catch (Throwable $e) {
            return 0;
        }
    }
    return 0;
}

function gig_profile_v2_active_schema(?PDO $pdo): string
{
    if ($pdo === null) {
        return '';
    }
    try {
        $name = $pdo->query('SELECT DATABASE()')->fetchColumn();
        return is_string($name) && $name !== '' ? $name : '';
    } catch (Throwable $e) {
        return '';
    }
}

function gig_profile_v2_sql_driver_code(Throwable $e): ?int
{
    if ($e instanceof PDOException) {
        $info = $e->errorInfo ?? null;
        if (is_array($info) && isset($info[1])) {
            return (int)$info[1];
        }
    }
    return null;
}

/**
 * Identitas koneksi PDO (sama dengan yang dipakai save_nudge / get_nudge scope v2).
 *
 * @return array{schema: string, db_user: string, connection_ok: bool}
 */
function gig_profile_v2_connection_identity(?PDO $pdo): array
{
    if ($pdo === null) {
        return ['schema' => '', 'db_user' => '', 'connection_ok' => false];
    }
    $schema = gig_profile_v2_active_schema($pdo);
    $dbUser = '';
    try {
        $raw = $pdo->query('SELECT CURRENT_USER()')->fetchColumn();
        $dbUser = is_string($raw) ? $raw : '';
    } catch (Throwable $e) {
        $dbUser = '';
    }
    return [
        'schema' => $schema,
        'db_user' => $dbUser,
        'connection_ok' => $schema !== '',
    ];
}

/**
 * @return array{readable: bool, error: ?string, driver_code: ?int}
 */
function gig_profile_v2_table_readable(?PDO $pdo, string $table): array
{
    if ($pdo === null || !preg_match('/^[a-z_]+$/', $table)) {
        return ['readable' => false, 'error' => 'invalid', 'driver_code' => null];
    }
    try {
        $pdo->query('SELECT 1 FROM `' . $table . '` LIMIT 0');
        return ['readable' => true, 'error' => null, 'driver_code' => null];
    } catch (Throwable $e) {
        $code = gig_profile_v2_sql_driver_code($e);
        if ($code === 1146) {
            return ['readable' => false, 'error' => 'not_found', 'driver_code' => $code];
        }
        if ($code === 1142 || $code === 1044 || $code === 1045) {
            return ['readable' => false, 'error' => 'access_denied', 'driver_code' => $code];
        }
        return ['readable' => false, 'error' => 'probe_error', 'driver_code' => $code];
    }
}

/**
 * @return array{
 *   exists: bool,
 *   schema: string,
 *   method: ?string,
 *   error: ?string,
 *   probes: array<string, string>
 * }
 */
function gig_profile_v2_table_probe(?PDO $pdo, string $table): array
{
    $emptyProbes = [];
    if ($pdo === null) {
        return ['exists' => false, 'schema' => '', 'method' => null, 'error' => 'no_pdo', 'probes' => $emptyProbes];
    }
    if (!preg_match('/^[a-z_]+$/', $table)) {
        return ['exists' => false, 'schema' => '', 'method' => null, 'error' => 'invalid_table', 'probes' => $emptyProbes];
    }
    $schema = gig_profile_v2_active_schema($pdo);
    if ($schema === '') {
        return ['exists' => false, 'schema' => '', 'method' => null, 'error' => 'no_database_selected', 'probes' => $emptyProbes];
    }

    $probes = [];

    try {
        $stmt = $pdo->prepare(
            'SELECT 1 FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = :schema AND TABLE_NAME = :table LIMIT 1'
        );
        $stmt->execute([':schema' => $schema, ':table' => $table]);
        if ($stmt->fetchColumn() !== false) {
            $probes['information_schema'] = 'found';
            return [
                'exists' => true,
                'schema' => $schema,
                'method' => 'information_schema',
                'error' => null,
                'probes' => $probes,
            ];
        }
        $probes['information_schema'] = 'absent';
    } catch (Throwable $e) {
        $code = gig_profile_v2_sql_driver_code($e);
        $probes['information_schema'] = ($code === 1142 || $code === 1045) ? 'denied' : 'error';
    }

    try {
        $stmt = $pdo->query('SHOW TABLES LIKE ' . $pdo->quote($table));
        $showSaysExists = $stmt !== false && $stmt->fetchColumn() !== false;
        if ($showSaysExists) {
            $probes['show_tables'] = 'found';
            return [
                'exists' => true,
                'schema' => $schema,
                'method' => 'show_tables',
                'error' => null,
                'probes' => $probes,
            ];
        }
        $probes['show_tables'] = 'absent';
    } catch (Throwable $e) {
        $code = gig_profile_v2_sql_driver_code($e);
        $probes['show_tables'] = ($code === 1142 || $code === 1045) ? 'denied' : 'error';
    }

    $readable = gig_profile_v2_table_readable($pdo, $table);
    $probes['direct_select'] = $readable['readable']
        ? 'readable'
        : (string)($readable['error'] ?? 'error');
    if ($readable['readable']) {
        return [
            'exists' => true,
            'schema' => $schema,
            'method' => 'direct_select',
            'error' => null,
            'probes' => $probes,
        ];
    }

    $showAbsent = ($probes['show_tables'] ?? '') === 'absent';
    $infoAbsent = ($probes['information_schema'] ?? '') === 'absent';
    $directAbsent = $readable['error'] === 'not_found';

    if ($showAbsent && ($infoAbsent || in_array($probes['information_schema'] ?? '', ['denied', 'error'], true)) && $directAbsent) {
        return [
            'exists' => false,
            'schema' => $schema,
            'method' => $showAbsent ? 'show_tables' : 'direct_select',
            'error' => 'not_found',
            'probes' => $probes,
        ];
    }
    if ($infoAbsent && $showAbsent && $directAbsent) {
        return [
            'exists' => false,
            'schema' => $schema,
            'method' => 'information_schema',
            'error' => 'not_found',
            'probes' => $probes,
        ];
    }

    if ($readable['error'] === 'access_denied') {
        return [
            'exists' => true,
            'schema' => $schema,
            'method' => 'inferred',
            'error' => 'table_access_denied',
            'probes' => $probes,
        ];
    }

    $metadataDenied = in_array($probes['information_schema'] ?? '', ['denied', 'error'], true)
        && in_array($probes['show_tables'] ?? '', ['denied', 'error'], true);
    if ($metadataDenied) {
        return [
            'exists' => false,
            'schema' => $schema,
            'method' => null,
            'error' => 'probe_failed',
            'probes' => $probes,
        ];
    }

    if ($showAbsent && !$directAbsent && $readable['error'] !== 'not_found') {
        return [
            'exists' => false,
            'schema' => $schema,
            'method' => 'show_tables',
            'error' => 'not_found',
            'probes' => $probes,
        ];
    }

    return [
        'exists' => false,
        'schema' => $schema,
        'method' => null,
        'error' => 'probe_failed',
        'probes' => $probes,
    ];
}

function gig_profile_v2_table_exists(?PDO $pdo, string $table): bool
{
    return gig_profile_v2_table_probe($pdo, $table)['exists'] === true;
}

function gig_profile_v2_column_meta(?PDO $pdo, string $table, string $column): ?array
{
    if ($pdo === null || !preg_match('/^[a-z_]+$/', $table) || !preg_match('/^[a-z_]+$/', $column)) {
        return null;
    }
    if (!gig_profile_v2_table_exists($pdo, $table)) {
        return null;
    }
    try {
        $stmt = $pdo->query('SHOW COLUMNS FROM `' . $table . '` LIKE ' . $pdo->quote($column));
        $row = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : false;
        if (is_array($row)) {
            return $row;
        }
    } catch (Throwable $e) {
        // fallback information_schema
    }
    $schema = gig_profile_v2_active_schema($pdo);
    if ($schema === '') {
        return null;
    }
    try {
        $stmt = $pdo->prepare(
            'SELECT `COLUMN_NAME` AS `Field`, `COLUMN_TYPE` AS `Type`, `IS_NULLABLE` AS `Null`,
                    `COLUMN_KEY` AS `Key`, `COLUMN_DEFAULT` AS `Default`, `EXTRA` AS `Extra`
             FROM information_schema.COLUMNS
             WHERE `TABLE_SCHEMA` = :schema AND `TABLE_NAME` = :table AND `COLUMN_NAME` = :column
             LIMIT 1'
        );
        $stmt->execute([':schema' => $schema, ':table' => $table, ':column' => $column]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($row)) {
            return null;
        }
        return [
            'Field' => (string)$row['Field'],
            'Type' => (string)$row['Type'],
            'Null' => strtoupper((string)$row['Null']) === 'YES' ? 'YES' : 'NO',
            'Key' => (string)($row['Key'] ?? ''),
            'Default' => $row['Default'],
            'Extra' => (string)($row['Extra'] ?? ''),
        ];
    } catch (Throwable $e) {
        return null;
    }
}

function gig_profile_v2_input_from_row(array $row): array
{
    $text = static function (string $key) use ($row): string {
        return trim((string)($row[$key] ?? ''));
    };
    return [
        'marital_value' => $text('marital_value'),
        'skill_name' => $text('skill_name'),
        'language_name' => $text('language_name'),
        'language_level' => $text('language_level'),
        'title_name' => $text('title_name'),
        'program_name' => $text('program_name'),
        'issuer_name' => $text('issuer_name'),
        'job_title' => $text('job_title'),
        'company_name' => $text('company_name'),
        'work_type' => $text('work_type'),
        'edu_level' => $text('edu_level'),
        'school_name' => $text('school_name'),
        'major_name' => $text('major_name'),
        'gpa' => $text('gpa'),
        'score_value' => $text('score_value'),
        'kejuruan' => $text('kejuruan'),
        'sub_kejuruan' => $text('sub_kejuruan'),
        'description' => $text('description'),
        'activities' => $text('activities'),
        'location_type' => $text('location_type'),
        'province' => $text('province'),
        'city' => $text('city'),
        'district' => $text('district'),
        'village' => $text('village'),
        'country' => $text('country'),
        'foreign_city' => $text('foreign_city'),
        'start_month' => $text('start_month'),
        'start_year' => $text('start_year'),
        'end_month' => $text('end_month'),
        'end_year' => $text('end_year'),
        'issue_month' => $text('issue_month'),
        'issue_year' => $text('issue_year'),
        'expiry_month' => $text('expiry_month'),
        'expiry_year' => $text('expiry_year'),
        'is_current' => !empty($row['is_current']) ? '1' : '',
        'has_expiry' => gig_profile_v2_cert_expiry_complete($row) ? '1' : '',
    ];
}

function gig_profile_v2_record_is_valid(array $row): bool
{
    $target = (string)($row['target_key'] ?? '');
    if (!in_array($target, gig_profile_v2_targets(), true)) {
        return false;
    }
    $id = (int)($row['id'] ?? 0);
    $legacy = trim((string)($row['legacy_key'] ?? ''));
    if ($id <= 0 && $legacy === '') {
        return false;
    }
    return gig_profile_v2_validate($target, gig_profile_v2_input_from_row($row), ['error' => UPLOAD_ERR_NO_FILE]) === null;
}

function gig_profile_v2_rows_by_target(array $view): array
{
    return [
        'marital_status' => $view['marital_status'] !== ''
            ? [[
                'id' => (int)($view['marital_id'] ?? 0),
                'target_key' => 'marital_status',
                'marital_value' => $view['marital_status'],
                'legacy_key' => empty($view['marital_id']) ? 'marital' : '',
            ]]
            : [],
        'skills' => $view['skills'] ?? [],
        'language' => $view['languages'] ?? [],
        'education' => $view['educations'] ?? [],
        'training' => $view['trainings'] ?? [],
        'certification' => $view['certifications'] ?? [],
        'achievement' => $view['achievements'] ?? [],
        'work_experience' => $view['experiences'] ?? [],
    ];
}

function gig_profile_v2_valid_rows(array $view): array
{
    $valid = [];
    foreach (gig_profile_v2_rows_by_target($view) as $target => $rows) {
        $valid[$target] = array_values(array_filter($rows, 'gig_profile_v2_record_is_valid'));
    }
    return $valid;
}

function gig_profile_v2_completion(array $validRows): array
{
    $filled = 0;
    $targets = [];
    foreach (gig_profile_v2_targets() as $target) {
        $count = count($validRows[$target] ?? []);
        $isFilled = $count > 0;
        if ($isFilled) {
            $filled++;
        }
        $targets[$target] = ['filled' => $isFilled, 'count' => $count];
    }
    return [
        'filled' => $filled,
        'total' => 8,
        'percent' => (int)round(($filled / 8) * 100),
        'targets' => $targets,
    ];
}

function gig_profile_v2_widget_entry(string $target, array $row): array
{
    $text = static fn(string $key): string => trim((string)($row[$key] ?? ''));
    $legacyKey = (int)($row['id'] ?? 0) > 0 ? '' : trim((string)($row['legacy_key'] ?? ''));
    $base = [
        'id' => (int)$row['id'],
        'legacy_key' => $legacyKey,
        'documentName' => $text('document_name'),
        'documentSize' => (int)($row['document_size'] ?? 0),
        'documentPath' => $text('document_path'),
    ];
    return match ($target) {
        'certification' => $base + [
            'program' => $text('program_name'),
            'issuer' => $text('issuer_name'),
            'score' => $text('score_value'),
            'issueMonth' => $text('issue_month'),
            'issueYear' => $text('issue_year'),
            'expiryMonth' => $text('expiry_month'),
            'expiryYear' => $text('expiry_year'),
            'hasExpiry' => gig_profile_v2_cert_expiry_complete($row),
        ],
        'achievement' => $base + [
            'title' => $text('title_name'),
            'issuer' => $text('issuer_name'),
            'month' => $text('issue_month'),
            'year' => $text('issue_year'),
            'description' => $text('description'),
        ],
        'language' => [
            'id' => (int)$row['id'],
            'language' => $text('language_name'),
            'level' => gig_profile_v2_language_level_display($text('language_level')),
        ],
        'education' => $base + [
            'level' => $text('edu_level'),
            'school' => $text('school_name'),
            'major' => $text('major_name'),
            'gpa' => $text('gpa'),
            'startYear' => $text('start_year'),
            'endYear' => $text('end_year'),
            'locationType' => $text('location_type') !== '' ? $text('location_type') : 'Dalam Negeri',
            'province' => $text('province'),
            'city' => $text('city'),
            'district' => $text('district'),
            'village' => $text('village'),
            'country' => $text('country'),
            'foreignCity' => $text('foreign_city'),
            'locationDisplay' => $text('location_display'),
            'description' => $text('description'),
            'activities' => $text('activities'),
        ],
        'training' => $base + [
            'provider' => $text('issuer_name'),
            'program' => $text('program_name'),
            'kejuruan' => $text('kejuruan'),
            'subKejuruan' => $text('sub_kejuruan'),
            'locationType' => $text('location_type') !== '' ? $text('location_type') : 'Dalam Negeri',
            'province' => $text('province'),
            'city' => $text('city'),
            'district' => $text('district'),
            'village' => $text('village'),
            'country' => $text('country'),
            'foreignCity' => $text('foreign_city'),
            'locationDisplay' => $text('location_display'),
            'startMonth' => $text('start_month'),
            'startYear' => $text('start_year'),
            'endMonth' => $text('end_month'),
            'endYear' => $text('end_year'),
            'description' => $text('description'),
        ],
        'work_experience' => $base + [
            'jobTitle' => $text('job_title'),
            'company' => $text('company_name'),
            'workType' => $text('work_type'),
            'locationType' => ($locType = gig_profile_v2_resolve_location_type($row)) !== '' ? $locType : 'Dalam Negeri',
            'province' => $text('province'),
            'city' => $text('city'),
            'district' => $text('district'),
            'village' => $text('village'),
            'country' => $text('country'),
            'foreignCity' => $text('foreign_city'),
            'locationDisplay' => $text('location_display'),
            'startMonth' => $text('start_month'),
            'startYear' => $text('start_year'),
            'endMonth' => $text('end_month'),
            'endYear' => $text('end_year'),
            'isCurrent' => !empty($row['is_current']),
            'description' => $text('description'),
        ],
        default => ['id' => (int)$row['id']],
    };
}

function gig_profile_v2_widget_profile(array $validRows): array
{
    $profile = [
        'marital_status' => '',
        'marital_id' => 0,
        'certification' => [],
        'achievement' => [],
        'language' => [],
        'education' => [],
        'training' => [],
        'work_experience' => [],
        'skills' => [],
        'skill_refs' => [],
    ];
    if (!empty($validRows['marital_status'][0])) {
        $profile['marital_status'] = (string)$validRows['marital_status'][0]['marital_value'];
        $profile['marital_id'] = (int)$validRows['marital_status'][0]['id'];
    }
    foreach ($validRows['skills'] ?? [] as $row) {
        $profile['skills'][] = (string)$row['skill_name'];
        $profile['skill_refs'][] = ['id' => (int)$row['id'], 'name' => (string)$row['skill_name']];
    }
    foreach (['certification', 'achievement', 'language', 'education', 'training', 'work_experience'] as $target) {
        foreach ($validRows[$target] ?? [] as $row) {
            $profile[$target][] = gig_profile_v2_widget_entry($target, $row);
        }
    }
    return $profile;
}

function gig_profile_v2_row_field(array $row, string ...$keys): string
{
    foreach ($keys as $key) {
        $value = trim((string)($row[$key] ?? ''));
        if ($value !== '') {
            return $value;
        }
    }
    return '';
}

function gig_profile_v2_entry_period_suffix(array $row): string
{
    $startYear = gig_profile_v2_row_field($row, 'start_year', 'startYear', 'issue_year', 'issueYear');
    $endYear = gig_profile_v2_row_field($row, 'end_year', 'endYear', 'expiry_year', 'expiryYear');
    if ($startYear === '' && $endYear === '') {
        return '';
    }
    if ($startYear !== '' && $endYear !== '') {
        return $startYear . '–' . $endYear;
    }
    return $startYear !== '' ? $startYear : $endYear;
}

function gig_profile_v2_entry_display(string $target, array $row): string
{
    return match ($target) {
        'marital_status' => gig_profile_v2_row_field($row, 'marital_value'),
        'skills' => gig_profile_v2_row_field($row, 'skill_name'),
        'language' => (static function (array $row): string {
            $name = gig_profile_v2_row_field($row, 'language_name', 'language');
            $level = gig_profile_v2_language_level_display(gig_profile_v2_row_field($row, 'language_level', 'level'));
            if ($name === '' && $level === '') {
                return '';
            }
            if ($name !== '' && $level !== '') {
                return $name . ' — ' . $level;
            }
            return $name !== '' ? $name : $level;
        })($row),
        'education' => (static function (array $row): string {
            $level = gig_profile_v2_row_field($row, 'edu_level', 'level');
            $major = gig_profile_v2_row_field($row, 'major_name', 'major');
            $school = gig_profile_v2_row_field($row, 'school_name', 'school');
            $head = $level;
            if ($major !== '') {
                $head = $head !== '' ? $head . ' — ' . $major : $major;
            }
            $line = $head;
            if ($school !== '') {
                $line = $line !== '' ? $line . ', ' . $school : $school;
            }
            $period = gig_profile_v2_entry_period_suffix($row);
            if ($period !== '') {
                $line = $line !== '' ? $line . ', ' . $period : $period;
            }
            return $line;
        })($row),
        'training' => (static function (array $row): string {
            $program = gig_profile_v2_row_field($row, 'program_name', 'program');
            $issuer = gig_profile_v2_row_field($row, 'issuer_name', 'issuer', 'provider');
            if ($program === '' && $issuer === '') {
                return '';
            }
            if ($program !== '' && $issuer !== '') {
                return $program . ' — ' . $issuer;
            }
            return $program !== '' ? $program : $issuer;
        })($row),
        'certification' => (static function (array $row): string {
            $program = gig_profile_v2_row_field($row, 'program_name', 'program');
            $issuer = gig_profile_v2_row_field($row, 'issuer_name', 'issuer', 'provider');
            if ($program === '' && $issuer === '') {
                return '';
            }
            $line = $program !== '' && $issuer !== '' ? $program . ' — ' . $issuer : ($program !== '' ? $program : $issuer);
            $period = gig_profile_v2_entry_period_suffix($row);
            return $period !== '' ? $line . ', ' . $period : $line;
        })($row),
        'achievement' => (static function (array $row): string {
            $title = gig_profile_v2_row_field($row, 'title_name', 'title');
            $issuer = gig_profile_v2_row_field($row, 'issuer_name', 'issuer');
            if ($title === '' && $issuer === '') {
                return '';
            }
            if ($title !== '' && $issuer !== '') {
                return $title . ' — ' . $issuer;
            }
            return $title !== '' ? $title : $issuer;
        })($row),
        'work_experience' => (static function (array $row): string {
            $job = gig_profile_v2_row_field($row, 'job_title', 'jobTitle');
            $company = gig_profile_v2_row_field($row, 'company_name', 'company');
            if ($job === '' && $company === '') {
                return '';
            }
            $line = $job;
            if ($company !== '') {
                $line = $line !== '' ? $line . ' — ' . $company : $company;
            }
            $period = gig_profile_v2_entry_period_suffix($row);
            if ($period !== '') {
                $line = $line !== '' ? $line . ', ' . $period : $period;
            }
            return $line;
        })($row),
        default => '',
    };
}

function gig_profile_v2_verify_substitutions(string $target, array $row, array $skillNames = []): ?array
{
    if ($target === 'language') {
        $language = gig_profile_v2_row_field($row, 'language_name', 'language');
        $value = gig_profile_v2_language_level_display(gig_profile_v2_row_field($row, 'language_level', 'level'));
        if ($language === '' || $value === '') {
            return null;
        }
        return ['language' => $language, 'value' => $value];
    }
    if ($target === 'skills') {
        $names = [];
        foreach ($skillNames as $name) {
            $trimmed = trim((string)$name);
            if ($trimmed !== '') {
                $names[] = $trimmed;
            }
        }
        if ($names === []) {
            $single = gig_profile_v2_row_field($row, 'skill_name');
            if ($single !== '') {
                $names[] = $single;
            }
        }
        return $names !== [] ? ['value' => implode(', ', $names)] : null;
    }
    if ($target === 'marital_status') {
        $value = gig_profile_v2_row_field($row, 'marital_value');
        return $value !== '' ? ['value' => $value] : null;
    }
    $value = gig_profile_v2_entry_display($target, $row);
    return $value !== '' ? ['value' => $value] : null;
}

function gig_profile_v2_render_verify_question(string $template, string $target, array $row, array $skillNames = []): ?string
{
    $subs = gig_profile_v2_verify_substitutions($target, $row, $skillNames);
    if ($subs === null) {
        return null;
    }
    $text = $template;
    if ($target === 'language') {
        $text = str_replace(['{language}', '{value}'], [$subs['language'], $subs['value']], $text);
    } else {
        $text = str_replace('{value}', $subs['value'], $text);
    }
    if (str_contains($text, '{language}') || str_contains($text, '{value}')) {
        return null;
    }
    return $text;
}

function gig_profile_v2_target_admin_values(array $validRows): array
{
    $out = [];
    foreach (gig_profile_v2_targets() as $target) {
        $rows = $validRows[$target] ?? [];
        if ($rows === []) {
            $out[$target] = [
                'value' => 'Belum ada data',
                'mode' => 'NEW',
                'note' => 'Belum ada data valid pada target ini.',
            ];
            continue;
        }
        if ($target === 'skills') {
            $names = [];
            foreach ($rows as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $name = gig_profile_v2_entry_display('skills', $row);
                if ($name !== '') {
                    $names[] = $name;
                }
            }
            $value = $names !== [] ? implode(', ', $names) : 'Belum ada data';
        } else {
            $lines = [];
            foreach ($rows as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $line = gig_profile_v2_entry_display($target, $row);
                if ($line !== '') {
                    $lines[] = $line;
                }
            }
            $value = $lines !== [] ? implode(' · ', $lines) : 'Belum ada data';
        }
        $out[$target] = [
            'value' => $value,
            'mode' => 'VERIFY',
            'note' => 'Target memiliki minimal satu data valid.',
        ];
    }
    return $out;
}

function gig_profile_v2_summary(string $target, array $row): string
{
    if ($target === 'language') {
        return gig_profile_v2_language_level_display(gig_profile_v2_row_field($row, 'language_level', 'level'));
    }
    return gig_profile_v2_entry_display($target, $row);
}

function gig_profile_v2_snooze_table_ready(PDO $pdo): bool
{
    return gig_profile_v2_table_exists($pdo, 'user_profiling_snoozes');
}

function gig_profile_v2_snooze_meta_key(int $userId, string $target): string
{
    if ($userId <= 0 || !in_array($target, gig_profile_v2_history_choice_targets(), true)) {
        return '';
    }
    $key = 'pp_snz_' . $userId . '_' . $target;
    return strlen($key) <= 64 ? $key : '';
}

function gig_profile_v2_snooze_storage_ready(PDO $pdo): bool
{
    return gig_profile_v2_snooze_table_ready($pdo) || gig_profile_v2_profiling_meta_storage_ready($pdo);
}

/**
 * @return array<string, string> target_key => snoozed_until
 */
function gig_profile_v2_active_snoozes_from_table(PDO $pdo, int $userId): array
{
    $snoozed = [];
    if ($userId <= 0 || !gig_profile_v2_snooze_table_ready($pdo)) {
        return $snoozed;
    }
    try {
        $stmt = $pdo->prepare("
            SELECT `target_key`, `snoozed_until`
            FROM `user_profiling_snoozes`
            WHERE `user_id` = :uid AND `reason` = 'not_have' AND `snoozed_until` > NOW()
        ");
        $stmt->execute([':uid' => $userId]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $target = (string)$row['target_key'];
            if (in_array($target, gig_profile_v2_history_choice_targets(), true)) {
                $snoozed[$target] = (string)$row['snoozed_until'];
            }
        }
    } catch (Throwable $e) {
        return [];
    }
    return $snoozed;
}

/**
 * @return array<string, string> target_key => snoozed_until
 */
function gig_profile_v2_active_snoozes_from_meta(PDO $pdo, int $userId): array
{
    $snoozed = [];
    if ($userId <= 0 || !gig_profile_v2_profiling_meta_storage_ready($pdo)) {
        return $snoozed;
    }
    $prefix = 'pp_snz_' . $userId . '_';
    try {
        $stmt = $pdo->prepare('
            SELECT `meta_key`, `meta_value`
            FROM `profiling_meta`
            WHERE `meta_key` LIKE :prefix
        ');
        $stmt->execute([':prefix' => $prefix . '%']);
        $now = time();
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $key = (string)($row['meta_key'] ?? '');
            if (!preg_match('/^pp_snz_\d+_([a-z_]+)$/', $key, $match)) {
                continue;
            }
            $target = $match[1];
            if (!in_array($target, gig_profile_v2_history_choice_targets(), true)) {
                continue;
            }
            $until = trim((string)($row['meta_value'] ?? ''));
            if ($until === '' || strtotime($until) <= $now) {
                continue;
            }
            $snoozed[$target] = $until;
        }
    } catch (Throwable $e) {
        return [];
    }
    return $snoozed;
}

function gig_profile_v2_active_snoozes(PDO $pdo, int $userId): array
{
    if ($userId <= 0) {
        return [];
    }
    $merged = gig_profile_v2_active_snoozes_from_table($pdo, $userId);
    foreach (gig_profile_v2_active_snoozes_from_meta($pdo, $userId) as $target => $until) {
        if (!isset($merged[$target]) || strtotime($until) > strtotime($merged[$target])) {
            $merged[$target] = $until;
        }
    }
    return $merged;
}

/**
 * @return array{ok: bool, message: string, until: string}
 */
function gig_profile_v2_save_not_have_snooze(PDO $pdo, int $userId, string $target): array
{
    if ($userId <= 0 || !in_array($target, gig_profile_v2_history_choice_targets(), true)) {
        return ['ok' => false, 'message' => 'Target penundaan tidak valid.', 'until' => ''];
    }
    $until = date('Y-m-d H:i:s', strtotime('+1 month'));
    $useTable = gig_profile_v2_snooze_table_ready($pdo);
    $useMeta = !$useTable && gig_profile_v2_profiling_meta_storage_ready($pdo);
    if (!$useTable && !$useMeta) {
        return [
            'ok' => false,
            'message' => 'Penundaan belum dapat disimpan karena tabel snooze tidak tersedia.',
            'until' => '',
        ];
    }
    try {
        if ($useTable) {
            $existing = $pdo->prepare("
                SELECT `id` FROM `user_profiling_snoozes`
                WHERE `user_id` = :uid AND `target_key` = :tk AND `reason` = 'not_have'
                ORDER BY `id` DESC LIMIT 1
            ");
            $existing->execute([':uid' => $userId, ':tk' => $target]);
            $snoozeId = $existing->fetchColumn();
            if ($snoozeId) {
                $upd = $pdo->prepare('UPDATE `user_profiling_snoozes` SET `snoozed_until` = :until WHERE `id` = :id AND `user_id` = :uid');
                $upd->execute([':until' => $until, ':id' => (int)$snoozeId, ':uid' => $userId]);
            } else {
                $ins = $pdo->prepare("
                    INSERT INTO `user_profiling_snoozes` (`user_id`, `target_key`, `reason`, `snoozed_until`)
                    VALUES (:uid, :tk, 'not_have', :until)
                ");
                $ins->execute([':uid' => $userId, ':tk' => $target, ':until' => $until]);
            }
        } else {
            $metaKey = gig_profile_v2_snooze_meta_key($userId, $target);
            if ($metaKey === '') {
                return ['ok' => false, 'message' => 'Kunci penundaan tidak valid.', 'until' => ''];
            }
            $stmt = $pdo->prepare('
                INSERT INTO `profiling_meta` (`meta_key`, `meta_value`)
                VALUES (:k, :v)
                ON DUPLICATE KEY UPDATE `meta_value` = VALUES(`meta_value`), `updated_at` = NOW()
            ');
            $stmt->execute([':k' => $metaKey, ':v' => $until]);
        }
        return ['ok' => true, 'message' => '', 'until' => $until];
    } catch (Throwable $e) {
        return ['ok' => false, 'message' => 'Penundaan gagal disimpan: ' . $e->getMessage(), 'until' => ''];
    }
}

function gig_profile_v2_clear_not_have_snooze(PDO $pdo, int $userId, string $target): void
{
    if ($userId <= 0 || !in_array($target, gig_profile_v2_history_choice_targets(), true)) {
        return;
    }
    if (gig_profile_v2_snooze_table_ready($pdo)) {
        try {
            $pdo->prepare("
                DELETE FROM `user_profiling_snoozes`
                WHERE `user_id` = :uid AND `target_key` = :tk AND `reason` = 'not_have'
            ")->execute([':uid' => $userId, ':tk' => $target]);
        } catch (Throwable $e) {
            // Abaikan jika tabel tidak dapat diakses.
        }
    }
    if (gig_profile_v2_profiling_meta_storage_ready($pdo)) {
        $metaKey = gig_profile_v2_snooze_meta_key($userId, $target);
        if ($metaKey !== '') {
            try {
                $pdo->prepare('DELETE FROM `profiling_meta` WHERE `meta_key` = :k')
                    ->execute([':k' => $metaKey]);
            } catch (Throwable $e) {
                // Abaikan jika meta tidak dapat diakses.
            }
        }
    }
}

function gig_profile_v2_verify_meta_key(int $userId, string $sourceRef): string
{
    $parsed = gig_profile_v2_parse_source_ref($sourceRef);
    if ($parsed === null || $userId <= 0) {
        return '';
    }
    if (($parsed['id'] ?? 0) > 0) {
        return 'pp_vrfy_' . $userId . '_' . $parsed['target'] . '_' . $parsed['id'];
    }
    $token = str_replace(':', '_', preg_replace('/[^a-zA-Z0-9:_-]+/', '', $sourceRef));

    return 'pp_vrfy_' . $userId . '_' . $token;
}

function gig_profile_v2_profiling_meta_storage_ready(?PDO $pdo): bool
{
    if ($pdo === null) {
        return false;
    }
    try {
        if (function_exists('gig_profiling_v2_ensure_question_columns')) {
            gig_profiling_v2_ensure_question_columns($pdo);
        }
        $pdo->query('SELECT 1 FROM `profiling_meta` LIMIT 0');
        return true;
    } catch (Throwable $e) {
        return false;
    }
}

/**
 * @return array<string, string> source_ref => last_verified_at
 */
function gig_profile_v2_verified_map_from_entries(PDO $pdo, int $userId): array
{
    if ($userId <= 0 || gig_profile_v2_column_meta($pdo, 'user_profiling_entries', 'source_ref') === null) {
        return [];
    }
    try {
        $stmt = $pdo->prepare("
            SELECT `source_ref`, `last_verified_at`
            FROM `user_profiling_entries`
            WHERE `user_id` = :uid AND `source_ref` IS NOT NULL AND `source_ref` <> ''
        ");
        $stmt->execute([':uid' => $userId]);
        $map = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $map[(string)$row['source_ref']] = (string)($row['last_verified_at'] ?? '');
        }
        return $map;
    } catch (Throwable $e) {
        return [];
    }
}

/**
 * @return array<string, string> source_ref => last_verified_at (meta_value)
 */
function gig_profile_v2_verified_map_from_meta(PDO $pdo, int $userId): array
{
    if ($userId <= 0 || !gig_profile_v2_profiling_meta_storage_ready($pdo)) {
        return [];
    }
    $prefix = 'pp_vrfy_' . $userId . '_';
    try {
        $stmt = $pdo->prepare('
            SELECT `meta_key`, `meta_value`, `updated_at`
            FROM `profiling_meta`
            WHERE `meta_key` LIKE :prefix
        ');
        $stmt->execute([':prefix' => $prefix . '%']);
        $map = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $key = (string)($row['meta_key'] ?? '');
            if (!preg_match('/^pp_vrfy_\d+_([a-z_]+)_(\d+)$/', $key, $match)) {
                continue;
            }
            $ref = $match[1] . ':' . $match[2];
            $at = trim((string)($row['meta_value'] ?? ''));
            if ($at === '') {
                $at = (string)($row['updated_at'] ?? '');
            }
            if ($at !== '') {
                $map[$ref] = $at;
            }
        }
        return $map;
    } catch (Throwable $e) {
        return [];
    }
}

function gig_profile_v2_verified_map(PDO $pdo, int $userId): array
{
    $map = gig_profile_v2_verified_map_from_entries($pdo, $userId);
    foreach (gig_profile_v2_verified_map_from_meta($pdo, $userId) as $ref => $at) {
        if (!array_key_exists($ref, $map)) {
            $map[$ref] = $at;
        }
    }
    return $map;
}

function gig_profile_v2_record_verification_meta(PDO $pdo, int $userId, string $sourceRef): bool
{
    if (!gig_profile_v2_profiling_meta_storage_ready($pdo)) {
        return false;
    }
    $metaKey = gig_profile_v2_verify_meta_key($userId, $sourceRef);
    if ($metaKey === '' || strlen($metaKey) > 64) {
        return false;
    }
    $verifiedAt = date('Y-m-d H:i:s');
    $stmt = $pdo->prepare('
        INSERT INTO `profiling_meta` (`meta_key`, `meta_value`)
        VALUES (:k, :v)
        ON DUPLICATE KEY UPDATE `meta_value` = VALUES(`meta_value`), `updated_at` = NOW()
    ');
    $stmt->execute([':k' => $metaKey, ':v' => $verifiedAt]);
    return true;
}

function gig_profile_v2_source_ref(string $target, int $id): string
{
    return $target . ':' . $id;
}

/** @return list<string> */
function gig_profile_v2_source_ref_targets(): array
{
    return gig_profile_v2_targets();
}

function gig_profile_v2_legacy_source_ref_token(string $legacyKey): string
{
    $legacyKey = trim($legacyKey);
    if ($legacyKey === '' || $legacyKey === 'legacy') {
        return 'legacy';
    }
    $safe = preg_replace('/[^a-zA-Z0-9_-]+/', '', $legacyKey);

    return 'legacy' . ($safe !== '' ? ':' . $safe : '');
}

function gig_profile_v2_source_ref_for_row(string $target, array $row): string
{
    if (!in_array($target, gig_profile_v2_targets(), true)) {
        return '';
    }
    $id = (int)($row['id'] ?? 0);
    if ($id > 0) {
        return gig_profile_v2_source_ref($target, $id);
    }
    $legacyKey = trim((string)($row['legacy_key'] ?? ''));
    if ($legacyKey === '') {
        return '';
    }
    if ($target === 'skills') {
        return 'skills:legacy';
    }
    if ($target === 'marital_status') {
        return 'marital_status:legacy';
    }

    return $target . ':' . gig_profile_v2_legacy_source_ref_token($legacyKey);
}

function gig_profile_v2_parse_source_ref(string $ref): ?array
{
    $ref = trim($ref);
    if ($ref === '') {
        return null;
    }
    $targets = implode('|', array_map(static fn(string $t): string => preg_quote($t, '/'), gig_profile_v2_source_ref_targets()));
    if (preg_match('/^(' . $targets . '):([1-9][0-9]*)$/', $ref, $match)) {
        return ['target' => $match[1], 'id' => (int)$match[2], 'legacy_key' => ''];
    }
    if (preg_match('/^(' . $targets . '):legacy(?::([a-zA-Z0-9_-]+))?$/', $ref, $match)) {
        return [
            'target' => $match[1],
            'id' => 0,
            'legacy_key' => (string)($match[2] ?? 'legacy'),
        ];
    }

    return null;
}

function gig_profile_v2_user_owns_source_ref(PDO $pdo, int $userId, string $ref): bool
{
    $parsed = gig_profile_v2_parse_source_ref($ref);
    if ($parsed === null || $userId <= 0) {
        return false;
    }
    $target = (string)$parsed['target'];
    if (($parsed['id'] ?? 0) > 0) {
        return gig_profile_v2_find_owned($pdo, $userId, $target, (int)$parsed['id']) !== null;
    }
  if ($target === 'skills') {
        if ($ref !== 'skills:legacy') {
            return false;
        }
        $state = gig_profile_v2_state($pdo, $userId);

        return ($state['valid']['skills'] ?? []) !== [];
    }
    $state = gig_profile_v2_state($pdo, $userId);
    foreach ($state['valid'][$target] ?? [] as $row) {
        if (!is_array($row)) {
            continue;
        }
        if (gig_profile_v2_source_ref_for_row($target, $row) === $ref) {
            return true;
        }
    }

    return false;
}

function gig_profile_v2_normalize_owned_source_ref(PDO $pdo, int $userId, string $target, string $refRaw): ?string
{
    $refRaw = trim($refRaw);
    $parsed = gig_profile_v2_parse_source_ref($refRaw);
    if ($parsed === null || (string)$parsed['target'] !== $target) {
        return null;
    }
    if (($parsed['id'] ?? 0) > 0) {
        $owned = gig_profile_v2_find_owned($pdo, $userId, $target, (int)$parsed['id']);

        return $owned !== null ? gig_profile_v2_source_ref($target, (int)$parsed['id']) : null;
    }
    if (!gig_profile_v2_user_owns_source_ref($pdo, $userId, $refRaw)) {
        return null;
    }
    if ($target === 'skills' && $refRaw === 'skills:legacy') {
        return 'skills:legacy';
    }
    if ($target === 'marital_status' && $refRaw === 'marital_status:legacy') {
        return 'marital_status:legacy';
    }
    $state = gig_profile_v2_state($pdo, $userId);
    foreach ($state['valid'][$target] ?? [] as $row) {
        if (!is_array($row)) {
            continue;
        }
        $canonical = gig_profile_v2_source_ref_for_row($target, $row);
        if ($canonical === $refRaw) {
            return $canonical;
        }
    }

    return null;
}

/**
 * @return array{ok: bool, status: string, message: string, source_ref?: string}
 */
function gig_profile_v2_persist_verification_stamp(PDO $pdo, int $userId, string $target, string $sourceRef): array
{
    $entriesReady = gig_profile_v2_profiling_entries_verify_ready($pdo);
    if ($entriesReady['ready']) {
        try {
            $ins = $pdo->prepare('
                INSERT INTO `user_profiling_entries` (`user_id`, `target_key`, `source_ref`, `entry_json`, `last_verified_at`)
                VALUES (:uid, :tk, :ref, NULL, NOW())
            ');
            $ins->execute([':uid' => $userId, ':tk' => $target, ':ref' => $sourceRef]);
        } catch (Throwable $e) {
            $upd = $pdo->prepare('
                UPDATE `user_profiling_entries`
                SET `last_verified_at` = NOW()
                WHERE `user_id` = :uid AND `source_ref` = :ref
            ');
            $upd->execute([':uid' => $userId, ':ref' => $sourceRef]);
            if ($upd->rowCount() < 1) {
                return [
                    'ok' => false,
                    'status' => 'storage_pending',
                    'message' => 'Konfirmasi belum dapat dicatat pada user_profiling_entries.',
                ];
            }
        }

        return [
            'ok' => true,
            'status' => 'success',
            'source_ref' => $sourceRef,
            'message' => 'Informasi profil Anda berhasil diverifikasi.',
        ];
    }

    if (gig_profile_v2_record_verification_meta($pdo, $userId, $sourceRef)) {
        return [
            'ok' => true,
            'status' => 'success',
            'source_ref' => $sourceRef,
            'message' => 'Informasi profil Anda berhasil diverifikasi.',
        ];
    }

    return [
        'ok' => false,
        'status' => 'storage_pending',
        'message' => 'Penyimpanan catatan verifikasi belum tersedia pada database ini. '
            . 'Pastikan tabel profiling_meta (katalog V2) dapat diakses, atau lengkapi user_profiling_entries.',
    ];
}

/**
 * Apakah user_profiling_entries siap mencatat verifikasi tanpa menyalin JSON profil.
 *
 * @return array{ready: bool, code: string, message: string}
 *         code: ok|no_pdo|no_database_selected|no_table|table_probe_failed|table_inaccessible|
 *               missing_source_ref|entry_json_not_nullable|missing_last_verified_at
 */
function gig_profile_v2_profiling_entries_verify_ready(?PDO $pdo): array
{
    if ($pdo === null) {
        return [
            'ready' => false,
            'code' => 'no_pdo',
            'message' => 'Koneksi database tidak tersedia sehingga verifikasi tidak dapat dicatat.',
        ];
    }
    $tableProbe = gig_profile_v2_table_probe($pdo, 'user_profiling_entries');
    $schemaLabel = $tableProbe['schema'] !== '' ? $tableProbe['schema'] : (defined('DB_NAME') ? (string)DB_NAME : 'Gig');
    if (($tableProbe['error'] ?? '') === 'no_database_selected') {
        return [
            'ready' => false,
            'code' => 'no_database_selected',
            'message' => 'Koneksi database tidak memilih schema Gig; pemeriksaan user_profiling_entries dibatalkan.',
        ];
    }
    if ($tableProbe['exists'] && ($tableProbe['error'] ?? '') === 'table_access_denied') {
        return [
            'ready' => false,
            'code' => 'table_inaccessible',
            'message' => 'Tabel user_profiling_entries terdeteksi pada database '
                . $schemaLabel
                . ', tetapi akun aplikasi tidak dapat membaca isinya (hak SELECT ditolak). '
                . 'Berikan hak SELECT (minimal) pada tabel ini untuk akun yang dipakai PHP.',
        ];
    }
    if (!$tableProbe['exists']) {
        if (($tableProbe['error'] ?? '') === 'probe_failed') {
            return [
                'ready' => false,
                'code' => 'table_probe_failed',
                'message' => 'Tidak dapat memastikan ada atau tidaknya tabel user_profiling_entries pada database '
                    . $schemaLabel
                    . ' (SHOW TABLES dan information_schema tidak memberikan hasil pasti). '
                    . 'Jalankan php tools/pre-migration-audit-profiling-entries.php di server dengan akun DB yang sama dengan aplikasi.',
            ];
        }
        return [
            'ready' => false,
            'code' => 'no_table',
            'message' => 'Tabel user_profiling_entries tidak ditemukan pada database '
                . $schemaLabel
                . '. Jika tabel belum pernah ada, jalankan migrations/2026-12-14-user-profiling-entries-base-create.sql '
                . 'lalu migrations/2026-12-14-user-profiling-entries.sql. '
                . 'Jika tabel sudah ada di MariaDB, periksa DB_NAME/DB_HOST aplikasi dan hak akses akun DB.',
        ];
    }
    $readable = gig_profile_v2_table_readable($pdo, 'user_profiling_entries');
    if (!$readable['readable']) {
        if ($readable['error'] === 'not_found') {
            return [
                'ready' => false,
                'code' => 'no_table',
                'message' => 'Tabel user_profiling_entries tidak ditemukan pada database ' . $schemaLabel . '.',
            ];
        }
        return [
            'ready' => false,
            'code' => 'table_inaccessible',
            'message' => 'Tabel user_profiling_entries ada pada database '
                . $schemaLabel
                . ' tetapi tidak dapat dibaca dari koneksi aplikasi (kode SQL ' . (string)($readable['driver_code'] ?? '?') . ').',
        ];
    }
    if (gig_profile_v2_column_meta($pdo, 'user_profiling_entries', 'source_ref') === null) {
        return [
            'ready' => false,
            'code' => 'missing_source_ref',
            'message' => 'Kolom source_ref belum ada pada user_profiling_entries. Jalankan migrasi migrations/2026-12-14-user-profiling-entries.sql pada database Gig (server Pasker ID).',
        ];
    }
    $jsonMeta = gig_profile_v2_column_meta($pdo, 'user_profiling_entries', 'entry_json');
    $jsonNullable = $jsonMeta !== null && strtoupper((string)($jsonMeta['Null'] ?? '')) === 'YES';
    if (!$jsonNullable) {
        return [
            'ready' => false,
            'code' => 'entry_json_not_nullable',
            'message' => 'Kolom entry_json masih wajib diisi sehingga catatan verifikasi (entry_json NULL) tidak dapat disimpan. Jalankan bagian MODIFY entry_json pada migrations/2026-12-14-user-profiling-entries.sql.',
        ];
    }
    if (gig_profile_v2_column_meta($pdo, 'user_profiling_entries', 'last_verified_at') === null) {
        return [
            'ready' => false,
            'code' => 'missing_last_verified_at',
            'message' => 'Kolom last_verified_at belum ada pada user_profiling_entries. Lengkapi skema sesuai migrations/2026-12-14-user-profiling-entries.sql.',
        ];
    }
    return ['ready' => true, 'code' => 'ok', 'message' => ''];
}

function gig_profile_v2_resolve_verify_source_ref(string $target, array $input): string
{
    $refRaw = trim((string)($input['source_ref'] ?? ''));
    if ($refRaw !== '') {
        return $refRaw;
    }
    $entryId = (int)($input['entry_id'] ?? 0);
    if ($entryId > 0 && in_array($target, gig_profile_v2_targets(), true)) {
        return gig_profile_v2_source_ref($target, $entryId);
    }
    return '';
}

/**
 * Catat konfirmasi verify pada record Profil yang sudah ada (tanpa INSERT ke profile_v2_records).
 *
 * @return array{ok: bool, status: string, message: string, source_ref?: string}
 */
function gig_profile_v2_write_profile_verification(PDO $pdo, int $userId, string $target, int $entryId): array
{
    if (!in_array($target, gig_profile_v2_targets(), true) || $entryId <= 0) {
        return ['ok' => false, 'status' => 'error', 'message' => 'Penunjuk riwayat tidak valid.'];
    }
    $owned = gig_profile_v2_find_owned($pdo, $userId, $target, $entryId);
    if ($owned === null) {
        return ['ok' => false, 'status' => 'error', 'message' => 'Riwayat yang diverifikasi tidak ditemukan atau bukan milik akun Anda.'];
    }
    if (!gig_profile_v2_record_is_valid($owned)) {
        return ['ok' => false, 'status' => 'error', 'message' => 'Data profil yang diverifikasi belum lengkap.'];
    }
    $ref = gig_profile_v2_source_ref($target, (int)$owned['id']);

    return gig_profile_v2_persist_verification_stamp($pdo, $userId, $target, $ref);
}

/**
 * Catat verifikasi untuk sumber legacy (tanpa INSERT/UPDATE profile_v2_records atau users).
 *
 * @return array{ok: bool, status: string, message: string, source_ref?: string}
 */
function gig_profile_v2_write_legacy_profile_verification(PDO $pdo, int $userId, string $target, string $sourceRef): array
{
    if (!gig_profile_v2_user_owns_source_ref($pdo, $userId, $sourceRef)) {
        return ['ok' => false, 'status' => 'error', 'message' => 'Penunjuk riwayat tidak valid atau bukan milik Anda.'];
    }

    return gig_profile_v2_persist_verification_stamp($pdo, $userId, $target, $sourceRef);
}

function gig_profile_v2_question_payload(PDO $pdo, string $target, string $mode, ?array $row, array $skillNames = [], ?array $questionDbRow = null): array
{
    if ($questionDbRow === null) {
        $questionDbRow = gig_profiling_v2_pick_question_row($pdo, $target);
    }
    if ($questionDbRow === null) {
        return [];
    }
    $catalog = gig_profile_v2_question_catalog($pdo);
    $template = $mode === 'verify'
        ? (string)($questionDbRow['question_verify'] ?? $catalog[$target]['verify'] ?? '')
        : (string)($questionDbRow['question_new'] ?? $catalog[$target]['new'] ?? '');
    $text = $template;
    $sourceRef = null;
    $entryId = 0;
    if ($mode === 'verify' && $row !== null) {
        $entryId = (int)$row['id'];
        $sourceRef = gig_profile_v2_source_ref_for_row($target, $row);
        if ($sourceRef === '') {
            return [];
        }
        $rendered = gig_profile_v2_render_verify_question($text, $target, $row, $skillNames);
        if ($rendered === null) {
            return [];
        }
        $text = $rendered;
    }
    $questionNewTpl = (string)($questionDbRow['question_new'] ?? $catalog[$target]['new'] ?? '');
    $questionVerifyTpl = (string)($questionDbRow['question_verify'] ?? $catalog[$target]['verify'] ?? '');

    return [
        'mode' => $mode,
        'target_key' => $target,
        'question_text' => $text,
        'question_new' => $questionNewTpl,
        'question_verify' => $questionVerifyTpl,
        'source_ref' => $sourceRef,
        'entry_id' => $entryId,
        'question_id' => (int)($questionDbRow['id'] ?? 0),
        'input_type' => (string)($questionDbRow['input_type'] ?? ''),
    ];
}

function gig_profile_v2_pin_today(?array $pin): ?array
{
    if ($pin === null) {
        return null;
    }
    $day = trim((string)($pin['day'] ?? ''));
    if ($day !== '' && $day !== date('Y-m-d')) {
        return null;
    }
    return $pin;
}

function gig_profile_v2_store_pin(array $question): void
{
    $_SESSION['pp_v2_pin'] = [
        'target' => (string)($question['target_key'] ?? ''),
        'mode' => (string)($question['mode'] ?? ''),
        'source_ref' => $question['source_ref'] ?? null,
        'question_id' => (int)($question['question_id'] ?? 0),
        'day' => date('Y-m-d'),
    ];
}

function gig_profile_v2_question_choices(PDO $pdo, array $validRows, array $snoozed, string $mode): array
{
    $activeTargets = array_flip(gig_profiling_v2_active_target_keys($pdo));
    $grouped = gig_profiling_v2_active_questions_grouped($pdo);
    $choices = [];
    if ($mode === 'new') {
        foreach (gig_profile_v2_targets() as $target) {
            if (!isset($activeTargets[$target])) {
                continue;
            }
            if (($validRows[$target] ?? []) !== [] || !empty($snoozed[$target])) {
                continue;
            }
            foreach ($grouped[$target] ?? [] as $questionRow) {
                $payload = gig_profile_v2_question_payload($pdo, $target, 'new', null, [], $questionRow);
                if ($payload !== []) {
                    $choices[] = $payload;
                }
            }
        }
        return $choices;
    }
    if ($mode !== 'verify') {
        return [];
    }
    $skillNames = array_values(array_filter(array_map(
        static fn(array $row): string => trim((string)($row['skill_name'] ?? '')),
        $validRows['skills'] ?? []
    ), static fn(string $name): bool => $name !== ''));
    $skillRow = null;
    foreach ($validRows['skills'] ?? [] as $row) {
        if ((int)($row['id'] ?? 0) > 0) {
            $skillRow = $row;
            break;
        }
    }
    if ($skillRow === null && ($validRows['skills'] ?? []) !== []) {
        $skillRow = $validRows['skills'][0];
    }
    foreach (gig_profile_v2_targets() as $target) {
        if (!isset($activeTargets[$target])) {
            continue;
        }
        if ($target === 'skills') {
            if ($skillRow !== null && $skillNames !== []) {
                $payload = gig_profile_v2_question_payload($pdo, 'skills', 'verify', $skillRow, $skillNames);
                if ($payload !== []) {
                    $choices[] = $payload;
                }
            }
            continue;
        }
        foreach ($validRows[$target] ?? [] as $row) {
            if (!is_array($row) || gig_profile_v2_source_ref_for_row($target, $row) === '') {
                continue;
            }
            $payload = gig_profile_v2_question_payload($pdo, $target, 'verify', $row, $skillNames);
            if ($payload !== []) {
                $choices[] = $payload;
            }
        }
    }
    return $choices;
}

function gig_profile_v2_same_question(array $question, string $mode, string $target, string $sourceRef, int $questionId = 0): bool
{
    if (($question['mode'] ?? '') !== $mode || ($question['target_key'] ?? '') !== $target) {
        return false;
    }
    if ($mode === 'new') {
        if ($questionId <= 0) {
            return true;
        }
        return (int)($question['question_id'] ?? 0) === $questionId;
    }
    $questionRef = (string)($question['source_ref'] ?? '');
    if ($sourceRef === '' && $questionRef === '') {
        return true;
    }

    return $questionRef === $sourceRef;
}

function gig_profile_v2_pick_question(PDO $pdo, array $validRows, array $snoozed, array $verifiedMap, ?array $pin): ?array
{
    $newChoices = gig_profile_v2_question_choices($pdo, $validRows, $snoozed, 'new');
    $pinTarget = is_array($pin) ? (string)($pin['target'] ?? '') : '';
    $pinMode = is_array($pin) ? (string)($pin['mode'] ?? '') : '';
    $pinQuestionId = is_array($pin) ? (int)($pin['question_id'] ?? 0) : 0;
    if ($newChoices !== []) {
        if ($pinMode === 'new') {
            foreach ($newChoices as $choice) {
                if (($choice['target_key'] ?? '') !== $pinTarget) {
                    continue;
                }
                if ($pinQuestionId <= 0 || (int)($choice['question_id'] ?? 0) === $pinQuestionId) {
                    return $choice;
                }
            }
        }
        return $newChoices[0];
    }

    $verifyChoices = gig_profile_v2_question_choices($pdo, $validRows, $snoozed, 'verify');
    if ($verifyChoices === []) {
        return null;
    }
    if ($pinMode === 'verify') {
        $pinRef = (string)($pin['source_ref'] ?? '');
        foreach ($verifyChoices as $choice) {
            if (($choice['target_key'] ?? '') !== $pinTarget) {
                continue;
            }
            if ($pinTarget === 'skills' || $pinRef === '' || $pinRef === (string)($choice['source_ref'] ?? '')) {
                return $choice;
            }
        }
    }
    usort($verifyChoices, static function (array $a, array $b) use ($verifiedMap): int {
        $aVerified = $verifiedMap[(string)($a['source_ref'] ?? '')] ?? '';
        $bVerified = $verifiedMap[(string)($b['source_ref'] ?? '')] ?? '';
        if ($aVerified === $bVerified) {
            return ((int)($a['entry_id'] ?? 0)) <=> ((int)($b['entry_id'] ?? 0));
        }
        if ($aVerified === '') {
            return -1;
        }
        if ($bVerified === '') {
            return 1;
        }
        return strcmp($aVerified, $bVerified);
    });
    return $verifyChoices[0];
}

function gig_profile_v2_touch_answer(PDO $pdo, int $userId): void
{
    $stmt = $pdo->prepare("
        UPDATE `users`
        SET `nudge_answered_count_today` = IF(DATE(`last_nudge_answered_at`) = CURDATE(), `nudge_answered_count_today` + 1, 1),
            `last_nudge_answered_at` = NOW(),
            `last_nudge_shown_at` = COALESCE(`last_nudge_shown_at`, NOW()),
            `updated_at` = NOW()
        WHERE `id` = :id
    ");
    $stmt->execute([':id' => $userId]);
    $_SESSION['pp_nudge_shown_session'] = true;
    $_SESSION['pp_nudge_answered_session_count'] = ((int)($_SESSION['pp_nudge_answered_session_count'] ?? 0)) + 1;
    unset($_SESSION['pp_v2_pin']);
}

function gig_profile_v2_load_user(PDO $pdo, int $userId): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM `users` WHERE `id` = :id LIMIT 1');
    $stmt->execute([':id' => $userId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return is_array($row) ? $row : null;
}

function gig_profile_v2_legacy_label(string $target, array $row): string
{
    $text = static fn(string $key): string => trim((string)($row[$key] ?? ''));
    return match ($target) {
        'marital_status' => $text('marital_value'),
        'skills' => $text('skill_name'),
        'language' => trim($text('language_name') . ' ' . $text('language_level')),
        'education' => trim($text('edu_level') . ' ' . $text('major_name') . ' ' . $text('school_name')),
        'training', 'certification' => trim($text('program_name') . ' ' . $text('issuer_name')),
        'achievement' => trim($text('title_name') . ' ' . $text('issuer_name')),
        'work_experience' => trim($text('job_title') . ' ' . $text('company_name')),
        default => '',
    };
}

function gig_profile_v2_align_display(array $view): array
{
    $map = [
        'skills' => 'skills',
        'languages' => 'language',
        'educations' => 'education',
        'trainings' => 'training',
        'certifications' => 'certification',
        'achievements' => 'achievement',
        'experiences' => 'work_experience',
    ];
    $notes = [];
    foreach ($map as $key => $target) {
        $shown = [];
        foreach ($view[$key] ?? [] as $row) {
            if (!is_array($row)) {
                continue;
            }
            $row['target_key'] = (string)($row['target_key'] ?? $target);
            unset($row['needs_completion'], $row['completion_note']);
            if (gig_profile_v2_record_is_valid($row)) {
                $shown[] = $row;
            }
        }
        $view[$key] = $shown;
    }
    if (($view['marital_status'] ?? '') !== '') {
        $marital = [
            'id' => (int)($view['marital_id'] ?? 0),
            'target_key' => 'marital_status',
            'marital_value' => $view['marital_status'],
            'legacy_key' => empty($view['marital_id']) ? 'marital' : '',
        ];
        if (!gig_profile_v2_record_is_valid($marital)) {
            $notes['marital_status'] = [(string)$view['marital_status']];
        }
    }
    $view['pending_legacy'] = $notes;
    return $view;
}

function gig_profile_v2_saved_entry_payloads(?PDO $pdo, int $userId): array
{
    if ($pdo === null || $userId <= 0 || gig_profile_v2_column_meta($pdo, 'user_profiling_entries', 'entry_json') === null) {
        return [];
    }
    try {
        $stmt = $pdo->prepare('
            SELECT `target_key`, `entry_json`
            FROM `user_profiling_entries`
            WHERE `user_id` = :uid AND `entry_json` IS NOT NULL
        ');
        $stmt->execute([':uid' => $userId]);
        $payloads = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $decoded = json_decode((string)($row['entry_json'] ?? ''), true);
            if (!is_array($decoded)) {
                continue;
            }
            $payloads[] = [
                'target_key' => (string)($row['target_key'] ?? ''),
                'data' => $decoded,
            ];
        }
        return $payloads;
    } catch (Throwable $e) {
        return [];
    }
}

function gig_profile_v2_apply_saved_entry_details(array $view, array $payloads): array
{
    $lists = [
        'educations' => 'education',
        'trainings' => 'training',
        'certifications' => 'certification',
        'achievements' => 'achievement',
        'experiences' => 'work_experience',
    ];
    $fields = [
        'education' => [
            'edu_level' => ['level', 'edu_level'],
            'school_name' => ['school', 'school_name'],
            'major_name' => ['major', 'major_name'],
            'gpa' => ['gpa'],
            'start_year' => ['startYear', 'start_year'],
            'end_year' => ['endYear', 'end_year'],
            'description' => ['description'],
            'activities' => ['activities'],
            'province' => ['province'],
            'city' => ['city'],
            'district' => ['district'],
            'village' => ['village'],
            'country' => ['country'],
            'foreign_city' => ['foreignCity', 'foreign_city'],
        ],
        'training' => [
            'program_name' => ['program', 'program_name'],
            'issuer_name' => ['provider', 'issuer', 'issuer_name'],
            'kejuruan' => ['kejuruan'],
            'sub_kejuruan' => ['subKejuruan', 'sub_kejuruan'],
            'start_month' => ['startMonth', 'start_month'],
            'start_year' => ['startYear', 'start_year'],
            'end_month' => ['endMonth', 'end_month'],
            'end_year' => ['endYear', 'end_year'],
            'description' => ['description'],
            'province' => ['province'],
            'city' => ['city'],
            'district' => ['district'],
            'village' => ['village'],
            'country' => ['country'],
            'foreign_city' => ['foreignCity', 'foreign_city'],
        ],
        'work_experience' => [
            'job_title' => ['jobTitle', 'job_title'],
            'company_name' => ['company', 'company_name'],
            'work_type' => ['workType', 'work_type'],
            'location_type' => ['locationType', 'location_type'],
            'start_month' => ['startMonth', 'start_month'],
            'start_year' => ['startYear', 'start_year'],
            'end_month' => ['endMonth', 'end_month'],
            'end_year' => ['endYear', 'end_year'],
            'description' => ['description'],
            'province' => ['province'],
            'city' => ['city'],
            'district' => ['district'],
            'village' => ['village'],
            'country' => ['country'],
            'foreign_city' => ['foreignCity', 'foreign_city'],
        ],
        'certification' => [
            'program_name' => ['program', 'program_name'],
            'issuer_name' => ['issuer', 'issuer_name'],
            'score_value' => ['score', 'score_value'],
            'issue_month' => ['issueMonth', 'issue_month'],
            'issue_year' => ['issueYear', 'issue_year'],
            'expiry_month' => ['expiryMonth', 'expiry_month'],
            'expiry_year' => ['expiryYear', 'expiry_year'],
        ],
        'achievement' => [
            'title_name' => ['title', 'title_name'],
            'issuer_name' => ['issuer', 'issuer_name'],
            'issue_month' => ['issueMonth', 'issue_month'],
            'issue_year' => ['issueYear', 'issue_year'],
            'description' => ['description'],
        ],
    ];
    foreach ($lists as $key => $target) {
        if (empty($view[$key]) || !is_array($view[$key])) {
            continue;
        }
        foreach ($view[$key] as $index => $row) {
            if (!is_array($row)) {
                continue;
            }
            $payload = gig_profile_v2_match_saved_entry($target, $row, $payloads);
            if ($payload === null) {
                continue;
            }
            foreach ($fields[$target] as $column => $sources) {
                if (trim((string)($row[$column] ?? '')) !== '') {
                    continue;
                }
                foreach ($sources as $source) {
                    if (!array_key_exists($source, $payload) || is_array($payload[$source])) {
                        continue;
                    }
                    $value = gig_profile_v2_normalize_mapped_value($column, trim((string)$payload[$source]));
                    if ($value !== '') {
                        $row[$column] = $value;
                        break;
                    }
                }
            }
            if ($target === 'work_experience' && empty($row['is_current']) && gig_profile_v2_payload_flag($payload, ['isCurrent', 'is_current'])) {
                $row['is_current'] = 1;
            }
            if ($target === 'certification') {
                $row['has_expiry'] = gig_profile_v2_cert_expiry_complete($row) ? 1 : 0;
            }
            $error = gig_profile_v2_validate($target, gig_profile_v2_input_from_row($row), ['error' => UPLOAD_ERR_NO_FILE]);
            $identified = (int)($row['id'] ?? 0) > 0 || trim((string)($row['legacy_key'] ?? '')) !== '';
            if ($error === null && $identified) {
                unset($row['needs_completion'], $row['completion_note']);
            } else {
                $row['needs_completion'] = true;
                $row['completion_note'] = (string)($error ?? '');
            }
            $view[$key][$index] = $row;
        }
    }
    return $view;
}

function gig_profile_v2_payload_flag(array $payload, array $keys): bool
{
    foreach ($keys as $key) {
        if (!array_key_exists($key, $payload)) {
            continue;
        }
        $value = $payload[$key];
        if ($value === true || $value === 1 || $value === '1') {
            return true;
        }
        if (is_string($value) && strcasecmp(trim($value), 'true') === 0) {
            return true;
        }
    }
    return false;
}

function gig_profile_v2_linked_history_targets(?PDO $pdo, int $userId, array $view): array
{
    $lists = [
        'education' => 'educations',
        'training' => 'trainings',
        'work_experience' => 'experiences',
    ];
    if ($pdo === null || $userId <= 0 || gig_profile_v2_column_meta($pdo, 'user_profiling_entries', 'source_ref') === null) {
        return [];
    }
    $present = [];
    foreach ($lists as $target => $key) {
        foreach ($view[$key] ?? [] as $row) {
            if (is_array($row) && (int)($row['id'] ?? 0) > 0) {
                $present[$target][(int)$row['id']] = true;
            }
        }
    }
    try {
        $stmt = $pdo->prepare('
            SELECT `target_key`, `source_ref`
            FROM `user_profiling_entries`
            WHERE `user_id` = :uid AND `source_ref` IS NOT NULL AND `source_ref` <> \'\'
        ');
        $stmt->execute([':uid' => $userId]);
        $linked = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $parsed = gig_profile_v2_parse_source_ref((string)($row['source_ref'] ?? ''));
            $target = (string)($row['target_key'] ?? '');
            if ($parsed === null || $parsed['target'] !== $target || !isset($lists[$target])) {
                continue;
            }
            if (!empty($present[$target][$parsed['id']])) {
                $linked[$target] = true;
            }
        }
        return $linked;
    } catch (Throwable $e) {
        return [];
    }
}

function gig_profile_v2_hide_linked_legacy(array $view, array $linkedTargets): array
{
    $lists = [
        'educations' => 'education',
        'trainings' => 'training',
        'experiences' => 'work_experience',
    ];
    foreach ($lists as $key => $target) {
        if (empty($linkedTargets[$target]) || !is_array($view[$key] ?? null)) {
            continue;
        }
        $view[$key] = array_values(array_filter(
            $view[$key],
            static fn($row): bool => is_array($row) && (int)($row['id'] ?? 0) > 0
        ));
    }
    return $view;
}

function gig_profile_v2_present(?PDO $pdo, int $userId, ?array $legacyUser): array
{
    $view = gig_profile_v2_load($pdo, $userId, $legacyUser);
    $payloads = ($pdo instanceof PDO && $userId > 0) ? gig_profile_v2_saved_entry_payloads($pdo, $userId) : [];
    $view = gig_profile_v2_apply_saved_entry_details($view, $payloads);
    return gig_profile_v2_hide_linked_legacy($view, gig_profile_v2_linked_history_targets($pdo, $userId, $view));
}

function gig_profile_v2_match_saved_entry(string $target, array $row, array $payloads): ?array
{
    $same = static function (string $left, string $right): bool {
        $normalize = static function (string $value): string {
            $value = strtolower(trim($value));
            return (string)preg_replace('/\s+/', ' ', $value);
        };
        $left = $normalize($left);
        $right = $normalize($right);
        return $left !== '' && $left === $right;
    };
    foreach ($payloads as $payload) {
        if (!is_array($payload) || (string)($payload['target_key'] ?? '') !== $target || !is_array($payload['data'] ?? null)) {
            continue;
        }
        $data = $payload['data'];
        $matched = match ($target) {
            'education' => $same((string)($row['school_name'] ?? ''), (string)($data['school'] ?? $data['school_name'] ?? '')),
            'training' => $same((string)($row['program_name'] ?? ''), (string)($data['program'] ?? $data['program_name'] ?? '')),
            'work_experience' => $same((string)($row['job_title'] ?? ''), (string)($data['jobTitle'] ?? $data['job_title'] ?? '')),
            'certification' => $same((string)($row['program_name'] ?? ''), (string)($data['program'] ?? $data['program_name'] ?? '')),
            'achievement' => $same((string)($row['title_name'] ?? ''), (string)($data['title'] ?? $data['title_name'] ?? '')),
            default => false,
        };
        if ($matched) {
            return $data;
        }
    }
    return null;
}

function gig_profile_v2_state(PDO $pdo, int $userId): array
{
    $ready = gig_profile_v2_ready($pdo);
    $legacy = gig_profile_v2_load_user($pdo, $userId);
    $view = gig_profile_v2_present($pdo, $userId, $legacy);
    $view['ready'] = $ready;
    $valid = gig_profile_v2_valid_rows($view);
    return [
        'ready' => $ready,
        'valid' => $valid,
        'completion' => gig_profile_v2_completion($valid),
        'profile' => gig_profile_v2_widget_profile($valid),
        'snoozed' => gig_profile_v2_active_snoozes($pdo, $userId),
        'verified' => $ready ? gig_profile_v2_verified_map($pdo, $userId) : [],
    ];
}

function gig_profile_v2_popup_post(string $target, array $input): array
{
    $pick = static function (array $keys) use ($input): string {
        foreach ($keys as $key) {
            if (array_key_exists($key, $input) && trim((string)$input[$key]) !== '') {
                return trim((string)$input[$key]);
            }
        }
        foreach ($keys as $key) {
            if (array_key_exists($key, $input)) {
                return trim((string)$input[$key]);
            }
        }
        return '';
    };
    $flag = static function (array $keys) use ($input): string {
        foreach ($keys as $key) {
            if (!empty($input[$key]) && (string)$input[$key] !== '0' && (string)$input[$key] !== 'false') {
                return '1';
            }
        }
        return '';
    };
    $post = [
        'profile_v2_action' => 'save',
        'target_key' => $target,
        'entry_id' => (string)($input['entry_id'] ?? '0'),
        'remove_document' => $flag(['remove_document']),
    ];
    $pairs = [
        'marital_value' => ['marital_value', 'value'],
        'skill_name' => ['skill_name'],
        'language_name' => ['language_name', 'language'],
        'language_level' => ['language_level', 'level'],
        'program_name' => ['program_name', 'program'],
        'issuer_name' => ['issuer_name', 'issuer', 'provider'],
        'title_name' => ['title_name', 'title'],
        'job_title' => ['job_title', 'jobTitle'],
        'company_name' => ['company_name', 'company'],
        'work_type' => ['work_type', 'workType'],
        'edu_level' => ['edu_level', 'level'],
        'school_name' => ['school_name', 'school'],
        'major_name' => ['major_name', 'major'],
        'gpa' => ['gpa'],
        'score_value' => ['score_value', 'score'],
        'kejuruan' => ['kejuruan'],
        'sub_kejuruan' => ['sub_kejuruan', 'subKejuruan'],
        'description' => ['description'],
        'activities' => ['activities'],
        'location_type' => ['location_type', 'locationType'],
        'province' => ['province'],
        'city' => ['city'],
        'district' => ['district'],
        'village' => ['village'],
        'country' => ['country'],
        'foreign_city' => ['foreign_city', 'foreignCity'],
        'start_month' => ['start_month', 'startMonth'],
        'start_year' => ['start_year', 'startYear'],
        'end_month' => ['end_month', 'endMonth'],
        'end_year' => ['end_year', 'endYear'],
        'issue_month' => ['issue_month', 'issueMonth', 'month'],
        'issue_year' => ['issue_year', 'issueYear', 'year'],
        'expiry_month' => ['expiry_month', 'expiryMonth'],
        'expiry_year' => ['expiry_year', 'expiryYear'],
    ];
    if ($target === 'language') {
        $pairs['language_level'] = ['language_level'];
        $post['language_level'] = $pick(['language_level']);
        if ($post['language_level'] === '') {
            $post['language_level'] = $pick(['level']);
        }
    }
    foreach ($pairs as $dest => $keys) {
        if (!array_key_exists($dest, $post)) {
            $post[$dest] = $pick($keys);
        }
    }
    $post['is_current'] = $flag(['is_current', 'isCurrent']);
    $post['has_expiry'] = gig_profile_v2_cert_expiry_complete($post) ? '1' : '';
    if ($target === 'education') {
        gig_profile_v2_education_sanitize_input($post);
    }
    return $post;
}

function gig_profile_v2_nudge_respond(int $code, array $payload): void
{
    http_response_code($code);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function gig_profile_v2_nudge_get(PDO $pdo): void
{
    gig_profile_v2_ensure_schema($pdo);
    $userId = gig_profile_v2_session_user_id($pdo);
    if ($userId <= 0) {
        gig_profile_v2_nudge_respond(401, [
            'status' => 'unauthenticated',
            'message' => 'Sesi tidak memiliki identitas pengguna yang sah.',
            'data' => null,
        ]);
    }
    $user = gig_profile_v2_load_user($pdo, $userId);
    if ($user === null) {
        gig_profile_v2_nudge_respond(401, [
            'status' => 'unauthenticated',
            'message' => 'Pengguna yang masuk tidak ditemukan.',
            'data' => null,
        ]);
    }

    $state = gig_profile_v2_state($pdo, $userId);
    $settings = gig_profiling_get_settings($pdo);
    $schedule = gig_profiling_evaluate_schedule($user, $settings);
    $trigger = strtolower(trim((string)($_GET['trigger'] ?? '')));
    $autoDisplayed = false;
    $question = null;
    if (!$schedule['quota_reached']) {
        $pin = gig_profile_v2_pin_today(is_array($_SESSION['pp_v2_pin'] ?? null) ? $_SESSION['pp_v2_pin'] : null);
        gig_profiling_v2_maybe_sync_catalog($pdo);
        $question = gig_profile_v2_pick_question($pdo, $state['valid'], $state['snoozed'], $state['verified'], $pin);
        if ($question !== null) {
            gig_profile_v2_store_pin($question);
            if ($state['ready'] && $trigger === 'auto' && $schedule['should_auto_show']) {
                $mark = $pdo->prepare("
                    UPDATE `users`
                    SET `nudge_shown_count_today` = IF(DATE(`last_nudge_shown_at`) = CURDATE(), `nudge_shown_count_today` + 1, 1),
                        `last_nudge_shown_at` = NOW()
                    WHERE `id` = :id
                ");
                $mark->execute([':id' => $userId]);
                $_SESSION['pp_nudge_shown_session'] = true;
                $autoDisplayed = true;
                $user = gig_profile_v2_load_user($pdo, $userId) ?? $user;
                $schedule = gig_profiling_evaluate_schedule($user, $settings);
            }
        }
    }

    $status = 'success';
    if (!$state['ready']) {
        $status = 'storage_pending';
    } elseif ($schedule['quota_reached']) {
        $status = 'completed_today';
    } elseif ($question === null) {
        $status = 'empty';
    }

    gig_profile_v2_nudge_respond(200, [
        'status' => $status,
        'storage_ready' => $state['ready'],
        'message' => $state['ready']
            ? ''
            : 'Penyimpanan profil terstruktur belum aktif. Data belum disimpan.',
        'completion' => $state['completion'],
        'profile' => $state['profile'],
        'snoozed' => $state['snoozed'],
        'auto_displayed' => $autoDisplayed,
        'schedule' => [
            'is_enabled' => (int)($settings['is_enabled'] ?? 1) === 1,
            'quota_reached' => (bool)$schedule['quota_reached'],
            'should_auto_show' => (((bool)$schedule['should_auto_show'] && $question !== null) || $autoDisplayed),
            'show_fab_button' => (int)$settings['show_fab_button'] === 1 && !$schedule['quota_reached'],
            'shown_today' => (int)($schedule['shown_today'] ?? 0),
            'reason' => (string)$schedule['reason'],
        ],
        'data' => $question,
    ]);
}

function gig_profile_v2_find_owned(PDO $pdo, int $userId, string $target, int $entryId): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM `profile_v2_records` WHERE `id` = :id AND `user_id` = :uid AND `target_key` = :tk LIMIT 1');
    $stmt->execute([':id' => $entryId, ':uid' => $userId, ':tk' => $target]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return is_array($row) ? $row : null;
}

function gig_profile_v2_nudge_save(PDO $pdo, array $input, array $files): void
{
    gig_profile_v2_ensure_schema($pdo);
    $userId = gig_profile_v2_session_user_id($pdo);
    if ($userId <= 0 || gig_profile_v2_load_user($pdo, $userId) === null) {
        gig_profile_v2_nudge_respond(401, [
            'status' => 'unauthenticated',
            'message' => 'Sesi tidak memiliki identitas pengguna yang sah.',
        ]);
    }
    $action = strtolower(trim((string)($input['action_type'] ?? 'save')));
    $target = trim((string)($input['target_key'] ?? $input['target_column'] ?? ''));
    if (!in_array($target, gig_profile_v2_targets(), true)) {
        gig_profile_v2_nudge_respond(400, ['status' => 'error', 'message' => 'Target profil tidak dikenal.']);
    }

    $user = gig_profile_v2_load_user($pdo, $userId);
    $schedule = gig_profiling_evaluate_schedule($user, gig_profiling_get_settings($pdo));
    if ($schedule['quota_reached']) {
        gig_profile_v2_nudge_respond(200, [
            'status' => 'completed_today',
            'message' => 'Anda sudah mengisi pertanyaan hari ini. Pertanyaan baru akan muncul esok hari.',
            'quota_reached' => true,
        ]);
    }

    if ($action === 'switch_question') {
        $mode = strtolower(trim((string)($input['mode'] ?? 'new')));
        if ($mode !== 'new' && $mode !== 'verify') {
            gig_profile_v2_nudge_respond(400, ['status' => 'error', 'message' => 'Mode pertanyaan tidak dikenal.']);
        }
        $currentRef = trim((string)($input['source_ref'] ?? ''));
        $currentQuestionId = (int)($input['question_id'] ?? 0);
        $state = gig_profile_v2_state($pdo, $userId);
        $alternatives = array_values(array_filter(
            gig_profile_v2_question_choices($pdo, $state['valid'], $state['snoozed'], $mode),
            static fn(array $question): bool => !gig_profile_v2_same_question($question, $mode, $target, $currentRef, $currentQuestionId)
        ));
        if ($alternatives === []) {
            gig_profile_v2_nudge_respond(200, [
                'status' => 'no_alternative',
                'action_type' => 'switch_question',
                'quota_reached' => false,
                'counted_as_answer' => false,
                'message' => $mode === 'verify'
                    ? 'Tidak ada riwayat lain yang dapat diverifikasi. Pertanyaan ini tetap ditampilkan.'
                    : 'Belum ada pertanyaan lain yang tersedia. Anda dapat melanjutkan pertanyaan yang sedang ditampilkan untuk melengkapi profil SIAPKerja.',
                'data' => null,
            ]);
        }
        $picked = $alternatives[random_int(0, count($alternatives) - 1)];
        gig_profile_v2_store_pin($picked);
        gig_profile_v2_nudge_respond(200, [
            'status' => 'success',
            'action_type' => 'switch_question',
            'quota_reached' => false,
            'counted_as_answer' => false,
            'message' => '',
            'data' => $picked,
        ]);
    }

    if ($action === 'snooze') {
        if (!in_array($target, gig_profile_v2_history_choice_targets(), true)) {
            gig_profile_v2_nudge_respond(400, ['status' => 'error', 'message' => 'Jawaban Belum Memiliki hanya berlaku untuk empat kelompok riwayat.']);
        }
        $saveSnooze = gig_profile_v2_save_not_have_snooze($pdo, $userId, $target);
        if (!$saveSnooze['ok']) {
            gig_profile_v2_nudge_respond(200, [
                'status' => 'error',
                'message' => $saveSnooze['message'],
            ]);
        }
        gig_profile_v2_touch_answer($pdo, $userId);
        $state = gig_profile_v2_state($pdo, $userId);
        gig_profile_v2_nudge_respond(200, [
            'status' => 'success',
            'action_type' => 'snooze',
            'message' => 'Baik, pertanyaan ini ditunda selama satu bulan.',
            'quota_reached' => true,
            'completion' => $state['completion'],
            'profile' => $state['profile'],
            'snoozed' => $state['snoozed'],
        ]);
    }

    if ($action === 'verify_ok') {
        if (!gig_profile_v2_ready($pdo)) {
            gig_profile_v2_nudge_respond(200, [
                'status' => 'storage_pending',
                'message' => 'Penyimpanan Profil V2 belum diterapkan. Konfirmasi belum disimpan.',
            ]);
        }
        $refRaw = gig_profile_v2_resolve_verify_source_ref($target, $input);
        $canonicalRef = gig_profile_v2_normalize_owned_source_ref($pdo, $userId, $target, $refRaw);
        if ($canonicalRef === null) {
            gig_profile_v2_nudge_respond(400, ['status' => 'error', 'message' => 'Penunjuk riwayat tidak valid.']);
        }
        if ($refRaw !== $canonicalRef) {
            gig_profile_v2_nudge_respond(400, ['status' => 'error', 'message' => 'Penunjuk riwayat tidak cocok dengan data yang ditampilkan.']);
        }
        $parsed = gig_profile_v2_parse_source_ref($canonicalRef);
        if ($parsed === null || (string)$parsed['target'] !== $target) {
            gig_profile_v2_nudge_respond(400, ['status' => 'error', 'message' => 'Penunjuk riwayat tidak valid.']);
        }
        $beforeCount = null;
        $historyCountStmt = null;
        $profileCounts = [];
        if ($target === 'marital_status') {
            $profileCounts['users_marital'] = trim((string)($user['marital_status'] ?? ''));
            $profileCounts['v2_marital'] = (int)$pdo->query(
                'SELECT COUNT(*) FROM `profile_v2_records` WHERE `user_id` = ' . (int)$userId . " AND `target_key` = 'marital_status'"
            )->fetchColumn();
        } elseif ($target === 'skills') {
            $profileCounts['users_skills'] = trim((string)($user['skills_text'] ?? ''));
            $profileCounts['v2_skills'] = (int)$pdo->query(
                'SELECT COUNT(*) FROM `profile_v2_records` WHERE `user_id` = ' . (int)$userId . " AND `target_key` = 'skills'"
            )->fetchColumn();
        } else {
            $historyCountStmt = $pdo->prepare('SELECT COUNT(*) FROM `profile_v2_records` WHERE `user_id` = :uid AND `target_key` = :tk');
            $historyCountStmt->execute([':uid' => $userId, ':tk' => $target]);
            $beforeCount = (int)$historyCountStmt->fetchColumn();
        }
        $verifyResult = ($parsed['id'] ?? 0) > 0
            ? gig_profile_v2_write_profile_verification($pdo, $userId, $target, (int)$parsed['id'])
            : gig_profile_v2_write_legacy_profile_verification($pdo, $userId, $target, $canonicalRef);
        if (!$verifyResult['ok']) {
            $http = $verifyResult['status'] === 'error' ? 400 : 200;
            gig_profile_v2_nudge_respond($http, [
                'status' => $verifyResult['status'],
                'message' => $verifyResult['message'],
            ]);
        }
        if ($historyCountStmt !== null && $beforeCount !== null) {
            $historyCountStmt->execute([':uid' => $userId, ':tk' => $target]);
            if ((int)$historyCountStmt->fetchColumn() !== $beforeCount) {
                gig_profile_v2_nudge_respond(500, [
                    'status' => 'error',
                    'message' => 'Verifikasi dibatalkan karena terdeteksi perubahan riwayat profil yang tidak diharapkan.',
                ]);
            }
        }
        if ($profileCounts !== []) {
            $userAfter = gig_profile_v2_load_user($pdo, $userId) ?? $user;
            if ($target === 'marital_status') {
                $v2After = (int)$pdo->query(
                    'SELECT COUNT(*) FROM `profile_v2_records` WHERE `user_id` = ' . (int)$userId . " AND `target_key` = 'marital_status'"
                )->fetchColumn();
                if (trim((string)($userAfter['marital_status'] ?? '')) !== ($profileCounts['users_marital'] ?? '')
                    || $v2After !== ($profileCounts['v2_marital'] ?? 0)) {
                    gig_profile_v2_nudge_respond(500, [
                        'status' => 'error',
                        'message' => 'Verifikasi dibatalkan karena terdeteksi perubahan status perkawinan yang tidak diharapkan.',
                    ]);
                }
            } elseif ($target === 'skills') {
                $v2After = (int)$pdo->query(
                    'SELECT COUNT(*) FROM `profile_v2_records` WHERE `user_id` = ' . (int)$userId . " AND `target_key` = 'skills'"
                )->fetchColumn();
                if (trim((string)($userAfter['skills_text'] ?? '')) !== ($profileCounts['users_skills'] ?? '')
                    || $v2After !== ($profileCounts['v2_skills'] ?? 0)) {
                    gig_profile_v2_nudge_respond(500, [
                        'status' => 'error',
                        'message' => 'Verifikasi dibatalkan karena terdeteksi perubahan keahlian yang tidak diharapkan.',
                    ]);
                }
            }
        }
        gig_profile_v2_touch_answer($pdo, $userId);
        $state = gig_profile_v2_state($pdo, $userId);
        gig_profile_v2_nudge_respond(200, [
            'status' => 'success',
            'action_type' => 'verify_ok',
            'source_ref' => $verifyResult['source_ref'] ?? $canonicalRef,
            'message' => $verifyResult['message'],
            'quota_reached' => true,
            'completion' => $state['completion'],
            'profile' => $state['profile'],
        ]);
    }

    if ($action !== 'save') {
        gig_profile_v2_nudge_respond(400, ['status' => 'error', 'message' => 'Aksi tidak dikenal.']);
    }
    if (!gig_profile_v2_ready($pdo)) {
        $file = is_array($files['document'] ?? null) ? $files['document'] : ['error' => UPLOAD_ERR_NO_FILE];
        $post = gig_profile_v2_popup_post($target, $input);
        if ($target === 'skills' && $post['skill_name'] === '') {
            $names = $input['skills'] ?? $input['items'] ?? [];
            if (is_string($names)) {
                $decoded = json_decode($names, true);
                $names = is_array($decoded) ? $decoded : [];
            }
            if (is_array($names) && isset($names[0])) {
                $post['skill_name'] = trim((string)$names[0]);
            }
        }
        $error = gig_profile_v2_validate($target, $post, $file);
        gig_profile_v2_nudge_respond(200, [
            'status' => 'storage_pending',
            'message' => $error ?? 'Penyimpanan Profil V2 belum diterapkan. Data belum disimpan.',
        ]);
    }

    $state = gig_profile_v2_state($pdo, $userId);
    $entryId = (int)($input['entry_id'] ?? 0);
    $alreadyFilled = ($state['completion']['targets'][$target]['filled'] ?? false) === true;
    $saveSourceRef = trim((string)($input['source_ref'] ?? ''));
    if ($entryId <= 0 && $alreadyFilled) {
        $allowLegacyOrVerifyEdit = false;
        if ($target === 'marital_status') {
            $allowLegacyOrVerifyEdit = true;
        } elseif ($target === 'skills') {
            $allowLegacyOrVerifyEdit = $saveSourceRef === 'skills:legacy'
                || gig_profile_v2_user_owns_source_ref($pdo, $userId, $saveSourceRef);
        } elseif ($saveSourceRef !== '' && str_contains($saveSourceRef, ':legacy')
            && gig_profile_v2_user_owns_source_ref($pdo, $userId, $saveSourceRef)) {
            $allowLegacyOrVerifyEdit = true;
        }
        if (!$allowLegacyOrVerifyEdit) {
            gig_profile_v2_nudge_respond(400, [
                'status' => 'error',
                'message' => 'Target ini sudah terisi. Riwayat berikutnya ditambahkan dari halaman Profil.',
            ]);
        }
    }
    if ($entryId > 0 && gig_profile_v2_find_owned($pdo, $userId, $target, $entryId) === null) {
        gig_profile_v2_nudge_respond(404, ['status' => 'error', 'message' => 'Riwayat yang akan diubah tidak ditemukan.']);
    }

    $file = is_array($files['document'] ?? null) ? $files['document'] : ['error' => UPLOAD_ERR_NO_FILE];
    if ($target === 'skills' && $entryId <= 0) {
        $names = $input['skills'] ?? $input['items'] ?? null;
        if (is_string($names)) {
            $decoded = json_decode($names, true);
            $names = is_array($decoded) ? $decoded : preg_split('/\s*,\s*/', $names);
        }
        if (!is_array($names) || $names === []) {
            $single = trim((string)($input['skill_name'] ?? ''));
            $names = $single !== '' ? [$single] : [];
        }
        $clean = [];
        foreach ($names as $name) {
            $name = trim((string)$name);
            if ($name === '') {
                continue;
            }
            $key = mb_strtolower($name);
            $clean[$key] = $name;
        }
        if ($clean === []) {
            gig_profile_v2_nudge_respond(400, ['status' => 'error', 'message' => 'Tambahkan minimal satu keahlian sebelum menyimpan.']);
        }
        $savedRef = '';
        foreach ($clean as $name) {
            $post = gig_profile_v2_popup_post('skills', ['skill_name' => $name]);
            $message = gig_profile_v2_handle_post($pdo, $userId, $post, ['document' => ['error' => UPLOAD_ERR_NO_FILE]]);
            if (!str_starts_with($message, 'Data profil berhasil')) {
                gig_profile_v2_nudge_respond(400, ['status' => 'error', 'message' => $message]);
            }
            $lookup = $pdo->prepare('SELECT `id` FROM `profile_v2_records` WHERE `user_id` = :uid AND `target_key` = \'skills\' AND LOWER(`skill_name`) = LOWER(:name) LIMIT 1');
            $lookup->execute([':uid' => $userId, ':name' => $name]);
            $savedId = (int)$lookup->fetchColumn();
            if ($savedRef === '' && $savedId > 0) {
                $savedRef = gig_profile_v2_source_ref('skills', $savedId);
            }
        }
        gig_profile_v2_touch_answer($pdo, $userId);
        $after = gig_profile_v2_state($pdo, $userId);
        gig_profile_v2_nudge_respond(200, [
            'status' => 'success',
            'action_type' => 'save',
            'source_ref' => $savedRef,
            'message' => 'Profil berhasil diperbarui!',
            'quota_reached' => true,
            'completion' => $after['completion'],
            'profile' => $after['profile'],
        ]);
    }

    $post = gig_profile_v2_popup_post($target, $input);
    $post['entry_id'] = (string)$entryId;
    $message = gig_profile_v2_handle_post($pdo, $userId, $post, ['document' => $file]);
    if (!str_starts_with($message, 'Data profil berhasil') && !str_starts_with($message, 'Data profil tersimpan')) {
        gig_profile_v2_nudge_respond(400, ['status' => 'error', 'message' => $message]);
    }
    $savedId = $entryId;
    if ($savedId <= 0) {
        if ($target === 'marital_status') {
            $lookup = $pdo->prepare('SELECT `id` FROM `profile_v2_records` WHERE `user_id` = :uid AND `target_key` = :tk LIMIT 1');
            $lookup->execute([':uid' => $userId, ':tk' => $target]);
        } else {
            $lookup = $pdo->prepare('SELECT `id` FROM `profile_v2_records` WHERE `user_id` = :uid AND `target_key` = :tk ORDER BY `id` DESC LIMIT 1');
            $lookup->execute([':uid' => $userId, ':tk' => $target]);
        }
        $savedId = (int)$lookup->fetchColumn();
    }
    gig_profile_v2_touch_answer($pdo, $userId);
    $after = gig_profile_v2_state($pdo, $userId);
    gig_profile_v2_nudge_respond(200, [
        'status' => 'success',
        'action_type' => 'save',
        'source_ref' => $savedId > 0 ? gig_profile_v2_source_ref($target, $savedId) : null,
        'message' => $message,
        'quota_reached' => true,
        'completion' => $after['completion'],
        'profile' => $after['profile'],
    ]);
}
